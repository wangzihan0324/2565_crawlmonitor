<?php

if (!defined('ZBP_PATH')) {
    exit;
}

function wcm_zb_license_software(): string
{
    return 'zblog';
}

function wcm_zb_license_user_center_url(): string
{
    return 'https://www.2565.cn/me/membership/license';
}

function wcm_zb_license_state(): array
{
    $raw = wcm_zb_license_read_stored();

    if (null === $raw) {
        return wcm_zb_license_default_state();
    }

    if (false === $raw) {
        $state = wcm_zb_license_default_state();
        $state['status'] = 'invalid';
        $state['message'] = '本地授权状态数据已损坏，请重新验证授权。';
        $state['last_error'] = $state['message'];

        return $state;
    }

    $state = wcm_zb_license_normalize_state($raw);

    // 每次读取都重新按 expires_at 判断是否过期，而不是只在验证时判断。
    return wcm_zb_license_apply_expiry($state);
}

function wcm_zb_license_verify(string $code): array
{
    $code = trim($code);
    $previous = wcm_zb_license_state();

    if ('' === $code) {
        $state = wcm_zb_license_failure_state('', '请输入授权码。', 'invalid', $previous);
        wcm_zb_license_write_state($state);

        return $state;
    }

    $url = wcm_zb_license_api_base() . '/api/v1/software-license/verify';
    $payload = array(
        'code'     => $code,
        'site'     => wcm_zb_license_site_host(),
        'software' => wcm_zb_license_software(),
    );

    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($body)) {
        $state = wcm_zb_license_temporary_error_state(
            $code,
            '授权校验失败：请求数据无法编码，请检查授权码后重试。',
            $previous
        );
        wcm_zb_license_write_state($state);

        return $state;
    }

    $response = wcm_zb_license_http_post($url, $body);

    if (empty($response['ok'])) {
        $detail = isset($response['error']) ? trim((string) $response['error']) : '';
        $message = '授权校验失败：无法连接授权服务器，请检查网络或授权接口地址后重试。';
        if ('' !== $detail) {
            $message = '授权校验失败：无法连接授权服务器（' . wcm_zb_license_excerpt($detail, 160)
                . '）。请检查网络或授权接口地址后重试。';
        }
        $state = wcm_zb_license_temporary_error_state($code, $message, $previous);
        wcm_zb_license_write_state($state);

        return $state;
    }

    $httpCode = isset($response['http_code']) ? (int) $response['http_code'] : 0;
    $decoded = json_decode((string) $response['body'], true);
    $jsonOk = (JSON_ERROR_NONE === json_last_error()) && is_array($decoded);

    if (!$jsonOk) {
        $message = $httpCode >= 400
            ? '授权校验失败：授权服务器返回 HTTP ' . $httpCode . '，且返回内容无法解析，请稍后重试。'
            : '授权校验失败：授权服务器返回的数据无法解析，请稍后重试。';
        $state = wcm_zb_license_temporary_error_state($code, $message, $previous);
        wcm_zb_license_write_state($state);

        return $state;
    }

    $httpOk = ($httpCode >= 200 && $httpCode < 300);
    $hasValid = array_key_exists('valid', $decoded);

    if (!$httpOk) {
        // 非 2xx 只算暂时错误，不据此撤销仍有效的旧授权。
        $serverMessage = wcm_zb_license_extract_message($decoded, '');
        $message = '授权校验失败：授权服务器返回 HTTP ' . $httpCode;
        if ('' !== $serverMessage) {
            $message .= '（' . wcm_zb_license_excerpt($serverMessage, 300) . '）';
        }
        $message .= '，请稍后重试。';
        $state = wcm_zb_license_temporary_error_state($code, $message, $previous);
        wcm_zb_license_write_state($state);

        return $state;
    }

    if (!$hasValid) {
        $state = wcm_zb_license_temporary_error_state(
            $code,
            '授权校验失败：授权服务器返回的数据缺少 valid 字段，请稍后重试。',
            $previous
        );
        wcm_zb_license_write_state($state);

        return $state;
    }

    $state = wcm_zb_license_state_from_api($decoded, $code, $previous);
    wcm_zb_license_write_state($state);

    return $state;
}

