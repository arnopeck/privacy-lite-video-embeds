<?php
require __DIR__ . '/bootstrap.php';
$plugin = PLVE_Privacy_Lite_Video_Embeds::instance();
$html = '<figure class="wp-block-embed alignwide"><div class="wp-block-embed__wrapper"><iframe title="Original title" src="https://www.youtube.com/embed/dQw4w9WgXcQ?start=90"></iframe></div><figcaption class="wp-element-caption">Visible <em>caption</em></figcaption></figure>';
$url = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1m30s';
$block = ['blockName' => 'core/embed', 'attrs' => ['providerNameSlug' => 'youtube', 'url' => $url]];
$cases = [
    'iframe-html' => function () use ($plugin) {
        foreach (['<iframe src = "https://www.youtube.com/embed/dQw4w9WgXcQ?start=45"></iframe>', "<iframe SRC='//www.youtube.com/embed/dQw4w9WgXcQ?start=45'>Fallback text</iframe>", '<iframe src=https://www.youtube.com/embed/dQw4w9WgXcQ?start=45></iframe>'] as $iframe) {
            $out = $plugin->filter_content_iframes($iframe);
            assert(strpos($out, 'data-plve-video-id="dQw4w9WgXcQ"') !== false);
            assert(strpos($out, 'data-plve-start="45"') !== false);
            assert(strpos($out, '<iframe') === false);
        }
    },
    'provider-validation' => function () use ($plugin) {
        foreach (['https://example.org/youtube-review/?v=20261103', 'https://youtube.com.example.org/watch?v=dQw4w9WgXcQ', 'https://example.org/youtu.be/dQw4w9WgXcQ'] as $url) {
            $html = '<figure>Foreign embed</figure>';
            assert($plugin->filter_render_block($html, ['blockName'=>'core/embed','attrs'=>['providerNameSlug'=>'wordpress','url'=>$url]]) === $html);
            assert($plugin->filter_oembed_html($html, $url, [], null) === $html);
            $iframe = '<iframe src="' . $url . '"></iframe>';
            assert($plugin->filter_content_iframes($iframe) === $iframe);
        }
        foreach (['https://youtu.be/', '//www.youtube.com/embed/', 'youtube.com/shorts/', 'https://www.youtube.com/live/'] as $prefix) {
            assert(strpos($plugin->filter_oembed_html('<iframe></iframe>', $prefix . 'dQw4w9WgXcQ', [], null), 'data-plve-video-id="dQw4w9WgXcQ"') !== false);
        }
    },
    'feed' => function () use ($plugin, $html, $url, $block) {
        global $feed;
        $feed = true;
        assert($plugin->filter_render_block($html, $block) === $html);
        assert($plugin->filter_oembed_html($html, $url, [], null) === $html);
        assert($plugin->filter_content_iframes($html) === $html);
    },
    'caption' => function () use ($plugin, $html, $block) {
        $rendered = $plugin->filter_render_block($html, $block);
        assert(strpos($rendered, '<figcaption class="wp-element-caption">Visible <em>caption</em></figcaption>') !== false);
        assert(strpos($rendered, '<figure class="wp-block-embed alignwide">') !== false);
        assert(strpos($rendered, 'data-plve-video-id="dQw4w9WgXcQ"') !== false);
        assert($plugin->filter_render_block($rendered, $block) === $rendered);
        $oembed = $plugin->filter_oembed_html($html, $block['attrs']['url'], [], null);
        $wrapped = '<figure class="wp-block-embed alignwide"><div class="wp-block-embed__wrapper">' . $oembed . '</div><figcaption>Caption</figcaption></figure>';
        $rendered = $plugin->filter_render_block($wrapped, $block);
        assert(strpos($rendered, 'wp-block-embed__wrapper') === false, 'Avoid duplicate aspect-ratio space around an already converted oEmbed');
        assert(strpos($rendered, 'aria-label="Play video: Original title"') !== false);
    },
    'start' => function () use ($plugin, $html, $url, $block) {
        assert(strpos($plugin->filter_render_block($html, $block), 'data-plve-start="90"') !== false);
        foreach (['?t=90', '?t=1m30s', '?t=90s', '?start=90', '#t=1m30s'] as $time) {
            $rendered = $plugin->filter_oembed_html('<iframe></iframe>', 'https://youtu.be/dQw4w9WgXcQ' . $time, [], null);
            assert(strpos($rendered, 'data-plve-start="90"') !== false, $time);
        }
        foreach (['', '?start=0', '?start=invalid', '?start=-20', '?start[]=90'] as $time) {
            $rendered = $plugin->filter_oembed_html('<iframe></iframe>', 'https://youtu.be/dQw4w9WgXcQ' . $time, [], null);
            assert(strpos($rendered, 'data-plve-start="0"') !== false, $time);
        }
        assert(strpos($plugin->filter_content_iframes($html), 'data-plve-start="90"') !== false);
        // The original iframe can carry the start time even if the oEmbed URL omits it.
        assert(strpos($plugin->filter_oembed_html($html, 'https://youtu.be/dQw4w9WgXcQ', [], null), 'data-plve-start="90"') !== false);
    },
    'cached-thumbnail' => function () use ($plugin, $html, $block) {
        global $transients, $downloads;
        $rendered = $plugin->filter_render_block($html, $block);
        assert(preg_match('/data-plve-thumbnail-token="([a-f0-9]+)"/', $rendered, $match) === 1);
        $valid_token = $match[1];
        foreach ([$valid_token => 404, 'bad-token' => 403, '' => 403] as $token => $expected) {
            $transients = []; // Simulate a cached page after all render-time transients expire.
            $downloads = 0;
            $_GET = ['video_id' => 'dQw4w9WgXcQ', 'token' => $token];
            try {
                $plugin->handle_thumbnail_request();
                assert(false, 'Expected JSON response');
            } catch (RuntimeException $error) {
                assert($error->getMessage() === 'HTTP ' . $expected);
                assert($downloads === ($expected === 404 ? 3 : 0));
            }
        }
        $_GET = ['video_id' => 'abcdefghijk', 'token' => $valid_token];
        try {
            $plugin->handle_thumbnail_request();
            assert(false, 'A token must not authorize a different video');
        } catch (RuntimeException $error) {
            assert($error->getMessage() === 'HTTP 403');
        }
        $transients['plve_thumb_pending_' . md5('dQw4w9WgXcQ')] = 1;
        $_GET = ['video_id' => 'dQw4w9WgXcQ'];
        try {
            $plugin->handle_thumbnail_request();
            assert(false, 'Expected JSON response');
        } catch (RuntimeException $error) {
            assert($error->getMessage() === 'HTTP 404', 'Previously rendered pages retain pending-marker support');
        }
    },
];
$failures = 0;
foreach ($cases as $name => $test) {
    $feed = false;
    try {
        $test();
        echo "PASS $name\n";
    } catch (Throwable $error) {
        $failures++;
        echo "FAIL $name: " . $error->getMessage() . "\n";
    }
}
exit($failures ? 1 : 0);
