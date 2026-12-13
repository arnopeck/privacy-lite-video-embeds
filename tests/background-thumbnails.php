<?php
require __DIR__ . '/bootstrap.php';
class WP_Post { public $post_content; }
function parse_blocks($html) { return [['blockName' => null, 'innerHTML' => $html]]; }
function wp_is_post_revision($id) { return false; }
function wp_is_post_autosave($id) { return false; }
$scheduled = [];
function wp_next_scheduled($hook, $args) { global $scheduled; return isset($scheduled[$args[0]]) ? 1 : false; }
function wp_schedule_single_event($time, $hook, $args) { global $scheduled; $scheduled[$args[0]] = ['hook'=>$hook,'args'=>$args]; }
$plugin = PLVE_Privacy_Lite_Video_Embeds::instance();
$post = new WP_Post();
$post->post_content = '<iframe src="https://www.youtube.com/embed/videoseries?list=PL123456"></iframe>';
$plugin->prime_post_thumbnails(1, $post, true);
assert($scheduled === [], 'Playlists without a video ID must not schedule a thumbnail download');
$post->post_content = implode("\n", array_map(function ($i) { return 'https://youtu.be/abcdefghij' . $i; }, range(0,9)));
$downloads = 0;
$plugin->prime_post_thumbnails(1, $post, true);
assert($downloads === 0, 'Saving must not make external requests');
assert(count($scheduled) === 10);
$plugin->prime_post_thumbnails(1, $post, true);
assert(count($scheduled) === 10, 'Repeated saves must not duplicate jobs');
$plugin->generate_thumbnail('abcdefghij0');
assert($downloads === 3, 'The background callback performs the downloads');
$scheduled = [];
$post->post_content = "https://youtu.be/12345678901\nhttps://vimeo.com/12345678901\n"
    . "https://vimeo.com/12345678901/a1b2\nhttps://player.vimeo.com/video/12345678901?h=a1b2";
$plugin->prime_post_thumbnails(1, $post, true);
assert(array_map('strval', array_keys($scheduled)) === ['12345678901', 'vimeo:12345678901', 'vimeo:12345678901:a1b2']);
$scheduled = [];
$test_options['plve_settings'] = ['vimeo_enabled' => false];
$plugin->prime_post_thumbnails(1, $post, true);
assert(count($scheduled) === 1 && isset($scheduled['12345678901']));
$before = $downloads;
$plugin->generate_thumbnail('vimeo:12345678901:a1b2');
assert($downloads === $before, 'A pending job must respect the current platform switch');
echo "PASS saving queues deduplicated background jobs\n";

$test_options = [];
$scheduled = [];
$post->post_content = '<p>See <a href="https://vimeo.com/1084537">our project</a> or https://youtu.be/dQw4w9WgXcQ</p>'
    . '<pre>https://vimeo.com/12345</pre><div data-url="https://youtu.be/abcdefghijk"></div>';
$plugin->prime_post_thumbnails(1, $post, true);
assert(!$scheduled, 'Plain links, inline URLs, code and metadata are not players');
$post->post_content = '<p>https://vimeo.com/76979871</p><iframe src="https://www.youtube.com/embed/M7lc1UVf-VE"></iframe>';
$plugin->prime_post_thumbnails(1, $post, true);
assert(array_keys($scheduled) === ['vimeo:76979871', 'M7lc1UVf-VE']);
echo "PASS thumbnail discovery only for embedded videos\n";
