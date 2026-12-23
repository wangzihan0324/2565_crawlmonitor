<?php

require __DIR__ . '/../../../zb_system/function/c_system_base.php';
require __DIR__ . '/../../../zb_system/function/c_system_admin.php';

$zbp->Load();

if (!$zbp->CheckRights('root')) {
    $zbp->ShowError(6);
    die();
}

if (!$zbp->CheckPlugin('2565_crawlmonitor')) {
    $zbp->ShowError(48);
    die();
}

if (!defined('WCM_ZB_ADMIN')) {
    define('WCM_ZB_ADMIN', true);
}

require_once __DIR__ . '/class/reports.php';

$blogtitle = '2565 爬虫监控';

/* -------------------------------------------------------------------------
 * 公共界面函数（只在后台入口加载）。
 * ---------------------------------------------------------------------- */

function wcm_zb_ui_e($value)
{
    if (is_array($value) || is_object($value)) {
        return '';
    }

    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function wcm_zb_ui_url($tab = 'overview', array $params = array())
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

function wcm_zb_ui_get($name, $default = '')
{
    if (!isset($_GET[$name]) || !is_scalar($_GET[$name])) {
        return $default;
    }

    return trim((string) $_GET[$name]);
}

function wcm_zb_ui_post_bool($name)
{
    if (!isset($_POST[$name]) || is_array($_POST[$name])) {
        return false;
    }

    $value = strtolower(trim((string) $_POST[$name]));

    return in_array($value, array('1', 'true', 'on', 'yes'), true);
}

function wcm_zb_ui_days()
{
    $days = (int) wcm_zb_ui_get('days', '30');

    return in_array($days, array(1, 7, 30, 90), true) ? $days : 30;
}

function wcm_zb_ui_split_list($raw)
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

function wcm_zb_ui_hit(array $row)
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

function wcm_zb_ui_time($value, $format = 'Y-m-d H:i', $fallback = '—')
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

function wcm_zb_ui_num($value)
{
    return number_format((int) $value);
}

function wcm_zb_ui_tone($type)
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

function wcm_zb_ui_tone_class($type)
{
    return 'wcm-zb-tone--' . wcm_zb_ui_tone($type);
}

function wcm_zb_ui_status_tone($status)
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

function wcm_zb_ui_license_valid()
{
    return (bool) wcm_zb_license_is_valid();
}

function wcm_zb_ui_license_label($state)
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

function wcm_zb_ui_update_settings($patch)
{
    try {
        wcm_zb_update_settings($patch);

        return true;
    } catch (\Throwable $e) {
        return false;
    }
}

/* -------------------------------------------------------------------------
 * POST 处理。
 * ---------------------------------------------------------------------- */

$wcm_action = '';
if ('POST' === strtoupper((string) (isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : ''))
    && isset($_POST['wcm_action']) && is_scalar($_POST['wcm_action'])) {
    $wcm_action = preg_replace('/[^a-z_]/', '', strtolower((string) $_POST['wcm_action']));
}

if ('' !== $wcm_action) {
    // 所有写操作都校验 CSRF。
    CheckIsRefererValid();

    // 授权无效时只允许验证 / 清除授权，其余写操作一律拒绝。
    if (!in_array($wcm_action, array('license_verify', 'license_clear'), true) && !wcm_zb_ui_license_valid()) {
        $zbp->SetHint('bad', '当前授权无效，请先验证授权后再保存');
        Redirect('./main.php?tab=license');
        exit;
    }

    $wcm_saved_settings = wcm_zb_settings();

    if ('save_blocking' === $wcm_action) {
        $allowed = wcm_zb_types();
        $posted = (isset($_POST['blocking_types']) && is_array($_POST['blocking_types'])) ? $_POST['blocking_types'] : array();
        $types = array();
        foreach ($posted as $type) {
            if (is_scalar($type) && in_array((string) $type, $allowed, true)) {
                $types[] = (string) $type;
            }
        }

        $patch = array(
            'blocking_enabled' => wcm_zb_ui_post_bool('blocking_enabled'),
            'blocking_types'   => array_values(array_unique($types)),
            'blocking_bots'    => wcm_zb_ui_split_list(isset($_POST['blocking_bots']) && is_scalar($_POST['blocking_bots']) ? (string) $_POST['blocking_bots'] : ''),
            'blocking_ips'     => wcm_zb_ui_split_list(isset($_POST['blocking_ips']) && is_scalar($_POST['blocking_ips']) ? (string) $_POST['blocking_ips'] : ''),
        );
        if (wcm_zb_ui_update_settings($patch)) {
            $zbp->SetHint('good', '自动屏蔽设置已保存');
        } else {
            $zbp->SetHint('bad', '保存失败，请稍后重试');
        }
        Redirect('./main.php?tab=blocking');
        exit;
    }

    if ('save_push' === $wcm_action) {
        $patch = array(
            'push_enabled'     => wcm_zb_ui_post_bool('push_enabled'),
            'push_baidu_token' => isset($_POST['push_baidu_token']) && is_scalar($_POST['push_baidu_token']) ? trim((string) $_POST['push_baidu_token']) : '',
            'push_bing_key'    => isset($_POST['push_bing_key']) && is_scalar($_POST['push_bing_key']) ? trim((string) $_POST['push_bing_key']) : '',
        );
        if (wcm_zb_ui_update_settings($patch)) {
            $zbp->SetHint('good', '搜索推送设置已保存');
        } else {
            $zbp->SetHint('bad', '保存失败，请稍后重试');
        }
        Redirect('./main.php?tab=push');
        exit;
    }

    if ('save_settings' === $wcm_action) {
        $retention_days = isset($_POST['retention_days']) && is_scalar($_POST['retention_days']) ? (int) $_POST['retention_days'] : (int) $wcm_saved_settings['retention_days'];
        $retention_max = isset($_POST['retention_max']) && is_scalar($_POST['retention_max']) ? (int) $_POST['retention_max'] : (int) $wcm_saved_settings['retention_max'];
        $retention_days = max(0, min(3650, $retention_days));
        $retention_max = max(0, min(10000000, $retention_max));

        $patch = array(
            'collect_enabled'  => wcm_zb_ui_post_bool('collect_enabled'),
            'retention_days'   => $retention_days,
            'retention_max'    => $retention_max,
            'license_api_base' => isset($_POST['license_api_base']) && is_scalar($_POST['license_api_base']) ? trim((string) $_POST['license_api_base']) : '',
        );
        if (wcm_zb_ui_update_settings($patch)) {
            $zbp->SetHint('good', '设置已保存');
        } else {
            $zbp->SetHint('bad', '保存失败，请稍后重试');
        }
        Redirect('./main.php?tab=settings');
        exit;
    }

    if ('clear_logs' === $wcm_action) {
        try {
            $deleted = (int) wcm_zb_clear_hits();
            $zbp->SetHint('good', '已清空 ' . $deleted . ' 条日志记录');
        } catch (\Throwable $e) {
            $zbp->SetHint('bad', '清空日志失败，请稍后重试');
        }
        Redirect('./main.php?tab=settings');
        exit;
    }

    if ('license_verify' === $wcm_action) {
        $code = isset($_POST['license_code']) && is_scalar($_POST['license_code']) ? trim((string) $_POST['license_code']) : '';
        if ('' === $code) {
            $zbp->SetHint('bad', '请输入授权码');
            Redirect('./main.php?tab=license');
            exit;
        }

        $valid = false;
        $message = '';
        try {
            $result = wcm_zb_license_verify($code);
            if (is_array($result)) {
                if (array_key_exists('valid', $result)) {
                    $valid = (bool) $result['valid'];
                } elseif (isset($result['status']) && in_array(strtolower((string) $result['status']), array('active', 'valid'), true)) {
                    $valid = true;
                } elseif (isset($result['code']) && is_numeric($result['code'])) {
                    $valid = (int) $result['code'] >= 200 && (int) $result['code'] < 300;
                }
                foreach (array('message', 'error', 'msg') as $field) {
                    if (isset($result[$field]) && is_scalar($result[$field]) && '' !== (string) $result[$field]) {
                        $message = (string) $result[$field];
                        break;
                    }
                }
            } elseif (is_bool($result)) {
                $valid = $result;
            } elseif (is_numeric($result)) {
                $valid = ((int) $result) > 0;
            }
        } catch (\Throwable $e) {
            $valid = false;
            $message = $e->getMessage();
        }

        if ($valid) {
            $zbp->SetHint('good', '' !== $message ? $message : '授权验证成功，已保存授权码');
        } else {
            $zbp->SetHint('bad', '' !== $message ? $message : '授权验证失败，请检查授权码后重试');
        }
        Redirect('./main.php?tab=license');
        exit;
    }

    if ('license_clear' === $wcm_action) {
        try {
            wcm_zb_license_clear();
            $zbp->SetHint('good', '授权已清除');
        } catch (\Throwable $e) {
            $zbp->SetHint('bad', '清除授权失败，请稍后重试');
        }
        Redirect('./main.php?tab=license');
        exit;
    }
}

/* -------------------------------------------------------------------------
 * 标签页与页面外壳。
 * ---------------------------------------------------------------------- */

$wcm_tabs = array(
    'overview' => array('label' => '概览', 'icon' => 'icon-bar-chart'),
    'search'   => array('label' => '搜索爬虫', 'icon' => 'icon-search'),
    'ai'       => array('label' => 'AI 爬虫', 'icon' => 'icon-lightning'),
    'other'    => array('label' => '其他爬虫', 'icon' => 'icon-globe'),
    'logs'     => array('label' => '日志', 'icon' => 'icon-list'),
    'push'     => array('label' => '推送', 'icon' => 'icon-cloud-arrow-up'),
    'robots'   => array('label' => 'robots.txt / llms.txt', 'icon' => 'icon-file-text'),
    'blocking' => array('label' => '自动屏蔽', 'icon' => 'icon-shield'),
    'settings' => array('label' => '设置', 'icon' => 'icon-gear'),
    'license'  => array('label' => '许可证', 'icon' => 'icon-key'),
);

$wcm_tab = wcm_zb_ui_get('tab', 'overview');
if (!is_string($wcm_tab) || !isset($wcm_tabs[$wcm_tab])) {
    $wcm_tab = 'overview';
}

$wcm_license_valid = wcm_zb_ui_license_valid();

// 授权无效时仅允许访问「授权」标签，其余标签跳回授权页。
if (!$wcm_license_valid && 'license' !== $wcm_tab) {
    $zbp->SetHint('tips', '当前授权无效，请先验证授权。');
    Redirect('./main.php?tab=license');
    exit;
}

$wcm_settings = wcm_zb_settings();
$wcm_plugin_url = $zbp->host . 'zb_users/plugin/2565_crawlmonitor/';

$wcm_css_file = __DIR__ . '/css/admin.css';
$wcm_js_file = __DIR__ . '/script/admin.js';
$wcm_css_version = is_file($wcm_css_file) ? (string) filemtime($wcm_css_file) : '1';
$wcm_js_version = is_file($wcm_js_file) ? (string) filemtime($wcm_js_file) : '1';

$wcm_chart_tabs = array('overview', 'search', 'ai', 'other');
$wcm_chart_file = __DIR__ . '/assets/vendor/chart.umd.min.js';
$wcm_chart_version = is_file($wcm_chart_file) ? (string) filemtime($wcm_chart_file) : '1';

require $blogpath . 'zb_system/admin/admin_header.php';
echo '<link rel="stylesheet" type="text/css" href="' . wcm_zb_ui_e($wcm_plugin_url . 'css/admin.css?v=' . $wcm_css_version) . '">' . "\n";
if (in_array($wcm_tab, $wcm_chart_tabs, true) && is_file($wcm_chart_file)) {
    echo '<script src="' . wcm_zb_ui_e($wcm_plugin_url . 'assets/vendor/chart.umd.min.js?v=' . $wcm_chart_version) . '" defer></script>' . "\n";
}
echo '<script src="' . wcm_zb_ui_e($wcm_plugin_url . 'script/admin.js?v=' . $wcm_js_version) . '" defer></script>' . "\n";
require $blogpath . 'zb_system/admin/admin_top.php';
?>
<div id="divMain">
    <div id="divMain2">
        <div class="wcm-zb" data-wcm-tab="<?php echo wcm_zb_ui_e($wcm_tab); ?>">

            <div class="wcm-zb-page-head">
                <h1 class="wcm-zb-page-title">爬虫监控</h1>
                <a class="wcm-zb-brand-link" href="https://www.2565.cn/" target="_blank" rel="noopener noreferrer">
                    2565 官网
                    <i class="icon-arrow-right-short" aria-hidden="true"></i>
                </a>
            </div>

            <nav class="wcm-zb-tabs" aria-label="爬虫监控标签页">
                <?php foreach ($wcm_tabs as $wcm_tab_key => $wcm_tab_meta) {
                    if (!$wcm_license_valid && 'license' !== $wcm_tab_key) {
                        continue;
                    }
                    ?>
                    <a class="wcm-zb-tab<?php echo $wcm_tab_key === $wcm_tab ? ' is-active' : ''; ?>"
                       href="<?php echo wcm_zb_ui_e(wcm_zb_ui_url($wcm_tab_key)); ?>"
                       <?php echo $wcm_tab_key === $wcm_tab ? 'aria-current="page"' : ''; ?>>
                        <i class="<?php echo wcm_zb_ui_e($wcm_tab_meta['icon']); ?>" aria-hidden="true"></i>
                        <span><?php echo wcm_zb_ui_e($wcm_tab_meta['label']); ?></span>
                    </a>
                <?php } ?>
            </nav>

            <?php if (!$wcm_license_valid) { ?>
                <div class="wcm-zb-note wcm-zb-note--warn">
                    <i class="icon-lock" aria-hidden="true"></i>
                    <div>当前许可证无效，请先验证许可证。</div>
                </div>
            <?php } ?>

            <div class="wcm-zb-tab-content">
                <?php
                $wcm_tab_file = __DIR__ . '/main-tab/' . $wcm_tab . '.php';
                if (is_file($wcm_tab_file)) {
                    require $wcm_tab_file;
                } else {
                    ?>
                    <section class="wcm-zb-card">
                        <div class="wcm-zb-card-body">
                            <div class="wcm-zb-empty">
                                <p>该标签页暂不可用</p>
                                <span>插件文件不完整，请重新安装。</span>
                            </div>
                        </div>
                    </section>
                    <?php
                }
                ?>
            </div>

        </div>
    </div>
</div>
<script type="text/javascript">ActiveLeftMenu("a2565crawl");</script>
<?php
require $blogpath . 'zb_system/admin/admin_footer.php';
