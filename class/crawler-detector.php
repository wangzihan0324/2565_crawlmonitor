<?php

declare(strict_types=1);

namespace WCM;

use Jaybizzle\CrawlerDetect\CrawlerDetect;

if (!defined('ZBP_PATH')) {
    exit;
}

final class CrawlerDetector_2565_crawlmonitor
{
    public const TYPES = [
        'search',
        'ai_training',
        'ai_search',
        'ai_assistant',
        'seo_tool',
        'social',
        'monitoring',
        'security',
        'feed',
        'other',
        'unknown',
    ];

    private static $config;

    private static $library;

    private static $library_resolved = false;

    public function detect(string $user_agent, array $headers = []): ?array
    {
        $agent = $this->collect_user_agent($user_agent, $headers);

        if ('' === $agent) {
            return null;
        }

        $config = self::config();

        // Google-Extended / Applebot-Extended 是 robots.txt 的策略标识，不是真实 UA。
        foreach ($config['robots_policy_tokens'] as $token) {
            $agent = $this->remove_token($agent, $token);
        }

        $agent = trim((string) preg_replace('/\s+/', ' ', $agent));

        if ('' === $agent) {
            return null;
        }

        // 先查 bots.json：部分 AI agent 不在 CrawlerDetect 里，UA 也可能命中多个模式。
        foreach ($config['bots'] as $bot) {
            foreach ($bot['patterns'] as $pattern) {
                if (false !== stripos($agent, $pattern)) {
                    return [
                        'key'    => $bot['key'],
                        'name'   => $bot['name'],
                        'type'   => $bot['type'],
                        'vendor' => $bot['vendor'],
                    ];
                }
            }
        }

        // 未收录在 bots.json 的命中仍算爬虫，名称保留，类型归入 other。
        $match = $this->library_match($agent);

        if (null !== $match) {
            // 生成的 key 控制在存储列长度以内。
            $slug = rtrim(substr(self::slug($match), 0, 80), '-');
            $fallback = $config['fallbacks']['unmapped_crawler'];

            return [
                'key'    => $fallback['key_prefix'] . ('' !== $slug ? $slug : 'crawler'),
                'name'   => $match,
                'type'   => $fallback['type'],
                'vendor' => $fallback['vendor'],
            ];
        }

        // 规则和库都没命中时，再看自动化特征。
        foreach ($config['unknown_signals'] as $signal) {
            foreach ($signal['patterns'] as $pattern) {
                if (false !== stripos($agent, $pattern)) {
                    return [
                        'key'    => $signal['key'],
                        'name'   => $signal['name'],
                        'type'   => 'unknown',
                        'vendor' => $signal['vendor'],
                    ];
                }
            }
        }

        return null;
    }

    private function collect_user_agent(string $user_agent, array $headers): string
    {
        $parts = [];
        $agent = trim($user_agent);

        if ('' !== $agent) {
            $parts[] = $agent;
        }

        $normalized = $this->normalize_headers($headers);

        // 只看 CrawlerDetect 认可的 UA 来源，避免无关请求头误命中。
        $ua_headers = [
            'HTTP_X_OPERAMINI_PHONE_UA',
            'HTTP_X_DEVICE_USER_AGENT',
            'HTTP_X_ORIGINAL_USER_AGENT',
            'HTTP_X_SKYFIRE_PHONE',
            'HTTP_X_BOLT_PHONE_UA',
            'HTTP_DEVICE_STOCK_UA',
            'HTTP_X_UCBROWSER_DEVICE_UA',
            'HTTP_FROM',
            'HTTP_X_SCANNER',
            'HTTP_SEC_CH_UA',
        ];

        if ('' === $agent && isset($normalized['HTTP_USER_AGENT'])) {
            $parts[] = $normalized['HTTP_USER_AGENT'];
        }

        foreach ($ua_headers as $header) {
            if (isset($normalized[$header]) && '' !== $normalized[$header]) {
                $parts[] = $normalized[$header];
            }
        }

        $parts = array_values(array_filter(array_map('trim', $parts), static function ($value) {
            return '' !== $value;
        }));

        return trim(implode(' ', $parts));
    }

    private function normalize_headers(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $name => $value) {
            if (!is_string($name) || '' === trim($name)) {
                continue;
            }

            if (!is_scalar($value)) {
                continue;
            }

            $key = strtoupper(str_replace('-', '_', trim($name)));

            if (0 !== strpos($key, 'HTTP_') && 'DEVICE_STOCK_UA' !== $key) {
                $key = 'HTTP_' . $key;
            }

            $normalized[$key] = trim((string) $value);
        }

