<?php

require __DIR__ . '/../../../zb_system/function/c_system_base.php';

require __DIR__ . '/../../../zb_system/function/c_system_admin.php';

$zbp->Load();

if (!$zbp->CheckRights('root')) {
    $zbp->ShowError(6);

    exit;
}

if (!$zbp->CheckPlugin('2565_crawlmonitor')) {
    $zbp->ShowError(48);

    exit;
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

    $wcm_saved_settings = wcm_zb_settings_2565_crawlmonitor();

    if ('save_blocking' === $wcm_action) {
        $allowed = wcm_zb_types_2565_crawlmonitor();
        $posted = (isset($_POST['blocking_types']) && is_array($_POST['blocking_types'])) ? $_POST['blocking_types'] : [];
        $types = [];
        foreach ($posted as $type) {
            if (is_scalar($type) && in_array((string) $type, $allowed, true)) {
                $types[] = (string) $type;
            }
        }

        $patch = [
            'blocking_enabled' => wcm_zb_ui_post_bool_2565_crawlmonitor('blocking_enabled'),
            'blocking_types'   => array_values(array_unique($types)),
            'blocking_bots'    => wcm_zb_ui_split_list_2565_crawlmonitor(isset($_POST['blocking_bots']) && is_scalar($_POST['blocking_bots']) ? (string) $_POST['blocking_bots'] : ''),
            'blocking_ips'     => wcm_zb_ui_split_list_2565_crawlmonitor(isset($_POST['blocking_ips']) && is_scalar($_POST['blocking_ips']) ? (string) $_POST['blocking_ips'] : ''),
        ];
        if (wcm_zb_ui_update_settings_2565_crawlmonitor($patch)) {
            $zbp->SetHint('good', '自动屏蔽设置已保存');
        } else {
            $zbp->SetHint('bad', '保存失败，请稍后重试');
        }
        Redirect('./main.php?tab=blocking');

        exit;
    }

    if ('save_push' === $wcm_action) {
        $indexnow_key = isset($_POST['push_indexnow_key']) && is_scalar($_POST['push_indexnow_key'])
            ? trim((string) $_POST['push_indexnow_key'])
            : '';
        if ('' !== $indexnow_key && !\WCM\Settings_2565_crawlmonitor::isIndexNowKeyValid($indexnow_key)) {
            $zbp->SetHint('bad', 'IndexNow Key 格式不正确：需为 8–128 位字母、数字或连字符');
            Redirect('./main.php?tab=push');

            exit;
        }

        $patch = [
            'push_enabled'      => wcm_zb_ui_post_bool_2565_crawlmonitor('push_enabled'),
            'push_baidu_token'  => isset($_POST['push_baidu_token']) && is_scalar($_POST['push_baidu_token']) ? trim((string) $_POST['push_baidu_token']) : '',
            'push_indexnow_key' => $indexnow_key,
        ];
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

        $patch = [
            'collect_enabled'  => wcm_zb_ui_post_bool_2565_crawlmonitor('collect_enabled'),
            'retention_days'   => $retention_days,
            'retention_max'    => $retention_max,
            'license_api_base' => isset($_POST['license_api_base']) && is_scalar($_POST['license_api_base']) ? trim((string) $_POST['license_api_base']) : '',
        ];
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
            Redirect('./main.php?tab=settings#wcm-license');

            exit;
        }

        $valid = false;
        $message = '';

        try {
            $result = wcm_zb_license_verify_2565_crawlmonitor($code);
            if (is_array($result)) {
                if (array_key_exists('valid', $result)) {
                    $valid = (bool) $result['valid'];
                } elseif (isset($result['status']) && in_array(strtolower((string) $result['status']), ['active', 'valid'], true)) {
                    $valid = true;
                } elseif (isset($result['code']) && is_numeric($result['code'])) {
                    $valid = (int) $result['code'] >= 200 && (int) $result['code'] < 300;
                }
                foreach (['message', 'error', 'msg'] as $field) {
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
        Redirect('./main.php?tab=settings#wcm-license');

        exit;
    }

    if ('license_clear' === $wcm_action) {
        try {
            wcm_zb_license_clear_2565_crawlmonitor();
            $zbp->SetHint('good', '授权已清除');
        } catch (\Throwable $e) {
            $zbp->SetHint('bad', '清除授权失败，请稍后重试');
        }
        Redirect('./main.php?tab=settings#wcm-license');

        exit;
    }

    if ('license_notice_dismiss' === $wcm_action) {
        wcm_zb_license_dismiss_notice_2565_crawlmonitor();
        $zbp->SetHint('good', '已关闭授权提示，未绑定授权不影响使用');
        Redirect('./main.php?tab=overview');

        exit;
    }
}

/* -------------------------------------------------------------------------
 * 标签页与页面外壳。
 * ---------------------------------------------------------------------- */

$wcm_tabs = [
    'overview' => ['label' => '概览', 'icon' => 'icon-bar-chart'],
    'search'   => ['label' => '搜索爬虫', 'icon' => 'icon-search'],
    'ai'       => ['label' => 'AI 爬虫', 'icon' => 'icon-lightning'],
    'other'    => ['label' => '其他爬虫', 'icon' => 'icon-globe'],
    'logs'     => ['label' => '日志', 'icon' => 'icon-list'],
    'push'     => ['label' => '推送', 'icon' => 'icon-cloud-arrow-up'],
    'robots'   => ['label' => 'robots.txt / llms.txt', 'icon' => 'icon-file-text'],
    'blocking' => ['label' => '自动屏蔽', 'icon' => 'icon-shield'],
    'settings' => ['label' => '设置', 'icon' => 'icon-gear'],
];

$wcm_tab = wcm_zb_ui_get_2565_crawlmonitor('tab', 'overview');
if ('license' === $wcm_tab) {
    // 兼容旧链接：授权已经并入设置的「可选授权」区域。
    Redirect('./main.php?tab=settings#wcm-license');

    exit;
}
if (!is_string($wcm_tab) || !isset($wcm_tabs[$wcm_tab])) {
    $wcm_tab = 'overview';
}

$wcm_license_prompt = !wcm_zb_ui_license_valid_2565_crawlmonitor()
    && !wcm_zb_license_notice_dismissed_2565_crawlmonitor();

$wcm_settings = wcm_zb_settings_2565_crawlmonitor();

Add_Filter_Plugin('Filter_Plugin_Admin_Header', 'wcm_zb_admin_assets_header_2565_crawlmonitor');

require $blogpath . 'zb_system/admin/admin_header.php';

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
                    ?>
                    <a class="wcm-zb-tab<?php echo $wcm_tab_key === $wcm_tab ? ' is-active' : ''; ?>"
                       href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor($wcm_tab_key)); ?>"
                       <?php echo $wcm_tab_key === $wcm_tab ? 'aria-current="page"' : ''; ?>>
                        <i class="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_tab_meta['icon']); ?>" aria-hidden="true"></i>
                        <span><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_tab_meta['label']); ?></span>
                    </a>
                <?php
                } ?>
            </nav>

            <?php if ($wcm_license_prompt) { ?>
                <div class="wcm-zb-note wcm-zb-license-prompt">
                    <i class="icon-info" aria-hidden="true"></i>
                    <div class="wcm-zb-license-prompt__text">
                        <strong>2565 授权码是可选的。</strong>
                        不填写也能使用全部功能；需要登记授权时，可在「设置」中手动绑定。
                    </div>
                    <div class="wcm-zb-license-prompt__actions">
                        <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('settings')); ?>#wcm-license">查看授权</a>
                        <form method="post" action="main.php">
                            <input type="hidden" name="wcm_action" value="license_notice_dismiss">
                            <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($zbp->GetCSRFToken()); ?>">
                            <button type="submit" class="wcm-zb-btn wcm-zb-btn--ghost wcm-zb-btn--sm">暂不授权，继续使用</button>
                        </form>
                    </div>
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
