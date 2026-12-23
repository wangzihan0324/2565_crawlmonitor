<?php

if (!defined('ZBP_PATH')) {
    exit;
}

function wcm_zb_settings(): array
{
    return \WCM\Settings::all();
}

function wcm_zb_update_settings(array $patch): void
{
    \WCM\Settings::update($patch);

    if (array_key_exists('retention_days', $patch) || array_key_exists('retention_max', $patch)) {
        wcm_zb_apply_retention();
    }
}

function wcm_zb_record_hit($row)
{
    static $tableReady = null;

    if (!is_array($row)) {
        return false;
    }

    if (true !== $tableReady) {
        $tableReady = \WCM\Storage::install();
        if (!$tableReady) {
            return false;
        }
    }

    return \WCM\Storage::insert($row);
}

function wcm_zb_bot_options(): array
{
    return \WCM\Storage::botOptions();
}

function wcm_zb_hit_page(array $filters = array(), int $page = 1, int $per_page = 20): array
{
    return \WCM\Storage::hitPage($filters, $page, $per_page);
}

function wcm_zb_clear_hits(): int
{
    return \WCM\Storage::clearHits();
}

function wcm_zb_apply_retention(): int
{
    return \WCM\Storage::applyRetention();
}

function wcm_zb_types(): array
{
    return \WCM\Storage::types();
}

function wcm_zb_type_labels(): array
{
    return array(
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
    );
}

function wcm_zb_type_label($type): string
{
    $type = (string) $type;
    $labels = wcm_zb_type_labels();

    return isset($labels[$type]) ? $labels[$type] : $type;
}

function wcm_zb_view_auto_begin($original_url = '', $url = ''): void
{
    \WCM\Collector::onViewAutoBegin($original_url, $url);
}

function wcm_zb_admin_left_menu(&$leftmenus): void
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
        ''
    );
}

function InstallPlugin_2565_crawlmonitor(): void
{
    \WCM\Storage::install();
    \WCM\Settings::install();

    wcm_zb_push_install();

    if (class_exists('\\WCM\\Robots')) {
        \WCM\Robots::sync();
        \WCM\Llms::sync();
    }
}

function UninstallPlugin_2565_crawlmonitor(): void
{
    if (class_exists('\\WCM\\Robots')) {
        \WCM\Robots::removeOwned();
        \WCM\Llms::removeOwned();
    }
}

function wcm_zb_is_plugin_admin_page(): bool
{
    if (!isset($_SERVER['SCRIPT_FILENAME']) || !is_string($_SERVER['SCRIPT_FILENAME'])) {
        return false;
    }

    $script = realpath($_SERVER['SCRIPT_FILENAME']);

    return false !== $script && $script === realpath(__DIR__ . '/main.php');
}

function wcm_zb_policy_after_load(): void
{
    if (!class_exists('\\WCM\\Robots')) {
        return;
    }

    $adminPage = wcm_zb_is_plugin_admin_page();
    \WCM\Robots::maintain($adminPage);
    \WCM\Llms::maintain($adminPage);
}

function ActivePlugin_2565_crawlmonitor(): void
{
    Add_Filter_Plugin('Filter_Plugin_ViewAuto_Begin', 'wcm_zb_view_auto_begin');
    // 首页/搜索页/Feed 等经由 ViewIndex 的请求不会进入 ViewAuto，需要单独挂载；
    // Collector::$handled 保证同一请求最多处理一次。
    Add_Filter_Plugin('Filter_Plugin_ViewIndex_Begin', 'wcm_zb_view_auto_begin');
    Add_Filter_Plugin('Filter_Plugin_Admin_LeftMenu', 'wcm_zb_admin_left_menu');
    Add_Filter_Plugin('Filter_Plugin_Zbp_Load', 'wcm_zb_policy_after_load');

    wcm_zb_push_register_hooks();
}
