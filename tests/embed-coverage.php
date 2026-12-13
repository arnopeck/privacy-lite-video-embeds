<?php
require __DIR__ . '/bootstrap.php';

$plugin = PLVE_Privacy_Lite_Video_Embeds::instance();
$iframe = '<iframe src="https://player.vimeo.com/video/76979871"></iframe>';
$sdk = '<script src="https://player.vimeo.com/api/player.js"></script>';
$caption = '<figcaption>Test <em>caption</em></figcaption>';
$other = '<script src="https://example.com/api/player.js"></script>';
$cover = '<div class="wp-block-cover"><div class="wp-block-cover__video-background wp-block-cover__embed-background" data-wp-interactive="core/cover"><iframe data-wp-bind--src="state.videoSrc"></iframe></div><div class="wp-block-cover__inner-container"><a href="/news">News</a></div></div>';
$url = 'https://vimeo.com/76979871/abcd#t=12s';
$block = ['blockName' => 'core/cover', 'attrs' => ['backgroundType' => 'embed-video', 'url' => $url]];
$cases = [
    'Vimeo SDK parameters and captions' => function () use ($iframe, $caption, $other, $sdk, $plugin) {
        foreach ([$sdk, str_replace('player.js', 'player.js?ver=2.30.0', $sdk)] as $script) {
            $input = '<figure>' . $iframe . $caption . '</figure>' . $script . $other;
            $out = $plugin->filter_content_iframes($input);
            assert(strpos($out, 'player.vimeo.com') === false);
            assert(substr_count($out, 'plve-video__button') === 1);
            assert(strpos($out, $caption) !== false && strpos($out, $other) !== false);
        }
        assert($plugin->filter_content_iframes($sdk) === $sdk);
        $native = '<iframe src="https://player.vimeo.com/other"></iframe>' . $sdk;
        assert(strpos($plugin->filter_content_iframes($iframe . $native), $native) !== false);
    },
    'Cover background only, preserving links, hash and start' => function () use ($plugin, $cover, $block) {
        $out = $plugin->filter_render_block($cover, $block);
        assert(strpos($out, 'plve-video--cover') !== false);
        assert(strpos($out, '<iframe') === false && strpos($out, 'state.videoSrc') === false);
        assert(strpos($out, '<a href="/news">News</a>') !== false);
        assert(strpos($out, 'data-plve-hash="abcd"') !== false && strpos($out, 'data-plve-start="12"') !== false);
        $block['attrs']['backgroundType'] = 'image';
        assert($plugin->filter_render_block($cover, $block) === $cover);
    },
    'WordPress video shortcode' => function () use ($url) {
        global $registered_filters;
        assert(isset($registered_filters['wp_video_shortcode_override']));
        $handler = $registered_filters['wp_video_shortcode_override'];
        assert(strpos($handler('', ['src' => $url]), 'data-plve-hash="abcd"') !== false);
        assert(strpos($handler('', ['src' => 'https://youtu.be/M7lc1UVf-VE?t=90']), 'data-plve-start="90"') !== false);
        assert($handler('', ['src' => 'https://example.com/film.mp4']) === '');
        assert($handler('other player', ['src' => $url]) === 'other player');
    },
    'Scope, disabled platform and feeds' => function () use ($plugin, $cover, $block, $iframe, $sdk, $url) {
        global $feed, $registered_filters, $test_options;
        foreach ([['scope' => 'gutenberg'], ['vimeo_enabled' => false], []] as $settings) {
            $test_options['plve_settings'] = $settings;
            $feed = !$settings;
            assert($plugin->filter_render_block($cover, $block) === $cover);
            assert($plugin->filter_content_iframes($iframe . $sdk) === $iframe . $sdk);
            assert($registered_filters['wp_video_shortcode_override']('', ['src' => $url]) === '');
        }
    },
];
$failed = 0;
foreach ($cases as $name => $case) {
    try {
        $case();
        echo "PASS $name\n";
    } catch (Throwable $e) {
        echo "FAIL $name: " . $e->getMessage() . "\n";
        $failed++;
    }
}
exit($failed ? 1 : 0);
