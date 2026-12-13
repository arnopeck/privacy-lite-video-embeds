# Privacy Lite Video Embeds

## WordPress.org listing

Use **Privacy Lite Video Embeds** as the display name in the plugin header, the directory listing and the settings screen. Keep the slug and text domain `privacy-lite-video-embeds`.

Use this short description in the listing and the GitHub README.

> Lightweight, privacy-friendly video embeds for YouTube and Vimeo with local thumbnails and click-to-load players.

Keep both `youtube` and `vimeo` in the directory tags. The FAQ explains how the two players handle privacy and identifies the plugin as an independent project.

## Directory screenshots

The [GitHub gallery](../README.md#screenshots) and the [WordPress.org captions](../readme.txt) use the same order.

1. [Settings](screenshots/screenshot-1.png) shows the separate YouTube and Vimeo switches, replacement scope, consent message, autoplay and button color.
2. [YouTube](screenshots/screenshot-2.png) shows the Flamenco example with a custom blue play button and no consent message.
3. [Vimeo](screenshots/screenshot-3.png) shows a local thumbnail and the consent message. Keep the *Big Buck Bunny* attribution and license links in both readmes.

When publishing 1.1.0 to WordPress.org, copy the three numbered PNGs from [docs/screenshots](screenshots/) to the top-level SVN `assets/` directory. Preserve the filenames and caption order. The plugin's own `assets/` folder contains the files WordPress loads at runtime.

## Banner

Use the plugin name as the headline and describe the supported platforms on a separate line.

```text
Privacy Lite Video Embeds
Load YouTube and Vimeo players on click
Local thumbnails · Keyboard support
```

Show a large video preview with a recognizable play button. Keep the text legible at both sizes. The thumbnail can appear before activation, so describe the player as loading on click.

| File | Dimensions |
| --- | --- |
| `assets/banner-1544x500.png` | 1544 × 500 px |
| `assets/banner-772x250.png` | 772 × 250 px |

## Icon

Use a generic play button in a lightweight frame. A small shield or feather can suggest privacy or speed if it remains legible at the smaller size.

| File | Dimensions |
| --- | --- |
| `assets/icon-256x256.png` | 256 × 256 px |
| `assets/icon-128x128.png` | 128 × 128 px |

Use a simple, high-contrast palette. Avoid official platform logos, styling that suggests an endorsement by YouTube or Vimeo, and promises of cookie-free playback or legal compliance.
