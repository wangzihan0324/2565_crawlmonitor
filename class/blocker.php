<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

final class Blocker
{
    public static function isIpBlocked(string $ip): bool
    {
        $settings = Settings::all();

        if (empty($settings['blocking_enabled'])) {
            return false;
        }
        if (!is_array($settings['blocking_ips']) || array() === $settings['blocking_ips']) {
            return false;
        }

        foreach ($settings['blocking_ips'] as $rule) {
            if (self::ipMatches($ip, (string) $rule)) {
                return true;
            }
        }

        return false;
    }

    public static function isBlocked(array $match, string $ua, string $ip): bool
    {
        $settings = Settings::all();

        if (empty($settings['blocking_enabled'])) {
            return false;
        }

        $type = isset($match['type']) ? (string) $match['type'] : '';
        if ('' !== $type && is_array($settings['blocking_types'])
            && in_array($type, $settings['blocking_types'], true)) {
            return true;
        }

        if (is_array($settings['blocking_bots']) && array() !== $settings['blocking_bots']) {
            $haystack = strtolower(
                $ua . ' ' . (isset($match['key']) ? $match['key'] : '')
                . ' ' . (isset($match['name']) ? $match['name'] : '')
                . ' ' . (isset($match['vendor']) ? $match['vendor'] : '')
            );
            foreach ($settings['blocking_bots'] as $rule) {
                $rule = strtolower(trim((string) $rule));
                if ('' !== $rule && false !== strpos($haystack, $rule)) {
                    return true;
                }
            }
        }

        if (is_array($settings['blocking_ips']) && array() !== $settings['blocking_ips']) {
            foreach ($settings['blocking_ips'] as $rule) {
                if (self::ipMatches($ip, (string) $rule)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function ipMatches(string $ip, string $rule): bool
    {
        $ip = trim($ip);
        $rule = trim($rule);
        if ('' === $ip || '' === $rule || false === filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        if (false === strpos($rule, '/')) {
            return $ip === $rule;
        }

        $parts = explode('/', $rule, 2);
        $subnet = trim($parts[0]);
        $bits = trim($parts[1]);
        if ('' === $subnet || !ctype_digit($bits)) {
            return false;
        }
        if (false === filter_var($subnet, FILTER_VALIDATE_IP)) {
            return false;
        }

        $ipBin = @inet_pton($ip);
        $subnetBin = @inet_pton($subnet);
        if (false === $ipBin || false === $subnetBin || strlen($ipBin) !== strlen($subnetBin)) {
            return false;
        }

        $bits = (int) $bits;
        $maxBits = strlen($ipBin) * 8;
        if ($bits < 0 || $bits > $maxBits) {
            return false;
        }

        $fullBytes = intdiv($bits, 8);
        $remainingBits = $bits % 8;

        if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subnetBin, 0, $fullBytes)) {
            return false;
        }
        if ($remainingBits > 0) {
            $mask = (0xff << (8 - $remainingBits)) & 0xff;
            $a = ord($ipBin[$fullBytes]) & $mask;
            $b = ord($subnetBin[$fullBytes]) & $mask;
            if ($a !== $b) {
                return false;
            }
        }

        return true;
    }

    public static function deny(): void
    {
        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('X-Robots-Tag: noindex, nofollow');
        }

        echo '<!doctype html><html lang="zh-CN"><head><meta charset="utf-8">'
            . '<meta name="robots" content="noindex,nofollow">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>403 Forbidden</title>'
            . '<style>body{margin:0;background:#f8fafc;color:#334155;font:15px/1.7 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}'
            . '.wcm-403{max-width:560px;margin:12vh auto;padding:36px;background:#fff;border:1px solid #e2e8f0;border-radius: 5px;box-shadow:0 10px 30px -12px rgba(15,23,42,.12)}'
            . 'h1{margin:0 0 12px;font-size:22px;color:#0f172a}p{margin:0;color:#64748b}</style>'
            . '</head><body><div class="wcm-403"><h1>403 Forbidden</h1>'
            . '<p>此请求已被 2565 爬虫监控拦截。</p></div></body></html>';
        exit;
    }
}
