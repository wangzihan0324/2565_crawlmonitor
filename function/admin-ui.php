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

function wcm_zb_ui_url_2565_crawlmonitor($tab = 'overview', array $params = array())
{
    $query = array('tab' => (string) $tab);
    foreach ($params as $key => $value) {
        if ($value === null || $value === '' || $value === false) {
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

    return in_array($value, array('1', 'true', 'on', 'yes'), true);
}

function wcm_zb_ui_days_2565_crawlmonitor()
{
    $days = (int) wcm_zb_ui_get_2565_crawlmonitor('days', '30');

    return in_array($days, array(1, 7, 30, 90), true) ? $days : 30;
}

function wcm_zb_ui_split_list_2565_crawlmonitor($raw)
{
    $raw = (string) $raw;
    if ('' === trim($raw)) {
        return array();
    }

    $parts = preg_split('/[\s,，;；]+/u', $raw);
    if (!is_array($parts)) {
        $parts = explode(',', $raw);
    }

    $items = array();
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
            if (array_key_exists($key, $row) && $row[$key] !== null && !is_array($row[$key])) {
                return $row[$key];
            }
        }

        return $default;
    };

    $blocked = $pick(array('blocked', 'hit_Blocked'), false);

    return array(
        'id'       => (int) $pick(array('id', 'hit_ID', 'ID'), 0),
        'time'     => (int) $pick(array('time', 'hit_Time'), 0),
        'method'   => (string) $pick(array('method', 'hit_Method'), 'GET'),
        'path'     => (string) $pick(array('path', 'hit_Path'), ''),
        'query'    => (string) $pick(array('query', 'hit_Query'), ''),
        'type'     => (string) $pick(array('bot_type', 'type', 'hit_Type'), 'unknown'),
        'bot_key'  => (string) $pick(array('bot_key', 'hit_BotKey', 'key'), ''),
        'bot_name' => (string) $pick(array('bot_name', 'hit_BotName', 'name'), ''),
        'vendor'   => (string) $pick(array('vendor', 'hit_Vendor'), ''),
        'status'   => (int) $pick(array('status', 'hit_Status'), 0),
        'ip'       => (string) $pick(array('ip', 'hit_IP'), ''),
        'ua'       => (string) $pick(array('ua', 'hit_UA'), ''),
        'referer'  => (string) $pick(array('referer', 'hit_Referer'), ''),
        'blocked'  => !empty($blocked) && '0' !== (string) $blocked,
    );
}

function wcm_zb_ui_time_2565_crawlmonitor($value, $format = 'Y-m-d H:i', $fallback = '—')
{
    if ($value === null || '' === $value || 0 === $value || '0' === (string) $value) {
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
    if (in_array($type, array('ai', 'ai_training', 'ai_search', 'ai_assistant'), true)) {
        return 'ai';
    }
    if ('seo_tool' === $type) {
        return 'seo';
    }
    if ('monitoring' === $type) {
        return 'monitor';
    }
    if (in_array($type, array('search', 'social', 'security', 'feed', 'other', 'unknown'), true)) {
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

    if ($valid || in_array($status, array('active', 'valid'), true)) {
        return array('授权有效', 'ok');
    }
    if (in_array($status, array('expired'), true)) {
        return array('授权已过期', 'warn');
    }
    if (in_array($status, array('invalid', 'revoked'), true)) {
        return array('授权无效', 'bad');
    }
    if (in_array($status, array('error'), true)) {
        return array('校验异常', 'warn');
    }
    if ('' === $status || in_array($status, array('unlicensed', 'inactive'), true)) {
        return array('未授权', 'muted');
    }

    return array($status, 'muted');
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
