<?php

if (!defined('ZBP_PATH')) {
    exit;
}

function wcm_zb_settings_2565_crawlmonitor(): array
{
    return \WCM\Settings_2565_crawlmonitor::all();
}

function wcm_zb_update_settings_2565_crawlmonitor(array $patch): void
{
    \WCM\Settings_2565_crawlmonitor::update($patch);

    if (array_key_exists('retention_days', $patch) || array_key_exists('retention_max', $patch)) {
        wcm_zb_apply_retention_2565_crawlmonitor();
    }
}

function wcm_zb_record_hit_2565_crawlmonitor($row)
{
    static $tableReady = null;

    if (!is_array($row)) {
        return false;
    }

    if (true !== $tableReady) {
        $tableReady = \WCM\Storage_2565_crawlmonitor::install();
        if (!$tableReady) {
            return false;
        }
    }

    return \WCM\Storage_2565_crawlmonitor::insert($row);
}

function wcm_zb_bot_options_2565_crawlmonitor(): array
{
    return \WCM\Storage_2565_crawlmonitor::botOptions();
}

function wcm_zb_hit_page_2565_crawlmonitor(array $filters = [], int $page = 1, int $per_page = 20): array
{
    return \WCM\Storage_2565_crawlmonitor::hitPage($filters, $page, $per_page);
}

function wcm_zb_clear_hits_2565_crawlmonitor(): int
{
    return \WCM\Storage_2565_crawlmonitor::clearHits();
}

function wcm_zb_apply_retention_2565_crawlmonitor(): int
{
    return \WCM\Storage_2565_crawlmonitor::applyRetention();
}

function wcm_zb_types_2565_crawlmonitor(): array
{
    return \WCM\Storage_2565_crawlmonitor::types();
}

function wcm_zb_type_labels_2565_crawlmonitor(): array
{
    return [
        'search'       => '搜索',
        'ai_training'  => 'AI 训练',
        'ai_search'    => 'AI 搜索',
        'ai_assistant' => 'AI 助手',
        'seo_tool'     => 'SEO 工具',
        'social'       => '社交',
        'monitoring'   => '监控',
        'security'     => '安全',
        'feed'         => '订阅源',
        'other'        => '其他',
        'unknown'      => '未知',
    ];
}

function wcm_zb_type_label_2565_crawlmonitor($type): string
{
    $type = (string) $type;
    $labels = wcm_zb_type_labels_2565_crawlmonitor();

    return isset($labels[$type]) ? $labels[$type] : $type;
}

function wcm_zb_view_auto_begin_2565_crawlmonitor($original_url = '', $url = ''): void
{
    \WCM\Collector_2565_crawlmonitor::onViewAutoBegin($original_url, $url);
}

function wcm_zb_admin_left_menu_2565_crawlmonitor(&$leftmenus): void
{
    global $zbp;

    if (!is_object($zbp) || !function_exists('MakeLeftMenu')) {
        return;
    }

    $leftmenus['nav_2565crawl'] = MakeLeftMenu(
        'root',
        '爬虫监控',
        $zbp->host . 'zb_users/plugin/2565_crawlmonitor/main.php',
        'nav_2565crawl',
        'a2565crawl',
        $zbp->host . 'zb_users/plugin/2565_crawlmonitor/logo.png',
        '',
    );

    $leftmenus['nav_2565official'] = MakeLeftMenu(
        'root',
        '2565官方',
        'https://www.2565.cn/',
        'nav_2565official',
        'a2565official',
        '',
        'icon-window-fill',
    );
}

function InstallPlugin_2565_crawlmonitor(): void
{
    \WCM\Storage_2565_crawlmonitor::install();
    \WCM\Settings_2565_crawlmonitor::install();

    wcm_zb_push_install_2565_crawlmonitor();

    if (class_exists('\\WCM\\Robots_2565_crawlmonitor')) {
        \WCM\Robots_2565_crawlmonitor::sync();
        \WCM\Llms_2565_crawlmonitor::sync();
    }
}

function UninstallPlugin_2565_crawlmonitor(): void
{
    if (class_exists('\\WCM\\Robots_2565_crawlmonitor')) {
        \WCM\Robots_2565_crawlmonitor::removeOwned();
        \WCM\Llms_2565_crawlmonitor::removeOwned();
    }
}

function wcm_zb_is_plugin_admin_page_2565_crawlmonitor(): bool
{
    if (!isset($_SERVER['SCRIPT_FILENAME']) || !is_string($_SERVER['SCRIPT_FILENAME'])) {
        return false;
    }

    $script = realpath($_SERVER['SCRIPT_FILENAME']);

    return false !== $script && $script === realpath(__DIR__ . '/main.php');
}

function wcm_zb_policy_after_load_2565_crawlmonitor(): void
{
    if (!class_exists('\\WCM\\Robots_2565_crawlmonitor')) {
        return;
    }

    $adminPage = wcm_zb_is_plugin_admin_page_2565_crawlmonitor();
    \WCM\Robots_2565_crawlmonitor::maintain($adminPage);
    \WCM\Llms_2565_crawlmonitor::maintain($adminPage);
}

function ActivePlugin_2565_crawlmonitor(): void
{
    Add_Filter_Plugin('Filter_Plugin_ViewAuto_Begin', 'wcm_zb_view_auto_begin_2565_crawlmonitor');
    // 首页/搜索页/Feed 等经由 ViewIndex 的请求不会进入 ViewAuto，需要单独挂载；
    // Collector_2565_crawlmonitor::$handled 保证同一请求最多处理一次。
    Add_Filter_Plugin('Filter_Plugin_ViewIndex_Begin', 'wcm_zb_view_auto_begin_2565_crawlmonitor');
    Add_Filter_Plugin('Filter_Plugin_Admin_LeftMenu', 'wcm_zb_admin_left_menu_2565_crawlmonitor');
    Add_Filter_Plugin('Filter_Plugin_Zbp_Load', 'wcm_zb_policy_after_load_2565_crawlmonitor');

    wcm_zb_push_register_hooks_2565_crawlmonitor();
}
