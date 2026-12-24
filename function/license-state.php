<?php

if (!defined('ZBP_PATH')) {
    exit;
}

function wcm_zb_license_config_2565_crawlmonitor()
{
    global $zbp;

    if (!is_object($zbp) || !method_exists($zbp, 'Config')) {
        return null;
    }

    $config = $zbp->Config('2565_crawlmonitor');

    return is_object($config) ? $config : null;
}

function wcm_zb_license_notice_dismissed_2565_crawlmonitor(): bool
{
    $config = wcm_zb_license_config_2565_crawlmonitor();

    return null !== $config && !empty($config->wcm_license_notice_dismissed);
}

function wcm_zb_license_dismiss_notice_2565_crawlmonitor(): bool
{
    global $zbp;

    $config = wcm_zb_license_config_2565_crawlmonitor();
    if (null === $config || !is_object($zbp) || !method_exists($zbp, 'SaveConfig')) {
        return false;
    }

    $config->wcm_license_notice_dismissed = '1';
    $zbp->SaveConfig('2565_crawlmonitor');

    return true;
}

function wcm_zb_license_read_stored_2565_crawlmonitor()
{
    $config = wcm_zb_license_config_2565_crawlmonitor();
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

function wcm_zb_license_write_state_2565_crawlmonitor(array $state): bool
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

function wcm_zb_license_normalize_state_2565_crawlmonitor($raw): array
{
    $state = wcm_zb_license_default_state_2565_crawlmonitor();
    if (!is_array($raw)) {
        return $state;
    }

    $state['valid'] = wcm_zb_license_truthy_2565_crawlmonitor(isset($raw['valid']) ? $raw['valid'] : false);
    $state['code'] = isset($raw['code']) ? wcm_zb_license_scalar_string_2565_crawlmonitor($raw['code']) : '';

    $status = '';
    if (isset($raw['status']) && is_scalar($raw['status'])) {
        $status = trim((string) $raw['status']);
    }
    if ('' === $status) {
        $status = $state['valid'] ? 'active' : ('' === $state['code'] ? 'unlicensed' : 'invalid');
    }
    // valid=false 时不能留下 active/valid 这类会被界面误当成有效的状态。
    if (!$state['valid'] && in_array(strtolower($status), ['active', 'valid'], true)) {
        $status = 'invalid';
    }
    // 明确写出的失效/过期状态优先于可能残留的 valid=true。
    if (in_array(strtolower($status), ['expired', 'invalid', 'revoked'], true)) {
        $state['valid'] = false;
    }
    $state['status'] = $status;

    $state['plan'] = isset($raw['plan']) ? wcm_zb_license_scalar_string_2565_crawlmonitor($raw['plan']) : '';

    $state['expires_at'] = null;
    foreach (['expires_at', 'expiresAt'] as $expiresKey) {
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
            $parsedChecked = wcm_zb_license_parse_datetime_2565_crawlmonitor($checked);
            if (null !== $parsedChecked) {
                $state['checked_at'] = $parsedChecked;
            }
        }
    }
    if ($state['checked_at'] < 0) {
        $state['checked_at'] = 0;
    }

    $message = isset($raw['message']) ? wcm_zb_license_scalar_string_2565_crawlmonitor($raw['message']) : '';
    $state['message'] = '' !== $message
        ? $message
        : wcm_zb_license_default_message_2565_crawlmonitor($state['valid'], $state['status']);
    $state['last_error'] = isset($raw['last_error'])
        ? wcm_zb_license_scalar_string_2565_crawlmonitor($raw['last_error'])
        : '';

    if (isset($raw['last_success']) && is_array($raw['last_success'])) {
        $success = wcm_zb_license_normalize_state_2565_crawlmonitor($raw['last_success']);
        if (!empty($success['valid'])) {
            $state['last_success'] = wcm_zb_license_snapshot_2565_crawlmonitor($success);
        }
    }

    return $state;
}

// 每次读取都按 expires_at 重算，不能只信存储的 valid。
function wcm_zb_license_apply_expiry_2565_crawlmonitor(array $state): array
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

    $expiresAt = wcm_zb_license_parse_datetime_2565_crawlmonitor($expires);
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

function wcm_zb_license_parse_datetime_2565_crawlmonitor($value)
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

