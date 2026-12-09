<?php
require __DIR__ . '/bootstrap.php';

$plugin = PLVE_Privacy_Lite_Video_Embeds::instance();
$youtube = 'https://youtu.be/M7lc1UVf-VE';
$vimeo = 'https://vimeo.com/76979871/f1a2b3c4d5';
$iframe = '<iframe src="https://player.vimeo.com/video/76979871?h=f1a2b3c4d5#t=45s"></iframe>';
$sdk = '<script src="https://player.vimeo.com/api/player.js"></script>';
$block = ['blockName' => 'core/embed', 'attrs' => ['url' => $vimeo, 'providerNameSlug' => 'vimeo']];
foreach ([true, false] as $yt) {
    foreach ([true, false] as $vm) {
        $test_options['plve_settings'] = ['youtube_enabled' => $yt, 'vimeo_enabled' => $vm];
        $youtube_html = $plugin->filter_oembed_html('<iframe></iframe>', $youtube, [], null);
        assert((strpos($youtube_html, 'plve-video__button') !== false) === $yt);
        foreach ([
            $plugin->filter_oembed_html($iframe, $vimeo, [], null),
            $plugin->filter_render_block($iframe, $block),
            $plugin->filter_content_iframes($iframe . $sdk),
        ] as $out) {
            assert((strpos($out, 'data-plve-provider="vimeo"') !== false) === $vm);
            if ($vm) {
                assert(strpos($out, 'data-plve-hash="f1a2b3c4d5"') !== false);
                assert(strpos($out, 'data-plve-start="45"') !== false);
                assert(strpos($out, 'player.vimeo.com') === false);
            }
        }
        if (!$vm) assert($plugin->filter_content_iframes($iframe . $sdk) === $iframe . $sdk);
    }
}
$test_options = [];
$responsive = '<div style="padding:56.25% 0 0 0;position:relative;">' . $iframe . '</div>' . $sdk;
$rendered = $plugin->filter_content_iframes($responsive);
// wpautop wraps the adjacent SDK in a paragraph in classic content.
$classical = str_replace($sdk, "\n<p>" . $sdk . "</p>\n", $responsive);
assert(strpos($plugin->filter_content_iframes($classical), 'player.vimeo.com') === false);
assert(strpos($plugin->filter_content_iframes($iframe . '<br />' . $sdk), 'player.vimeo.com') === false);
assert(strpos($rendered, 'plve-video--fill') !== false);
assert(strpos($rendered, 'player.vimeo.com') === false);
assert(strpos($plugin->filter_content_iframes('<div>' . $iframe . '</div>'), 'plve-video--fill') === false);
assert($plugin->filter_oembed_html($iframe, 'https://example.org/vimeo.com/76979871', [], null) === $iframe);
assert($plugin->filter_oembed_html($iframe, 'https://vimeo.com.example.org/76979871', [], null) === $iframe);
foreach ([
    'https://vimeo.com/channels/staffpicks/76979871',
    'https://vimeo.com/groups/shortfilms/videos/76979871',
    'https://vimeo.com/showcase/123/video/76979871',
] as $url) {
    assert(strpos($plugin->filter_oembed_html($iframe, $url, [], null), 'data-plve-video-id="76979871"') !== false);
}
foreach (['https://vimeo.com/76979871?h[]=x', 'https://vimeo.com/76979871/invalid.hash'] as $url) {
    assert($plugin->filter_oembed_html($iframe, $url, [], null) === $iframe);
}
$_GET = ['video_id' => 'vimeo:76979871:otherhash', 'token' => wp_hash('plve_thumbnail|vimeo:76979871:f1a2b3c4d5')];
try {
    $plugin->handle_thumbnail_request();
    assert(false, 'Expected a JSON error');
} catch (RuntimeException $error) {
    assert($error->getMessage() === 'HTTP 403', 'Thumbnail signatures must be bound to the full privacy hash');
}
$feed = true;
assert($plugin->filter_render_block($iframe, $block) === $iframe);
echo "PASS Vimeo URL, hash, privacy, independent providers and feed\n";
