<?php
/** Vimeo URL formats and server-side thumbnail discovery. */
if (!defined('ABSPATH')) {
    exit;
}

final class PLVE_Vimeo {
    public static function parse(string $host, string $path, array $query): ?array {
        if ('player.vimeo.com' === $host) {
            $pattern = '#^video/([1-9][0-9]{0,15})$#D';
        } elseif (in_array($host, ['vimeo.com', 'www.vimeo.com'], true)) {
            $pattern = '#^(?:channels/[^/]+/|groups/[^/]+/videos/|showcase/[0-9]+/video/|album/[0-9]+/video/)?([1-9][0-9]{0,15})(?:/([a-zA-Z0-9]+))?$#D';
        } else {
            return null;
        }
        if (!preg_match($pattern, $path, $match)) {
            return null;
        }
        $hash = $query['h'] ?? $match[2] ?? '';
        if (!is_string($hash) || !preg_match('/^[a-zA-Z0-9]{0,64}$/D', $hash)) {
            return null;
        }
        return ['provider' => 'vimeo', 'video_id' => $match[1], 'hash' => $hash];
    }

    /** The colon keeps Vimeo jobs and signatures distinct from legacy YouTube IDs. */
    public static function thumbnail_key(string $id, string $hash): string {
        return 'vimeo:' . $id . ('' !== $hash ? ':' . $hash : '');
    }

    public static function valid_thumbnail_key(string $key): bool {
        return (bool) preg_match('/^vimeo:[1-9][0-9]{0,15}(?::[a-zA-Z0-9]{1,64})?$/D', $key);
    }

    public static function thumbnail_urls(string $key): array {
        if (!self::valid_thumbnail_key($key)) {
            return [];
        }
        $parts = explode(':', $key);
        $source = 'https://vimeo.com/' . $parts[1] . (isset($parts[2]) ? '/' . $parts[2] : '');
        $response = wp_safe_remote_get(
            'https://vimeo.com/api/oembed.json?width=960&url=' . rawurlencode($source),
            ['timeout' => 8, 'limit_response_size' => 65536]
        );
        if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) {
            return [];
        }
        $metadata = json_decode(wp_remote_retrieve_body($response), true);
        $url = $metadata['thumbnail_url'] ?? '';
        if (!is_string($url) || 'https' !== wp_parse_url($url, PHP_URL_SCHEME) || 'i.vimeocdn.com' !== wp_parse_url($url, PHP_URL_HOST)) {
            return [];
        }
        return [$url];
    }
}