function wcm_zb_license_state_from_api_2565_crawlmonitor(array $data, string $code, array $previous): array
{
    $valid = wcm_zb_license_truthy_2565_crawlmonitor(isset($data['valid']) ? $data['valid'] : false);

    $status = '';
    if (isset($data['status']) && is_scalar($data['status'])) {
        $status = trim((string) $data['status']);
    }
    if ('' === $status) {
        $status = $valid ? 'active' : 'invalid';
    }
    if (!$valid && in_array(strtolower($status), ['active', 'valid'], true)) {
        $status = 'invalid';
    }
    if (in_array(strtolower($status), ['expired', 'invalid', 'revoked'], true)) {
        $valid = false;
    }

    $plan = isset($data['plan']) ? wcm_zb_license_scalar_string_2565_crawlmonitor($data['plan']) : '';

    $expires = null;
    foreach (['expiresAt', 'expires_at'] as $expiresKey) {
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

    $message = wcm_zb_license_extract_message_2565_crawlmonitor($data, '');
    if ('' === $message) {
        if ($valid) {
            $message = '授权验证成功。';
        } elseif ('expired' === strtolower($status)) {
            $message = '授权已过期，请重新验证或续期。';
        } else {
            $message = '授权码无效或已失效。';
        }
    }

    $state = [
        'valid'        => $valid,
        'code'         => $code,
        'status'       => $status,
        'plan'         => $plan,
        'expires_at'   => $expires,
        'checked_at'   => time(),
        'message'      => $message,
        'last_error'   => $valid ? '' : $message,
        'last_success' => null,
    ];

    // 接口声称有效但已过期时，以本地 expires_at 判断为准。
    $state = wcm_zb_license_apply_expiry_2565_crawlmonitor($state);

    if (!empty($state['valid'])) {
        $state['last_success'] = wcm_zb_license_snapshot_2565_crawlmonitor($state);
    } else {
        // 过期判定或无效响应给出的 message 同时也是 last_error。
        $state['last_error'] = $state['message'];
        $state['last_success'] = wcm_zb_license_previous_success_2565_crawlmonitor($previous);
    }

    return $state;
}

function wcm_zb_license_failure_state_2565_crawlmonitor(string $code, string $message, string $status, array $previous): array
{
    $state = wcm_zb_license_default_state_2565_crawlmonitor();
    $state['valid'] = false;
    $state['code'] = $code;
    $state['status'] = $status;
    $state['checked_at'] = time();
    $state['message'] = $message;
    $state['last_error'] = $message;
    $state['last_success'] = wcm_zb_license_previous_success_2565_crawlmonitor($previous);

    return $state;
}

// 暂时错误不撤销仍有效的旧授权；已过期的状态也不能借此复活。
function wcm_zb_license_temporary_error_state_2565_crawlmonitor(string $code, string $message, array $previous): array
{
    if (!empty($previous['valid'])) {
        $state = $previous;
        $state['checked_at'] = time();
        $state['message'] = $message . ' 已保留上次有效授权，授权暂不受影响。';
        $state['last_error'] = $message;

        // 仍然按 expires_at 复核一次：若已到期，不能借临时错误继续放行。
        return wcm_zb_license_apply_expiry_2565_crawlmonitor($state);
    }

    // 同一授权码的已过期状态遇到临时错误仍是已过期，不能借此复活。
    if (isset($previous['status'], $previous['code'])
        && 'expired' === strtolower(wcm_zb_license_scalar_string_2565_crawlmonitor($previous['status']))
        && wcm_zb_license_scalar_string_2565_crawlmonitor($previous['code']) === $code) {
        $state = $previous;
        $state['valid'] = false;
        $state['checked_at'] = time();
        $state['message'] = $message;
        $state['last_error'] = $message;

        return $state;
    }

    $state = wcm_zb_license_failure_state_2565_crawlmonitor($code, $message, 'error', $previous);
    $state['last_error'] = $message;

    return $state;
}

function wcm_zb_license_previous_success_2565_crawlmonitor(array $previous)
{
    if (!empty($previous['valid'])) {
        return wcm_zb_license_snapshot_2565_crawlmonitor($previous);
    }

    if (isset($previous['last_success']) && is_array($previous['last_success'])) {
        $success = wcm_zb_license_normalize_state_2565_crawlmonitor($previous['last_success']);
        if (!empty($success['valid'])) {
            return wcm_zb_license_snapshot_2565_crawlmonitor($success);
        }
    }

    return null;
}

function wcm_zb_license_snapshot_2565_crawlmonitor(array $state): array
{
    return [
        'valid'      => !empty($state['valid']),
        'code'       => isset($state['code']) ? wcm_zb_license_scalar_string_2565_crawlmonitor($state['code']) : '',
        'status'     => isset($state['status']) ? wcm_zb_license_scalar_string_2565_crawlmonitor($state['status']) : '',
        'plan'       => isset($state['plan']) ? wcm_zb_license_scalar_string_2565_crawlmonitor($state['plan']) : '',
        'expires_at' => isset($state['expires_at']) && is_scalar($state['expires_at'])
            ? wcm_zb_license_scalar_string_2565_crawlmonitor($state['expires_at'])
            : null,
        'checked_at' => isset($state['checked_at']) ? (int) $state['checked_at'] : 0,
        'message'    => isset($state['message']) ? wcm_zb_license_scalar_string_2565_crawlmonitor($state['message']) : '',
    ];
}

function wcm_zb_license_default_message_2565_crawlmonitor(bool $valid, string $status): string
{
    if ($valid) {
        return '授权验证成功。';
    }

    $status = strtolower($status);
    if ('unverified' === $status || 'unlicensed' === $status || 'inactive' === $status) {
        return '未绑定授权码（可选，不影响使用）。';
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

function wcm_zb_license_truthy_2565_crawlmonitor($value): bool
{
    if (is_bool($value)) {
        return $value;
    }
    if (is_int($value) || is_float($value)) {
        return 1.0 === (float) $value;
    }
    if (is_string($value)) {
        return in_array(strtolower(trim($value)), ['1', 'true'], true);
    }

    return false;
}

function wcm_zb_license_scalar_string_2565_crawlmonitor($value): string
{
    if (!is_scalar($value)) {
        return '';
    }

    return trim((string) $value);
}