function wcm_zb_license_clear(): void
{
    global $zbp;

    if (!is_object($zbp) || !method_exists($zbp, 'Config') || !method_exists($zbp, 'SaveConfig')) {
        return;
    }

    $config = $zbp->Config('2565_crawlmonitor');
    if (!is_object($config)) {
        return;
    }

    unset($config->wcm_license);
    $zbp->SaveConfig('2565_crawlmonitor');
}

function wcm_zb_license_is_valid(): bool
{
    $state = wcm_zb_license_state();

    return !empty($state['valid']);
}

function wcm_zb_license_default_state(): array
{
    return array(
        'valid'        => false,
        'code'         => '',
        'status'       => 'unlicensed',
        'plan'         => '',
        'expires_at'   => null,
        'checked_at'   => 0,
        'message'      => '尚未验证授权。',
        'last_error'   => '',
        'last_success' => null,
    );
}

function wcm_zb_license_config()
{
    global $zbp;

    if (!is_object($zbp) || !method_exists($zbp, 'Config')) {
        return null;
    }

    $config = $zbp->Config('2565_crawlmonitor');

    return is_object($config) ? $config : null;
}

function wcm_zb_license_read_stored()
{
    $config = wcm_zb_license_config();
    if (null === $config) {
        return null;
    }

    $value = $config->wcm_license;

    if (null === $value || '' === $value) {
        return null;
    }
    if (is_array($value)) {
        return $value;
    }
    if (!is_string($value)) {
        return null;
    }

    $value = trim($value);
    if ('' === $value) {
        return null;
    }

    $decoded = json_decode($value, true);
    if (is_array($decoded)) {
        return $decoded;
    }

    return false;
}

function wcm_zb_license_write_state(array $state): bool
{
    global $zbp;

    if (!is_object($zbp) || !method_exists($zbp, 'Config') || !method_exists($zbp, 'SaveConfig')) {
        return false;
    }

    $config = $zbp->Config('2565_crawlmonitor');
    if (!is_object($config)) {
        return false;
    }

    $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) {
        return false;
    }

    $config->wcm_license = $json;
    $zbp->SaveConfig('2565_crawlmonitor');

    return true;
}

function wcm_zb_license_normalize_state($raw): array
{
    $state = wcm_zb_license_default_state();
    if (!is_array($raw)) {
        return $state;
    }

    $state['valid'] = wcm_zb_license_truthy(isset($raw['valid']) ? $raw['valid'] : false);
    $state['code'] = isset($raw['code']) ? wcm_zb_license_scalar_string($raw['code']) : '';

    $status = '';
    if (isset($raw['status']) && is_scalar($raw['status'])) {
        $status = trim((string) $raw['status']);
    }
    if ('' === $status) {
        $status = $state['valid'] ? 'active' : ('' === $state['code'] ? 'unlicensed' : 'invalid');
    }
    // valid=false 时不能留下 active/valid 这类会被界面误当成有效的状态。
    if (!$state['valid'] && in_array(strtolower($status), array('active', 'valid'), true)) {
        $status = 'invalid';
    }
    // 明确写出的失效/过期状态优先于可能残留的 valid=true。
    if (in_array(strtolower($status), array('expired', 'invalid', 'revoked'), true)) {
        $state['valid'] = false;
    }
    $state['status'] = $status;

    $state['plan'] = isset($raw['plan']) ? wcm_zb_license_scalar_string($raw['plan']) : '';

    $state['expires_at'] = null;
    foreach (array('expires_at', 'expiresAt') as $expiresKey) {
        if (!array_key_exists($expiresKey, $raw)) {
            continue;
        }
        $expiresValue = $raw[$expiresKey];
        if (is_scalar($expiresValue)) {
            $expiresValue = trim((string) $expiresValue);
            if ('' !== $expiresValue) {
                $state['expires_at'] = $expiresValue;
                break;
            }
        }
    }

    $state['checked_at'] = 0;
    if (isset($raw['checked_at'])) {
        $checked = $raw['checked_at'];
        if (is_int($checked)) {
            $state['checked_at'] = $checked;
        } elseif (is_float($checked)) {
            $state['checked_at'] = (int) $checked;
        } elseif (is_string($checked) && '' !== trim($checked)) {
            $parsedChecked = wcm_zb_license_parse_datetime($checked);
            if (null !== $parsedChecked) {
                $state['checked_at'] = $parsedChecked;
            }
        }
    }
    if ($state['checked_at'] < 0) {
        $state['checked_at'] = 0;
    }

    $message = isset($raw['message']) ? wcm_zb_license_scalar_string($raw['message']) : '';
    $state['message'] = '' !== $message
        ? $message
        : wcm_zb_license_default_message($state['valid'], $state['status']);
    $state['last_error'] = isset($raw['last_error'])
        ? wcm_zb_license_scalar_string($raw['last_error'])
        : '';

    if (isset($raw['last_success']) && is_array($raw['last_success'])) {
        $success = wcm_zb_license_normalize_state($raw['last_success']);
        if (!empty($success['valid'])) {
            $state['last_success'] = wcm_zb_license_snapshot($success);
        }
    }

    return $state;
}

