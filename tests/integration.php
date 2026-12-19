<?php
/**
 * Integration test, run inside a WordPress site with WP-CLI:
 *   wp eval-file tests/integration.php <calls-log>
 * The site's plotweaver_api_base filter must point at tests/mock-api.php, which logs calls to <calls-log>.
 *
 * @package PlotWeaver
 */

// phpcs:disable

$log = isset( $args[0] ) ? $args[0] : '';
$GLOBALS['pw_failures'] = 0;
function pw_check( $ok, $what ) {
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
	if ( ! $ok ) {
		$GLOBALS['pw_failures']++;
	}
}
function pw_calls( $log, $path ) {
	$n = 0;
	foreach ( file( $log ) ?: array() as $line ) {
		$c = json_decode( $line, true );
		if ( $c['path'] === $path ) {
			$n++;
		}
	}
	return $n;
}
function pw_reset_log( $log ) {
	file_put_contents( $log, '' );
}

wp_set_current_user( 1 );
update_option( 'plotweaver_settings', PlotWeaver_Settings::sanitize( array( 'api_key' => 'pw_prod_test', 'language' => 'yo', 'voice' => 'aderonke', 'post_types' => array( 'post' ), 'auto' => 1, 'include_title' => 1, 'position' => 'before', 'label' => 'Gbọ́ àpilẹ̀kọ yìí' ) ) );
pw_check( 'pw_prod_test' === PlotWeaver_Settings::api_key(), 'settings save the key' );
$kept = PlotWeaver_Settings::sanitize( array( 'api_key' => '', 'language' => 'yo' ) );
pw_check( 'pw_prod_test' === $kept['api_key'], 'an empty key field keeps the saved key' );

// Text and splitting.
$paras = array();
for ( $i = 1; $i <= 12; $i++ ) {
	$paras[] = "<!-- wp:paragraph -->\n<p>Ìpínrọ̀ $i. " . str_repeat( 'Ọjà ńlá kan wà ní ìlú Èkó, àwọn ènìyàn sì ń ra ọjà níbẹ̀. ', 8 ) . "</p>\n<!-- /wp:paragraph -->";
}
$content = implode( "\n\n", $paras ) . "\n\n<figure><img src=\"x.jpg\"/><figcaption>Caption not read</figcaption></figure>\n\n[gallery ids=\"1\"]";
$post_id = wp_insert_post( array( 'post_title' => 'Ọjà Èkó', 'post_content' => $content, 'post_status' => 'draft' ) );
$text = PlotWeaver_Text::from_post( get_post( $post_id ) );
pw_check( 0 === strpos( $text, 'Ọjà Èkó.' ), 'title is read first' );
pw_check( false === strpos( $text, 'Caption' ) && false === strpos( $text, '[gallery' ) && false === strpos( $text, '<p>' ), 'captions, shortcodes and tags are left out' );
$parts = PlotWeaver_Text::split( $text );
pw_check( count( $parts ) > 1 && max( array_map( 'mb_strlen', $parts ) ) <= PlotWeaver_Text::MAX_PART, 'long posts split into parts of at most ' . PlotWeaver_Text::MAX_PART . ' characters (' . count( $parts ) . ' parts)' );
pw_check( implode( '', array_map( function ( $p ) { return preg_replace( '/\s+/', '', $p ); }, $parts ) ) === preg_replace( '/\s+/', '', $text ), 'splitting keeps every word' );
$long = PlotWeaver_Text::split( str_repeat( 'word ', 2000 ), 300 );
pw_check( max( array_map( 'mb_strlen', $long ) ) <= 300, 'a paragraph with no sentence ends is cut at spaces' );

// Drafts make no audio.
pw_check( '' === PlotWeaver_Audio::state( $post_id )['status'], 'a draft is not voiced' );

// Publishing queues the work.
pw_reset_log( $log );
wp_update_post( array( 'ID' => $post_id, 'post_status' => 'publish' ) );
$state = PlotWeaver_Audio::state( $post_id );
pw_check( 'queued' === $state['status'], 'publishing queues audio' );
pw_check( (bool) wp_next_scheduled( 'plotweaver_generate', array( $post_id ) ), 'a cron event is scheduled' );

// Run the work.
PlotWeaver_Audio::run( $post_id );
$state = PlotWeaver_Audio::state( $post_id );
pw_check( 'ready' === $state['status'], 'audio is ready after the job (' . $state['status'] . ' ' . $state['error'] . ')' );
pw_check( count( $parts ) === pw_calls( $log, '/v1/speech' ), 'one speech call per part (' . pw_calls( $log, '/v1/speech' ) . ')' );
$folder = PlotWeaver_Audio::folder( $post_id );
pw_check( count( glob( $folder['dir'] . '/*.wav' ) ) === count( $parts ), 'one file per part' );
pw_check( $state['seconds'] > 0 && abs( $state['seconds'] - array_sum( wp_list_pluck( $state['parts'], 'seconds' ) ) ) < 0.1, 'durations are read from the files (' . $state['seconds'] . ' s)' );
$first = json_decode( file( $log )[0], true );
pw_check( 'yo' === $first['body']['language'] && 'aderonke' === $first['body']['voice_id'] && 'pw_prod_test' === $first['key'], 'speech is asked in the right language and voice, with the key' );

