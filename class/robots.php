<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

final class Robots_2565_crawlmonitor extends PolicyFile_2565_crawlmonitor
{
    public static function key(): string
    {
        return 'robots';
    }

    public static function filename(): string
    {
        return 'robots.txt';
    }

    public static function generate(): string
    {
        global $zbp;

        $name = is_object($zbp) && isset($zbp->name) ? self::singleLine(strip_tags((string) $zbp->name)) : '';
        $lines = array();

        if ('' !== $name) {
            $lines[] = '# ' . $name . ' 的 robots.txt';
        } else {
            $lines[] = '# 由 2565 爬虫监控生成的 robots.txt';
        }

        $lines[] = '';
        $lines[] = 'User-agent: *';
        $lines[] = 'Allow: /';
        $lines[] = 'Disallow: /zb_system/';

        $agents = self::blockedAgents();
        if (array() !== $agents) {
            $lines[] = '';
            $lines[] = '# 由「自动屏蔽」设置屏蔽的爬虫';
            foreach ($agents as $agent) {
                $lines[] = '';
                $lines[] = 'User-agent: ' . $agent;
                $lines[] = 'Disallow: /';
            }
        }

        $sitemap = self::sitemapUrl();
        if ('' !== $sitemap) {
            $lines[] = '';
            $lines[] = 'Sitemap: ' . $sitemap;
        }

        return implode("\n", $lines) . "\n";
    }

    public static function analyze(string $content = ''): array
    {
        if ('' === $content) {
            $content = static::content();
        }

        $hasContent = '' !== trim($content);
        $groups = array();
        $sitemaps = array();
        $unknown = array();
        $warnings = array();
        $current = null;
        $hasRules = false;

        $lines = preg_split('/\r\n|\r|\n/', $content);
        if (!is_array($lines)) {
            $lines = array();
        }

        foreach ($lines as $index => $raw) {
            $lineNo = $index + 1;
            $hash = strpos($raw, '#');
            if (false !== $hash) {
                $raw = substr($raw, 0, $hash);
            }
            $line = trim($raw);
            if ('' === $line) {
                continue;
            }

            $separator = strpos($line, ':');
            if (false === $separator) {
                $warnings[] = sprintf('第 %d 行不是有效的 robots.txt 指令。', $lineNo);
                continue;
            }

            $field = strtolower(trim(substr($line, 0, $separator)));
            $value = trim(substr($line, $separator + 1));

            if ('user-agent' === $field) {
                if ('' === $value) {
                    $warnings[] = sprintf('第 %d 行的 User-agent 值为空。', $lineNo);
                    continue;
                }
                if (null === $current || $hasRules) {
                    $groups[] = array('agents' => array(), 'rules' => array(), 'crawl_delay' => null);
                    $current = count($groups) - 1;
                    $hasRules = false;
                }
                $groups[$current]['agents'][] = $value;
                continue;
            }

            if ('allow' === $field || 'disallow' === $field) {
                if (null === $current) {
                    $warnings[] = sprintf('第 %1$d 行在任何 User-agent 分组之前使用了 %2$s。', $lineNo, $field);
                    continue;
                }
                $groups[$current]['rules'][] = array('type' => $field, 'path' => $value);
                $hasRules = true;
                continue;
            }

            if ('sitemap' === $field) {
                if ('' !== $value) {
                    $sitemaps[] = $value;
                }
                continue;
            }

            if ('crawl-delay' === $field) {
                if (null !== $current) {
                    $groups[$current]['crawl_delay'] = $value;
                    $hasRules = true;
                }
                continue;
            }

            if ('' !== $field) {
                $unknown[] = $field;
            }
        }

        $agents = array();
        $rules = array();
        $allow = array();
        $disallow = array();
        $aiAgents = array();
        $lookup = array();
        foreach (self::aiTokens() as $token) {
            $lookup[strtolower($token)] = true;
        }

        foreach ($groups as $group) {
            foreach ($group['agents'] as $agent) {
                if (!in_array($agent, $agents, true)) {
                    $agents[] = $agent;
                }
                if (isset($lookup[strtolower($agent)]) && !in_array($agent, $aiAgents, true)) {
                    $aiAgents[] = $agent;
                }
            }
            foreach ($group['rules'] as $rule) {
                $rules[] = $rule;
                if ('allow' === $rule['type']) {
                    $allow[] = $rule['path'];
                } else {
                    $disallow[] = $rule['path'];
                }
            }
        }

        $valid = $hasContent && array() !== $groups && array() === $warnings;
        if (!$hasContent) {
            $warnings[] = '没有可用的 robots.txt 内容。';
        } elseif (array() === $groups) {
            $warnings[] = '未找到 User-agent 分组。';
        }

        return array(
            'exists' => $hasContent,
            'valid' => $valid,
            'groups' => $groups,
            'agents' => array_values(array_unique($agents)),
            'rules' => $rules,
            'allow' => $allow,
            'disallow' => $disallow,
            'ai_agents' => $aiAgents,
            'sitemaps' => array_values(array_unique($sitemaps)),
            'unknown_directives' => array_values(array_unique($unknown)),
            'warnings' => $warnings,
        );
    }