// 每次读取都按 expires_at 重算，不能只信存储的 valid。
function wcm_zb_license_apply_expiry(array $state): array
{
    if (empty($state['valid'])) {
        return $state;
    }

    $expires = isset($state['expires_at']) ? $state['expires_at'] : null;
    if (null === $expires) {
        return $state;
    }

    $expires = trim((string) $expires);
    if ('' === $expires) {
        $state['expires_at'] = null;

        return $state;
    }

    $expiresAt = wcm_zb_license_parse_datetime($expires);
    if (null === $expiresAt) {
        $state['valid'] = false;
        $state['status'] = 'invalid';
        $state['message'] = '授权有效期无法识别，请重新验证授权。';
        $state['last_error'] = $state['message'];

        return $state;
    }

    if ($expiresAt <= time()) {
        $state['valid'] = false;
        $state['status'] = 'expired';
        $state['message'] = '授权已过期（' . $expires . '），请重新验证或续期。';
        $state['last_error'] = $state['message'];
    }

    return $state;
}

function wcm_zb_license_parse_datetime($value)
{
    if (is_int($value) || is_float($value)) {
        return (int) $value;
    }
    if (!is_string($value)) {
        return null;
    }

    $value = trim($value);
    if ('' === $value) {
        return null;
    }

    if (preg_match('/^-?\d+$/', $value)) {
        return (int) $value;
    }

    try {
        // API 的到期时间不带时区时按 UTC 解析，避免依赖服务器本地时区。
        $date = new DateTimeImmutable($value, new DateTimeZone('UTC'));

        return $date->getTimestamp();
    } catch (Exception $e) {
        return null;
    }
}

function wcm_zb_license_state_from_api(array $data, string $code, array $previous): array
{
    $valid = wcm_zb_license_truthy(isset($data['valid']) ? $data['valid'] : false);

    $status = '';
    if (isset($data['status']) && is_scalar($data['status'])) {
        $status = trim((string) $data['status']);
    }
    if ('' === $status) {
        $status = $valid ? 'active' : 'invalid';
    }
    if (!$valid && in_array(strtolower($status), array('active', 'valid'), true)) {
        $status = 'invalid';
    }
    if (in_array(strtolower($status), array('expired', 'invalid', 'revoked'), true)) {
        $valid = false;
    }

    $plan = isset($data['plan']) ? wcm_zb_license_scalar_string($data['plan']) : '';

    $expires = null;
    foreach (array('expiresAt', 'expires_at') as $expiresKey) {
        if (!array_key_exists($expiresKey, $data)) {
            continue;
        }
        $expiresValue = $data[$expiresKey];
        if (is_scalar($expiresValue)) {
            $expiresValue = trim((string) $expiresValue);
            if ('' !== $expiresValue) {
                $expires = $expiresValue;
                break;
            }
        }
    }

    $message = wcm_zb_license_extract_message($data, '');
    if ('' === $message) {
        if ($valid) {
            $message = '授权验证成功。';
        } elseif ('expired' === strtolower($status)) {
            $message = '授权已过期，请重新验证或续期。';
        } else {
            $message = '授权码无效或已失效。';
        }
    }

    $state = array(
        'valid'        => $valid,
        'code'         => $code,
        'status'       => $status,
        'plan'         => $plan,
        'expires_at'   => $expires,
        'checked_at'   => time(),
        'message'      => $message,
        'last_error'   => $valid ? '' : $message,
        'last_success' => null,
    );

    // 接口声称有效但已过期时，以本地 expires_at 判断为准。
    $state = wcm_zb_license_apply_expiry($state);

    if (!empty($state['valid'])) {
        $state['last_success'] = wcm_zb_license_snapshot($state);
    } else {
        // 过期判定或无效响应给出的 message 同时也是 last_error。
        $state['last_error'] = $state['message'];
        $state['last_success'] = wcm_zb_license_previous_success($previous);
    }

    return $state;
}

