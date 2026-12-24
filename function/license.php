<?php

if (!defined('ZBP_PATH')) {
    exit;
}

function wcm_zb_license_software_2565_crawlmonitor(): string
{
    return 'zblog';
}

function wcm_zb_license_user_center_url_2565_crawlmonitor(): string
{
    return 'https://www.2565.cn/me/membership/license';
}

function wcm_zb_license_state_2565_crawlmonitor(): array
{
    $raw = wcm_zb_license_read_stored_2565_crawlmonitor();

    if (null === $raw) {
        return wcm_zb_license_default_state_2565_crawlmonitor();
    }

    if (false === $raw) {
        $state = wcm_zb_license_default_state_2565_crawlmonitor();
        $state['status'] = 'invalid';
        $state['message'] = '本地授权状态数据已损坏，请重新验证授权。';
        $state['last_error'] = $state['message'];

        return $state;
    }

    $state = wcm_zb_license_normalize_state_2565_crawlmonitor($raw);

    // 每次读取都重新按 expires_at 判断是否过期，而不是只在验证时判断。
    return wcm_zb_license_apply_expiry_2565_crawlmonitor($state);
}

function wcm_zb_license_verify_2565_crawlmonitor(string $code): array
{
    $code = trim($code);
    $previous = wcm_zb_license_state_2565_crawlmonitor();

    if ('' === $code) {
        $state = wcm_zb_license_failure_state_2565_crawlmonitor('', '请输入授权码。', 'invalid', $previous);
        wcm_zb_license_write_state_2565_crawlmonitor($state);

        return $state;
    }

    $url = wcm_zb_license_api_base_2565_crawlmonitor() . '/api/v1/software-license/verify';
    $payload = [
        'code'     => $code,
        'site'     => wcm_zb_license_site_host_2565_crawlmonitor(),
        'software' => wcm_zb_license_software_2565_crawlmonitor(),
    ];

    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($body)) {
        $state = wcm_zb_license_temporary_error_state_2565_crawlmonitor(
            $code,
            '授权校验失败：请求数据无法编码，请检查授权码后重试。',
            $previous,
        );
        wcm_zb_license_write_state_2565_crawlmonitor($state);

        return $state;
    }

    $response = wcm_zb_license_http_post_2565_crawlmonitor($url, $body);

    if (empty($response['ok'])) {
        $detail = isset($response['error']) ? trim((string) $response['error']) : '';
        $message = '授权校验失败：无法连接授权服务器，请检查网络或授权接口地址后重试。';
        if ('' !== $detail) {
            $message = '授权校验失败：无法连接授权服务器（' . wcm_zb_license_excerpt_2565_crawlmonitor($detail, 160)
                . '）。请检查网络或授权接口地址后重试。';
        }
        $state = wcm_zb_license_temporary_error_state_2565_crawlmonitor($code, $message, $previous);
        wcm_zb_license_write_state_2565_crawlmonitor($state);

        return $state;
    }

    $httpCode = isset($response['http_code']) ? (int) $response['http_code'] : 0;
    $decoded = json_decode((string) $response['body'], true);
    $jsonOk = (JSON_ERROR_NONE === json_last_error()) && is_array($decoded);

    if (!$jsonOk) {
        $message = $httpCode >= 400
            ? '授权校验失败：授权服务器返回 HTTP ' . $httpCode . '，且返回内容无法解析，请稍后重试。'
            : '授权校验失败：授权服务器返回的数据无法解析，请稍后重试。';
        $state = wcm_zb_license_temporary_error_state_2565_crawlmonitor($code, $message, $previous);
        wcm_zb_license_write_state_2565_crawlmonitor($state);

        return $state;
    }

    $httpOk = ($httpCode >= 200 && $httpCode < 300);
    $hasValid = array_key_exists('valid', $decoded);

    if (!$httpOk) {
        // 非 2xx 只算暂时错误，不据此撤销仍有效的旧授权。
        $serverMessage = wcm_zb_license_extract_message_2565_crawlmonitor($decoded, '');
        $message = '授权校验失败：授权服务器返回 HTTP ' . $httpCode;
        if ('' !== $serverMessage) {
            $message .= '（' . wcm_zb_license_excerpt_2565_crawlmonitor($serverMessage, 300) . '）';
        }
        $message .= '，请稍后重试。';
        $state = wcm_zb_license_temporary_error_state_2565_crawlmonitor($code, $message, $previous);
        wcm_zb_license_write_state_2565_crawlmonitor($state);

        return $state;
    }

    if (!$hasValid) {
        $state = wcm_zb_license_temporary_error_state_2565_crawlmonitor(
            $code,
            '授权校验失败：授权服务器返回的数据缺少 valid 字段，请稍后重试。',
            $previous,
        );
        wcm_zb_license_write_state_2565_crawlmonitor($state);

        return $state;
    }

    $state = wcm_zb_license_state_from_api_2565_crawlmonitor($decoded, $code, $previous);
    wcm_zb_license_write_state_2565_crawlmonitor($state);

    return $state;
}

function wcm_zb_license_clear_2565_crawlmonitor(): void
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

function wcm_zb_license_is_valid_2565_crawlmonitor(): bool
{
    $state = wcm_zb_license_state_2565_crawlmonitor();

    return !empty($state['valid']);
}

function wcm_zb_license_default_state_2565_crawlmonitor(): array
{
    return [
        'valid'        => false,
        'code'         => '',
        'status'       => 'unlicensed',
        'plan'         => '',
        'expires_at'   => null,
        'checked_at'   => 0,
        'message'      => '未绑定授权码（可选，不影响使用）。',
        'last_error'   => '',
        'last_success' => null,
    ];
}
