<?php
define('ABSPATH', __DIR__);
define('HOUR_IN_SECONDS', 3600);
define('MB_IN_BYTES', 1048576);
$feed = false;
$transients = [];
function add_action(...$args) {}
function add_filter($hook, $callback, ...$args) { global $registered_filters; $registered_filters[$hook] = $callback; }
function plugin_basename($file) { return $file; }
function register_activation_hook(...$args) {}
function is_admin() { return false; }
function is_feed() { global $feed; return $feed; }
function get_option($key, $default = false) { global $test_options; return $test_options[$key] ?? $default; }
function wp_parse_args($args, $defaults) { return array_merge($defaults, $args); }
function __($text, ...$args) { return $text; }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_-]/', '', strtolower($value)); }
function sanitize_hex_color($value) { return preg_match('/^#[0-9a-f]{6}$/i', $value) ? $value : null; }
function sanitize_textarea_field($value) { return $value; }
function sanitize_text_field($value) { return strip_tags($value); }
function wp_strip_all_tags($value) { return strip_tags($value); }
function get_bloginfo($key) { return 'UTF-8'; }
function wp_upload_dir() { return ['basedir' => sys_get_temp_dir() . '/plve-regression-no-thumbnails', 'baseurl' => 'https://example.com/uploads']; }
function trailingslashit($value) { return rtrim($value, '/') . '/'; }
function set_transient($key, $value, $ttl) { global $transients; $transients[$key] = $value; }
function get_transient($key) { global $transients; return $transients[$key] ?? false; }
function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES); }
function esc_html($value) { return htmlspecialchars($value, ENT_QUOTES); }
function esc_url($value) { return $value; }
function wp_unslash($value) { return $value; }
function wp_send_json_error($data, $status) { throw new RuntimeException('HTTP ' . $status); }
function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }
function wp_hash($data) { return hash_hmac('md5', $data, 'test-site-secret'); }
function wp_mkdir_p($path) { return true; }
function wp_safe_remote_get(...$args) { global $downloads; $downloads++; return false; }
function is_wp_error($response) { return true; }
function update_option(...$args) {}
function home_url($path = '') { return 'https://example.com' . $path; }
function wp_allowed_protocols() { return ['http', 'https']; }
function wp_kses_hair($attributes, $protocols) {
    preg_match_all('/\\s+([^\\s=\/>]+)(?:\\s*=\\s*(?:"([^"]*)"|\'([^\']*)\'|([^\\s>]+)))?/', $attributes, $matches, PREG_SET_ORDER);
    $result = [];
    foreach ($matches as $match) {
        $value = '';
        foreach (array_slice($match, 2) as $candidate) {
            if ($candidate !== '') {
                $value = $candidate;
                break;
            }
        }
        $result[strtolower($match[1])] = ['value' => $value];
    }
    return $result;
}
require dirname(__DIR__) . '/privacy-lite-video-embeds.php';
