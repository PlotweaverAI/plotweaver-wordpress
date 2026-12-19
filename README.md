# PlotWeaver for WordPress

<p align="center"><img src="https://raw.githubusercontent.com/PlotweaverAI/plotweaver-wordpress/main/.github/banner.png" alt="PlotWeaver for WordPress" width="100%"></p>

[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-C5FF00?labelColor=001F22)](https://github.com/PlotweaverAI/plotweaver-wordpress/blob/main/LICENSE)
[![X](https://img.shields.io/badge/X-plotweaverapp-C5FF00?labelColor=001F22)](https://x.com/plotweaverapp)

The official WordPress plugin for [PlotWeaver](https://www.plotweaver.app): let readers listen to your posts in Yorùbá, Hausa, Igbo, Nigerian Pidgin, Nigerian English and many more African languages.

<p align="center"><img src="https://raw.githubusercontent.com/PlotweaverAI/plotweaver-wordpress/main/.github/player.png" alt="The PlotWeaver player on a post" width="640"></p>

Full guide and reference: **[www.plotweaver.app/docs/sdks/wordpress](https://www.plotweaver.app/docs/sdks/wordpress)**

## What it does

- Adds a "Listen to this article" player above or below your posts, or wherever you put the `[plotweaver_player]` shortcode. It's the same player as in the PlotWeaver app: the voice's orb moves with the voice, and there's a seek bar across the whole article.
- Voices each post when it's published, in the background with WP-Cron, and saves the audio in your uploads folder. Readers play it from your site and never wait for it to be made.
- Splits long posts into parts. When you edit a post, only the parts that changed are voiced again, so updates cost little. Readers hear the earlier audio until the new version is ready.
- Each post can have its own language, or be switched off. You can use built-in voices or your own cloned voices.
- Deleting a post deletes its audio. Deleting the plugin removes its settings, its data and all its files.

## Install

Until it is listed on WordPress.org, download `plotweaver.zip` from the [latest release](https://github.com/PlotweaverAI/plotweaver-wordpress/releases). Then in WordPress, go to **Plugins > Add New > Upload Plugin**.

1. Create an API key in the [PlotWeaver app](https://app.plotweaver.app) under **API Keys**.
2. Open **Settings > PlotWeaver**, paste the key, and choose the language of your posts and a voice.
3. Publish or update a post. The PlotWeaver box on the edit screen shows the progress, and the player appears when the audio is ready.

To keep the key out of the database, add it to `wp-config.php` instead:

```php
define( 'PLOTWEAVER_API_KEY', 'pw_prod_...' );
```

Speech is billed to your PlotWeaver account by the character. See [pricing](https://www.plotweaver.app/pricing).

## Requirements

WordPress 6.0 or newer and PHP 7.4 or newer. WP-Cron must run: it does on any site that gets visits. On a quiet site, press **Make audio** in a post's PlotWeaver box to start straight away.

## For developers

- `plotweaver_post_text` filter: change the text that is read for a post.
- `[plotweaver_player id="123"]`: show the player of another post.
- Audio files live in `wp-content/uploads/plotweaver/<post id>/`, one WAV file per part, named by a hash of its words, language and voice.

## Development

```bash
# coding standards (WordPress Coding Standards 3)
phpcs

# integration test, inside a WordPress site where the plugin is active and the
# plotweaver_api_base filter points at a stand-in for the API
wp eval-file tests/integration.php /path/to/calls.jsonl
```

The release zip is built from a version tag (`v0.1.0`) by the release workflow, without the development files listed in `.distignore`.

## Links

- [API documentation](https://github.com/PlotweaverAI/Plotweaver-api-docs)
- [PlotWeaver app](https://app.plotweaver.app)
- Other ways to use PlotWeaver: [Python](https://github.com/PlotweaverAI/plotweaver-python), [JavaScript](https://github.com/PlotweaverAI/plotweaver-js), [Flutter](https://github.com/PlotweaverAI/plotweaver-flutter), [React Native](https://github.com/PlotweaverAI/plotweaver-react-native), [n8n](https://github.com/PlotweaverAI/n8n-nodes-plotweaver)

## Support

Write to [info@plotweaver.app](mailto:info@plotweaver.app). Report security issues to the same address.

## License

GPL-2.0-or-later, as WordPress requires. See [LICENSE](LICENSE).
