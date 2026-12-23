<?php

if (!defined('ZBP_PATH')) {
    exit;
}

if (defined('WCM_ZB_PUSH_CLIENT_LOADED')) {
    return;
}
define('WCM_ZB_PUSH_CLIENT_LOADED', true);

require_once __DIR__ . '/push-store.php';

if (!defined('WCM_ZB_PUSH_HTTP_TIMEOUT')) {
    define('WCM_ZB_PUSH_HTTP_TIMEOUT', 15);
}

function wcm_zb_push_http_post_2565_crawlmonitor(string $url, string $body, array $headers = array(), $timeout = null): array
{
    $timeout = ($timeout === null) ? (int) WCM_ZB_PUSH_HTTP_TIMEOUT : (int) $timeout;
    if ($timeout < 1) {
        $timeout = 15;
    }

    if (!class_exists('\\WCM\\Http_2565_crawlmonitor') || !method_exists('\\WCM\\Http_2565_crawlmonitor', 'post')) {
        return array('ok' => false, 'code' => 0, 'body' => '', 'error' => 'WCM HTTP 客户端不可用');
    }

    try {
        $response = \WCM\Http_2565_crawlmonitor::post($url, $body, $headers, $timeout);
    } catch (\Throwable $e) {
        return array('ok' => false, 'code' => 0, 'body' => '', 'error' => $e->getMessage());
    }

    if (!is_array($response)) {
        return array('ok' => false, 'code' => 0, 'body' => '', 'error' => 'HTTP 响应无效');
    }

    $code = isset($response['code']) ? (int) $response['code'] : 0;
    $body = isset($response['body']) ? (string) $response['body'] : '';
    $error = isset($response['error']) ? (string) $response['error'] : '';

    // \WCM\Http_2565_crawlmonitor 的 ok 表示“拿到响应”；这里恢复本函数的原语义：仅 2xx 算成功。
    return array(
        'ok'    => ($code >= 200 && $code < 300),
        'code'  => $code,
        'body'  => $body,
        'error' => $error,
    );
}

function wcm_zb_push_normalize_http_response_2565_crawlmonitor($response): array
{
    if (!is_array($response)) {
        return array('ok' => false, 'code' => 0, 'body' => '', 'error' => 'HTTP 响应无效');
    }

    $code = isset($response['code']) ? (int) $response['code'] : 0;
    $body = isset($response['body']) ? (string) $response['body'] : '';
    $error = isset($response['error']) ? (string) $response['error'] : '';
    $ok = isset($response['ok']) ? (bool) $response['ok'] : ($code >= 200 && $code < 300);

    return array('ok' => $ok, 'code' => $code, 'body' => $body, 'error' => $error);
}

function wcm_zb_push_parse_baidu_response_2565_crawlmonitor($response): array
{
    $response = wcm_zb_push_normalize_http_response_2565_crawlmonitor($response);
    $code = $response['code'];
    $body = trim($response['body']);

    if ('' !== $response['error']) {
        return array('status' => 'failed', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($response['error'], 1000), 'http_code' => $code);
    }

    if ($code < 200 || $code >= 300) {
        return array(
            'status'    => 'failed',
            'message'   => wcm_zb_push_plain_text_2565_crawlmonitor('HTTP ' . $code . ('' !== $body ? ': ' . $body : ''), 1000),
            'http_code' => $code,
        );
    }

    $data = json_decode($body, true);

    if (!is_array($data)) {
        return array(
            'status'    => 'failed',
            'message'   => wcm_zb_push_plain_text_2565_crawlmonitor('HTTP ' . $code . '：返回内容无法解析：' . $body, 1000),
            'http_code' => $code,
        );
    }

    $is_error = false;
    if (isset($data['success']) && (int) $data['success'] < 1) {
        $is_error = true;
    }
    if (isset($data['error']) && '' !== (string) $data['error'] && '0' !== (string) $data['error']) {
        $is_error = true;
    }

    if ($is_error) {
        $detail = array();
        foreach (array('message', 'not_same_site', 'not_valid') as $key) {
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

        return array('status' => 'failed', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($message, 1000), 'http_code' => $code);
    }

    return array('status' => 'success', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($body, 1000), 'http_code' => $code);
}

function wcm_zb_push_parse_bing_response_2565_crawlmonitor($response): array
{
    $response = wcm_zb_push_normalize_http_response_2565_crawlmonitor($response);
    $code = $response['code'];
    $body = trim($response['body']);

    if ('' !== $response['error']) {
        return array('status' => 'failed', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($response['error'], 1000), 'http_code' => $code);
    }

    if ($code < 200 || $code >= 300) {
        return array(
            'status'    => 'failed',
            'message'   => wcm_zb_push_plain_text_2565_crawlmonitor('HTTP ' . $code . ('' !== $body ? ': ' . $body : ''), 1000),
            'http_code' => $code,
        );
    }

    $data = json_decode($body, true);
    if (is_array($data) && (!empty($data['ErrorCode']) || !empty($data['Message']))) {
        $message = 'HTTP ' . $code . ': ErrorCode '
            . (isset($data['ErrorCode']) ? (string) $data['ErrorCode'] : '0')
            . ': ' . (isset($data['Message']) ? (string) $data['Message'] : '');

        return array('status' => 'failed', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($message, 1000), 'http_code' => $code);
    }

    return array('status' => 'success', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($body, 1000), 'http_code' => $code);
}

function wcm_zb_push_baidu_2565_crawlmonitor(string $site_url, string $token, string $url): array
{
    // 百度要求 site 值保持原样（不编码），接口沿用 HTTP。
    $endpoint = 'http://data.zz.baidu.com/urls?site=' . $site_url . '&token=' . rawurlencode($token);
    $response = wcm_zb_push_http_post_2565_crawlmonitor($endpoint, $url, array('Content-Type: text/plain'));

    return wcm_zb_push_parse_baidu_response_2565_crawlmonitor($response);
}

function wcm_zb_push_bing_2565_crawlmonitor(string $site_url, string $key, string $url): array
{
    $base = rtrim($site_url, '/');
    $attempts = array($base . '/', $base);
    $messages = array();
    $last_code = 0;

    foreach ($attempts as $candidate) {
        $endpoint = 'https://ssl.bing.com/webmaster/api.svc/json/SubmitUrl?apikey=' . rawurlencode($key);
        $payload = json_encode(array('siteUrl' => $candidate, 'url' => $url));

        if (!is_string($payload)) {
            return array('status' => 'failed', 'message' => '无法编码 Bing 请求', 'http_code' => 0);
        }

        $response = wcm_zb_push_http_post_2565_crawlmonitor(
            $endpoint,
            $payload,
            array(
                'Content-Type: application/json; charset=utf-8',
                'Accept: application/json',
                'charset: utf-8',
            )
        );
        $result = wcm_zb_push_parse_bing_response_2565_crawlmonitor($response);
        $last_code = (int) $result['http_code'];

        if ('success' === $result['status']) {
            return $result;
        }

        $messages[] = 'siteUrl=' . $candidate . ': ' . $result['message'];
    }

    return array(
        'status'    => 'failed',
        'message'   => wcm_zb_push_plain_text_2565_crawlmonitor(implode(' | ', $messages), 1000),
        'http_code' => $last_code,
    );
}
