<?php

define('ABSPATH', __DIR__);
define('HOUR_IN_SECONDS', 3600);

$plve_test_option = [
    'scope' => [],
    'show_consent_text' => '1',
    'consent_text' => [],
    'autoplay' => '1',
    'play_button_color' => [],
];

function add_action(): void {}
function add_filter(): void {}
function plugin_basename(string $file): string { return $file; }
function register_activation_hook(): void {}
function get_option(string $name, $default = false) {
    global $plve_test_option;
    return 'plve_settings' === $name ? $plve_test_option : $default;
}
function wp_parse_args(array $args, array $defaults): array { return array_merge($defaults, $args); }
function __($text): string { return (string) $text; }
function sanitize_key($value): string {
    return is_scalar($value) ? preg_replace('/[^a-z0-9_-]/', '', strtolower((string) $value)) : '';
}
function sanitize_hex_color($value): ?string {
    return is_string($value) && preg_match('/^#[0-9a-f]{6}$/i', $value) ? $value : null;
}
function sanitize_textarea_field($value): string { return (string) $value; }

set_error_handler(
    static function (int $severity, string $message, string $file, int $line): bool {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }
);

require dirname(__DIR__) . '/privacy-lite-video-embeds.php';

$method = new ReflectionMethod(PLVE_Privacy_Lite_Video_Embeds::class, 'settings');
if (PHP_VERSION_ID < 80100) {
    $method->setAccessible(true);
}
$actual = $method->invoke(PLVE_Privacy_Lite_Video_Embeds::instance());

assert($actual === [
    'youtube_enabled' => true,
    'vimeo_enabled' => true,
    'scope' => 'all',
    'show_consent_text' => true,
    'consent_text' => 'The video player loads only after your click.',
    'autoplay' => true,
    'play_button_color' => '#ff0033',
]);

$plve_test_option = [
    'scope' => 'gutenberg',
    'consent_text' => 'Custom message',
    'play_button_color' => '#abcdef',
];
$actual = $method->invoke(PLVE_Privacy_Lite_Video_Embeds::instance());

assert($actual === [
    'youtube_enabled' => true,
    'vimeo_enabled' => true,
    'scope' => 'gutenberg',
    'show_consent_text' => true,
    'consent_text' => 'Custom message',
    'autoplay' => true,
    'play_button_color' => '#abcdef',
]);