function wcm_zb_license_failure_state(string $code, string $message, string $status, array $previous): array
{
    $state = wcm_zb_license_default_state();
    $state['valid'] = false;
    $state['code'] = $code;
    $state['status'] = $status;
    $state['checked_at'] = time();
    $state['message'] = $message;
    $state['last_error'] = $message;
    $state['last_success'] = wcm_zb_license_previous_success($previous);

    return $state;
}

// 暂时错误不撤销仍有效的旧授权；已过期的状态也不能借此复活。
function wcm_zb_license_temporary_error_state(string $code, string $message, array $previous): array
{
    if (!empty($previous['valid'])) {
        $state = $previous;
        $state['checked_at'] = time();
        $state['message'] = $message . ' 已保留上次有效授权，授权暂不受影响。';
        $state['last_error'] = $message;

        // 仍然按 expires_at 复核一次：若已到期，不能借临时错误继续放行。
        return wcm_zb_license_apply_expiry($state);
    }

    // 同一授权码的已过期状态遇到临时错误仍是已过期，不能借此复活。
    if (isset($previous['status'], $previous['code'])
        && 'expired' === strtolower(wcm_zb_license_scalar_string($previous['status']))
        && wcm_zb_license_scalar_string($previous['code']) === $code) {
        $state = $previous;
        $state['valid'] = false;
        $state['checked_at'] = time();
        $state['message'] = $message;
        $state['last_error'] = $message;

        return $state;
    }

    $state = wcm_zb_license_failure_state($code, $message, 'error', $previous);
    $state['last_error'] = $message;

    return $state;
}

function wcm_zb_license_previous_success(array $previous)
{
    if (!empty($previous['valid'])) {
        return wcm_zb_license_snapshot($previous);
    }

    if (isset($previous['last_success']) && is_array($previous['last_success'])) {
        $success = wcm_zb_license_normalize_state($previous['last_success']);
        if (!empty($success['valid'])) {
            return wcm_zb_license_snapshot($success);
        }
    }

    return null;
}

function wcm_zb_license_snapshot(array $state): array
{
    return array(
        'valid'      => !empty($state['valid']),
        'code'       => isset($state['code']) ? wcm_zb_license_scalar_string($state['code']) : '',
        'status'     => isset($state['status']) ? wcm_zb_license_scalar_string($state['status']) : '',
        'plan'       => isset($state['plan']) ? wcm_zb_license_scalar_string($state['plan']) : '',
        'expires_at' => isset($state['expires_at']) && is_scalar($state['expires_at'])
            ? wcm_zb_license_scalar_string($state['expires_at'])
            : null,
        'checked_at' => isset($state['checked_at']) ? (int) $state['checked_at'] : 0,
        'message'    => isset($state['message']) ? wcm_zb_license_scalar_string($state['message']) : '',
    );
}

function wcm_zb_license_api_base(): string
{
    $default = 'https://www.2565.cn';
    $base = '';

    $settings = wcm_zb_settings();
    if (is_array($settings) && isset($settings['license_api_base']) && is_scalar($settings['license_api_base'])) {
        $base = trim((string) $settings['license_api_base']);
    }

    if ('' === $base) {
        $config = wcm_zb_license_config();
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
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])
        || !in_array(strtolower($parts['scheme']), array('http', 'https'), true)) {
        $base = $default;
    }

    return $base;
}

