<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

abstract class PolicyFile
{
    const MAX_READ_BYTES = 1048576;

    abstract public static function key(): string;

    abstract public static function filename(): string;

    abstract public static function generate(): string;

    abstract public static function analyze(string $content = ''): array;

    public static function isEnabled(): bool
    {
        return (bool) Settings::get(static::key() . '_enabled', true);
    }

    public static function isLicensed(): bool
    {
        return wcm_zb_license_is_valid();
    }

    public static function editableContent(): string
    {
        $saved = Settings::get(static::key() . '_content', '');

        if (is_string($saved) && '' !== trim($saved)) {
            return $saved;
        }

        return static::generate();
    }

    public static function content(): string
    {
        return static::isEnabled() ? static::editableContent() : '';
    }

    public static function path(): string
    {
        global $zbp;

        if (!is_object($zbp) || empty($zbp->path)) {
            return '';
        }

        return rtrim((string) $zbp->path, '/\\') . '/' . static::filename();
    }

    public static function url(): string
    {
        global $zbp;

        if (!is_object($zbp) || empty($zbp->host)) {
            return '';
        }

        return rtrim((string) $zbp->host, '/') . '/' . static::filename();
    }

    public static function isManaged(): bool
    {
        $path = static::path();
        $hash = (string) Settings::get(static::key() . '_file_hash', '');

        return '' !== $hash && '' !== $path && is_file($path) && hash_file('sha256', $path) === $hash;
    }

    public static function sync(): array
    {
        $key = static::key();
        $path = static::path();
        $out = array('status' => 'error', 'message' => '', 'path' => $path, 'backup' => '');

        if ('' === $path) {
            $out['message'] = '无法确定站点根目录，未写入 ' . static::filename() . '。';

            return $out;
        }

        if (!static::isLicensed() || !static::isEnabled()) {
            return static::removeOwned();
        }

        $content = static::editableContent();
        if ('' === trim($content)) {
            $out['message'] = static::filename() . ' 内容为空，未写入文件。';

            return $out;
        }

        if (!is_file($path)) {
            return static::writeFile($content);
        }

        $current = @file_get_contents($path);
        if (!is_string($current)) {
            $out['message'] = '无法读取 ' . static::filename() . '，请检查文件权限。';

            return $out;
        }

        if ($current === $content) {
            $out['status'] = static::isManaged() ? 'unchanged' : 'external';

            return $out;
        }

        if (static::isManaged()) {
            return static::writeFile($content);
        }

        $out['status'] = 'conflict';
        $out['message'] = '站点根目录已有 ' . static::filename() . '，内容与插件不同，未覆盖。'
            . '请确认后使用「备份并覆盖」。';

        return $out;
    }

    // 只删哈希仍对得上的文件，手工改过的不动。
    public static function removeOwned(): array
    {
        $key = static::key();
        $path = static::path();
        $hash = (string) Settings::get($key . '_file_hash', '');
        $out = array('status' => 'none', 'message' => '', 'path' => $path, 'backup' => '');

        if ('' === $hash) {
            return $out;
        }

        if ('' !== $path && is_file($path)) {
            $current = @file_get_contents($path);

            if (!is_string($current) || hash('sha256', $current) !== $hash) {
                $out['status'] = 'external';
                $out['message'] = '原有的 ' . static::filename() . ' 已不是插件写入的内容，未删除。';

                return $out;
            }

            if (!@unlink($path)) {
                $out['message'] = '无法删除 ' . static::filename() . '，请检查站点根目录的写入权限。';

                return $out;
            }
        }

        Settings::update(array($key . '_file_hash' => ''));
        $out['status'] = 'removed';

        return $out;
    }

    // 先备份，再写入当前内容。
    public static function overwrite(): array
    {
        $path = static::path();
        $out = array('status' => 'error', 'message' => '', 'path' => $path, 'backup' => '');

        if (!static::isLicensed()) {
            $out['message'] = '授权无效，不能覆盖 ' . static::filename() . '。';

            return $out;
        }

        if (!static::isEnabled()) {
            $out['message'] = '请先启用 ' . static::filename() . '，再覆盖物理文件。';

            return $out;
        }

        if ('' === $path) {
            $out['message'] = '无法确定站点根目录，未写入 ' . static::filename() . '。';

            return $out;
        }

        $content = static::editableContent();
        if ('' === trim($content)) {
            $out['message'] = static::filename() . ' 内容为空，未写入文件。';

            return $out;
        }

        if (!is_file($path)) {
            return static::writeFile($content);
        }

        $backup = $path . '.bak-' . date('Ymd-His');
        $suffix = 1;
        while (is_file($backup)) {
            $backup = $path . '.bak-' . date('Ymd-His') . '-' . $suffix++;
        }

        if (!@copy($path, $backup)) {
            $out['message'] = '无法备份 ' . static::filename() . '，未覆盖原文件。';

            return $out;
        }

        $result = static::writeFile($content);
        $result['backup'] = $backup;

        return $result;
    }

