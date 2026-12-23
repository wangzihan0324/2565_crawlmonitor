<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

final class Collector_2565_crawlmonitor
{
    private static $pendingId = 0;

    private static $requestStart = 0.0;

    private static $handled = false;

    private static $staticExtensions = array(
        'css', 'js', 'mjs', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'bmp',
        'avif', 'woff', 'woff2', 'ttf', 'eot', 'otf', 'mp3', 'mp4', 'webm', 'ogg', 'wav',
        'avi', 'mov', 'pdf', 'zip', 'rar', '7z', 'gz', 'tar', 'tgz', 'bz2', 'exe', 'apk',
        'dmg', 'flv',
    );

    public static function onViewAutoBegin($originalUrl = '', $url = ''): void
    {
        global $zbp;

        if (self::$handled || !is_object($zbp) || !isset($zbp->db)) {
            return;
        }
        self::$handled = true;

        // CLI / 定时任务不是前台访问。
        if ('cli' === PHP_SAPI) {
            return;
        }

        self::process($originalUrl, $url);
    }

    public static function process($originalUrl = '', $url = ''): void
    {
        try {
            if (!wcm_zb_license_is_valid_2565_crawlmonitor()) {
                return;
            }

            $settings = Settings_2565_crawlmonitor::all();
            $collect = !empty($settings['collect_enabled']);
            $blocking = !empty($settings['blocking_enabled']);
            if (!$collect && !$blocking) {
                return;
            }

            // 已登录的管理员前台访问不属于爬虫流量，既不记录也不屏蔽。
            if (self::isAdminRequest()) {
                return;
            }

            $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';

            $requestUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : (string) $originalUrl;
            $path = self::pathFromUri($requestUri);
            if (self::isIgnoredPath($path)) {
                return;
            }

            $ip = function_exists('GetGuestIP') ? GetGuestIP() : (isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '');
            $ipBlocked = $blocking && Blocker_2565_crawlmonitor::isIpBlocked($ip);

            if ('' === trim($ua) || self::isInternalAgent($ua)) {
                if (!$ipBlocked) {
                    return;
                }
            }

            // IP 黑名单对全部前台请求生效（包括普通浏览器 UA）；先由 IP 规则判定，
            // 再对 UA 做爬虫识别。
            $match = null;
            if ('' !== trim($ua)) {
                $detector = new CrawlerDetector_2565_crawlmonitor();
                $match = $detector->detect($ua, self::requestHeaders());
            }
            if (!is_array($match)) {
                if (!$ipBlocked) {
                    return;
                }
                $match = array(
                    'key'    => 'blocked-ip',
                    'name'   => '已屏蔽 IP',
                    'type'   => 'unknown',
                    'vendor' => '',
                );
            }

            $blocked = $ipBlocked || ($blocking && Blocker_2565_crawlmonitor::isBlocked($match, $ua, $ip));

            $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
            $query = self::sanitizeQueryString(self::queryFromUri($requestUri));
            $referer = isset($_SERVER['HTTP_REFERER']) ? (string) $_SERVER['HTTP_REFERER'] : '';
            $refererHost = self::refererHost($referer);

            self::$requestStart = isset($_SERVER['REQUEST_TIME_FLOAT'])
                ? (float) $_SERVER['REQUEST_TIME_FLOAT']
                : microtime(true);
            if (self::$requestStart <= 0 || self::$requestStart > microtime(true)) {
                self::$requestStart = microtime(true);
            }

            $row = array(
                'hit_Time'    => time(),
                'hit_Method'  => $method,
                'hit_Path'    => $path,
                'hit_Query'   => $query,
                'hit_Type'    => isset($match['type']) ? $match['type'] : 'other',
                'hit_BotKey'  => isset($match['key']) ? $match['key'] : '',
                'hit_BotName' => isset($match['name']) ? $match['name'] : '',
                'hit_Vendor'  => isset($match['vendor']) ? $match['vendor'] : '',
                'hit_Status'  => $blocked ? 403 : 0,
                'hit_IP'      => $ip,
                'hit_UA'      => $ua,
                'hit_Referer' => $refererHost,
                'hit_Duration' => 0,
                'hit_Blocked' => $blocked ? 1 : 0,
            );

            $id = 0;
            if ($collect) {
                $id = wcm_zb_record_hit_2565_crawlmonitor($row);
                if (!is_int($id)) {
                    $id = 0;
                }
            }

            if ($id > 0) {
                self::$pendingId = $id;
                register_shutdown_function(array(__CLASS__, 'finalize'));
            }

            if ($blocked) {
                Blocker_2565_crawlmonitor::deny();
            }
        } catch (\Throwable $e) {
            // 监控插件绝不能影响前台正常访问。
            self::$pendingId = 0;
        }
    }

