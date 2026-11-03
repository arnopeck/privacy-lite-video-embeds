<?php
define('WP_UNINSTALL_PLUGIN', true);
$visited = [];
$cleared_jobs = 0;
function is_multisite() { return true; }
function get_sites($args) { return array_slice(range(1,251), $args['offset'] ?? 0, $args['number'] ?? 100); }
function switch_to_blog($id) { global $visited; $visited[] = $id; }
function restore_current_blog() {}
function delete_option($key) {}
function get_option($key,$default=false) { return $default; }
function wp_upload_dir() { return []; }
function wp_unschedule_hook($hook) { global $cleared_jobs; assert($hook==='plve_generate_thumbnail'); $cleared_jobs++; }
require dirname(__DIR__) . '/uninstall.php';
assert($visited === range(1,251), 'Every site must be cleaned exactly once');
assert($cleared_jobs === 251, 'Background jobs must be removed on every site');
echo "PASS uninstall cleans all 251 sites and their background jobs\n";
