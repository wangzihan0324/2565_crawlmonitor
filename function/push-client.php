<?php

if (!defined('ZBP_PATH')) {
    exit;
}

if (defined('WCM_ZB_PUSH_CLIENT_LOADED')) {
    return;
}
define('WCM_ZB_PUSH_CLIENT_LOADED', true);

require_once __DIR__ . '/push-store.php';

require_once __DIR__ . '/../class/settings.php';

if (!defined('WCM_ZB_PUSH_HTTP_TIMEOUT')) {
    define('WCM_ZB_PUSH_HTTP_TIMEOUT', 15);
}

function wcm_zb_push_http_post_2565_crawlmonitor(string $url, string $body, array $headers = [], $timeout = null): array
{
    $timeout = (null === $timeout) ? (int) WCM_ZB_PUSH_HTTP_TIMEOUT : (int) $timeout;
    if ($timeout < 1) {
        $timeout = 15;
    }

    if (!class_exists('\\WCM\\Http_2565_crawlmonitor') || !method_exists('\\WCM\\Http_2565_crawlmonitor', 'post')) {
        return ['ok' => false, 'code' => 0, 'body' => '', 'error' => 'WCM HTTP 客户端不可用'];
    }

    try {
        $response = \WCM\Http_2565_crawlmonitor::post($url, $body, $headers, $timeout);
    } catch (\Throwable $e) {
        return ['ok' => false, 'code' => 0, 'body' => '', 'error' => $e->getMessage()];
    }

    if (!is_array($response)) {
        return ['ok' => false, 'code' => 0, 'body' => '', 'error' => 'HTTP 响应无效'];
    }

    $code = isset($response['code']) ? (int) $response['code'] : 0;
    $body = isset($response['body']) ? (string) $response['body'] : '';
    $error = isset($response['error']) ? (string) $response['error'] : '';

    // \WCM\Http_2565_crawlmonitor 的 ok 表示“拿到响应”；这里恢复本函数的原语义：仅 2xx 算成功。
    return [
        'ok'    => ($code >= 200 && $code < 300),
        'code'  => $code,
        'body'  => $body,
        'error' => $error,
    ];
}

function wcm_zb_push_normalize_http_response_2565_crawlmonitor($response): array
{
    if (!is_array($response)) {
        return ['ok' => false, 'code' => 0, 'body' => '', 'error' => 'HTTP 响应无效'];
    }

    $code = isset($response['code']) ? (int) $response['code'] : 0;
    $body = isset($response['body']) ? (string) $response['body'] : '';
    $error = isset($response['error']) ? (string) $response['error'] : '';
    $ok = isset($response['ok']) ? (bool) $response['ok'] : ($code >= 200 && $code < 300);

    return ['ok' => $ok, 'code' => $code, 'body' => $body, 'error' => $error];
}

function wcm_zb_push_parse_baidu_response_2565_crawlmonitor($response): array
{
    $response = wcm_zb_push_normalize_http_response_2565_crawlmonitor($response);
    $code = $response['code'];
    $body = trim($response['body']);

    if ('' !== $response['error']) {
        return ['status' => 'failed', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($response['error'], 1000), 'http_code' => $code];
    }

    if ($code < 200 || $code >= 300) {
        return [
            'status'    => 'failed',
            'message'   => wcm_zb_push_plain_text_2565_crawlmonitor('HTTP ' . $code . ('' !== $body ? ': ' . $body : ''), 1000),
            'http_code' => $code,
        ];
    }

    $data = json_decode($body, true);

    if (!is_array($data)) {
        return [
            'status'    => 'failed',
            'message'   => wcm_zb_push_plain_text_2565_crawlmonitor('HTTP ' . $code . '：返回内容无法解析：' . $body, 1000),
            'http_code' => $code,
        ];
    }

    $is_error = false;
    if (isset($data['success']) && (int) $data['success'] < 1) {
        $is_error = true;
    }
    if (isset($data['error']) && '' !== (string) $data['error'] && '0' !== (string) $data['error']) {
        $is_error = true;
    }

    if ($is_error) {
        $detail = [];
        foreach (['message', 'not_same_site', 'not_valid'] as $key) {
            if (!isset($data[$key])) {
                continue;
            }

            if (is_array($data[$key])) {
                $value = trim(implode(', ', array_map('strval', $data[$key])));
            } elseif (is_scalar($data[$key])) {
                $value = trim((string) $data[$key]);
            } else {
                $value = '';
            }

            if ('' !== $value) {
                $detail[] = $value;
            }
        }

        if (isset($data['error']) && '' !== (string) $data['error']) {
            array_unshift($detail, 'error ' . (string) $data['error']);
        }

        $message = 'HTTP ' . $code . ': ' . (count($detail) > 0 ? implode('; ', $detail) : 'success=0');

        return ['status' => 'failed', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($message, 1000), 'http_code' => $code];
    }

    return ['status' => 'success', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($body, 1000), 'http_code' => $code];
}

