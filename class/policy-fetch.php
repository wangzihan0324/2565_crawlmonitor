<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

trait PolicyFileFetch_2565_crawlmonitor
{
    public static function fetchCurrent(): array
    {
        $url = static::url();
        $path = static::path();
        $physical = '' !== $path && is_file($path);
        $physicalRaw = '';
        if ($physical && is_readable($path)) {
            $read = @file_get_contents($path, false, null, 0, self::MAX_READ_BYTES);
            if (is_string($read)) {
                $physicalRaw = $read;
            }
        }

        $result = array(
            'url' => $url,
            'exists' => false,
            'status' => 0,
            'content' => '',
            'error' => '',
            'note' => '',
            'checked_at' => gmdate('c'),
            'physical_path' => $path,
            'physical_exists' => $physical,
            'physical_content' => $physicalRaw,
            'local_content' => static::content(),
            'matches_local' => false,
            'conflict' => false,
            'conflict_reasons' => array(),
            'analysis' => null,
        );

        $response = static::request($url);
        $reasons = array();

        if ('' !== $response['note']) {
            $result['note'] = $response['note'];
        }

        if (!$response['ok']) {
            $result['error'] = $response['error'];
            $reasons[] = 'unreachable';
            $result['conflict_reasons'] = $reasons;
            $result['conflict'] = true;

            return $result;
        }

        $result['status'] = (int) $response['status'];
        $result['content'] = (string) $response['body'];
        $result['exists'] = $result['status'] >= 200 && $result['status'] < 300
            && '' !== trim($result['content']);
        $result['matches_local'] = static::normalize($result['local_content']) === static::normalize($result['content']);

        if ($result['exists']) {
            $result['analysis'] = static::analyze($result['content']);
        }

        if (!static::isEnabled() && $result['exists']) {
            $reasons[] = 'disabled_but_served';
        }
        if (!static::isLicensed() && $result['exists']) {
            $reasons[] = 'license_invalid_but_served';
        }
        if (static::isEnabled() && '' !== trim($result['local_content']) && !$result['exists']) {
            $reasons[] = 'not_served';
        }
        if (
            static::isEnabled() && '' !== trim($result['local_content']) && $result['exists']
            && !$result['matches_local']
        ) {
            $reasons[] = 'remote_content_differs';
        }

        $result['conflict_reasons'] = $reasons;
        $result['conflict'] = !empty($reasons);

        return $result;
    }

    private static function request(string $url): array
    {
        $out = array('ok' => false, 'status' => 0, 'body' => '', 'error' => '', 'note' => '');

        if (!preg_match('#^https?://#i', $url)) {
            $out['error'] = '站点地址无效';

            return $out;
        }

        if ('cli-server' === PHP_SAPI) {
            $fallback = static::localFallback($url);
            if (null !== $fallback) {
                return $fallback;
            }
        }

        $response = \WCM\Http_2565_crawlmonitor::get($url, 6, 3);
        $out['status'] = (int) $response['code'];

        if ($out['status'] > 0) {
            $out['ok'] = true;
            $out['body'] = substr((string) $response['body'], 0, self::MAX_READ_BYTES);
        } else {
            $out['error'] = (string) $response['error'];
        }

        if ('' === $out['error'] && !$out['ok']) {
            $out['error'] = '请求超时或连接失败';
        }

        return $out;
    }

    private static function localFallback(string $url): ?array
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (!in_array($host, array('localhost', '127.0.0.1', '::1', '[::1]'), true)) {
            return null;
        }

        $path = static::path();
        if ('' === $path) {
            return null;
        }

        if (!is_file($path)) {
            return array(
                'ok' => true,
                'status' => 404,
                'body' => '',
                'error' => '',
                'note' => '本地 PHP 开发服务器无法在请求中访问自身，已按物理文件不存在返回 404。',
            );
        }

        $body = @file_get_contents($path, false, null, 0, self::MAX_READ_BYTES);

        return array(
            'ok' => true,
            'status' => is_string($body) ? 200 : 500,
            'body' => is_string($body) ? $body : '',
            'error' => '',
            'note' => '本地 PHP 开发服务器无法在请求中访问自身，已改为读取物理文件。',
        );
    }

    private static function normalize(string $content): string
    {
        $content = str_replace(array("\r\n", "\r"), "\n", $content);

        return trim($content);
    }

    protected static function sitemapUrl(): string
    {
        global $zbp;

        if (!is_object($zbp) || empty($zbp->path) || empty($zbp->host)) {
            return '';
        }
        if (!is_file(rtrim((string) $zbp->path, '/\\') . '/sitemap.xml')) {
            return '';
        }

        return rtrim((string) $zbp->host, '/') . '/sitemap.xml';
    }
}