    public static function maintain(bool $admin = false): void
    {
        try {
            $key = static::key();
            $hash = (string) Settings::get($key . '_file_hash', '');

            if (!static::isLicensed() || !static::isEnabled()) {
                if ('' !== $hash) {
                    static::removeOwned();
                }

                return;
            }

            $path = static::path();
            if ('' === $path) {
                return;
            }

            if (!is_file($path)) {
                static::sync();

                return;
            }

            if ('' !== $hash && hash_file('sha256', $path) !== $hash) {
                return;
            }

            if ($admin) {
                static::sync();
            }
        } catch (\Throwable $e) {
            // 物理文件同步失败不能影响页面。
        }
    }

    protected static function writeFile(string $content): array
    {
        $path = static::path();
        $out = array('status' => 'error', 'message' => '', 'path' => $path, 'backup' => '');

        $bytes = @file_put_contents($path, $content, LOCK_EX);
        if (false === $bytes) {
            $error = error_get_last();
            $out['message'] = '无法写入 ' . static::filename() . '，请检查站点根目录的写入权限。';
            if (is_array($error) && !empty($error['message'])) {
                $out['message'] .= '（' . $error['message'] . '）';
            }

            return $out;
        }

        Settings::update(array(static::key() . '_file_hash' => hash('sha256', $content)));
        $out['status'] = 'written';

        return $out;
    }

    public static function clearScan(): void
    {
        global $zbp;

        if (!is_object($zbp) || !method_exists($zbp, 'Config') || !method_exists($zbp, 'SaveConfig')) {
            return;
        }

        $config = $zbp->Config('2565_crawlmonitor');
        if (!is_object($config)) {
            return;
        }

        $name = static::key() . '_scan';
        unset($config->$name);
        $zbp->SaveConfig('2565_crawlmonitor');
    }

    public static function lastScan(): ?array
    {
        global $zbp;

        if (!is_object($zbp) || !method_exists($zbp, 'Config')) {
            return null;
        }

        $config = $zbp->Config('2565_crawlmonitor');
        $name = static::key() . '_scan';
        if (!is_object($config) || !isset($config->$name) || !is_string($config->$name)) {
            return null;
        }

        $scan = json_decode($config->$name, true);
        if (!is_array($scan) || empty($scan['result']) || !is_array($scan['result'])) {
            return null;
        }

        $scan['cached'] = true;

        return $scan;
    }

    public static function scan(): array
    {
        global $zbp;

        try {
            $result = static::fetchCurrent();
        } catch (\Throwable $e) {
            $result = array(
                'url' => static::url(),
                'exists' => false,
                'status' => 0,
                'content' => '',
                'error' => $e->getMessage(),
                'checked_at' => gmdate('c'),
                'physical_path' => static::path(),
                'physical_exists' => is_file(static::path()),
                'physical_content' => '',
                'local_content' => static::content(),
                'matches_local' => false,
                'conflict' => true,
                'conflict_reasons' => array('unreachable'),
                'analysis' => null,
            );
        }

        $scan = array('result' => $result, 'fetched_at' => time());

        if (is_object($zbp) && method_exists($zbp, 'Config') && method_exists($zbp, 'SaveConfig')) {
            $config = $zbp->Config('2565_crawlmonitor');
            if (is_object($config)) {
                $name = static::key() . '_scan';
                $config->$name = json_encode($scan, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $zbp->SaveConfig('2565_crawlmonitor');
            }
        }

        return $scan;
    }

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

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_USERAGENT => '2565-CrawlMonitor',
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_ENCODING => '',
            ));
            $body = curl_exec($ch);
            $out['status'] = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if (false === $body) {
                $out['error'] = curl_error($ch);
            } elseif ($out['status'] > 0) {
                $out['ok'] = true;
                $out['body'] = substr((string) $body, 0, self::MAX_READ_BYTES);
            }
            curl_close($ch);
        } else {
            $context = stream_context_create(array('http' => array(
                'method' => 'GET',
                'timeout' => 6,
                'user_agent' => '2565-CrawlMonitor',
                'ignore_errors' => true,
            )));
            $body = @file_get_contents($url, false, $context);
            if (false === $body) {
                $error = error_get_last();
                $out['error'] = is_array($error) && !empty($error['message']) ? $error['message'] : '请求失败';
            } else {
                if (isset($http_response_header) && is_array($http_response_header)) {
                    foreach ($http_response_header as $header) {
                        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $match)) {
                            $out['status'] = (int) $match[1];
                        }
                    }
                }
                $out['ok'] = $out['status'] > 0;
                $out['body'] = substr((string) $body, 0, self::MAX_READ_BYTES);
            }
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