function wcm_zb_push_parse_indexnow_response_2565_crawlmonitor($response): array
{
    $response = wcm_zb_push_normalize_http_response_2565_crawlmonitor($response);
    $code = $response['code'];
    $body = trim($response['body']);

    if ('' !== $response['error'] || $code <= 0) {
        $error = '' !== $response['error'] ? $response['error'] : '网络请求失败';

        return [
            'status'    => 'failed',
            'message'   => wcm_zb_push_plain_text_2565_crawlmonitor('IndexNow 请求失败：' . $error, 1000),
            'http_code' => $code,
        ];
    }

    if ($code < 200 || $code >= 300) {
        return [
            'status'    => 'failed',
            'message'   => wcm_zb_push_plain_text_2565_crawlmonitor('HTTP ' . $code . ('' !== $body ? ': ' . $body : ''), 1000),
            'http_code' => $code,
        ];
    }

    // IndexNow 成功后常返回空 body，不能按 JSON 解析；2xx 即为成功。
    return [
        'status'    => 'success',
        'message'   => wcm_zb_push_plain_text_2565_crawlmonitor($body, 1000),
        'http_code' => $code,
    ];
}

function wcm_zb_push_baidu_2565_crawlmonitor(string $site_url, string $token, string $url): array
{
    // 百度要求 site 值保持原样（不编码），接口沿用 HTTP。
    $endpoint = 'http://data.zz.baidu.com/urls?site=' . $site_url . '&token=' . rawurlencode($token);
    $response = wcm_zb_push_http_post_2565_crawlmonitor($endpoint, $url, ['Content-Type: text/plain']);

    return wcm_zb_push_parse_baidu_response_2565_crawlmonitor($response);
}

function wcm_zb_push_indexnow_key_location_2565_crawlmonitor(string $site_url): string
{
    return rtrim($site_url, '/') . '/zb_users/plugin/2565_crawlmonitor/admin/indexnow-key.php';
}

function wcm_zb_push_indexnow_payload_2565_crawlmonitor(string $site_url, string $key, string $url): array
{
    $host = parse_url($site_url, PHP_URL_HOST);

    return [
        'host'        => is_string($host) ? $host : '',
        'key'         => $key,
        'keyLocation' => wcm_zb_push_indexnow_key_location_2565_crawlmonitor($site_url),
        'urlList'     => [$url],
    ];
}

function wcm_zb_push_indexnow_2565_crawlmonitor(string $site_url, string $key, string $url): array
{
    $key = trim($key);
    if ('' === $key) {
        return ['status' => 'failed', 'message' => 'IndexNow Key 为空，未提交', 'http_code' => 0];
    }
    if (!\WCM\Settings_2565_crawlmonitor::isIndexNowKeyValid($key)) {
        return ['status' => 'failed', 'message' => 'IndexNow Key 格式无效：需为 8–128 位字母、数字或连字符', 'http_code' => 0];
    }

    $site_url = rtrim(trim($site_url), '/');
    $payload = wcm_zb_push_indexnow_payload_2565_crawlmonitor($site_url, $key, $url);
    if ('' === $payload['host']) {
        return ['status' => 'failed', 'message' => '站点地址无效，无法确定 IndexNow host', 'http_code' => 0];
    }

    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($body)) {
        return ['status' => 'failed', 'message' => '无法编码 IndexNow 请求', 'http_code' => 0];
    }

    $response = wcm_zb_push_http_post_2565_crawlmonitor(
        'https://api.indexnow.org/indexnow',
        $body,
        [
            'Content-Type: application/json; charset=utf-8',
            'Accept: application/json, text/plain, */*',
        ],
    );

    return wcm_zb_push_parse_indexnow_response_2565_crawlmonitor($response);
}
