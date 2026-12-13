<?php
/**
 * Plugin Name: Privacy Lite Video Embeds
 * Plugin URI: https://github.com/arnopeck/privacy-lite-video-embeds
 * Description: Lightweight, privacy-friendly video embeds for YouTube and Vimeo with local thumbnails and click-to-load players.
 * Version: 1.1.0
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

require_once __DIR__ . '/includes/class-plve-vimeo.php';

final class PLVE_Privacy_Lite_Video_Embeds {
    private const VERSION = '1.1.0';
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
        add_filter('wp_video_shortcode_override', [$this, 'filter_video_shortcode'], 20, 2);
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

        $settings = $this->settings();
        if (!$settings['youtube_enabled'] && !$settings['vimeo_enabled']) {
            return;
        }

        wp_enqueue_style('privacy-lite-video-embeds', plugins_url('assets/privacy-lite-video-embeds.css', __FILE__), [], self::VERSION);
        wp_add_inline_style(
            'privacy-lite-video-embeds',
            '.plve-video{--plve-play-color:' . esc_html($settings['play_button_color']) . ';}'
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
                echo '<p>' . esc_html__('Choose which video platforms use local thumbnails and click-to-load players.', 'privacy-lite-video-embeds') . '</p>';
            },
            'plve_settings'
        );

        add_settings_field('providers', __('Video platforms', 'privacy-lite-video-embeds'), [$this, 'render_providers_field'], 'plve_settings', 'plve_main_section');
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
                'This site uses local placeholders for enabled YouTube or Vimeo embeds. Thumbnails can be requested by our server and cached locally. After you click, your browser connects to the selected provider. YouTube uses its privacy-enhanced player. Vimeo uses Do Not Track but may still use essential cookies and receive existing cookies.',
                'privacy-lite-video-embeds'
            )
        );

        wp_add_privacy_policy_content('Privacy Lite Video Embeds', wpautop($content));
    }

    public function add_settings_page(): void {
        add_options_page(
            __('Privacy Lite Video Embeds', 'privacy-lite-video-embeds'),
            __('Privacy Lite Video Embeds', 'privacy-lite-video-embeds'),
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
                <h1 style="margin:0 0 6px;"><?php echo esc_html__('Privacy Lite Video Embeds', 'privacy-lite-video-embeds'); ?></h1>
                <p style="margin:0; color:#646970; font-size:14px;"><?php echo esc_html__('Click-to-load players for YouTube and Vimeo.', 'privacy-lite-video-embeds'); ?></p>
            </div>

            <?php $this->render_admin_tool_notice(); ?>

            <div class="notice notice-info inline" style="max-width:1120px; margin-top:0;">
                <p><strong><?php echo esc_html__('Privacy behavior', 'privacy-lite-video-embeds'); ?></strong></p>
                <p><?php echo esc_html__('Enabled players load after a click. YouTube uses youtube-nocookie.com. Vimeo uses Do Not Track (DNT) and may still use essential cookies.', 'privacy-lite-video-embeds'); ?></p>
                <p><?php echo esc_html__('To verify this, open your browser Network panel and reload a page with an enabled video embed: before the click there should be no third-party video player requests initiated by this plugin.', 'privacy-lite-video-embeds'); ?></p>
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
                <p><?php echo esc_html__('Use these tools for existing content, troubleshooting, or after changing video embeds.', 'privacy-lite-video-embeds'); ?></p>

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
                            'onclick' => "return confirm('" . esc_js(__('Delete all locally cached video thumbnails?', 'privacy-lite-video-embeds')) . "');",
                        ]
                    );
                    ?>
                    <p class="description"><?php echo esc_html__('Deletes locally cached thumbnail files and clears failed-download retry markers. Thumbnails will be regenerated when content is scanned, saved, or viewed.', 'privacy-lite-video-embeds'); ?></p>
                </form>
            </div>
        </div>
        <?php
    }

    public function render_providers_field(): void {
        $settings = $this->settings();
        foreach (['youtube' => 'YouTube', 'vimeo' => 'Vimeo'] as $provider => $label) {
            $key = $provider . '_enabled';
            ?>
            <label>
                <input type="checkbox" role="switch" name="<?php echo esc_attr(self::OPTION_NAME . '[' . $key . ']'); ?>" value="1" <?php checked($settings[$key]); ?>>
                <?php echo esc_html($label); ?>
            </label><br>
            <?php
        }
        echo '<p class="description">' . esc_html__('Enable click-to-load for each platform. Disabled platforms use their original embeds.', 'privacy-lite-video-embeds') . '</p>';
    }

    public function render_scope_field(): void {
        $settings = $this->settings();
        ?>
        <select name="<?php echo esc_attr(self::OPTION_NAME); ?>[scope]">
            <option value="gutenberg" <?php selected($settings['scope'], 'gutenberg'); ?>><?php echo esc_html__('Only Gutenberg video embed blocks', 'privacy-lite-video-embeds'); ?></option>
            <option value="all" <?php selected($settings['scope'], 'all'); ?>><?php echo esc_html__('All supported videos in content', 'privacy-lite-video-embeds'); ?></option>
        </select>
        <p class="description"><?php echo esc_html__('Choose “All” to include classic oEmbeds, pasted iframes, [video] shortcodes and Cover video backgrounds.', 'privacy-lite-video-embeds'); ?></p>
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
            'youtube_enabled' => !empty($input['youtube_enabled']),
            'vimeo_enabled' => !empty($input['vimeo_enabled']),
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
        $name = $block['blockName'] ?? '';
        if (!in_array($name, ['core/embed', 'core/cover'], true) || is_admin() || is_feed() || empty($block_content)) {
            return $block_content;
        }

        $attrs = isset($block['attrs']) && is_array($block['attrs']) ? $block['attrs'] : [];
        if ('core/cover' === $name) {
            return $this->filter_cover_background($block_content, $attrs);
        }
        $provider = isset($attrs['providerNameSlug']) ? sanitize_key((string) $attrs['providerNameSlug']) : '';
        $url = isset($attrs['url']) ? (string) $attrs['url'] : '';

        if ('' === $url && in_array($provider, ['youtube', 'vimeo'], true)) {
            $url = $this->extract_iframe_src($block_content);
        }
        $embed = $this->parse_enabled_embed($url);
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

    private function filter_cover_background(string $content, array $attrs): string {
        if ('embed-video' !== ($attrs['backgroundType'] ?? '') || 'all' !== $this->settings()['scope']) {
            return $content;
        }
        $url = $attrs['url'] ?? '';
        $embed = is_string($url) ? $this->parse_enabled_embed($url) : null;
        if (!$embed) {
            return $content;
        }

        // Replace the entire interactive background. Core can populate an empty iframe from its context.
        $pattern = '~<(div|figure)\b[^>]*\bwp-block-cover__embed-background\b[^>]*>.*?</\1\s*>~is';
        return preg_replace_callback($pattern, function () use ($embed, $url): string {
            return $this->render_placeholder($embed, '', $this->extract_start_time($url), 'cover');
        }, $content, 1) ?? $content;
    }

    public function filter_video_shortcode($override, $attrs) {
        if ('' !== $override || !is_array($attrs) || !is_string($attrs['src'] ?? null)) {
            return $override;
        }
        // Intercept before MediaElement creates a remote iframe in the browser.
        return $this->filter_oembed_html('', $attrs['src'], [], null);
    }

    public function filter_oembed_html(string $html, string $url, array $attr, ?int $post_id): string {
        unset($attr, $post_id);

        if (is_admin() || is_feed() || 'all' !== $this->settings()['scope']) {
            return $html;
        }

        $embed = $this->parse_enabled_embed($url);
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
        if (is_admin() || is_feed() || 'all' !== $this->settings()['scope'] || (false === stripos($content, 'youtu') && false === stripos($content, 'vimeo'))) {
            return $content;
        }

        // A pasted Vimeo embed may wrap the iframe in a padded div.
        $pattern = '~(?<parent><div\b[^>]*>\s*)?(?<iframe><iframe\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>.*?</iframe\s*>)'
            . '(?<closing>\s*</div\s*>)?~is';
        $result = preg_replace_callback(
            $pattern,
            function (array $matches): string {
                $url = $this->extract_iframe_src($matches['iframe']);
                $embed = $this->parse_enabled_embed($url);
                if (!$embed) {
                    return $matches[0];
                }

                $parent = $matches['parent'];
                $closing = $matches['closing'] ?? '';
                $vimeo = 'vimeo' === $embed['provider'];
                $fill = $vimeo && $closing && preg_match('~\bstyle\s*=\s*(["\'])(.*?)\1~is', $parent, $style)
                    && preg_match('~(?:^|;)\s*position\s*:\s*relative\b~i', $style[2])
                    && preg_match('~(?:^|;)\s*padding(?:-top|-bottom)?\s*:\s*[\d.]+%~i', $style[2]);
                $placeholder = $this->render_placeholder($embed, $this->extract_title_from_html($matches['iframe']), $this->extract_start_time($url), $fill ? 'fill' : '');
                return $parent . $placeholder . $closing;
            },
            $content
        ) ?? $content;

        return PLVE_Vimeo::remove_unused_sdk($result);
    }

    public function prime_post_thumbnails(int $post_id, WP_Post $post, bool $update): void {
        unset($update);

        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) || empty($post->post_content)) {
            return;
        }

        foreach (array_slice($this->thumbnail_keys_for_content($post->post_content), 0, 10) as $key) {
            if (!$this->thumbnail_exists($key) && !wp_next_scheduled('plve_generate_thumbnail', [$key])) {
                wp_schedule_single_event(time() + 1, 'plve_generate_thumbnail', [$key]);
            }
        }
    }

    public function generate_thumbnail(string $key): void {
        if ($this->valid_thumbnail_key($key) && $this->thumbnail_enabled($key)) {
            $this->get_local_thumbnail($key);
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
        ]);

        foreach ($query->posts as $post_id) {
            $post = get_post($post_id);
            if (!$post instanceof WP_Post || empty($post->post_content)) {
                continue;
            }

            $result['posts_scanned']++;
            $keys = $this->thumbnail_keys_for_content($post->post_content);
            $result['videos_found'] += count($keys);

            foreach ($keys as $key) {
                if ($this->thumbnail_exists($key)) {
                    $result['existing']++;
                    continue;
                }

                if ($this->get_local_thumbnail($key)) {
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

    private function render_placeholder(array $embed, string $title = '', int $start = 0, string $layout = ''): string {
        $settings = $this->settings();
        $video_id = $embed['video_id'];
        $key = $this->thumbnail_key($embed);
        $thumb = $this->thumbnail_exists($key) ? $this->thumbnail_file($key) : null;

        if ($title) {
            /* translators: %s: video title. */
            $label = sprintf(__('Play video: %s', 'privacy-lite-video-embeds'), $title);
        } else {
            $label = 'vimeo' === $embed['provider'] ? __('Play Vimeo video', 'privacy-lite-video-embeds') : __('Play YouTube video', 'privacy-lite-video-embeds');
        }

        $consent = $settings['consent_text'];
        if ('vimeo' === $embed['provider'] && in_array($consent, [
            'The video is loaded from YouTube only after your click.',
            __('The video is loaded from YouTube only after your click.', 'privacy-lite-video-embeds'),
        ], true)) {
            $consent = __('The video player loads only after your click.', 'privacy-lite-video-embeds');
        }

        $classes = 'plve-video' . ($thumb ? '' : ' plve-video--no-thumb');
        if ($layout) {
            $classes .= ' plve-video--fill' . ('cover' === $layout ? ' plve-video--cover' : '');
        }
        ob_start();
        ?>
        <div class="<?php echo esc_attr($classes); ?>" data-plve-provider="<?php echo esc_attr($embed['provider']); ?>" data-plve-video-id="<?php echo esc_attr($video_id); ?>" data-plve-autoplay="<?php echo $settings['autoplay'] ? '1' : '0'; ?>" data-plve-start="<?php echo esc_attr((string) $start); ?>"
            <?php if (!empty($embed['list'])) : ?>data-plve-list="<?php echo esc_attr($embed['list']); ?>" data-plve-index="<?php echo esc_attr($embed['index']); ?>"<?php endif; ?>
            <?php if ('vimeo' === $embed['provider']) : ?>data-plve-thumbnail-key="<?php echo esc_attr($key); ?>" data-plve-hash="<?php echo esc_attr($embed['hash']); ?>"<?php endif; ?>
            <?php if ($key) : ?>data-plve-thumbnail-token="<?php echo esc_attr(wp_hash('plve_thumbnail|' . $key)); ?>"<?php endif; ?>>
            <?php if ($thumb) : ?>
                <img class="plve-video__thumb" src="<?php echo esc_url($thumb['url']); ?>" alt="" loading="lazy" decoding="async">
            <?php else : ?>
                <span class="plve-video__fallback" aria-hidden="true"></span>
            <?php endif; ?>
            <span class="plve-video__overlay" aria-hidden="true"></span>
            <button class="plve-video__button" type="button" aria-label="<?php echo esc_attr($label); ?>">
                <span class="plve-video__play" aria-hidden="true"></span>
            </button>
            <?php if (!empty($settings['show_consent_text']) && '' !== trim($consent)) : ?>
                <span class="plve-video__consent"><?php echo esc_html($consent); ?></span>
            <?php endif; ?>
        </div>
        <?php
        return trim((string) ob_get_clean());
    }

    public function handle_thumbnail_request(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public endpoint authorized by an ID-specific signature that remains valid on cached pages.
        $key = isset($_GET['video_id']) && is_string($_GET['video_id']) ? sanitize_text_field(wp_unslash($_GET['video_id'])) : '';
        if (!$this->valid_thumbnail_key($key)) {
            wp_send_json_error(null, 400);
        }

        if (!$this->thumbnail_enabled($key)) {
            wp_send_json_error(null, 403);
        }

        // Keep accepting pending markers for pages rendered before signed tokens.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The ID-specific signature is verified below instead of an expiring nonce on cached pages.
        $token = isset($_GET['token']) && is_string($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';
        $authorized = hash_equals(wp_hash('plve_thumbnail|' . $key), $token);
        if (!$this->thumbnail_exists($key) && !$authorized && !get_transient($this->pending_thumbnail_transient_key($key))) {
            wp_send_json_error(null, 403);
        }

        $thumb = $this->get_local_thumbnail($key);
        if (!$thumb) {
            wp_send_json_error(null, 404);
        }

        wp_send_json_success(['url' => $thumb['url']]);
    }

    private function pending_thumbnail_transient_key(string $key): string {
        return 'plve_thumb_pending_' . md5($key);
    }

    private function get_local_thumbnail(string $key): ?array {
        $file = $this->thumbnail_file($key);
        if (!$file) {
            return null;
        }

        if (is_readable($file['path'])) {
            return $file;
        }

        if (get_transient($this->failed_thumbnail_transient_key($key))) {
            return null;
        }

        $dir = dirname($file['path']);
        if (!is_dir($dir) && !wp_mkdir_p($dir)) {
            return null;
        }

        if (!$this->download_thumbnail($key, $file['path']) || !is_readable($file['path'])) {
            $this->set_failed_thumbnail_marker($key);
            return null;
        }

        delete_transient($this->failed_thumbnail_transient_key($key));
        return $file;
    }

    private function download_thumbnail(string $key, string $destination): bool {
        if (PLVE_Vimeo::valid_thumbnail_key($key)) {
            $urls = PLVE_Vimeo::thumbnail_urls($key);
        } else {
            $base = 'https://img.youtube.com/vi/' . rawurlencode($key) . '/';
            $urls = [$base . 'maxresdefault.jpg', $base . 'sddefault.jpg', $base . 'hqdefault.jpg'];
        }
        foreach ($urls as $url) {
            $response = wp_safe_remote_get(
                $url,
                [
                    'timeout' => 8,
                    'redirection' => 3,
                    'limit_response_size' => 5 * MB_IN_BYTES,
                    'headers' => ['Accept' => 'image/jpeg'],
                    'user-agent' => 'Privacy Lite Video Embeds/' . self::VERSION . '; ' . home_url('/'),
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
            if (!$size || IMAGETYPE_JPEG !== $size[2] || (int) $size[0] < 320) {
                continue;
            }

            if (false !== file_put_contents($destination, $body, LOCK_EX)) {
                return true;
            }
        }

        return false;
    }

    private function set_failed_thumbnail_marker(string $key): void {
        $transient = $this->failed_thumbnail_transient_key($key);
        set_transient($transient, 1, self::FAILED_THUMB_TTL);

        $keys = get_option(self::FAILED_KEYS_OPTION, []);
        $keys = is_array($keys) ? array_map('sanitize_key', $keys) : [];
        $keys[] = $transient;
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

    private function thumbnail_keys_for_content(string $content): array {
        $all = 'all' === $this->settings()['scope'];
        $urls = $this->block_video_urls(parse_blocks($content), $all);
        $keys = [];
        foreach ($urls as $url) {
            $key = $this->thumbnail_key($this->parse_enabled_embed($url));
            if ('' !== $key) {
                $keys[] = $key;
            }
        }
        return array_values(array_unique($keys));
    }

    private function block_video_urls(array $blocks, bool $all): Generator {
        foreach ($blocks as $block) {
            $name = $block['blockName'] ?? '';
            $attrs = $block['attrs'] ?? [];
            $cover = $all && 'core/cover' === $name && 'embed-video' === ($attrs['backgroundType'] ?? '');
            if ('core/embed' === $name || $cover) {
                if (is_string($attrs['url'] ?? null)) {
                    yield $attrs['url'];
                }
            } elseif ($all && !in_array($name, ['core/code', 'core/preformatted'], true)) {
                yield from $this->classic_video_urls($block['innerHTML'] ?? '');
            }

            if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                yield from $this->block_video_urls($block['innerBlocks'], $all);
            }
        }
    }

    private function classic_video_urls(string $value): Generator {
        if ('' === $value || (false === stripos($value, 'youtu') && false === stripos($value, 'vimeo'))) {
            return;
        }

        // Restrict discovery to actual player sources and the standalone URLs WP_Embed handles.
        $value = preg_replace('~<!--.*?-->|<(a|pre|code|script|style|textarea)\b[^>]*>.*?</\1\s*>~is', ' ', $value) ?? '';
        $pattern = '~<iframe\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>'
            . '|<p\b[^>]*>\s*(https?://[^\s<>"]+)\s*</p>'
            . '|^\h*(https?://[^\s<>"]+)\h*\r?$~im';
        preg_match_all($pattern, $value, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            yield $match[2] ?? $match[1] ?? $this->extract_iframe_src($match[0]);
        }

        if (false !== strpos($value, '[')) {
            preg_match_all('/' . get_shortcode_regex(['embed', 'video']) . '/', $value, $shortcodes, PREG_SET_ORDER);
            foreach ($shortcodes as $shortcode) {
                if ('[' === $shortcode[1] && ']' === $shortcode[6]) {
                    continue;
                }
                if ('embed' === $shortcode[2]) {
                    yield trim($shortcode[5]);
                } else {
                    $attrs = shortcode_parse_atts($shortcode[3]);
                    yield $attrs['src'] ?? '';
                }
            }
        }
    }

    /** Parse one source URL. */
    private function parse_enabled_embed(string $url): ?array {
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
        $settings = $this->settings();
        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
            return $settings['vimeo_enabled'] ? PLVE_Vimeo::parse($host, $path, $query) : null;
        }
        if (!$settings['youtube_enabled']) {
            return null;
        }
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
            'provider' => 'youtube',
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

    private function thumbnail_key(?array $embed): string {
        if (!$embed) {
            return '';
        }
        return 'vimeo' === $embed['provider'] ? PLVE_Vimeo::thumbnail_key($embed['video_id'], $embed['hash']) : $embed['video_id'];
    }

    private function valid_thumbnail_key(string $key): bool {
        return PLVE_Vimeo::valid_thumbnail_key($key) || ('' !== $key && $key === $this->sanitize_video_id($key));
    }

    private function thumbnail_enabled(string $key): bool {
        return $this->settings()[PLVE_Vimeo::valid_thumbnail_key($key) ? 'vimeo_enabled' : 'youtube_enabled'];
    }

    private function thumbnail_exists(string $key): bool {
        $file = $this->thumbnail_file($key);
        return null !== $file && is_readable($file['path']);
    }

    private function thumbnail_file(string $key): ?array {
        if (!$this->valid_thumbnail_key($key)) {
            return null;
        }

        $upload_dir = wp_upload_dir();
        if (empty($upload_dir['basedir']) || empty($upload_dir['baseurl'])) {
            return null;
        }

        // A dot cannot occur in a YouTube ID. Keep old filenames and avoid exposing unlisted hashes.
        $basename = PLVE_Vimeo::valid_thumbnail_key($key) ? 'vimeo.' . hash('sha256', $key) : $key;
        return [
            'path' => trailingslashit($upload_dir['basedir']) . self::THUMB_DIR . '/' . $basename . '.jpg',
            'url' => trailingslashit($upload_dir['baseurl']) . self::THUMB_DIR . '/' . $basename . '.jpg',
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

    private function failed_thumbnail_transient_key(string $key): string {
        return 'plve_thumb_fail_' . md5($key);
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
            'youtube_enabled' => true,
            'vimeo_enabled' => true,
            'scope' => 'all',
            'show_consent_text' => true,
            'consent_text' => __('The video player loads only after your click.', 'privacy-lite-video-embeds'),
            'autoplay' => true,
            'play_button_color' => self::DEFAULT_PLAY_BUTTON_COLOR,
        ];
    }
}

register_activation_hook(__FILE__, ['PLVE_Privacy_Lite_Video_Embeds', 'activate']);
PLVE_Privacy_Lite_Video_Embeds::instance();
