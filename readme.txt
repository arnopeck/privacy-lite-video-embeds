=== Privacy Lite Video Embeds ===
Contributors: arnopeck
Donate link: https://ko-fi.com/luminescenza
Tags: youtube, embeds, privacy, performance, vimeo
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight, privacy-friendly video embeds for YouTube and Vimeo with local thumbnails and click-to-load players.

== Description ==

Privacy Lite Video Embeds shows a local preview until the visitor clicks or activates the play button with the keyboard. Enable YouTube and Vimeo independently under Settings > Privacy Lite Video Embeds. Both platforms are enabled by default. Choose Gutenberg embed blocks only or include classic oEmbeds, pasted iframes, video shortcodes and Cover video backgrounds. Disabled platforms keep their original WordPress embeds.

For enabled embeds, the visitor's browser loads the thumbnail from your site. If it is unavailable, the play button still works with a local fallback. YouTube uses its privacy-enhanced domain and Vimeo uses Do Not Track. The plugin preserves Vimeo unlisted links and video start times.

= Main features =

* Replaces Gutenberg video embed blocks.
* Optional replacement scope for all supported videos found in post content.
* Replaces classic oEmbed output when scope is set to "All".
* Protects pasted iframes, WordPress `[video]` shortcodes and Cover video backgrounds when scope is set to "All".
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
2. Activate **Privacy Lite Video Embeds**.
3. Go to **Settings > Privacy Lite Video Embeds**.
4. Choose the replacement scope and placeholder options.
5. For existing sites, run **Scan content and generate missing thumbnails** from the settings page.

== External services ==

YouTube: the site server can request a thumbnail from `img.youtube.com` and save it in WordPress uploads. When the visitor activates a YouTube placeholder, the browser loads a player from `www.youtube-nocookie.com`. [YouTube terms](https://www.youtube.com/t/terms) and [Google privacy policy](https://policies.google.com/privacy).

Vimeo: the site server sends the video URL, including its privacy hash for an unlisted video, to Vimeo's oEmbed service at `vimeo.com/api/oembed.json` and downloads the thumbnail from `i.vimeocdn.com`. When the visitor activates the placeholder, the browser connects to `player.vimeo.com` with `dnt=1`. Vimeo can still set essential cookies and receive existing cookies. [Vimeo player cookies](https://help.vimeo.com/hc/en-us/articles/26080940921361-Vimeo-Player-Cookies), [terms](https://vimeo.com/terms) and [privacy policy](https://vimeo.com/privacy).

No account or API key is required.

== Frequently Asked Questions ==

= How do I enable just YouTube or just Vimeo? =

Open **Settings > Privacy Lite Video Embeds**. Under **Video platforms**, leave the platform you want checked, uncheck the other and save. Both are enabled by default. A disabled platform uses its original embed, so its player may load as soon as the page opens.

= Can I replace only Gutenberg embeds? =

Yes. Under **Replacement scope**, choose **Only Gutenberg video embed blocks**. Choose **All supported videos in content** to include classic WordPress oEmbeds, pasted player iframes, `[video]` shortcodes and Cover video backgrounds. Both choices apply to the platforms you enable. On a Cover block, use the play button in the top corner to load a muted, looping background video.

= Does a visitor connect to YouTube or Vimeo before pressing play? =

For an embed the plugin replaces, the visitor’s browser gets the placeholder and any cached thumbnail from your site. Your WordPress server may contact the provider to fetch a missing thumbnail. The browser connects to the player when the visitor clicks the play button or activates it with the keyboard.

= Which privacy mode does each player use? =

YouTube uses its privacy-enhanced player at `www.youtube-nocookie.com`. Vimeo uses `player.vimeo.com` with Do Not Track (`dnt=1`). Vimeo may still set essential security cookies and receive cookies already stored in the browser. [YouTube privacy-enhanced mode](https://support.google.com/youtube/answer/171780?hl=en) · [Vimeo player cookies](https://help.vimeo.com/hc/en-us/articles/26080940921361-Vimeo-Player-Cookies).

= How do I embed an unlisted Vimeo video? =

Paste the full share link from Vimeo, including the privacy hash after the video ID. If you paste a player iframe, keep its `h` parameter. The plugin preserves the hash when requesting the thumbnail and opening the player. The video’s own embedding permissions still apply.

= Does the plugin preserve YouTube playlists and video start times? =

Yes. A YouTube embed keeps its playlist ID and its position when the URL includes an index. A playlist link without a specific video ID displays a play button on a plain background. Supported start times on YouTube and Vimeo links are passed to the player.

= When are thumbnails downloaded, and what if one is missing? =

Saving a post queues missing thumbnails for WordPress cron. The scanner skips ordinary text links. On a page with a missing thumbnail, the browser can ask your site for it in the background. The server fetches the image and saves it in WordPress uploads. The play button is available while the image loads and stays available if the download fails.

Failed downloads are held for 12 hours before another attempt. To retry sooner, use **Clear local thumbnail cache**, then **Scan content and generate missing thumbnails**. Clearing the cache removes all cached video thumbnails.

= Can I change the play button color or hide the message? =

Yes. In **Settings > Privacy Lite Video Embeds**, choose a **Play button color** or turn off **Consent text**. Both settings apply to the local placeholder. Hiding the message still leaves the player waiting for the visitor to activate it.

= How do I check that click-to-load is working? =

1. Open a page with a video from an enabled platform over HTTPS. Open the browser’s Network panel and reload.
2. Before pressing play, check that the embed makes no requests to the video provider. If a thumbnail is available, its URL should point to your site.
3. Click the play button or focus it and press Enter. Look for an iframe from `www.youtube-nocookie.com` or from `player.vimeo.com` with `dnt=1`.
4. Check that the picture and elapsed time advance. If **Autoplay after click** is off, press play inside the loaded player.

= Why does a Vimeo player open in Chrome but stay at the first frame on my local site? =

Some Vimeo videos use encrypted playback. Open the WordPress page over HTTPS with a certificate your browser trusts. On a custom local domain served over HTTP, Chrome can display the player while the encrypted playback API is unavailable.

= Does the plugin guarantee GDPR compliance? =

No. The plugin controls when supported players load and provides suggested wording for the WordPress privacy policy guide. Site owners remain responsible for their privacy notices and consent setup.

= Is this an official YouTube or Vimeo plugin? =

This plugin is developed independently of YouTube, Google and Vimeo.

== Screenshots ==

1. Enable YouTube and Vimeo independently and configure the replacement scope, consent message, autoplay and play button color.
2. YouTube before activation. The Flamenco thumbnail shows a custom blue play button with the consent message turned off.
3. Vimeo before activation with a local thumbnail and the optional consent message. Thumbnail from Big Buck Bunny, © 2008 Blender Foundation, with the plugin controls overlaid. [Film credits](https://peach.blender.org/about/) · [CC BY 3.0](https://creativecommons.org/licenses/by/3.0/).

== Changelog ==

= 1.1.0 =
* The plugin is now called Privacy Lite Video Embeds. Existing installations and settings carry over.
* Add Vimeo thumbnails, click-to-load DNT playback and independent switches for YouTube and Vimeo.
* Cover video backgrounds and video shortcodes now wait for activation in “All” mode. Thumbnail scans skip ordinary links.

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
The new name is Privacy Lite Video Embeds. YouTube and Vimeo replacements are enabled by default. Select the platforms you want in Settings > Privacy Lite Video Embeds.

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
