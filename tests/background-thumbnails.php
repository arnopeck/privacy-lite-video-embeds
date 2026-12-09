<?php
require __DIR__ . '/bootstrap.php';
class WP_Post { public $post_content; }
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
$post->post_content = implode(' ', array_map(function ($i) { return 'https://youtu.be/abcdefghij' . $i; }, range(0,9)));
$downloads = 0;
$plugin->prime_post_thumbnails(1, $post, true);
assert($downloads === 0, 'Saving must not make external requests');
assert(count($scheduled) === 10);
$plugin->prime_post_thumbnails(1, $post, true);
assert(count($scheduled) === 10, 'Repeated saves must not duplicate jobs');
$plugin->generate_thumbnail('abcdefghij0');
assert($downloads === 3, 'The background callback performs the downloads');
echo "PASS saving queues deduplicated background jobs\n";
