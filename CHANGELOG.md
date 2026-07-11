# Changelog

## 1.0.1

- Missing thumbnails are downloaded in the background (AJAX) after the page has rendered, so a cold thumbnail cache never blocks visitor page loads.
- The admin content scanner stores its position and continues from where the previous run stopped, covering sites with more than 50 posts.
- Removed a redundant condition in Gutenberg block parsing.

## 1.0.0

- Initial plugin implementation.
