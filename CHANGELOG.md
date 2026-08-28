# Changelog

## 1.0.2

- Prevented a fatal error when background content processing invokes the oEmbed filter without a post ID.
- Stored settings are normalized before use so malformed or externally filtered values fall back safely.

## 1.0.1

- Missing thumbnails are downloaded in the background (AJAX) after the page has rendered, so a cold thumbnail cache never blocks visitor page loads.
- The admin content scanner stores its position and continues from where the previous run stopped, covering sites with more than 50 posts.
- Removed a redundant condition in Gutenberg block parsing.

## 1.0.0

- Initial plugin implementation.