        return $normalized;
    }

    private function remove_token(string $agent, string $token): string
    {
        if ('' === $token) {
            return $agent;
        }

        $pattern = '/(?<![A-Za-z0-9_-])' . preg_quote($token, '/') . '(?![A-Za-z0-9_-])/i';
        $result = preg_replace($pattern, '', $agent);

        return is_string($result) ? $result : $agent;
    }

    private function library_match(string $agent): ?string
    {
        $library = self::library();

        if (null === $library || !$library->isCrawler($agent)) {
            return null;
        }

        $match = $library->getMatches();

        if (!is_string($match) || '' === $match) {
            return null;
        }

        return $match;
    }

    private static function library(): ?CrawlerDetect
    {
        if (self::$library_resolved) {
            return self::$library;
        }

        self::$library_resolved = true;

        if (!class_exists(CrawlerDetect::class)) {
            $autoload = dirname(__DIR__) . '/vendor/autoload.php';

            if (is_file($autoload)) {
                require_once $autoload;
            }
        }

        if (!class_exists(CrawlerDetect::class)) {
            return null;
        }

        // 给库传非空数组，避免它回退读取 $_SERVER；实际 UA 由 isCrawler() 传入。
        self::$library = new CrawlerDetect(['HTTP_USER_AGENT' => ''], '');

        return self::$library;
    }

    private static function config(): array
    {
        if (null === self::$config) {
            self::$config = self::load_config();
        }

        return self::$config;
    }

    private static function load_config(): array
    {
        $config = [
            'robots_policy_tokens' => [],
            'bots'                 => [],
            'unknown_signals'      => [],
            'fallbacks'            => [
                'unmapped_crawler' => [
                    'type'       => 'other',
                    'vendor'     => '',
                    'key_prefix' => 'unmapped-',
                ],
            ],
        ];

        $path = dirname(__DIR__) . '/assets/data/bots.json';

        if (!is_readable($path)) {
            return $config;
        }

        $raw = file_get_contents($path);

        if (false === $raw) {
            return $config;
        }

        $data = json_decode($raw, true);

        if (!is_array($data)) {
            return $config;
        }

        $policy_tokens = isset($data['robots_policy_tokens']) && is_array($data['robots_policy_tokens'])
            ? $data['robots_policy_tokens']
            : [];

        foreach ($policy_tokens as $token) {
            if (is_string($token) && '' !== trim($token)) {
                $config['robots_policy_tokens'][] = trim($token);
            }
        }

        $bots = isset($data['bots']) && is_array($data['bots']) ? $data['bots'] : [];

        foreach ($bots as $bot) {
            $entry = self::normalize_bot_entry($bot, false);

            if (null !== $entry) {
                $config['bots'][] = $entry;
            }
        }

        $signals = isset($data['unknown_signals']) && is_array($data['unknown_signals'])
            ? $data['unknown_signals']
            : [];

        foreach ($signals as $signal) {
            $entry = self::normalize_bot_entry($signal, true);

            if (null !== $entry) {
                $config['unknown_signals'][] = $entry;
            }
        }

        $fallback = isset($data['fallbacks']['unmapped_crawler']) && is_array($data['fallbacks']['unmapped_crawler'])
            ? $data['fallbacks']['unmapped_crawler']
            : [];

        $fallback_type = isset($fallback['type']) && is_string($fallback['type']) ? $fallback['type'] : 'other';

        if (!in_array($fallback_type, self::TYPES, true)) {
            $fallback_type = 'other';
        }

        $key_prefix = isset($fallback['key_prefix']) && is_string($fallback['key_prefix'])
            ? $fallback['key_prefix']
            : 'unmapped-';

        $config['fallbacks']['unmapped_crawler'] = [
            'type'       => $fallback_type,
            'vendor'     => isset($fallback['vendor']) && is_string($fallback['vendor']) ? $fallback['vendor'] : '',
            'key_prefix' => $key_prefix,
        ];

        return $config;
    }

    private static function normalize_bot_entry($payload, bool $force_unknown): ?array
    {
        if (!is_array($payload)) {
            return null;
        }

        $key = isset($payload['key']) && is_string($payload['key']) ? strtolower(trim($payload['key'])) : '';
        $name = isset($payload['name']) && is_string($payload['name']) ? trim($payload['name']) : '';
        $type = $force_unknown
            ? 'unknown'
            : (isset($payload['type']) && is_string($payload['type']) ? strtolower(trim($payload['type'])) : '');

        if ('' === $key || '' === $name || !in_array($type, self::TYPES, true)) {
            return null;
        }

        $patterns = [];

        if (isset($payload['patterns']) && is_array($payload['patterns'])) {
            foreach ($payload['patterns'] as $pattern) {
                if (is_string($pattern) && '' !== trim($pattern)) {
                    $patterns[] = trim($pattern);
                }
            }
        }

        $patterns = array_values(array_unique($patterns));

        if ([] === $patterns) {
            return null;
        }

        return [
            'key'      => $key,
            'name'     => $name,
            'type'     => $type,
            'vendor'   => isset($payload['vendor']) && is_string($payload['vendor']) ? trim($payload['vendor']) : '',
            'patterns' => $patterns,
        ];
    }

    private static function slug(string $value): string
    {
        $value = strtolower($value);
        $value = (string) preg_replace('/[^a-z0-9]+/', '-', $value);

        return trim($value, '-');
    }
}
