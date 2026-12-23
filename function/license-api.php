<?php

if (!defined('ZBP_PATH')) {
    exit;
}

function wcm_zb_license_api_base_2565_crawlmonitor(): string
{
    $default = 'https://www.2565.cn';
    $base = '';

    $settings = wcm_zb_settings_2565_crawlmonitor();
    if (is_array($settings) && isset($settings['license_api_base']) && is_scalar($settings['license_api_base'])) {
        $base = trim((string) $settings['license_api_base']);
    }

    if ('' === $base) {
        $config = wcm_zb_license_config_2565_crawlmonitor();
        if (null !== $config) {
            $value = $config->license_api_base;
            if (is_scalar($value)) {
                $base = trim((string) $value);
            }
        }
    }

    if ('' === $base) {
        $base = $default;
    }

    $base = rtrim($base, '/');
    $parts = @parse_url($base);
    $scheme = is_array($parts) && isset($parts['scheme']) ? strtolower((string) $parts['scheme']) : '';
    $host = is_array($parts) && isset($parts['host']) ? strtolower((string) $parts['host']) : '';
    $localHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])
        || !in_array($scheme, ['http', 'https'], true)
        || ('http' === $scheme && !$localHost)) {
        $base = $default;
    }

    return $base;
}

function wcm_zb_license_site_host_2565_crawlmonitor(): string
{
    $candidates = [];

    if (isset($_SERVER['HTTP_HOST'])) {
        $candidates[] = $_SERVER['HTTP_HOST'];
    }
    if (isset($_SERVER['SERVER_NAME'])) {
        $candidates[] = $_SERVER['SERVER_NAME'];
    }

    global $zbp;
    if (is_object($zbp) && isset($zbp->host)) {
        $candidates[] = $zbp->host;
    }

    foreach ($candidates as $candidate) {
        if (!is_scalar($candidate)) {
            continue;
        }

        $candidate = trim((string) $candidate);
        if ('' === $candidate) {
            continue;
        }

        if (false !== strpos($candidate, '://')) {
            $parts = @parse_url($candidate);
            if (!is_array($parts) || empty($parts['host'])) {
                continue;
            }
            $host = $parts['host'];
            if (isset($parts['port'])) {
                $host .= ':' . $parts['port'];
            }
        } else {
            $parts = preg_split('/[\/?#]/', $candidate, 2);
            $host = is_array($parts) && isset($parts[0]) ? trim($parts[0]) : '';
        }

        if ('' === $host) {
            continue;
        }

        // 主机名 / IPv4 / [IPv6]，可选端口。
        if (!preg_match('/^(?:\[[0-9a-fA-F:.]+\]|[A-Za-z0-9._-]+)(?::[0-9]{1,5})?$/', $host)) {
            continue;
        }

        return $host;
    }

    return '';
}

function wcm_zb_license_http_post_2565_crawlmonitor(string $url, string $body): array
{
    $result = ['ok' => false, 'http_code' => 0, 'body' => '', 'error' => ''];

    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
        'Cache-Control: no-store',
    ];

    try {
        $response = \WCM\Http_2565_crawlmonitor::post($url, $body, $headers, 8);
    } catch (\Throwable $e) {
        $result['error'] = trim((string) $e->getMessage());
        if ('' === $result['error']) {
            $result['error'] = '请求未完成';
        }

        return $result;
    }

    if (!is_array($response)) {
        $result['error'] = 'HTTP 请求未返回有效结果';

        return $result;
    }

    $result['ok'] = !empty($response['ok']);
    $result['http_code'] = isset($response['code']) ? (int) $response['code'] : 0;
    $result['body'] = isset($response['body']) ? (string) $response['body'] : '';
    $result['error'] = isset($response['error']) ? trim((string) $response['error']) : '';

    if (!$result['ok'] && '' === $result['error']) {
        $result['error'] = '请求未完成';
    }

    return $result;
}

function wcm_zb_license_extract_message_2565_crawlmonitor(array $data, string $default): string
{
    $candidate = '';

    if (isset($data['message']) && is_scalar($data['message'])) {
        $candidate = (string) $data['message'];
    } elseif (isset($data['msg']) && is_scalar($data['msg'])) {
        $candidate = (string) $data['msg'];
    } elseif (isset($data['error'])) {
        if (is_array($data['error']) && isset($data['error']['message']) && is_scalar($data['error']['message'])) {
            $candidate = (string) $data['error']['message'];
        } elseif (is_scalar($data['error'])) {
            $candidate = (string) $data['error'];
        }
    }

    $candidate = trim(str_replace(["\r\n", "\r", "\n"], ' ', $candidate));

    return '' === $candidate ? $default : wcm_zb_license_excerpt_2565_crawlmonitor($candidate, 500);
}

function wcm_zb_license_excerpt_2565_crawlmonitor(string $text, int $max = 300): string
{
    $text = trim($text);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max, 'UTF-8');
    }

    return substr($text, 0, $max);
}