    public static function finalize(): void
    {
        if (self::$pendingId <= 0) {
            return;
        }
        $id = self::$pendingId;
        self::$pendingId = 0;

        try {
            $status = function_exists('http_response_code') ? (int) http_response_code() : 0;
            if ($status <= 0) {
                $status = 200;
            }
            $duration = (int) round((microtime(true) - self::$requestStart) * 1000);
            if ($duration < 0) {
                $duration = 0;
            }
            Storage_2565_crawlmonitor::update($id, array('hit_Status' => $status, 'hit_Duration' => $duration));

            // 低频执行保留策略（后台保存设置时也会执行）。
            if (function_exists('mt_rand') && 1 === mt_rand(1, 100)) {
                Storage_2565_crawlmonitor::applyRetention();
            }
        } catch (\Throwable $e) {
            // 忽略：页面已输出。
        }
    }

    private static function isInternalAgent(string $ua): bool
    {
        return false !== stripos($ua, '2565-CrawlMonitor');
    }

    private static function isAdminRequest(): bool
    {
        global $zbp;

        if (!is_object($zbp) || !isset($zbp->user) || !is_object($zbp->user)) {
            return false;
        }
        if ((int) $zbp->user->ID <= 0) {
            return false;
        }
        if (method_exists($zbp, 'CheckRights')) {
            return (bool) $zbp->CheckRights('admin');
        }

        return false;
    }

    private static function refererHost(string $referer): string
    {
        if ('' === trim($referer)) {
            return '';
        }
        $host = parse_url($referer, PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : '';
    }

    private static function sanitizeQueryString(string $query): string
    {
        if ('' === $query) {
            return '';
        }

        $sensitive = self::sensitiveQueryKeys();
        $parts = explode('&', $query);

        foreach ($parts as $index => $part) {
            if ('' === $part) {
                continue;
            }
            $separator = strpos($part, '=');
            $rawKey = false === $separator ? $part : substr($part, 0, $separator);

            if (!self::containsSensitiveKey(self::queryKeySegments($rawKey), $sensitive)) {
                continue;
            }
            $parts[$index] = $rawKey . '=***';
        }

        return implode('&', $parts);
    }

    private static function sensitiveQueryKeys(): array
    {
        $keys = array(
            'token', 'access_token', 'refresh_token', 'id_token', 'api_key', 'apikey', 'key',
            'secret', 'client_secret', 'password', 'passwd', 'pwd', 'pw', 'auth', 'authorization',
            'signature', 'sig', 'nonce', 'csrf', 'csrftoken', 'csrf_token', '_csrf',
            'reset_key', 'activation_key', 'code', 'state', 'session', 'session_id', 'jwt',
        );
        $normalized = array();
        foreach ($keys as $key) {
            $normalized[strtolower($key)] = true;
        }

        return $normalized;
    }

    private static function queryKeySegments(string $rawKey): array
    {
        $key = urldecode($rawKey);
        $segments = array();
        if (preg_match_all('/[^\[\]]+/', $key, $matches)) {
            $segments = $matches[0];
        }
        if (array() === $segments) {
            $segments = array($key);
        }
        $normalized = array();
        foreach ($segments as $segment) {
            $segment = strtolower(trim((string) $segment));
            if ('' !== $segment) {
                $normalized[] = $segment;
            }
        }

        return $normalized;
    }

    private static function containsSensitiveKey(array $segments, array $sensitive): bool
    {
        foreach ($segments as $segment) {
            if (isset($sensitive[$segment])) {
                return true;
            }
        }

        return false;
    }

    private static function isIgnoredPath(string $path): bool
    {
        $normalized = '/' . ltrim(str_replace('\\', '/', $path), '/');

        if (false !== strpos($normalized, '/zb_system/')) {
            return true;
        }
        // 爬虫策略文件始终可读，不记录命中，也不参与自动屏蔽。
        if (in_array(strtolower(basename($normalized)), array('robots.txt', 'llms.txt'), true)) {
            return true;
        }
        // 后台入口常见的全路径入口（zb_system/cmd.php 等）已由上面的判断覆盖。
        $extension = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
        if ('' !== $extension && in_array($extension, self::$staticExtensions, true)) {
            return true;
        }

        return false;
    }

    private static function pathFromUri(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || '' === $path) {
            $path = '/';
        }

        return urldecode($path);
    }

    private static function queryFromUri(string $uri): string
    {
        $query = parse_url($uri, PHP_URL_QUERY);
        if (is_string($query)) {
            return $query;
        }

        return isset($_SERVER['QUERY_STRING']) ? (string) $_SERVER['QUERY_STRING'] : '';
    }

    private static function requestHeaders(): array
    {
        $keys = array(
            'HTTP_USER_AGENT', 'HTTP_FROM', 'HTTP_X_SCANNER', 'HTTP_SEC_CH_UA',
            'HTTP_X_OPERAMINI_PHONE_UA', 'HTTP_X_DEVICE_USER_AGENT', 'HTTP_X_ORIGINAL_USER_AGENT',
            'HTTP_X_SKYFIRE_PHONE', 'HTTP_X_BOLT_PHONE_UA', 'HTTP_DEVICE_STOCK_UA',
            'HTTP_X_UCBROWSER_DEVICE_UA',
        );
        $headers = array();
        foreach ($keys as $key) {
            if (isset($_SERVER[$key]) && is_scalar($_SERVER[$key])) {
                $headers[$key] = (string) $_SERVER[$key];
            }
        }

        return $headers;
    }
}
