=== Privacy Lite Video Embeds for YouTube ===
Contributors: arnopeck
Donate link: https://ko-fi.com/luminescenza
Tags: youtube, embeds, privacy, performance, lazy load
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fast video embeds for YouTube. Nothing loads until click.

== Description ==

Privacy Lite Video Embeds for YouTube replaces YouTube embeds with lightweight local placeholders.

Fast video embeds for YouTube. Nothing loads until click.

Trademark note: this is a third-party plugin and is not affiliated with, endorsed by, or sponsored by YouTube or Google.

Before the visitor clicks, the frontend loads only local resources from the site:

* local HTML markup;
* local CSS from the plugin;
* local JavaScript from the plugin;
* locally cached video thumbnail, when available.

The YouTube player is created only after user interaction and uses the privacy-enhanced `youtube-nocookie.com` embed domain.

This can help reduce external frontend requests, improve perceived loading performance, and provide a more privacy-friendly default behavior for embedded YouTube videos.

Important: this plugin is a technical privacy/performance aid. It does not constitute legal advice and does not by itself guarantee compliance with privacy laws. Site owners remain responsible for their own privacy notices, consent setup, and legal assessment.

= Main features =

* Replaces Gutenberg YouTube embed blocks.
* Optional replacement scope for all YouTube videos found in post content.
* Replaces classic oEmbed output when scope is set to "All".
* Replaces manually pasted YouTube iframes when scope is set to "All".
* Downloads YouTube thumbnails server-side, in the background, into the WordPress uploads directory. Downloads never block visitor page loads.
* Serves thumbnails locally from `/wp-content/uploads/privacy-lite-video-embeds/`.
* Falls back to a local CSS placeholder when no thumbnail can be downloaded.
* Loads YouTube only after click.
* Uses `youtube-nocookie.com` for the iframe player.
* Optional privacy/consent text in the placeholder.
* Optional autoplay after click.
* Customizable overlay play button color.
* Accessible button markup with keyboard support.
* Admin tool to scan content and generate missing thumbnails.
* Admin tool to clear the local thumbnail cache.
* Privacy policy helper text for the WordPress privacy tools.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/privacy-lite-video-embeds/`, or install it from the WordPress plugin screen when available.
2. Activate **Privacy Lite Video Embeds for YouTube**.
3. Go to **Settings > Privacy Lite Video**.
4. Choose the replacement scope and placeholder options.
5. For existing sites, run **Scan content and generate missing thumbnails** from the settings page.

== Frequently Asked Questions ==

= Does this plugin call external services? =

Yes, because the plugin works with YouTube embeds.

The plugin may contact `img.youtube.com` server-side to download and cache video thumbnails locally in the WordPress uploads directory. This happens from the website server, not from the visitor browser.

The visitor browser loads the YouTube player only after the visitor clicks the local placeholder. After click, the iframe is created using the privacy-enhanced `youtube-nocookie.com` embed domain.

No account or API key is required.

= Does the visitor browser load YouTube before click? =

The plugin is designed so that the frontend placeholder uses local HTML, CSS, JavaScript and locally cached thumbnails. The YouTube iframe is created only after the visitor clicks the placeholder.

= Are YouTube thumbnails loaded from YouTube in the frontend? =

No. The plugin downloads thumbnails server-side and saves them locally in the WordPress uploads directory. The frontend uses the local copy.

= Does the server contact YouTube? =

Yes, the server may contact `img.youtube.com` to download and cache thumbnails locally. This is done server-side, not in the visitor browser.

= Does this guarantee GDPR compliance? =

No plugin can guarantee legal compliance on its own. This plugin avoids loading YouTube resources in the visitor browser before interaction, but site owners should still review their privacy notice, cookie/consent setup, and legal obligations.

= Is this an official YouTube or Google plugin? =

No. This is a third-party plugin and is not affiliated with YouTube or Google.

= Which YouTube embed domain is used after click? =

After click, the plugin creates an iframe using `https://www.youtube-nocookie.com/embed/VIDEO_ID`.

= Can I replace only Gutenberg YouTube blocks? =

Yes. The settings page includes a replacement scope option:

* Only Gutenberg YouTube embed blocks
* All YouTube videos found in content

= Can I change the play button color? =

Yes. The settings page includes a color picker for the overlay play button shown before the video is loaded.

= What happens if a thumbnail cannot be downloaded? =

The plugin displays a local CSS fallback placeholder. Failed thumbnail download attempts are cached for 12 hours to avoid repeated server-side requests.

= When are thumbnails downloaded? =

In the background, never during a visitor page load. When a placeholder is rendered without a cached thumbnail, it shows the CSS fallback and the thumbnail is fetched server-side via a same-site AJAX request, then appears automatically. Saving a post schedules missing thumbnails for background generation via WordPress cron. The admin scan tool also generates thumbnails.

= How do I test the privacy behavior? =

Open a page containing a YouTube embed and use your browser DevTools.

1. Open DevTools > Network.
2. Reload the page.
3. Before clicking the placeholder, check that this plugin has not initiated third-party video player requests from the visitor browser.
4. Click the placeholder.
5. Confirm that the iframe is created and loads from `youtube-nocookie.com`.

== Screenshots ==

1. Plugin settings page with privacy behavior notes, replacement options, play button color and thumbnail tools.
2. Frontend YouTube placeholder before click, using a local thumbnail and customizable play button.

== Changelog ==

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
