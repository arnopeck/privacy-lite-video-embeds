# Changelog

## 1.1.0 (unreleased)

- Rename the plugin to **Privacy Lite Video Embeds**. The plugin slug, text domain and saved settings stay the same.
- Add independent YouTube and Vimeo switches to the settings page. Both platforms are enabled by default.
- Add Vimeo support with locally cached thumbnails, no browser requests to Vimeo before click, and a click-to-load player using `dnt=1`. Preserve the `h` hash for unlisted videos.
- Remove unused Vimeo player scripts even when a caption separates the script from its iframe or the script URL includes a version.
- In “All” mode, replace WordPress `[video]` shortcodes and Cover video backgrounds for the enabled platforms. Keep Cover links accessible and start backgrounds muted.
- Skip ordinary text links when scanning for thumbnails and queuing downloads.
- Update all 14 bundled translations and the settings screenshot.
- Document how to verify playback in Chrome over HTTPS, including keyboard activation and video start times.
- Explain that Vimeo's DNT mode can still use essential security cookies and receive existing Vimeo cookies. See [Vimeo player cookies](https://help.vimeo.com/hc/en-us/articles/26080940921361-Vimeo-Player-Cookies/).

## 1.0.6

- Preserve the playlist and its index for YouTube embeds. Playlist-only placeholders skip video thumbnail requests.
- Handle YouTube player URLs with playlist or start parameters pasted on their own line in the classic editor.
- Keep social embeds that contain YouTube links intact.
- Move focus from the activated button to the player when it replaces the button.

## 1.0.5

- Deferred player insertion until click handlers finish, fixing keyboard activation alongside Lightbox PhotoSwipe.

## 1.0.4

- Recognize valid iframe attribute spacing, unquoted sources, and fallback content.
- Validate YouTube URL hosts and paths before replacing embeds or collecting thumbnail IDs.
- Recover missing thumbnail images from cached pages after the thumbnail cache is cleared.
- Queue save-time thumbnail downloads in WordPress cron without delaying post saves.
- Clean every site in large multisite networks and remove scheduled thumbnail jobs on uninstall.

## 1.0.3

- Preserved original embeds in feeds, Gutenberg captions, and video start times.
- Signed thumbnail requests remain valid when pages are cached for longer than a day.

## 1.0.2

- Prevented a fatal error when background content processing invokes the oEmbed filter without a post ID.
- Stored settings are normalized before use so malformed or externally filtered values fall back safely.

## 1.0.1

- Missing thumbnails are downloaded in the background (AJAX) after the page has rendered, so a cold thumbnail cache never blocks visitor page loads.
- The admin content scanner stores its position and continues from where the previous run stopped, covering sites with more than 50 posts.
- Removed a redundant condition in Gutenberg block parsing.

## 1.0.0

- Initial plugin implementation.
