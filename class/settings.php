<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

final class Settings_2565_crawlmonitor
{
    public const CONFIG_NAME = '2565_crawlmonitor';
    public const KEY = 'wcm_settings';
    public const LICENSE_KEY = 'wcm_license';
    public const DEFAULT_API_BASE = 'https://www.2565.cn';

    public static function defaults(): array
    {
        return [
            'collect_enabled'    => true,
            'blocking_enabled'   => false,
            'blocking_types'     => ['ai_training'],
            'blocking_bots'      => [],
            'blocking_ips'       => [],
            'retention_days'     => 30,
            'retention_max'      => 50000,
            'license_api_base'   => self::DEFAULT_API_BASE,
            'push_enabled'       => false,
            'push_baidu_token'   => '',
            'push_indexnow_key'  => '',
            'robots_enabled'     => true,
            'robots_content'     => '',
            'robots_file_hash'   => '',
            'llms_enabled'       => true,
            'llms_content'       => '',
            'llms_file_hash'     => '',
        ];
    }

    public static function readStored(): array
    {
        global $zbp;

        if (!is_object($zbp) || !isset($zbp->db)) {
            return [];
        }

        $raw = $zbp->Config(self::CONFIG_NAME)->{self::KEY};
        if (!is_string($raw) || '' === trim($raw)) {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    public static function all(): array
    {
        $settings = array_merge(self::defaults(), self::readStored());

        return self::sanitize($settings);
    }

    public static function get(string $key, $default = null)
    {
        $all = self::all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function update(array $patch): array
    {
        global $zbp;

        $settings = self::sanitize(array_merge(self::all(), $patch));

        if (is_object($zbp) && isset($zbp->db)) {
            $config = $zbp->Config(self::CONFIG_NAME);
            $encoded = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($encoded)) {
                $encoded = '{}';
            }
            $config->{self::KEY} = $encoded;
            $zbp->SaveConfig(self::CONFIG_NAME);
        }

        return $settings;
    }

    public static function install(): void
    {
        self::update([]);
    }

    public static function sanitize(array $settings): array
    {
        $settings['collect_enabled'] = self::toBool(isset($settings['collect_enabled']) ? $settings['collect_enabled'] : true);
        $settings['blocking_enabled'] = self::toBool(isset($settings['blocking_enabled']) ? $settings['blocking_enabled'] : false);
        $settings['push_enabled'] = self::toBool(isset($settings['push_enabled']) ? $settings['push_enabled'] : false);

        $types = self::toList(isset($settings['blocking_types']) ? $settings['blocking_types'] : []);
        $allowed = self::allowedTypes();
        $cleanTypes = [];
        foreach ($types as $type) {
            if (in_array($type, $allowed, true) && !in_array($type, $cleanTypes, true)) {
                $cleanTypes[] = $type;
            }
        }
        $settings['blocking_types'] = $cleanTypes;

        $settings['blocking_bots'] = self::cleanLines(isset($settings['blocking_bots']) ? $settings['blocking_bots'] : [], 200);
        $settings['blocking_ips'] = self::cleanIps(isset($settings['blocking_ips']) ? $settings['blocking_ips'] : []);

        $settings['retention_days'] = self::clampInt(
            isset($settings['retention_days']) ? $settings['retention_days'] : 30,
            0,
            3650,
            30,
        );
        $settings['retention_max'] = self::clampInt(
            isset($settings['retention_max']) ? $settings['retention_max'] : 50000,
            0,
            10000000,
            50000,
        );

        $base = isset($settings['license_api_base']) && is_string($settings['license_api_base'])
            ? trim($settings['license_api_base'])
            : '';
        if ('' === $base) {
            $base = self::DEFAULT_API_BASE;
        }
        $base = rtrim($base, '/');
        $parts = parse_url($base);
        $scheme = is_array($parts) && isset($parts['scheme']) ? strtolower((string) $parts['scheme']) : '';
        $host = is_array($parts) && isset($parts['host']) ? strtolower((string) $parts['host']) : '';
        $localHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])
            || !in_array($scheme, ['http', 'https'], true)
            || ('http' === $scheme && !$localHost)) {
            $base = self::DEFAULT_API_BASE;
        }
        $settings['license_api_base'] = $base;