function wcm_zb_license_site_host(): string
{
    $candidates = array();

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

function wcm_zb_license_http_post(string $url, string $body): array
{
    $result = array('ok' => false, 'http_code' => 0, 'body' => '', 'error' => '');

    if (function_exists('curl_init') && function_exists('curl_exec')) {
        $ch = curl_init($url);
        if (false === $ch) {
            $result['error'] = 'cURL 初始化失败';

            return $result;
        }

        $headers = array(
            'Content-Type: application/json',
            'Accept: application/json',
            'Cache-Control: no-store',
        );

        $options = array(
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_NOSIGNAL       => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_USERAGENT      => '2565-CrawlMonitor-ZBlog/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
        );

        if (defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
            $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
        }

        curl_setopt_array($ch, $options);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (false === $raw || 0 !== $errno) {
            $result['http_code'] = $code;
            $result['error'] = trim(($errno ? 'cURL ' . $errno . ': ' : '') . $error);
            if ('' === $result['error']) {
                $result['error'] = '请求未完成';
            }

            return $result;
        }

        $result['ok'] = true;
        $result['http_code'] = $code;
        $result['body'] = (string) $raw;

        return $result;
    }

    if (!filter_var((string) ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $result['error'] = 'cURL 不可用，且 allow_url_fopen 已关闭';

        return $result;
    }

    $context = stream_context_create(array(
        'http' => array(
            'method'           => 'POST',
            'header'           => "Content-Type: application/json\r\n"
                . "Accept: application/json\r\n"
                . "Cache-Control: no-store\r\n"
                . "User-Agent: 2565-CrawlMonitor-ZBlog/1.0\r\n",
            'content'          => $body,
            'timeout'          => 8,
            'ignore_errors'    => true,
            'follow_location'  => 0,
            'max_redirects'    => 0,
            'protocol_version' => 1.1,
        ),
        'ssl' => array(
            'verify_peer'      => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ),
    ));

    $raw = @file_get_contents($url, false, $context);
    $responseHeaders = isset($http_response_header) && is_array($http_response_header)
        ? $http_response_header
        : array();
    $code = 0;

    foreach ($responseHeaders as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', (string) $header, $matches)) {
            $code = (int) $matches[1];
        }
    }

    $result['http_code'] = $code;

    if (false === $raw) {
        $lastError = error_get_last();
        $result['error'] = is_array($lastError) && isset($lastError['message'])
            ? trim((string) $lastError['message'])
            : 'HTTP stream 请求失败';

        return $result;
    }

    $result['ok'] = true;
    $result['body'] = (string) $raw;

    return $result;
}

function wcm_zb_license_extract_message(array $data, string $default): string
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

    $candidate = trim(str_replace(array("\r\n", "\r", "\n"), ' ', $candidate));

    return '' === $candidate ? $default : wcm_zb_license_excerpt($candidate, 500);
}

function wcm_zb_license_default_message(bool $valid, string $status): string
{
    if ($valid) {
        return '授权验证成功。';
    }

    $status = strtolower($status);
    if ('unverified' === $status || 'unlicensed' === $status || 'inactive' === $status) {
        return '尚未验证授权。';
    }
    if ('expired' === $status) {
        return '授权已过期，请重新验证或续期。';
    }
    if ('error' === $status) {
        return '授权校验失败，请稍后重试。';
    }
    if ('' === $status || 'invalid' === $status) {
        return '授权码无效或已失效。';
    }

    return '授权状态不可用（' . $status . '）。';
}

function wcm_zb_license_truthy($value): bool
{
    if (is_bool($value)) {
        return $value;
    }
    if (is_int($value) || is_float($value)) {
        return 1.0 === (float) $value;
    }
    if (is_string($value)) {
        return in_array(strtolower(trim($value)), array('1', 'true'), true);
    }

    return false;
}

function wcm_zb_license_scalar_string($value): string
{
    if (!is_scalar($value)) {
        return '';
    }

    return trim((string) $value);
}

function wcm_zb_license_excerpt(string $text, int $max = 300): string
{
    $text = trim($text);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max, 'UTF-8');
    }

    return substr($text, 0, $max);
}
