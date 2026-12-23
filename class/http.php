<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

final class Http_2565_crawlmonitor
{
    public static function post(string $url, string $body, array $headers = array(), int $timeout = 15): array
    {
        return self::request('POST', $url, $body, $headers, $timeout, 0);
    }

    public static function get(string $url, int $timeout = 6, int $maxRedirects = 0): array
    {
        return self::request('GET', $url, '', array(), $timeout, $maxRedirects);
    }

    private static function request(string $method, string $url, string $body, array $headers, int $timeout, int $maxRedirects): array
    {
        $out = array('ok' => false, 'code' => 0, 'body' => '', 'error' => '');
        if ('' === $url) {
            $out['error'] = '请求地址为空';
            return $out;
        }
        $timeout = max(1, $timeout);
        $core = '\\Network';
        if (!class_exists($core) || !method_exists($core, 'Create')) {
            $out['error'] = 'Z-Blog Network 组件不可用';
            return $out;
        }
        $hasAgent = false;
        foreach ($headers as $header) {
            if (is_string($header) && 0 === stripos($header, 'User-Agent:')) {
                $hasAgent = true;
                break;
            }
        }
        if (!$hasAgent) {
            $headers[] = 'User-Agent: 2565-CrawlMonitor-ZBlog/1.0';
        }
        try {
            $http = $core::Create();
            if (!is_object($http)) {
                $out['error'] = 'Z-Blog Network 无法发送请求';
                return $out;
            }
            $http->open($method, $url);
            /*
             * Z-Blog's Network__curl::send() unconditionally turns off TLS peer
             * verification, and its non-curl transports also hard-code
             * verify_peer=false. Re-use the cURL handle owned by Network, but
             * set the verification options before executing it. The other
             * transports are intentionally not used because they cannot send
             * HTTPS safely in this Z-Blog version.
             */
            $ch = is_a($http, 'Network__curl') ? $http->ch : null;
            if (!is_object($ch)) {
                $out['error'] = 'PHP cURL 扩展未启用，无法安全发送请求';
                return $out;
            }
            $options = array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_FOLLOWLOCATION => $maxRedirects > 0,
                CURLOPT_MAXREDIRS => $maxRedirects,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => $headers,
            );
            if ('POST' === $method) {
                $options[CURLOPT_POST] = true;
                $options[CURLOPT_POSTFIELDS] = $body;
            }
            curl_setopt_array($ch, $options);
            $raw = curl_exec($ch);
            $out['code'] = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if (false === $raw) {
                $out['error'] = (string) curl_error($ch);
                if ('' === $out['error']) {
                    $out['error'] = '请求未完成';
                }
                return $out;
            }
            $out['ok'] = $out['code'] > 0;
            $out['body'] = (string) $raw;
            if (!$out['ok']) {
                $out['error'] = '请求超时或连接失败';
            }
        } catch (\Throwable $e) {
            $out['error'] = $e->getMessage();
        }
        return $out;
    }
}