// Saving again without changes does nothing.
pw_reset_log( $log );
wp_update_post( array( 'ID' => $post_id, 'post_title' => 'Ọjà Èkó' ) );
pw_check( 'ready' === PlotWeaver_Audio::state( $post_id )['status'] && ! wp_next_scheduled( 'plotweaver_generate', array( $post_id ) ), 'an unchanged post is not voiced again' );

// Editing one paragraph remakes only its part.
$edited = str_replace( 'Ìpínrọ̀ 12.', 'Ìpínrọ̀ kejìlá.', $content );
wp_update_post( array( 'ID' => $post_id, 'post_content' => $edited ) );
pw_check( 'queued' === PlotWeaver_Audio::state( $post_id )['status'], 'an edit queues audio again' );
pw_check( null !== PlotWeaver_Audio::playlist( $post_id ), 'the old audio keeps playing while the new is made' );
PlotWeaver_Audio::run( $post_id );
pw_check( 1 === pw_calls( $log, '/v1/speech' ), 'only the changed part is voiced (' . pw_calls( $log, '/v1/speech' ) . ' calls)' );
pw_check( count( glob( $folder['dir'] . '/*.wav' ) ) === count( $parts ), 'the old file of the changed part is deleted' );

// The player.
$GLOBALS['wp_query'] = new WP_Query( array( 'p' => $post_id ) );
$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
the_post();
$GLOBALS['wp_query']->in_the_loop = true;
$html = apply_filters( 'the_content', get_post_field( 'post_content', $post_id ) );
pw_check( 1 === substr_count( $html, 'class="plotweaver-player"' ), 'the player is shown once, above the post' );
pw_check( strpos( $html, 'plotweaver-player' ) < strpos( $html, 'Ìpínrọ̀ 1' ), 'the player comes before the text' );
pw_check( false !== strpos( $html, 'Gbọ́ àpilẹ̀kọ yìí' ), 'the label is shown' );
pw_check( false === strpos( $html, 'plotweaver.app' ), 'no credit link unless the site owner turns it on' );
preg_match( '/data-plotweaver="([^"]+)"/', $html, $m );
$data = json_decode( html_entity_decode( $m[1] ), true );
pw_check( count( $data['parts'] ) === count( $parts ) && 0 === strpos( $data['parts'][0]['src'], 'http' ), 'the player lists every part' );
pw_check( wp_script_is( 'plotweaver-player', 'enqueued' ), 'the player script loads on this page' );
wp_reset_postdata();

// Per-post off switch.
update_post_meta( $post_id, '_plotweaver_mode', 'off' );
pw_check( '' === PlotWeaver_Player::render( $post_id ), 'a post switched off shows no player' );
delete_post_meta( $post_id, '_plotweaver_mode' );

// A refusal the API will not change on retry stops at once, and keeps the old audio.
pw_reset_log( $log );
wp_update_post( array( 'ID' => $post_id, 'post_content' => $edited . "\n\n<p>FAILME</p>" ) );
PlotWeaver_Audio::run( $post_id );
$state = PlotWeaver_Audio::state( $post_id );
pw_check( 'failed' === $state['status'] && false !== strpos( $state['error'], 'Add a plan' ), 'a 402 stops with the API message (' . $state['error'] . ')' );
pw_check( null !== PlotWeaver_Audio::playlist( $post_id ), 'the earlier audio still plays after a failure' );

// A wrong key.
$s = get_option( 'plotweaver_settings' );
$s['api_key'] = 'pw_prod_wrong';
update_option( 'plotweaver_settings', $s );
$v = PlotWeaver_API::speech( 'Bawo', 'yo' );
pw_check( is_wp_error( $v ) && false !== strpos( $v->get_error_message(), 'refused' ), 'a wrong key gives a clear message' );
$s['api_key'] = 'pw_prod_test';
update_option( 'plotweaver_settings', $s );

// Voices and languages.
delete_transient( 'plotweaver_voices_yo' );
$voices = PlotWeaver_API::voices( 'yo' );
pw_check( 2 === count( $voices ) && false !== strpos( $voices[1]['label'], 'cloned' ), 'voices are listed, cloned ones marked' );
delete_transient( 'plotweaver_languages' );
$langs = PlotWeaver_API::languages();
pw_check( isset( $langs['yo'] ) && 'Yorùbá' === $langs['yo'], 'languages come from the API' );

// Deleting the post deletes its audio.
wp_delete_post( $post_id, true );
pw_check( ! is_dir( $folder['dir'] ), 'deleting a post deletes its audio' );

$failures = $GLOBALS['pw_failures'];
echo $failures ? "\n$failures FAILED\n" : "\nall passed\n";
if ( $failures ) {
	exit( 1 );
}
