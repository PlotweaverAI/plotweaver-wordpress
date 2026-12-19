<?php
// Stand-in for the PlotWeaver API used by tests/integration.php: php -S 127.0.0.1:8899 tests/mock-api.php
// A stand-in for the PlotWeaver API, logging every call.
$path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
$log  = ( getenv( 'PLOTWEAVER_TEST_LOG' ) ?: sys_get_temp_dir() . '/plotweaver-calls.jsonl' );
$body = file_get_contents( 'php://input' );
file_put_contents( $log, json_encode( array( 'method' => $_SERVER['REQUEST_METHOD'], 'path' => $path, 'query' => $_GET, 'key' => $_SERVER['HTTP_X_API_KEY'] ?? null, 'body' => json_decode( $body, true ) ) ) . "\n", FILE_APPEND );
if ( ( $_SERVER['HTTP_X_API_KEY'] ?? '' ) !== 'pw_prod_test' ) {
	http_response_code( 401 );
	header( 'Content-Type: application/json' );
	echo json_encode( array( 'detail' => 'Invalid API key' ) );
	return;
}
header( 'Content-Type: application/json' );
if ( '/v1/languages' === $path ) {
	echo json_encode( array( array( 'code' => 'yo', 'name' => 'Yorùbá' ), array( 'code' => 'ha', 'name' => 'Hausa' ), array( 'code' => 'en', 'name' => 'English' ) ) );
	return;
}
if ( '/v1/voices' === $path ) {
	echo json_encode( array( array( 'voice_id' => 'aderonke', 'name' => 'Aderonke', 'type' => 'builtin', 'gender' => 'female' ), array( 'voice_id' => 'cv_1', 'name' => 'Editor', 'type' => 'cloned' ) ) );
	return;
}
if ( '/v1/speech' === $path ) {
	$req = json_decode( $body, true );
	if ( false !== strpos( $req['text'], 'FAILME' ) ) {
		http_response_code( 402 );
		echo json_encode( array( 'detail' => array( 'code' => 'billing_setup_required', 'message' => 'Add a plan to keep going' ) ) );
		return;
	}
	// 1 second of silence per 100 characters, at 24 kHz 16-bit mono.
	$seconds = max( 1, intdiv( mb_strlen( $req['text'] ), 100 ) );
	$pcm = '';
	for ( $i = 0; $i < 24000 * $seconds; $i++ ) {
		$env  = 0.5 + 0.5 * sin( 2 * M_PI * 3 * $i / 24000 );
		$pcm .= pack( 'v', (int) ( 9000 * $env * sin( 2 * M_PI * 220 * $i / 24000 ) ) & 0xFFFF );
	}
	header( 'Content-Type: audio/wav' );
	header( 'X-Voice: ' . ( $req['voice_id'] ?? 'default' ) );
	echo 'RIFF' . pack( 'V', 36 + strlen( $pcm ) ) . 'WAVEfmt ' . pack( 'VvvVVvv', 16, 1, 1, 24000, 48000, 2, 16 ) . 'data' . pack( 'V', strlen( $pcm ) ) . $pcm;
	return;
}
http_response_code( 404 );
echo json_encode( array( 'detail' => 'Not found' ) );
