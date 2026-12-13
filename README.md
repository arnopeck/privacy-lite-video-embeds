# Privacy Lite Video Embeds

Lightweight, privacy-friendly video embeds for YouTube and Vimeo with local thumbnails and click-to-load players.

## Requirements

- **WordPress:** 6.0 or later. In the WordPress.org `readme.txt` format this is expressed as `Requires at least: 6.0`.
- **PHP:** 7.4 or later.

## Features

- Independent switches for YouTube and Vimeo, both enabled by default.
- Replaces Gutenberg embed blocks for the enabled platforms.
- The “All” setting also covers classic oEmbeds, pasted iframes, WordPress `[video]` shortcodes and video backgrounds in Cover blocks.
- Cover backgrounds start muted and loop after activation. The play button sits in the top corner so the title and links remain accessible.
- Downloads thumbnails server-side, in the background, into the WordPress uploads directory. Downloads never block visitor page loads.
- Pre-generates local thumbnails when a post is saved, where possible.
- Avoids repeated failed thumbnail downloads for 12 hours.
- Serves thumbnails locally from `/wp-content/uploads/privacy-lite-video-embeds/`.
- Falls back to a local CSS placeholder when no thumbnail can be downloaded.
- Loads the chosen player after a click or keyboard activation.
- Uses YouTube’s privacy-enhanced domain and Vimeo’s Do Not Track mode. Vimeo unlisted links retain their privacy hash.
- Optional consent/privacy text in the placeholder.
- Optional autoplay after click.
- Customizable overlay play button color.
- Accessible button markup with keyboard support.
- Settings link from the WordPress plugins screen.
- Admin tool to scan content and generate missing thumbnails.
- Admin tool to clear the local thumbnail cache.
- Privacy verification notes in the settings page.
- WordPress privacy policy helper text.
- Includes translations for 14 locales.
- WordPress.org-compatible `readme.txt`.
- GPL license file.
- Uninstall cleanup for options, failed-download transients and local thumbnail files.

## Settings

Open **Settings > Privacy Lite Video Embeds** in WordPress.

- **Video platforms**
  - Enable or disable YouTube and Vimeo independently. Disabled platforms use their original embeds.
- **Replacement scope**
  - Only Gutenberg video embed blocks
  - All supported videos in content
- **Consent text**
  - Enable/disable the short message shown in the placeholder
- **Consent message**
  - Custom editable message
- **Autoplay after click**
  - Start playback immediately after the visitor clicks the placeholder
- **Play button color**
  - Choose the overlay play button color shown before the video is loaded

