<?php

define('ABSPATH', __DIR__);
define('HOUR_IN_SECONDS', 3600);

function add_action(): void {}
function add_filter(): void {}
function plugin_basename(string $file): string { return $file; }
function register_activation_hook(): void {}
function is_admin(): bool { return true; }

require dirname(__DIR__) . '/privacy-lite-video-embeds.php';

$html = '<iframe title="Video"></iframe>';
$actual = PLVE_Privacy_Lite_Video_Embeds::instance()->filter_oembed_html(
    $html,
    'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    [],
    null
);

assert($actual === $html);
