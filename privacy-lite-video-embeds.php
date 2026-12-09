<?php
/**
 * Plugin Name: Privacy Lite Video Embeds for YouTube
 * Plugin URI: https://github.com/arnopeck/privacy-lite-video-embeds
 * Description: Replaces video embeds from YouTube with local thumbnails and loads the youtube-nocookie player only after user interaction.
 * Version: 1.0.6
 * Author: Arno Peck
 * Author URI: https://github.com/arnopeck
 * Text Domain: privacy-lite-video-embeds
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

final class PLVE_Privacy_Lite_Video_Embeds {
    private const VERSION = '1.0.6';
    private const OPTION_NAME = 'plve_settings';
    private const FAILED_KEYS_OPTION = 'plve_failed_thumbnail_keys';
    private const SCAN_OFFSET_OPTION = 'plve_scan_offset';
    private const THUMB_DIR = 'privacy-lite-video-embeds';
    private const FAILED_THUMB_TTL = 12 * HOUR_IN_SECONDS;
    private const MAX_SCAN_POSTS = 50;
    private const DEFAULT_SUPPORT_URL = 'https://ko-fi.com/luminescenza';
    private const DEFAULT_PLAY_BUTTON_COLOR = '#ff0033';
    private const ADMIN_NOTICE_NONCE_ACTION = 'plve_admin_notice';

    private static ?self $instance = null;

    public static function instance(): self {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_init', [$this, 'add_privacy_policy_suggestion']);
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('admin_post_plve_scan_thumbnails', [$this, 'handle_scan_thumbnails']);
        add_action('admin_post_plve_clear_thumbnails', [$this, 'handle_clear_thumbnails']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('save_post', [$this, 'prime_post_thumbnails'], 20, 3);
        add_action('plve_generate_thumbnail', [$this, 'generate_thumbnail']);
        add_action('wp_ajax_plve_thumbnail', [$this, 'handle_thumbnail_request']);
        add_action('wp_ajax_nopriv_plve_thumbnail', [$this, 'handle_thumbnail_request']);

        add_filter('plugin_action_links_' . plugin_basename(__FILE__), [$this, 'add_plugin_action_links']);
        add_filter('render_block', [$this, 'filter_render_block'], 20, 2);
        add_filter('embed_oembed_html', [$this, 'filter_oembed_html'], 20, 4);
        add_filter('wp_embed_handler_youtube', [$this, 'filter_youtube_handler_html'], 20, 3);
        add_filter('the_content', [$this, 'filter_content_iframes'], 20);
    }

    public static function activate(): void {
        $upload_dir = wp_upload_dir();
        if (empty($upload_dir['basedir'])) {
            return;
        }

        $target = trailingslashit($upload_dir['basedir']) . self::THUMB_DIR;
        if (!is_dir($target)) {
            wp_mkdir_p($target);
        }
    }

    public function enqueue_assets(): void {
        if (is_admin() || is_feed()) {
            return;
        }

        wp_enqueue_style('privacy-lite-video-embeds', plugins_url('assets/privacy-lite-video-embeds.css', __FILE__), [], self::VERSION);
        wp_add_inline_style(
            'privacy-lite-video-embeds',
            '.plve-video{--plve-play-color:' . esc_html($this->settings()['play_button_color']) . ';}'
        );
        wp_enqueue_script('privacy-lite-video-embeds', plugins_url('assets/privacy-lite-video-embeds.js', __FILE__), [], self::VERSION, true);
        wp_add_inline_script(
            'privacy-lite-video-embeds',
            'window.plveAjaxUrl = ' . wp_json_encode(admin_url('admin-ajax.php')) . ';',
            'before'
        );
    }

    public function enqueue_admin_assets(string $hook_suffix): void {
        if ('settings_page_privacy-lite-video-embeds' !== $hook_suffix) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        wp_add_inline_script(
            'wp-color-picker',
            'jQuery(function($){$(".plve-color-picker").wpColorPicker();});'
        );
    }

    public function add_plugin_action_links(array $links): array {
        array_unshift(
            $links,
            '<a href="' . esc_url(admin_url('options-general.php?page=privacy-lite-video-embeds')) . '">' . esc_html__('Settings', 'privacy-lite-video-embeds') . '</a>'
        );
        return $links;
    }

    public function register_settings(): void {
        register_setting(
            'plve_settings_group',
            self::OPTION_NAME,
            [
                'type' => 'array',
                'sanitize_callback' => [$this, 'sanitize_settings'],
                'default' => $this->default_settings(),
            ]
        );

        add_settings_section(
            'plve_main_section',
            __('Click-to-load video embeds', 'privacy-lite-video-embeds'),
            function (): void {
                echo '<p>' . esc_html__('Replace video embeds from YouTube with local thumbnails and load the video player only after click.', 'privacy-lite-video-embeds') . '</p>';
            },
            'plve_settings'
        );

        add_settings_field('scope', __('Replacement scope', 'privacy-lite-video-embeds'), [$this, 'render_scope_field'], 'plve_settings', 'plve_main_section');
        add_settings_field('show_consent_text', __('Consent text', 'privacy-lite-video-embeds'), [$this, 'render_consent_toggle_field'], 'plve_settings', 'plve_main_section');
        add_settings_field('consent_text', __('Consent message', 'privacy-lite-video-embeds'), [$this, 'render_consent_text_field'], 'plve_settings', 'plve_main_section');
        add_settings_field('autoplay', __('Autoplay after click', 'privacy-lite-video-embeds'), [$this, 'render_autoplay_field'], 'plve_settings', 'plve_main_section');
        add_settings_field('play_button_color', __('Play button color', 'privacy-lite-video-embeds'), [$this, 'render_play_button_color_field'], 'plve_settings', 'plve_main_section');
    }

    public function add_privacy_policy_suggestion(): void {
        if (!function_exists('wp_add_privacy_policy_content')) {
            return;
        }

        $content = wp_kses_post(
            __(
                'This site uses Privacy Lite Video Embeds for YouTube to display YouTube videos with a local placeholder. Before a visitor clicks a video placeholder, the visitor browser does not load the YouTube player or remote YouTube thumbnails. If the visitor chooses to play a video, the YouTube player is loaded from the privacy-enhanced youtube-nocookie.com domain and YouTube/Google may process data according to their own terms and privacy policy.',
                'privacy-lite-video-embeds'
            )
        );

        wp_add_privacy_policy_content('Privacy Lite Video Embeds for YouTube', wpautop($content));
    }

    public function add_settings_page(): void {
        add_options_page(
            __('Privacy Lite Video Embeds for YouTube', 'privacy-lite-video-embeds'),
            __('Privacy Lite Video', 'privacy-lite-video-embeds'),
            'manage_options',
            'privacy-lite-video-embeds',
            [$this, 'render_settings_page']
        );
    }

    public function render_settings_page(): void {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <div style="max-width:1120px; margin-bottom:16px;">
                <h1 style="margin:0 0 6px;"><?php echo esc_html__('Privacy Lite Video Embeds for YouTube', 'privacy-lite-video-embeds'); ?></h1>
                <p style="margin:0; color:#646970; font-size:14px;"><?php echo esc_html__('Fast video embeds for YouTube. Nothing loads until click.', 'privacy-lite-video-embeds'); ?></p>
            </div>

            <?php $this->render_admin_tool_notice(); ?>

            <div class="notice notice-info inline" style="max-width:1120px; margin-top:0;">
                <p><strong><?php echo esc_html__('Privacy behavior', 'privacy-lite-video-embeds'); ?></strong></p>
                <p><?php echo esc_html__('Before click, the frontend loads only local HTML, CSS, JavaScript and locally cached thumbnails. YouTube is loaded from youtube-nocookie.com only after the visitor clicks the placeholder.', 'privacy-lite-video-embeds'); ?></p>
                <p><?php echo esc_html__('To verify this, open your browser Network panel and reload a page with a YouTube embed: before the click there should be no third-party video player requests initiated by this plugin.', 'privacy-lite-video-embeds'); ?></p>
            </div>

            <div style="max-width:1120px; margin:12px 0 18px; display:flex; justify-content:flex-end;">
                <?php $this->render_support_badge(); ?>
            </div>

            <form method="post" action="options.php" style="max-width:1120px;">
                <?php
                settings_fields('plve_settings_group');
                do_settings_sections('plve_settings');
                submit_button();
                ?>
            </form>

            <hr style="max-width:1120px; margin:26px 0 16px;">
            <div style="max-width:1120px;">
                <h2><?php echo esc_html__('Thumbnail tools', 'privacy-lite-video-embeds'); ?></h2>
                <p><?php echo esc_html__('Use these tools for existing content, troubleshooting, or after changing many YouTube embeds.', 'privacy-lite-video-embeds'); ?></p>

                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-bottom:1em;">
                    <input type="hidden" name="action" value="plve_scan_thumbnails">
                    <?php wp_nonce_field('plve_scan_thumbnails'); ?>
                    <?php submit_button(__('Scan content and generate missing thumbnails', 'privacy-lite-video-embeds'), 'secondary', 'submit', false); ?>
                    <p class="description">
                        <?php
                        printf(
                            /* translators: %d: maximum number of published public posts/pages scanned per run. */
                            esc_html__('Scans up to %d published public posts/pages per run and downloads missing local thumbnails. Repeated runs continue from where the previous run stopped.', 'privacy-lite-video-embeds'),
                            esc_html((string) self::MAX_SCAN_POSTS)
                        );
                        ?>
                    </p>
                </form>

                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="plve_clear_thumbnails">
                    <?php wp_nonce_field('plve_clear_thumbnails'); ?>
                    <?php
                    submit_button(
                        __('Clear local thumbnail cache', 'privacy-lite-video-embeds'),
                        'delete',
                        'submit',
                        false,
                        [
                            'onclick' => "return confirm('" . esc_js(__('Delete all locally cached YouTube thumbnails?', 'privacy-lite-video-embeds')) . "');",
                        ]
                    );
                    ?>
                    <p class="description"><?php echo esc_html__('Deletes locally cached thumbnail files and clears failed-download retry markers. Thumbnails will be regenerated when content is scanned, saved, or viewed.', 'privacy-lite-video-embeds'); ?></p>
                </form>
            </div>
        </div>
        <?php
    }

    public function render_scope_field(): void {
        $settings = $this->settings();
        ?>
        <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[scope]">
            <option value="gutenberg" <?php selected($settings['scope'], 'gutenberg'); ?>><?php echo esc_html__('Only Gutenberg YouTube embed blocks', 'privacy-lite-video-embeds'); ?></option>
            <option value="all" <?php selected($settings['scope'], 'all'); ?>><?php echo esc_html__('All YouTube videos found in content', 'privacy-lite-video-embeds'); ?></option>
        </select>
        <p class="description"><?php echo esc_html__('Use “All” to also replace classic oEmbeds and manually pasted YouTube iframes.', 'privacy-lite-video-embeds'); ?></p>
        <?php
    }

    public function render_consent_toggle_field(): void {
        $settings = $this->settings();
        ?>
        <label>
            <input type="checkbox" name="<?php echo esc_attr(self::OPTION_NAME); ?>[show_consent_text]" value="1" <?php checked($settings['show_consent_text']); ?>>
            <?php echo esc_html__('Show a short privacy message inside the placeholder.', 'privacy-lite-video-embeds'); ?>
        </label>
        <?php
    }

    public function render_consent_text_field(): void {
        $settings = $this->settings();
        ?>
        <textarea class="large-text" rows="3" name="<?php echo esc_attr(self::OPTION_NAME); ?>[consent_text]"><?php echo esc_textarea($settings['consent_text']); ?></textarea>
        <p class="description"><?php echo esc_html__('Displayed only if the consent text option is enabled.', 'privacy-lite-video-embeds'); ?></p>
        <?php
    }

    public function render_autoplay_field(): void {
        $settings = $this->settings();
        ?>
        <label>
            <input type="checkbox" name="<?php echo esc_attr(self::OPTION_NAME); ?>[autoplay]" value="1" <?php checked($settings['autoplay']); ?>>
            <?php echo esc_html__('Start playback immediately after the user clicks the placeholder.', 'privacy-lite-video-embeds'); ?>
        </label>
        <?php
    }

    public function render_play_button_color_field(): void {
        $settings = $this->settings();
        ?>
        <input type="text" class="plve-color-picker" name="<?php echo esc_attr(self::OPTION_NAME); ?>[play_button_color]" value="<?php echo esc_attr($settings['play_button_color']); ?>" data-default-color="<?php echo esc_attr(self::DEFAULT_PLAY_BUTTON_COLOR); ?>">
        <p class="description"><?php echo esc_html__('Choose the overlay play button color shown before the video is loaded.', 'privacy-lite-video-embeds'); ?></p>
        <?php
    }

    public function sanitize_settings($input): array {
        $defaults = $this->default_settings();
        if (!is_array($input)) {
            return $defaults;
        }

        $scope = isset($input['scope']) && is_scalar($input['scope']) ? sanitize_key((string) $input['scope']) : $defaults['scope'];
        if (!in_array($scope, ['gutenberg', 'all'], true)) {
            $scope = $defaults['scope'];
        }

        $play_button_color = isset($input['play_button_color']) && is_scalar($input['play_button_color']) ? sanitize_hex_color((string) $input['play_button_color']) : '';

        return [
            'scope' => $scope,
            'show_consent_text' => !empty($input['show_consent_text']),
            'consent_text' => isset($input['consent_text']) && is_scalar($input['consent_text']) ? sanitize_textarea_field((string) $input['consent_text']) : $defaults['consent_text'],
            'autoplay' => !empty($input['autoplay']),
            'play_button_color' => $play_button_color ?: $defaults['play_button_color'],
        ];
    }

    public function handle_scan_thumbnails(): void {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to run this tool.', 'privacy-lite-video-embeds'));
        }

        check_admin_referer('plve_scan_thumbnails');
        $result = $this->scan_content_for_thumbnails(self::MAX_SCAN_POSTS);

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'privacy-lite-video-embeds',
                    'plve_notice' => 'scan',
                    'plve_posts' => absint($result['posts_scanned']),
                    'plve_videos' => absint($result['videos_found']),
                    'plve_existing' => absint($result['existing']),
                    'plve_generated' => absint($result['generated']),
                    'plve_failed' => absint($result['failed']),
                    '_wpnonce' => wp_create_nonce(self::ADMIN_NOTICE_NONCE_ACTION),
                ],
                admin_url('options-general.php')
            )
        );
        exit;
    }

    public function handle_clear_thumbnails(): void {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to run this tool.', 'privacy-lite-video-embeds'));
        }

        check_admin_referer('plve_clear_thumbnails');
        $deleted = $this->clear_thumbnail_cache();
        $this->clear_failed_thumbnail_transients();
        delete_option(self::SCAN_OFFSET_OPTION);

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'privacy-lite-video-embeds',
                    'plve_notice' => 'clear',
                    'plve_deleted' => absint($deleted),
                    '_wpnonce' => wp_create_nonce(self::ADMIN_NOTICE_NONCE_ACTION),
                ],
                admin_url('options-general.php')
            )
        );
        exit;
    }

    public function filter_render_block(string $block_content, array $block): string {
        if (is_admin() || is_feed() || empty($block_content) || empty($block['blockName']) || 'core/embed' !== $block['blockName']) {
            return $block_content;
        }

        $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];
        $provider = isset($attrs['providerNameSlug']) ? sanitize_key((string) $attrs['providerNameSlug']) : '';
        $url = isset($attrs['url']) ? (string) $attrs['url'] : '';

        if ('' === $url && 'youtube' === $provider) {
            $url = $this->extract_iframe_src($block_content);
        }
        $embed = $this->parse_youtube_url($url);
        if (!$embed) {
            return $block_content;
        }

        // The oEmbed filter may already have replaced the player inside this figure.
        if (preg_match('#<div\b[^>]*\bdata-plve-video-id="' . preg_quote($embed['video_id'], '#') . '"[^>]*>.*?</div>#s', $block_content, $existing)) {
            $placeholder = $existing[0];
        } else {
            $placeholder = $this->render_placeholder(
                $embed,
                $this->extract_title_from_html($block_content),
                $this->extract_start_time($url) ?: $this->extract_start_time($block_content)
            );
        }

        if (preg_match('#^\s*(<figure\b[^>]*>).*?(</figure>)\s*$#is', $block_content, $figure)) {
            preg_match('#<figcaption\b[^>]*>.*?</figcaption>#is', $block_content, $caption);
            return $figure[1] . $placeholder . ($caption[0] ?? '') . $figure[2];
        }

        return $placeholder;
    }

    public function filter_oembed_html(string $html, string $url, array $attr, ?int $post_id): string {
        unset($attr, $post_id);

        if (is_admin() || is_feed() || 'all' !== $this->settings()['scope']) {
            return $html;
        }

        $embed = $this->parse_youtube_url($url);
        if (!$embed) {
            return $html;
        }

        return $this->render_placeholder(
            $embed,
            $this->extract_title_from_html($html),
            $this->extract_start_time($url) ?: $this->extract_start_time($html)
        );
    }

    public function filter_youtube_handler_html(string $html, array $attr, string $url): string {
        // Core includes the query string in the video ID when rewriting a standalone player URL.
        if (false === strpbrk($url, '?#') || 0 === strpos(trim($html), '<div class="plve-video')) {
            return $html;
        }

        return $this->filter_oembed_html($html, $url, $attr, null);
    }

    public function filter_content_iframes(string $content): string {
        if (is_admin() || is_feed() || 'all' !== $this->settings()['scope'] || false === stripos($content, 'youtu')) {
            return $content;
        }

        return preg_replace_callback(
            '#<iframe\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>.*?</iframe\s*>#is',
            function (array $matches): string {
                $url = $this->extract_iframe_src($matches[0]);
                $embed = $this->parse_youtube_url($url);
                if (!$embed) {
                    return $matches[0];
                }

                return $this->render_placeholder($embed, $this->extract_title_from_html($matches[0]), $this->extract_start_time($url));
            },
            $content
        ) ?: $content;
    }

    public function prime_post_thumbnails(int $post_id, WP_Post $post, bool $update): void {
        unset($update);

        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) || empty($post->post_content)) {
            return;
        }

        foreach (array_slice($this->get_video_ids_for_post_content($post->post_content), 0, 10) as $video_id) {
            if (!$this->thumbnail_exists($video_id) && !wp_next_scheduled('plve_generate_thumbnail', [$video_id])) {
                wp_schedule_single_event(time() + 1, 'plve_generate_thumbnail', [$video_id]);
            }
        }
    }

    public function generate_thumbnail(string $video_id): void {
        $video_id = $this->sanitize_video_id($video_id);
        if ($video_id) {
            $this->get_local_thumbnail($video_id);
        }
    }

    private function render_admin_tool_notice(): void {
        if (empty($_GET['plve_notice']) || empty($_GET['_wpnonce'])) {
            return;
        }

        $nonce = sanitize_text_field(wp_unslash((string) $_GET['_wpnonce']));
        if (!wp_verify_nonce($nonce, self::ADMIN_NOTICE_NONCE_ACTION)) {
            return;
        }

        $notice = sanitize_key(wp_unslash((string) $_GET['plve_notice']));

        if ('scan' === $notice) {
            $posts = isset($_GET['plve_posts']) ? absint($_GET['plve_posts']) : 0;
            $videos = isset($_GET['plve_videos']) ? absint($_GET['plve_videos']) : 0;
            $existing = isset($_GET['plve_existing']) ? absint($_GET['plve_existing']) : 0;
            $generated = isset($_GET['plve_generated']) ? absint($_GET['plve_generated']) : 0;
            $failed = isset($_GET['plve_failed']) ? absint($_GET['plve_failed']) : 0;
            ?>
            <div class="notice notice-success is-dismissible">
                <p>
                    <?php
                    printf(
                        /* translators: 1: posts scanned, 2: videos found, 3: existing thumbnails, 4: generated thumbnails, 5: failed or unavailable thumbnails. */
                        esc_html__('Scan complete. Posts scanned: %1$d. Videos found: %2$d. Existing thumbnails: %3$d. Generated: %4$d. Failed or unavailable: %5$d.', 'privacy-lite-video-embeds'),
                        esc_html((string) $posts),
                        esc_html((string) $videos),
                        esc_html((string) $existing),
                        esc_html((string) $generated),
                        esc_html((string) $failed)
                    );
                    ?>
                </p>
            </div>
            <?php
            return;
        }

        if ('clear' === $notice) {
            $deleted = isset($_GET['plve_deleted']) ? absint($_GET['plve_deleted']) : 0;
            ?>
            <div class="notice notice-success is-dismissible">
                <p>
                    <?php
                    printf(
                        /* translators: %d: number of deleted local thumbnail files. */
                        esc_html__('Local thumbnail cache cleared. Deleted files: %d.', 'privacy-lite-video-embeds'),
                        esc_html((string) $deleted)
                    );
                    ?>
                </p>
            </div>
            <?php
        }
    }

    private function render_support_badge(): void {
        $support_url = $this->support_url();
        if (!$support_url) {
            return;
        }

        $logo_url = $this->support_logo_url();
        ?>
        <a href="<?php echo esc_url($support_url); ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex; align-items:center; gap:2px; padding:5px 15px 5px 0; border:1px solid #dcdcde; border-radius:12px; background:#fff; color:#1d2327; text-decoration:none; box-shadow:0 1px 2px rgba(0,0,0,.04); white-space:nowrap;">
            <?php if ($logo_url) : ?>
                <img src="<?php echo esc_url($logo_url); ?>" alt="" style="display:block; width:60px; height:60px; object-fit:contain; flex:0 0 auto;">
            <?php else : ?>
                <span aria-hidden="true" style="display:inline-flex; align-items:center; justify-content:center; width:45px; height:45px; border-radius:999px; background:#fff7ed; font-size:21px; line-height:1; flex:0 0 auto;">☕</span>
            <?php endif; ?>
            <span style="display:flex; flex-direction:column; line-height:1.2;">
                <span style="font-weight:600; color:#1d2327;"><?php echo esc_html__('Support development', 'privacy-lite-video-embeds'); ?></span>
                <span style="font-size:12px; color:#646970;"><?php echo esc_html__('Buy me a coffee on Ko-fi', 'privacy-lite-video-embeds'); ?></span>
            </span>
        </a>
        <?php
    }

    private function support_logo_url(): string {
        $filename = 'coffee-love-icon.svg';
        $path = plugin_dir_path(__FILE__) . 'assets/' . $filename;
        return is_readable($path) ? plugins_url('assets/' . $filename, __FILE__) : '';
    }

    private function support_url(): string {
        $url = defined('PLVE_SUPPORT_URL') ? (string) PLVE_SUPPORT_URL : self::DEFAULT_SUPPORT_URL;
        $url = (string) apply_filters('plve_support_url', $url);
        return esc_url_raw($url, ['https']) ?: '';
    }

    private function scan_content_for_thumbnails(int $limit): array {
        $result = [
            'posts_scanned' => 0,
            'videos_found' => 0,
            'existing' => 0,
            'generated' => 0,
            'failed' => 0,
        ];

        // Stable ID order + stored offset so repeated runs walk past the first batch.
        $offset = absint(get_option(self::SCAN_OFFSET_OPTION, 0));

        $query = new WP_Query([
            'post_type' => $this->public_post_types(),
            'post_status' => 'publish',
            'posts_per_page' => $limit,
            'offset' => $offset,
            'fields' => 'ids',
            'no_found_rows' => true,
            'orderby' => 'ID',
            'order' => 'ASC',
            's' => 'youtu',
        ]);

        foreach ($query->posts as $post_id) {
            $post = get_post($post_id);
            if (!$post instanceof WP_Post || empty($post->post_content)) {
                continue;
            }

            $result['posts_scanned']++;
            $video_ids = $this->get_video_ids_for_post_content($post->post_content);
            $result['videos_found'] += count($video_ids);

            foreach ($video_ids as $video_id) {
                if ($this->thumbnail_exists($video_id)) {
                    $result['existing']++;
                    continue;
                }

                if ($this->get_local_thumbnail($video_id)) {
                    $result['generated']++;
                } else {
                    $result['failed']++;
                }
            }
        }

        if (count($query->posts) < $limit) {
            delete_option(self::SCAN_OFFSET_OPTION);
        } else {
            update_option(self::SCAN_OFFSET_OPTION, $offset + count($query->posts), false);
        }

        wp_reset_postdata();
        return $result;
    }

    private function render_placeholder(array $embed, string $title = '', int $start = 0): string {
        $settings = $this->settings();
        $video_id = $embed['video_id'];
        $thumb = $this->thumbnail_exists($video_id) ? $this->thumbnail_file($video_id) : null;

        if ($title) {
            /* translators: %s: video title. */
            $label = sprintf(__('Play video: %s', 'privacy-lite-video-embeds'), $title);
        } else {
            $label = __('Play YouTube video', 'privacy-lite-video-embeds');
        }

        ob_start();
        ?>
        <div class="<?php echo esc_attr($thumb ? 'plve-video' : 'plve-video plve-video--no-thumb'); ?>" data-plve-video-id="<?php echo esc_attr($video_id); ?>" data-plve-autoplay="<?php echo $settings['autoplay'] ? '1' : '0'; ?>" data-plve-start="<?php echo esc_attr((string) $start); ?>"
            <?php if ($embed['list']) : ?>data-plve-list="<?php echo esc_attr($embed['list']); ?>" data-plve-index="<?php echo esc_attr($embed['index']); ?>"<?php endif; ?>
            <?php if ($video_id) : ?>data-plve-thumbnail-token="<?php echo esc_attr(wp_hash('plve_thumbnail|' . $video_id)); ?>"<?php endif; ?>>
            <button class="plve-video__button" type="button" aria-label="<?php echo esc_attr($label); ?>">
                <?php if ($thumb) : ?>
                    <img class="plve-video__thumb" src="<?php echo esc_url($thumb['url']); ?>" alt="" loading="lazy" decoding="async">
                <?php else : ?>
                    <span class="plve-video__fallback" aria-hidden="true"></span>
                <?php endif; ?>
                <span class="plve-video__overlay" aria-hidden="true"></span>
                <span class="plve-video__play" aria-hidden="true"></span>
                <?php if (!empty($settings['show_consent_text']) && '' !== trim($settings['consent_text'])) : ?>
                    <span class="plve-video__consent"><?php echo esc_html($settings['consent_text']); ?></span>
                <?php endif; ?>
            </button>
        </div>
        <?php
        return trim((string) ob_get_clean());
    }

    public function handle_thumbnail_request(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public endpoint authorized by an ID-specific signature that remains valid on cached pages.
        $video_id = isset($_GET['video_id']) ? $this->sanitize_video_id(sanitize_text_field((string) wp_unslash($_GET['video_id']))) : '';
        if (!$video_id) {
            wp_send_json_error(null, 400);
        }

        // Keep accepting pending markers for pages rendered before signed tokens.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The ID-specific signature is verified below instead of an expiring nonce on cached pages.
        $token = isset($_GET['token']) && is_string($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';
        $authorized = hash_equals(wp_hash('plve_thumbnail|' . $video_id), $token);
        if (!$this->thumbnail_exists($video_id) && !$authorized && !get_transient($this->pending_thumbnail_transient_key($video_id))) {
            wp_send_json_error(null, 403);
        }

        $thumb = $this->get_local_thumbnail($video_id);
        if (!$thumb) {
            wp_send_json_error(null, 404);
        }

        wp_send_json_success(['url' => $thumb['url']]);
    }

    private function pending_thumbnail_transient_key(string $video_id): string {
        return 'plve_thumb_pending_' . md5($video_id);
    }

    private function get_local_thumbnail(string $video_id): ?array {
        $file = $this->thumbnail_file($video_id);
        if (!$file) {
            return null;
        }

        if (is_readable($file['path'])) {
            return $file;
        }

        $video_id = $this->sanitize_video_id($video_id);
        if (get_transient($this->failed_thumbnail_transient_key($video_id))) {
            return null;
        }

        $dir = dirname($file['path']);
        if (!is_dir($dir) && !wp_mkdir_p($dir)) {
            return null;
        }

        if (!$this->download_thumbnail($video_id, $file['path']) || !is_readable($file['path'])) {
            $this->set_failed_thumbnail_marker($video_id);
            return null;
        }

        delete_transient($this->failed_thumbnail_transient_key($video_id));
        return $file;
    }

    private function download_thumbnail(string $video_id, string $destination): bool {
        foreach (['maxresdefault.jpg', 'sddefault.jpg', 'hqdefault.jpg'] as $candidate) {
            $response = wp_safe_remote_get(
                sprintf('https://img.youtube.com/vi/%s/%s', rawurlencode($video_id), $candidate),
                [
                    'timeout' => 8,
                    'redirection' => 3,
                    'user-agent' => 'Privacy Lite Video Embeds for YouTube/' . self::VERSION . '; ' . home_url('/'),
                ]
            );

            if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) {
                continue;
            }

            $content_type = (string) wp_remote_retrieve_header($response, 'content-type');
            $body = wp_remote_retrieve_body($response);
            if (false === stripos($content_type, 'image/') || strlen($body) < 1000) {
                continue;
            }

            $size = function_exists('getimagesizefromstring') ? @getimagesizefromstring($body) : false;
            if (!$size || empty($size[0]) || (int) $size[0] < 320) {
                continue;
            }

            if (false !== file_put_contents($destination, $body, LOCK_EX)) {
                return true;
            }
        }

        return false;
    }

    private function set_failed_thumbnail_marker(string $video_id): void {
        $key = $this->failed_thumbnail_transient_key($video_id);
        set_transient($key, 1, self::FAILED_THUMB_TTL);

        $keys = get_option(self::FAILED_KEYS_OPTION, []);
        $keys = is_array($keys) ? array_map('sanitize_key', $keys) : [];
        $keys[] = $key;
        update_option(self::FAILED_KEYS_OPTION, array_values(array_unique($keys)), false);
    }

    private function clear_failed_thumbnail_transients(): void {
        $keys = get_option(self::FAILED_KEYS_OPTION, []);
        if (is_array($keys)) {
            foreach ($keys as $key) {
                delete_transient(sanitize_key((string) $key));
            }
        }
        delete_option(self::FAILED_KEYS_OPTION);
    }

    private function get_video_ids_for_post_content(string $content): array {
        if ('gutenberg' === $this->settings()['scope'] && function_exists('parse_blocks')) {
            return $this->get_video_ids_from_blocks(parse_blocks($content));
        }
        return $this->extract_video_ids($content);
    }

    private function get_video_ids_from_blocks(array $blocks): array {
        $video_ids = [];

        foreach ($blocks as $block) {
            if (!empty($block['blockName']) && 'core/embed' === $block['blockName']) {
                $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];
                $url = isset($attrs['url']) ? (string) $attrs['url'] : '';
                $video_id = $this->parse_youtube_url($url)['video_id'] ?? '';

                if ($video_id) {
                    $video_ids[] = $video_id;
                }
            }

            if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                $video_ids = array_merge($video_ids, $this->get_video_ids_from_blocks($block['innerBlocks']));
            }
        }

        return array_values(array_unique(array_filter($video_ids)));
    }

    private function extract_video_ids(string $value): array {
        if ('' === $value || false === stripos($value, 'youtu')) {
            return [];
        }

        $value = html_entity_decode($value, ENT_QUOTES, get_bloginfo('charset') ?: 'UTF-8');
        $video_ids = [];
        // Match complete URLs so a YouTube-looking path on another host is ignored.
        preg_match_all('#(?:https?:)?//[^\s<>"\']+|(?<![\w./@-])(?:(?:www|m|music)\.)?(?:youtube(?:-nocookie)?\.com|youtu\.be)/[^\s<>"\']+#i', $value, $urls);
        foreach ($urls[0] as $url) {
            $video_id = $this->parse_youtube_url(rtrim($url, '.,;!)]}'))['video_id'] ?? '';
            if ($video_id) {
                $video_ids[] = $video_id;
            }
        }

        return array_values(array_unique($video_ids));
    }

    /** Parse one source URL. Only the thumbnail scanner searches through arbitrary content. */
    private function parse_youtube_url(string $url): ?array {
        $url = html_entity_decode(trim($url), ENT_QUOTES, get_bloginfo('charset') ?: 'UTF-8');
        if (0 === strpos($url, '//')) {
            $url = 'https:' . $url;
        } elseif (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }
        $parts = wp_parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $path = trim($parts['path'] ?? '', '/');
        parse_str($parts['query'] ?? '', $query);
        $video_id = '';
        $playlist_only = false;
        if ('youtu.be' === $host || 'www.youtu.be' === $host) {
            $video_id = $path;
        } elseif (preg_match('/(^|\.)youtube(?:-nocookie)?\.com$/', $host)) {
            if ('watch' === $path) {
                $video_id = $query['v'] ?? '';
            } elseif (in_array($path, ['playlist', 'embed/videoseries', 'embed'], true)) {
                $playlist_only = true;
            } elseif (preg_match('#^(?:embed|shorts|live|v)/([^/]+)$#', $path, $match)) {
                $video_id = $match[1];
            }
        }
        $video_id = is_string($video_id) ? $this->sanitize_video_id($video_id) : '';
        $list = $query['list'] ?? '';
        if (!is_string($list) || !preg_match('/^[a-zA-Z0-9_-]+$/D', $list) || 'playlist' !== ($query['listType'] ?? 'playlist')) {
            $list = '';
        }
        if ('' === $video_id && !($playlist_only && '' !== $list)) {
            return null;
        }
        $index = $query['index'] ?? '';
        return [
            'video_id' => $video_id,
            'list' => $list,
            'index' => $list && is_string($index) && ctype_digit($index) ? $index : '',
        ];
    }

    private function extract_start_time(string $value): int {
        $src = $this->extract_iframe_src($value);
        if ($src) {
            $value = $src;
        }

        $value = html_entity_decode($value, ENT_QUOTES, get_bloginfo('charset') ?: 'UTF-8');
        parse_str((string) wp_parse_url($value, PHP_URL_QUERY), $query);
        parse_str((string) wp_parse_url($value, PHP_URL_FRAGMENT), $fragment);
        $time = $query['start'] ?? $query['t'] ?? $fragment['t'] ?? '';
        if (!is_string($time)) {
            return 0;
        }
        if (ctype_digit($time)) {
            return (int) $time;
        }
        if (preg_match('/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/', $time, $parts)) {
            return (int) min(PHP_INT_MAX, (int) ($parts[1] ?? 0) * 3600 + (int) ($parts[2] ?? 0) * 60 + (int) ($parts[3] ?? 0));
        }

        return 0;
    }

    private function extract_iframe_src(string $html): string {
        if (!preg_match('#<iframe\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>#i', $html, $iframe)) {
            return '';
        }
        $attributes = wp_kses_hair($iframe[1], wp_allowed_protocols());
        return $attributes['src']['value'] ?? '';
    }

    private function sanitize_video_id(string $video_id): string {
        $video_id = trim($video_id);
        return 'videoseries' !== $video_id && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $video_id) ? $video_id : '';
    }

    private function thumbnail_exists(string $video_id): bool {
        $file = $this->thumbnail_file($video_id);
        return null !== $file && is_readable($file['path']);
    }

    private function thumbnail_file(string $video_id): ?array {
        $video_id = $this->sanitize_video_id($video_id);
        if (!$video_id) {
            return null;
        }

        $upload_dir = wp_upload_dir();
        if (empty($upload_dir['basedir']) || empty($upload_dir['baseurl'])) {
            return null;
        }

        return [
            'path' => trailingslashit($upload_dir['basedir']) . self::THUMB_DIR . '/' . $video_id . '.jpg',
            'url' => trailingslashit($upload_dir['baseurl']) . self::THUMB_DIR . '/' . $video_id . '.jpg',
        ];
    }

    private function clear_thumbnail_cache(): int {
        $upload_dir = wp_upload_dir();
        if (empty($upload_dir['basedir'])) {
            return 0;
        }

        $dir = trailingslashit($upload_dir['basedir']) . self::THUMB_DIR;
        $files = is_dir($dir) && is_readable($dir) ? glob(trailingslashit($dir) . '*.jpg') : [];
        $deleted = 0;

        foreach (is_array($files) ? $files : [] as $file) {
            if (is_file($file) && wp_delete_file($file)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    private function public_post_types(): array {
        $post_types = get_post_types(['public' => true], 'names');
        unset($post_types['attachment']);
        return array_values($post_types);
    }

    private function failed_thumbnail_transient_key(string $video_id): string {
        return 'plve_thumb_fail_' . md5($video_id);
    }

    private function extract_title_from_html(string $html): string {
        if (preg_match('#\btitle=["\']([^"\']+)["\']#i', $html, $matches)) {
            return sanitize_text_field(wp_strip_all_tags(html_entity_decode($matches[1], ENT_QUOTES, get_bloginfo('charset') ?: 'UTF-8')));
        }

        if (preg_match('#<figcaption[^>]*>(.*?)</figcaption>#is', $html, $matches)) {
            return sanitize_text_field(wp_strip_all_tags($matches[1]));
        }

        return '';
    }

    private function settings(): array {
        $settings = get_option(self::OPTION_NAME, []);
        if (!is_array($settings)) {
            return $this->default_settings();
        }

        return $this->sanitize_settings(wp_parse_args($settings, $this->default_settings()));
    }

    private function default_settings(): array {
        return [
            'scope' => 'all',
            'show_consent_text' => true,
            'consent_text' => __('The video is loaded from YouTube only after your click.', 'privacy-lite-video-embeds'),
            'autoplay' => true,
            'play_button_color' => self::DEFAULT_PLAY_BUTTON_COLOR,
        ];
    }
}

register_activation_hook(__FILE__, ['PLVE_Privacy_Lite_Video_Embeds', 'activate']);
PLVE_Privacy_Lite_Video_Embeds::instance();