        $settings['push_baidu_token'] = self::cleanText(
            isset($settings['push_baidu_token']) ? $settings['push_baidu_token'] : '',
            1000,
        );
        $settings['push_indexnow_key'] = self::cleanText(
            isset($settings['push_indexnow_key']) ? $settings['push_indexnow_key'] : '',
            1000,
        );

        foreach (['robots', 'llms'] as $policy) {
            $settings[$policy . '_enabled'] = self::toBool(
                isset($settings[$policy . '_enabled']) ? $settings[$policy . '_enabled'] : true,
            );
            $settings[$policy . '_content'] = self::cleanPolicyText(
                isset($settings[$policy . '_content']) ? $settings[$policy . '_content'] : '',
            );
            $hash = isset($settings[$policy . '_file_hash']) && is_string($settings[$policy . '_file_hash'])
                ? strtolower(trim($settings[$policy . '_file_hash']))
                : '';
            $settings[$policy . '_file_hash'] = preg_match('/^[a-f0-9]{64}$/', $hash) ? $hash : '';
        }

        // 只保存当前版本认识的设置项，旧版推送字段不会被继续读取或写回。
        return array_intersect_key($settings, self::defaults());
    }

    public static function isIndexNowKeyValid($key): bool
    {
        return is_string($key) && 1 === preg_match('/^[A-Za-z0-9-]{8,128}$/D', $key);
    }

    private static function allowedTypes(): array
    {
        if (class_exists('\\WCM\\CrawlerDetector_2565_crawlmonitor')) {
            return CrawlerDetector_2565_crawlmonitor::TYPES;
        }

        return [
            'search', 'ai_training', 'ai_search', 'ai_assistant', 'seo_tool', 'social',
            'monitoring', 'security', 'feed', 'other', 'unknown',
        ];
    }

    private static function cleanLines($value, int $maxLength): array
    {
        $items = self::toList($value);
        $clean = [];
        foreach ($items as $item) {
            $item = trim($item);
            if ('' === $item) {
                continue;
            }
            if (function_exists('mb_substr')) {
                $item = mb_substr($item, 0, $maxLength);
            } else {
                $item = substr($item, 0, $maxLength);
            }
            if (!in_array($item, $clean, true)) {
                $clean[] = $item;
            }
        }

        return array_slice($clean, 0, 1000);
    }

    private static function cleanIps($value): array
    {
        $clean = [];
        foreach (self::toList($value) as $item) {
            $item = trim($item);
            if ('' === $item) {
                continue;
            }
            $ip = $item;
            $bits = null;
            if (false !== strpos($item, '/')) {
                $parts = explode('/', $item, 2);
                $ip = $parts[0];
                if (!ctype_digit($parts[1])) {
                    continue;
                }
                $bits = (int) $parts[1];
            }
            $isV4 = false !== filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
            $isV6 = false !== filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);
            if (!$isV4 && !$isV6) {
                continue;
            }
            if (null !== $bits) {
                $maxBits = $isV4 ? 32 : 128;
                if ($bits < 0 || $bits > $maxBits) {
                    continue;
                }
                $item = $ip . '/' . $bits;
            } else {
                $item = $ip;
            }
            if (!in_array($item, $clean, true)) {
                $clean[] = $item;
            }
        }

        return array_slice($clean, 0, 1000);
    }

    private static function toList($value): array
    {
        if (is_array($value)) {
            $list = [];
            foreach ($value as $item) {
                if (is_scalar($item)) {
                    $list[] = (string) $item;
                }
            }

            return $list;
        }
        if (!is_scalar($value)) {
            return [];
        }

        $string = (string) $value;
        $parts = preg_split('/[\r\n,]+/', $string);

        return is_array($parts) ? $parts : [];
    }

    private static function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }

        return (bool) $value;
    }

    private static function clampInt($value, int $min, int $max, int $fallback): int
    {
        if (!is_scalar($value) || '' === trim((string) $value) || !is_numeric($value)) {
            return $fallback;
        }

        $number = (int) $value;

        return max($min, min($max, $number));
    }

    private static function cleanText($value, int $maxLength): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = trim((string) $value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $maxLength);
        }

        return substr($value, 0, $maxLength);
    }

    private static function cleanPolicyText($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = str_replace(["\r\n", "\r"], "\n", (string) $value);
        $value = str_replace("\0", '', $value);
        if ('' === trim($value)) {
            return '';
        }
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, 200000, 'UTF-8');
        }

        return substr($value, 0, 200000);
    }
}