The [plugin FAQ](readme.txt#L55) covers provider cookies, unlisted Vimeo links, YouTube playlists and thumbnail troubleshooting.

## Screenshots

![WordPress settings with the YouTube and Vimeo switches enabled and the consent message visible.](docs/screenshots/screenshot-1.png)

**YouTube before activation.** The Flamenco example uses a custom blue play button with the optional consent message turned off.

![Flamenco YouTube thumbnail with a custom blue play button.](docs/screenshots/screenshot-2.png)

**Vimeo before activation.** The thumbnail is served from WordPress. The optional message tells visitors when the player will load.

![Vimeo thumbnail showing a woodland scene, a play button and the click-to-load message.](docs/screenshots/screenshot-3.png)

Thumbnail from *Big Buck Bunny*, © 2008 Blender Foundation, displayed with the plugin’s play button and message. [Film credits](https://peach.blender.org/about/) · [CC BY 3.0](https://creativecommons.org/licenses/by/3.0/).

## Thumbnail tools

The settings page includes two tools.

### Scan content and generate missing thumbnails

Scans up to 50 published public posts/pages per run and downloads missing local thumbnails. Repeated runs continue from where the previous run stopped, so the whole site can be covered by running the tool multiple times.

Use the scanner to generate thumbnails for embeds published before installation.

### Clear local thumbnail cache

Deletes locally cached thumbnail files from:

`wp-content/uploads/privacy-lite-video-embeds/`

It also clears failed-download retry markers.

After clearing, thumbnails are regenerated when content is scanned, saved, or viewed.

## Thumbnail handling

The plugin does not print remote thumbnails in the frontend.

When a supported video is found and no local thumbnail exists yet, the placeholder first shows a local CSS fallback and the thumbnail is downloaded server-side in the background, triggered by a same-site AJAX request from the placeholder. The download never blocks the page render. The thumbnail is saved locally in:

`wp-content/uploads/privacy-lite-video-embeds/`

and appears automatically once ready; subsequent visits serve it directly.

For Vimeo, the server obtains the thumbnail URL through oEmbed. For YouTube, it tries these sizes in order.

1. `maxresdefault.jpg`
2. `sddefault.jpg`
3. `hqdefault.jpg`

The downloaded image is validated before being saved.

If no valid thumbnail can be downloaded, the frontend uses a CSS-only local placeholder. Failed thumbnail download attempts are cached for 12 hours to avoid repeated server-side requests.

When a post is saved, the plugin queues missing thumbnails for background generation via WordPress cron. The scanner follows the platform and scope settings. Standalone video URLs can become classic embeds. Ordinary links and URLs in running text do not trigger downloads.

## External services

YouTube: the site server can request a thumbnail from `img.youtube.com` and save it in WordPress uploads. When the visitor activates a YouTube placeholder, the browser loads a player from `www.youtube-nocookie.com`. [YouTube terms](https://www.youtube.com/t/terms) and [Google privacy policy](https://policies.google.com/privacy).

Vimeo: the site server sends the video URL, including its privacy hash for an unlisted video, to Vimeo's oEmbed service at `vimeo.com/api/oembed.json` and downloads the thumbnail from `i.vimeocdn.com`. When the visitor activates the placeholder, the browser connects to `player.vimeo.com` with `dnt=1`. Vimeo can still set essential cookies and receive existing cookies. [Vimeo player cookies](https://help.vimeo.com/hc/en-us/articles/26080940921361-Vimeo-Player-Cookies), [terms](https://vimeo.com/terms) and [privacy policy](https://vimeo.com/privacy).

No account or API key is required.

The plugin includes suggested wording in the WordPress privacy policy guide. Site owners remain responsible for their own notices and consent setup. This is an independent plugin without affiliation with YouTube, Google or Vimeo.

## Verify privacy and playback

1. Open a WordPress page containing an enabled embed over HTTPS. On a local development domain, use a certificate trusted by your test browser.
2. Open the browser’s Network panel, clear the log and reload. The thumbnail should come from your WordPress uploads directory when cached. The placeholder should make no browser requests to the video provider.
3. Click the play button or focus it with Tab and press Enter. For Vimeo, check that the new iframe uses `player.vimeo.com` with `dnt=1`. For YouTube, check for `youtube-nocookie.com`.
4. With autoplay enabled, check that the picture and elapsed time advance. With autoplay disabled, start playback using the player’s own controls. If the embed specifies a start time, check that playback begins there.

Some Vimeo streams are encrypted. Chrome needs a secure context for encrypted playback, including the WordPress page that contains the iframe. A custom local domain served over HTTP can show a working thumbnail and player controls while the video stays at the first frame. Open the same page over HTTPS to check. [Encrypted Media Extensions on MDN](https://developer.mozilla.org/en-US/docs/Web/API/Navigator/requestMediaKeySystemAccess)

## Installation

1. Upload the plugin folder to `wp-content/plugins/privacy-lite-video-embeds/`.
2. Activate **Privacy Lite Video Embeds** in WordPress.
3. Configure the options under `Settings > Privacy Lite Video Embeds`.
4. For existing sites, run the thumbnail scanner once or more from the settings page.

## Development notes

The implementation intentionally avoids build tools and dependencies.

File structure:

```text
privacy-lite-video-embeds.php
readme.txt
README.md
LICENSE.txt
uninstall.php
includes/class-plve-vimeo.php
assets/
  coffee-love-icon.svg
  privacy-lite-video-embeds.css
  privacy-lite-video-embeds.js
languages/
  privacy-lite-video-embeds.pot
```

## Translations

The `languages/` directory contains the translation template and 14 bundled translations. The plugin name stays the same in every language. Translations can be provided through standard WordPress language packs or local WordPress translation files using the plugin text domain `privacy-lite-video-embeds`.

## License

Privacy Lite Video Embeds is licensed under the GNU General Public License v2.0 or later (`GPL-2.0-or-later`).

The same GPL-compatible licensing approach applies to the plugin code, included local assets, and WordPress.org assets created for this project, unless a specific file states otherwise.

See `LICENSE.txt` for the full GPL v2 license text.
