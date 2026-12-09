=== Privacy Lite Video Embeds for YouTube and Vimeo ===
Contributors: arnopeck
Donate link: https://ko-fi.com/luminescenza
Tags: youtube, embeds, privacy, performance, vimeo
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show a local thumbnail for YouTube and Vimeo videos. The player loads after the visitor clicks or activates the play button with the keyboard.

== Description ==

Enable YouTube and Vimeo independently under Settings > Privacy Lite Video. Both platforms are enabled by default. Choose Gutenberg embed blocks only or include classic oEmbeds and pasted iframes. Disabled platforms keep their original WordPress embeds.

For enabled embeds, the visitor's browser loads the thumbnail from your site. If it is unavailable, the play button still works with a local fallback. YouTube uses its privacy-enhanced domain and Vimeo uses Do Not Track. The plugin preserves Vimeo unlisted links and video start times.

= Main features =

* Replaces Gutenberg video embed blocks.
* Optional replacement scope for all supported videos found in post content.
* Replaces classic oEmbed output when scope is set to "All".
* Replaces manually pasted video iframes when scope is set to "All".
* Downloads thumbnails server-side, in the background, into the WordPress uploads directory. Downloads never block visitor page loads.
* Serves thumbnails locally from `/wp-content/uploads/privacy-lite-video-embeds/`.
* Falls back to a local CSS placeholder when no thumbnail can be downloaded.
* Independent YouTube and Vimeo switches.
* Click-to-load players with keyboard support.
* Optional privacy/consent text in the placeholder.
* Optional autoplay after click.
* Customizable overlay play button color.
* Accessible button markup with keyboard support.
* Admin tool to scan content and generate missing thumbnails.
* Admin tool to clear the local thumbnail cache.
* Privacy policy helper text for the WordPress privacy tools.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/privacy-lite-video-embeds/`, or install it from the WordPress plugin screen when available.
2. Activate **Privacy Lite Video Embeds for YouTube and Vimeo**.
3. Go to **Settings > Privacy Lite Video**.
4. Choose the replacement scope and placeholder options.
5. For existing sites, run **Scan content and generate missing thumbnails** from the settings page.

== External services ==

YouTube: the site server can request a thumbnail from `img.youtube.com` and save it in WordPress uploads. When the visitor activates a YouTube placeholder, the browser loads a player from `www.youtube-nocookie.com`. [YouTube terms](https://www.youtube.com/t/terms) and [Google privacy policy](https://policies.google.com/privacy).

Vimeo: the site server sends the video URL, including its privacy hash for an unlisted video, to Vimeo's oEmbed service at `vimeo.com/api/oembed.json` and downloads the thumbnail from `i.vimeocdn.com`. When the visitor activates the placeholder, the browser connects to `player.vimeo.com` with `dnt=1`. Vimeo can still set essential cookies and receive existing cookies. [Vimeo player cookies](https://help.vimeo.com/hc/en-us/articles/26080940921361-Vimeo-Player-Cookies), [terms](https://vimeo.com/terms) and [privacy policy](https://vimeo.com/privacy).

No account or API key is required.

== Frequently Asked Questions ==

= How do I enable just one platform? =

Under Settings > Privacy Lite Video, enable the platform you want and save. The replacement scope applies to the platforms you enable.

= Does this guarantee GDPR compliance? =

Site owners remain responsible for their privacy notices and consent setup.

= Is this an official YouTube or Vimeo plugin? =

This is an independent plugin without affiliation with YouTube, Google or Vimeo.

= Can I change the play button color? =

Yes. The settings page includes a color picker for the overlay play button shown before the video is loaded.

= What happens if a thumbnail cannot be downloaded? =

The plugin displays a local CSS fallback placeholder. Failed thumbnail download attempts are cached for 12 hours to avoid repeated server-side requests.

= When are thumbnails downloaded? =

In the background, never during a visitor page load. When a placeholder is rendered without a cached thumbnail, it shows the CSS fallback and the thumbnail is fetched server-side via a same-site AJAX request, then appears automatically. Saving a post schedules missing thumbnails for background generation via WordPress cron. The admin scan tool also generates thumbnails.

= How do I test the privacy behavior? =

1. Open a page with an enabled video embed over HTTPS. Open your browser’s Network panel and reload.
2. Check that the thumbnail comes from your site and that the placeholder makes no requests to the video provider.
3. Click the play button or focus it and press Enter. The iframe should load from `youtube-nocookie.com` or from `player.vimeo.com` with `dnt=1`.
4. Check that the picture and elapsed time advance. If autoplay is disabled, use the player’s play control.

= Why does a Vimeo player open in Chrome but stay at the first frame on my local site? =

Some Vimeo videos use encrypted playback. Open the WordPress page over HTTPS with a certificate your browser trusts. On a custom local domain served over HTTP, Chrome can display the player while the encrypted playback API is unavailable.

== Screenshots ==

1. Enable YouTube and Vimeo independently and configure the replacement scope, consent message, autoplay and play button color.
2. YouTube before activation. The Flamenco thumbnail shows a custom blue play button with the consent message turned off.
3. Vimeo before activation with a local thumbnail and the optional consent message. Thumbnail from Big Buck Bunny, © 2008 Blender Foundation, with the plugin controls overlaid. [Film credits](https://peach.blender.org/about/) · [CC BY 3.0](https://creativecommons.org/licenses/by/3.0/).

== Changelog ==

= 1.1.0 =
* Add Vimeo thumbnails, click-to-load DNT playback and independent switches for YouTube and Vimeo.

= 1.0.6 =
* Preserve YouTube playlists and their position, keep other providers' embeds intact, and transfer keyboard focus to the player after activation.

= 1.0.5 =
* Deferred player insertion until click handlers finish, fixing keyboard activation alongside Lightbox PhotoSwipe.

= 1.0.4 =
* Recognize valid iframe attribute spacing, unquoted sources, and fallback content.
* Validate YouTube URL hosts and paths before replacing embeds or collecting thumbnail IDs.
* Recover missing thumbnail images from cached pages after the thumbnail cache is cleared.
* Queue save-time thumbnail downloads in WordPress cron without delaying post saves.
* Clean every site in large multisite networks and remove scheduled thumbnail jobs on uninstall.

= 1.0.3 =
* Preserved original embeds in feeds, Gutenberg captions, and video start times.
* Signed thumbnail requests remain valid when pages are cached for longer than a day.

= 1.0.2 =
* Prevented a fatal error when background content processing invokes the oEmbed filter without a post ID.
* Stored settings are normalized before use so malformed or externally filtered values fall back safely.

= 1.0.1 =
* Missing thumbnails are now downloaded in the background after the page has rendered, so a cold thumbnail cache never slows down visitor page loads.
* The content scanner now continues from where the previous run stopped, so repeated runs can process sites with more than 50 posts.
* Internal cleanup.

= 1.0.0 =
* Initial plugin implementation.

== Upgrade Notice ==

= 1.1.0 =
YouTube and Vimeo replacements are enabled by default. Select the platforms you want in Settings > Privacy Lite Video.

= 1.0.5 =
Fixes keyboard activation compatibility with Lightbox PhotoSwipe and other document click handlers.

= 1.0.4 =
Fixes iframe recognition, provider validation, cached thumbnail recovery, background downloads, and multisite cleanup.

= 1.0.3 =
Fixes feed playback, captions, video start times, and thumbnail downloads from cached pages.

= 1.0.2 =
Compatibility fix for background content processing and defensive handling of malformed stored settings.

= 1.0.1 =
Performance fix: thumbnail downloads no longer block visitor page loads; scanner now covers all content across repeated runs.

= 1.0.0 =
Initial plugin implementation.
