<?php

if (!defined('ZBP_PATH')) {
    exit;
}

/* -------------------------------------------------------------------------
 * 公共界面函数（只在后台入口加载）。
 * ---------------------------------------------------------------------- */

function wcm_zb_ui_e_2565_crawlmonitor($value)
{
    if (is_array($value) || is_object($value)) {
        return '';
    }

    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function wcm_zb_ui_url_2565_crawlmonitor($tab = 'overview', array $params = [])
{
    $query = ['tab' => (string) $tab];
    foreach ($params as $key => $value) {
        if (null === $value || '' === $value || false === $value) {
            continue;
        }
        $query[(string) $key] = $value;
    }

    return 'main.php?' . http_build_query($query);
}

function wcm_zb_ui_get_2565_crawlmonitor($name, $default = '')
{
    if (!isset($_GET[$name]) || !is_scalar($_GET[$name])) {
        return $default;
    }

    return trim((string) $_GET[$name]);
}

function wcm_zb_ui_post_bool_2565_crawlmonitor($name)
{
    if (!isset($_POST[$name]) || is_array($_POST[$name])) {
        return false;
    }

    $value = strtolower(trim((string) $_POST[$name]));

    return in_array($value, ['1', 'true', 'on', 'yes'], true);
}

function wcm_zb_ui_days_2565_crawlmonitor()
{
    $days = (int) wcm_zb_ui_get_2565_crawlmonitor('days', '30');

    return in_array($days, [1, 7, 30, 90], true) ? $days : 30;
}

function wcm_zb_ui_split_list_2565_crawlmonitor($raw)
{
    $raw = (string) $raw;
    if ('' === trim($raw)) {
        return [];
    }

    $parts = preg_split('/[\s,，;；]+/u', $raw);
    if (!is_array($parts)) {
        $parts = explode(',', $raw);
    }

    $items = [];
    foreach ($parts as $part) {
        $part = trim((string) $part);
        if ('' !== $part && !in_array($part, $items, true)) {
            $items[] = $part;
        }
    }

    return $items;
}

function wcm_zb_ui_hit_2565_crawlmonitor(array $row)
{
    $pick = function ($keys, $default = '') use ($row) {
        foreach ((array) $keys as $key) {
            if (array_key_exists($key, $row) && null !== $row[$key] && !is_array($row[$key])) {
                return $row[$key];
            }
        }

        return $default;
    };

    $blocked = $pick(['blocked', 'hit_Blocked'], false);

    return [
        'id'       => (int) $pick(['id', 'hit_ID', 'ID'], 0),
        'time'     => (int) $pick(['time', 'hit_Time'], 0),
        'method'   => (string) $pick(['method', 'hit_Method'], 'GET'),
        'path'     => (string) $pick(['path', 'hit_Path'], ''),
        'query'    => (string) $pick(['query', 'hit_Query'], ''),
        'type'     => (string) $pick(['bot_type', 'type', 'hit_Type'], 'unknown'),
        'bot_key'  => (string) $pick(['bot_key', 'hit_BotKey', 'key'], ''),
        'bot_name' => (string) $pick(['bot_name', 'hit_BotName', 'name'], ''),
        'vendor'   => (string) $pick(['vendor', 'hit_Vendor'], ''),
        'status'   => (int) $pick(['status', 'hit_Status'], 0),
        'ip'       => (string) $pick(['ip', 'hit_IP'], ''),
        'ua'       => (string) $pick(['ua', 'hit_UA'], ''),
        'referer'  => (string) $pick(['referer', 'hit_Referer'], ''),
        'blocked'  => !empty($blocked) && '0' !== (string) $blocked,
    ];
}

function wcm_zb_ui_time_2565_crawlmonitor($value, $format = 'Y-m-d H:i', $fallback = '—')
{
    if (null === $value || '' === $value || 0 === $value || '0' === (string) $value) {
        return $fallback;
    }

    if (is_numeric($value)) {
        $timestamp = (int) $value;
        if ($timestamp <= 0) {
            return $fallback;
        }

        return date($format, $timestamp);
    }

    $timestamp = strtotime((string) $value);
    if (false === $timestamp) {
        return (string) $value;
    }

    return date($format, $timestamp);
}

function wcm_zb_ui_num_2565_crawlmonitor($value)
{
    return number_format((int) $value);
}

function wcm_zb_ui_tone_2565_crawlmonitor($type)
{
    $type = (string) $type;
    if (in_array($type, ['ai', 'ai_training', 'ai_search', 'ai_assistant'], true)) {
        return 'ai';
    }
    if ('seo_tool' === $type) {
        return 'seo';
    }
    if ('monitoring' === $type) {
        return 'monitor';
    }
    if (in_array($type, ['search', 'social', 'security', 'feed', 'other', 'unknown'], true)) {
        return $type;
    }

    return 'other';
}

function wcm_zb_ui_tone_class_2565_crawlmonitor($type)
{
    return 'wcm-zb-tone--' . wcm_zb_ui_tone_2565_crawlmonitor($type);
}

function wcm_zb_ui_status_tone_2565_crawlmonitor($status)
{
    $status = (int) $status;
    if ($status >= 200 && $status < 300) {
        return 'ok';
    }
    if ($status >= 300 && $status < 400) {
        return 'info';
    }
    if ($status >= 400 && $status < 500) {
        return 'warn';
    }
    if ($status >= 500) {
        return 'bad';
    }

    return 'muted';
}

function wcm_zb_ui_license_valid_2565_crawlmonitor()
{
    return (bool) wcm_zb_license_is_valid_2565_crawlmonitor();
}

function wcm_zb_ui_license_label_2565_crawlmonitor($state)
{
    $status = isset($state['status']) && is_scalar($state['status']) ? strtolower((string) $state['status']) : '';
    $valid = !empty($state['valid']);

    if ($valid || in_array($status, ['active', 'valid'], true)) {
        return ['授权已绑定', 'ok'];
    }
    if (in_array($status, ['expired'], true)) {
        return ['授权已过期', 'warn'];
    }
    if (in_array($status, ['invalid', 'revoked'], true)) {
        return ['授权验证未通过', 'bad'];
    }
    if (in_array($status, ['error'], true)) {
        return ['校验异常', 'warn'];
    }
    if ('' === $status || in_array($status, ['unlicensed', 'inactive'], true)) {
        return ['未绑定授权码（可选）', 'muted'];
    }

    return [$status, 'muted'];
}

function wcm_zb_ui_update_settings_2565_crawlmonitor($patch)
{
    try {
        wcm_zb_update_settings_2565_crawlmonitor($patch);

        return true;
    } catch (\Throwable $e) {
        return false;
    }
}

function wcm_zb_admin_assets_header_2565_crawlmonitor(): void
{
    global $zbp, $wcm_tab;

    $tab = isset($wcm_tab) && is_string($wcm_tab) ? $wcm_tab : 'overview';
    $base = $zbp->host . 'zb_users/plugin/2565_crawlmonitor/';
    $root = dirname(__DIR__);

    $css = strtr(
        <<<'HTML'
<link rel="stylesheet" href="{{url}}">

HTML,
        ['{{url}}' => wcm_zb_ui_e_2565_crawlmonitor($base . 'css/admin.css?v=' . (is_file($root . '/css/admin.css') ? (string) filemtime($root . '/css/admin.css') : '1'))],
    );

    $tabCss = '';
    if ('push' === $tab && is_file($root . '/css/push-details.css')) {
        $tabCss = strtr(
            <<<'HTML'
<link rel="stylesheet" href="{{url}}">

HTML,
            ['{{url}}' => wcm_zb_ui_e_2565_crawlmonitor($base . 'css/push-details.css?v=' . (string) filemtime($root . '/css/push-details.css'))],
        );
    } elseif ('robots' === $tab && is_file($root . '/css/robots.css')) {
        $tabCss = strtr(
            <<<'HTML'
<link rel="stylesheet" href="{{url}}">

HTML,
            ['{{url}}' => wcm_zb_ui_e_2565_crawlmonitor($base . 'css/robots.css?v=' . (string) filemtime($root . '/css/robots.css'))],
        );
    }

    $chartJs = '';
    if (in_array($tab, ['overview', 'search', 'ai', 'other'], true) && is_file($root . '/assets/vendor/chart.umd.min.js')) {
        $chartJs = strtr(
            <<<'HTML'
<script src="{{url}}" defer></script>

HTML,
            ['{{url}}' => wcm_zb_ui_e_2565_crawlmonitor($base . 'assets/vendor/chart.umd.min.js?v=' . (string) filemtime($root . '/assets/vendor/chart.umd.min.js'))],
        );
    }

    $adminJs = strtr(
        <<<'HTML'
<script src="{{url}}" defer></script>

HTML,
        ['{{url}}' => wcm_zb_ui_e_2565_crawlmonitor($base . 'script/admin.js?v=' . (is_file($root . '/script/admin.js') ? (string) filemtime($root . '/script/admin.js') : '1'))],
    );

    $tabJs = '';
    if ('push' === $tab && is_file($root . '/script/push-details.js')) {
        $tabJs = strtr(
            <<<'HTML'
<script src="{{url}}" defer></script>

HTML,
            ['{{url}}' => wcm_zb_ui_e_2565_crawlmonitor($base . 'script/push-details.js?v=' . (string) filemtime($root . '/script/push-details.js'))],
        );
    }

    echo strtr(
        <<<'HTML'
{{css}}{{tabCss}}{{chartJs}}{{adminJs}}{{tabJs}}
HTML,
        [
            '{{css}}' => $css,
            '{{tabCss}}' => $tabCss,
            '{{chartJs}}' => $chartJs,
            '{{adminJs}}' => $adminJs,
            '{{tabJs}}' => $tabJs,
        ],
    );
}
