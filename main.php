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

require_once __DIR__ . '/function/admin-ui.php';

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
    if (!in_array($wcm_action, array('license_verify', 'license_clear'), true) && !wcm_zb_ui_license_valid_2565_crawlmonitor()) {
        $zbp->SetHint('bad', '当前授权无效，请先验证授权后再保存');
        Redirect('./main.php?tab=license');
        exit;
    }

    $wcm_saved_settings = wcm_zb_settings_2565_crawlmonitor();

    if ('save_blocking' === $wcm_action) {
        $allowed = wcm_zb_types_2565_crawlmonitor();
        $posted = (isset($_POST['blocking_types']) && is_array($_POST['blocking_types'])) ? $_POST['blocking_types'] : array();
        $types = array();
        foreach ($posted as $type) {
            if (is_scalar($type) && in_array((string) $type, $allowed, true)) {
                $types[] = (string) $type;
            }
        }

        $patch = array(
            'blocking_enabled' => wcm_zb_ui_post_bool_2565_crawlmonitor('blocking_enabled'),
            'blocking_types'   => array_values(array_unique($types)),
            'blocking_bots'    => wcm_zb_ui_split_list_2565_crawlmonitor(isset($_POST['blocking_bots']) && is_scalar($_POST['blocking_bots']) ? (string) $_POST['blocking_bots'] : ''),
            'blocking_ips'     => wcm_zb_ui_split_list_2565_crawlmonitor(isset($_POST['blocking_ips']) && is_scalar($_POST['blocking_ips']) ? (string) $_POST['blocking_ips'] : ''),
        );
        if (wcm_zb_ui_update_settings_2565_crawlmonitor($patch)) {
            $zbp->SetHint('good', '自动屏蔽设置已保存');
        } else {
            $zbp->SetHint('bad', '保存失败，请稍后重试');
        }
        Redirect('./main.php?tab=blocking');
        exit;
    }

    if ('save_push' === $wcm_action) {
        $patch = array(
            'push_enabled'     => wcm_zb_ui_post_bool_2565_crawlmonitor('push_enabled'),
            'push_baidu_token' => isset($_POST['push_baidu_token']) && is_scalar($_POST['push_baidu_token']) ? trim((string) $_POST['push_baidu_token']) : '',
            'push_bing_key'    => isset($_POST['push_bing_key']) && is_scalar($_POST['push_bing_key']) ? trim((string) $_POST['push_bing_key']) : '',
        );
        if (wcm_zb_ui_update_settings_2565_crawlmonitor($patch)) {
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
            'collect_enabled'  => wcm_zb_ui_post_bool_2565_crawlmonitor('collect_enabled'),
            'retention_days'   => $retention_days,
            'retention_max'    => $retention_max,
            'license_api_base' => isset($_POST['license_api_base']) && is_scalar($_POST['license_api_base']) ? trim((string) $_POST['license_api_base']) : '',
        );
        if (wcm_zb_ui_update_settings_2565_crawlmonitor($patch)) {
            $zbp->SetHint('good', '设置已保存');
        } else {
            $zbp->SetHint('bad', '保存失败，请稍后重试');
        }
        Redirect('./main.php?tab=settings');
        exit;
    }

    if ('clear_logs' === $wcm_action) {
        try {
            $deleted = (int) wcm_zb_clear_hits_2565_crawlmonitor();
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
            $result = wcm_zb_license_verify_2565_crawlmonitor($code);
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
            wcm_zb_license_clear_2565_crawlmonitor();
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

$wcm_tab = wcm_zb_ui_get_2565_crawlmonitor('tab', 'overview');
if (!is_string($wcm_tab) || !isset($wcm_tabs[$wcm_tab])) {
    $wcm_tab = 'overview';
}

$wcm_license_valid = wcm_zb_ui_license_valid_2565_crawlmonitor();

// 授权无效时仅允许访问「授权」标签，其余标签跳回授权页。
if (!$wcm_license_valid && 'license' !== $wcm_tab) {
    $zbp->SetHint('tips', '当前授权无效，请先验证授权。');
    Redirect('./main.php?tab=license');
    exit;
}

$wcm_settings = wcm_zb_settings_2565_crawlmonitor();
$wcm_plugin_url = $zbp->host . 'zb_users/plugin/2565_crawlmonitor/';

$wcm_css_file = __DIR__ . '/css/admin.css';
$wcm_js_file = __DIR__ . '/script/admin.js';
$wcm_css_version = is_file($wcm_css_file) ? (string) filemtime($wcm_css_file) : '1';
$wcm_js_version = is_file($wcm_js_file) ? (string) filemtime($wcm_js_file) : '1';

$wcm_chart_tabs = array('overview', 'search', 'ai', 'other');
$wcm_chart_file = __DIR__ . '/assets/vendor/chart.umd.min.js';
$wcm_chart_version = is_file($wcm_chart_file) ? (string) filemtime($wcm_chart_file) : '1';

require $blogpath . 'zb_system/admin/admin_header.php';
echo '<link rel="stylesheet" href="' . wcm_zb_ui_e_2565_crawlmonitor($wcm_plugin_url . 'css/admin.css?v=' . $wcm_css_version) . '">' . "\n";
if (in_array($wcm_tab, $wcm_chart_tabs, true) && is_file($wcm_chart_file)) {
    echo '<script src="' . wcm_zb_ui_e_2565_crawlmonitor($wcm_plugin_url . 'assets/vendor/chart.umd.min.js?v=' . $wcm_chart_version) . '" defer></script>' . "\n";
}
echo '<script src="' . wcm_zb_ui_e_2565_crawlmonitor($wcm_plugin_url . 'script/admin.js?v=' . $wcm_js_version) . '" defer></script>' . "\n";
require $blogpath . 'zb_system/admin/admin_top.php';
?>
<div id="divMain">
    <div id="divMain2">
        <div class="wcm-zb" data-wcm-tab="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_tab); ?>">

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
                       href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor($wcm_tab_key)); ?>"
                       <?php echo $wcm_tab_key === $wcm_tab ? 'aria-current="page"' : ''; ?>>
                        <i class="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_tab_meta['icon']); ?>" aria-hidden="true"></i>
                        <span><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_tab_meta['label']); ?></span>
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
<?php
require $blogpath . 'zb_system/admin/admin_footer.php';
