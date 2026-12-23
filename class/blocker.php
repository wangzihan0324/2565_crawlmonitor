<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

final class Blocker_2565_crawlmonitor
{
    public static function isIpBlocked(string $ip): bool
    {
        $settings = Settings_2565_crawlmonitor::all();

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
        $settings = Settings_2565_crawlmonitor::all();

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
        global $zbp;

        $blocked_css_url = $zbp->host . 'zb_users/plugin/2565_crawlmonitor/css/blocked.css';

        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('X-Robots-Tag: noindex, nofollow');
        }

        $wcm_blocker_css_url = $blocked_css_url;
        require __DIR__ . '/../views/blocked-page.php';
        exit;
    }
}