    private static function blockedAgents(): array
    {
        $settings = Settings_2565_crawlmonitor::all();
        if (empty($settings['blocking_enabled'])) {
            return array();
        }

        $types = isset($settings['blocking_types']) && is_array($settings['blocking_types'])
            ? $settings['blocking_types'] : array();
        $rules = isset($settings['blocking_bots']) && is_array($settings['blocking_bots'])
            ? $settings['blocking_bots'] : array();
        $catalog = self::catalog();

        $tokens = array();
        foreach ($catalog['bots'] as $bot) {
            if (in_array($bot['type'], $types, true)) {
                $token = self::botToken($bot);
                if ('' !== $token) {
                    $tokens[strtolower($token)] = $token;
                }
            }
        }

        foreach ($rules as $rule) {
            if (!is_scalar($rule)) {
                continue;
            }
            $rule = trim((string) $rule);
            if ('' === $rule) {
                continue;
            }

            $token = '';
            foreach ($catalog['bots'] as $bot) {
                if (strcasecmp($bot['key'], $rule) === 0 || strcasecmp($bot['name'], $rule) === 0) {
                    $token = self::botToken($bot);
                    break;
                }
                foreach ($bot['patterns'] as $pattern) {
                    if (strcasecmp($pattern, $rule) === 0) {
                        $token = self::botToken($bot);
                        break 2;
                    }
                }
            }

            if ('' === $token) {
                $token = self::validToken($rule);
            }
            if ('' !== $token) {
                $tokens[strtolower($token)] = $token;
            }
        }

        if (in_array('ai_training', $types, true)) {
            foreach ($catalog['policy'] as $token) {
                $token = self::validToken($token);
                if ('' !== $token) {
                    $tokens[strtolower($token)] = $token;
                }
            }
        }

        return array_values($tokens);
    }

    private static function botToken(array $bot): string
    {
        foreach (array('patterns', 'name') as $field) {
            if (!isset($bot[$field])) {
                continue;
            }
            foreach ((array) $bot[$field] as $value) {
                $token = self::validToken((string) $value);
                if ('' !== $token) {
                    return $token;
                }
            }
        }

        return '';
    }

    private static function validToken(string $token): string
    {
        $token = trim(str_replace(array("\r", "\n", "\t"), ' ', $token));

        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._ -]*$/', $token) ? $token : '';
    }

    private static function catalog(): array
    {
        static $catalog = null;
        if (is_array($catalog)) {
            return $catalog;
        }

        $catalog = array('bots' => array(), 'policy' => array());
        $file = dirname(__DIR__) . '/assets/data/bots.json';
        $raw = is_readable($file) ? file_get_contents($file) : false;
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            return $catalog;
        }

        if (isset($data['robots_policy_tokens']) && is_array($data['robots_policy_tokens'])) {
            foreach ($data['robots_policy_tokens'] as $token) {
                if (is_string($token) && '' !== trim($token)) {
                    $catalog['policy'][] = trim($token);
                }
            }
        }

        if (isset($data['bots']) && is_array($data['bots'])) {
            foreach ($data['bots'] as $bot) {
                if (!is_array($bot) || empty($bot['key'])) {
                    continue;
                }
                $catalog['bots'][] = array(
                    'key' => (string) $bot['key'],
                    'name' => isset($bot['name']) ? (string) $bot['name'] : '',
                    'type' => isset($bot['type']) ? (string) $bot['type'] : '',
                    'patterns' => isset($bot['patterns']) && is_array($bot['patterns']) ? $bot['patterns'] : array(),
                );
            }
        }

        return $catalog;
    }

    private static function aiTokens(): array
    {
        $catalog = self::catalog();
        $tokens = $catalog['policy'];

        foreach ($catalog['bots'] as $bot) {
            if (!in_array($bot['type'], array('ai_training', 'ai_search', 'ai_assistant'), true)) {
                continue;
            }
            foreach ($bot['patterns'] as $pattern) {
                if (is_string($pattern) && '' !== $pattern) {
                    $tokens[] = $pattern;
                }
            }
            if ('' !== $bot['name']) {
                $tokens[] = $bot['name'];
            }
        }

        return array_values(array_unique($tokens));
    }

    private static function singleLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
