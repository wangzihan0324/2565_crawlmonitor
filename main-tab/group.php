<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

require_once __DIR__ . '/chart-helpers.php';

$wcm_group = isset($wcm_group) ? (string) $wcm_group : 'other';
$wcm_days = wcm_zb_ui_days();
$wcm_ai_types = array('ai_training', 'ai_search', 'ai_assistant');

$wcm_group_meta = array(
    'search' => array(
        'title'    => '搜索爬虫',
        'all'      => '所有爬虫',
        'filters'  => false,
        'show_type' => false,
    ),
    'ai' => array(
        'title'    => 'AI 爬虫',
        'all'      => '所有 AI 爬虫',
        'filters'  => true,
        'show_type' => true,
        'types'    => $wcm_ai_types,
    ),
    'other' => array(
        'title'    => '其他爬虫',
        'all'      => '所有其他爬虫',
        'filters'  => true,
        'show_type' => true,
        'types'    => array_values(array_diff(wcm_zb_types(), array_merge(array('search'), $wcm_ai_types))),
    ),
);

if (!isset($wcm_group_meta[$wcm_group])) {
    $wcm_group = 'other';
}
$wcm_meta = $wcm_group_meta[$wcm_group];
$wcm_all_types = 'search' === $wcm_group ? array('search') : $wcm_meta['types'];

$wcm_active_type = '';
if ($wcm_meta['filters']) {
    $wcm_filter_type = wcm_zb_ui_get('type');
    if (in_array($wcm_filter_type, $wcm_all_types, true)) {
        $wcm_active_type = $wcm_filter_type;
    }
}

$wcm_types = '' !== $wcm_active_type ? array($wcm_active_type) : $wcm_all_types;
$wcm_period_args = '' !== $wcm_active_type ? array('type' => $wcm_active_type) : array();

$wcm_stats = \WCM\Reports::periodStats($wcm_days, $wcm_types);
$wcm_trend = \WCM\Reports::trend($wcm_days, $wcm_types);
$wcm_statuses = \WCM\Reports::statusDistribution($wcm_days, $wcm_types, 8);
$wcm_period_bots = \WCM\Reports::topBots($wcm_days, $wcm_types, 10);
$wcm_type_counts = \WCM\Reports::typeCounts($wcm_days, $wcm_types);
$wcm_bots = \WCM\Reports::botStats($wcm_types);
$wcm_top_paths_by_bot = \WCM\Reports::topPathsByBot(array_column($wcm_bots, 'bot_key'));

$wcm_type_filters = array();
if ($wcm_meta['filters']) {
    $wcm_type_totals = \WCM\Reports::typeCounts(0, $wcm_all_types);

    $wcm_type_filters[] = array(
        'label'  => $wcm_meta['all'],
        'count'  => array_sum($wcm_type_totals),
        'url'    => wcm_zb_ui_url($wcm_tab, array('days' => $wcm_days)),
        'active' => '' === $wcm_active_type,
    );

    foreach ($wcm_all_types as $wcm_type) {
        $wcm_type_filters[] = array(
            'label'  => wcm_zb_type_label($wcm_type),
            'count'  => isset($wcm_type_totals[$wcm_type]) ? (int) $wcm_type_totals[$wcm_type] : 0,
            'url'    => wcm_zb_ui_url($wcm_tab, array('days' => $wcm_days, 'type' => $wcm_type)),
            'active' => $wcm_active_type === $wcm_type,
        );
    }
}

$wcm_hero_title = $wcm_meta['title'];

include __DIR__ . '/hero.php';
include __DIR__ . '/type-pills.php';
include __DIR__ . '/group-kpis.php';
include __DIR__ . '/group-charts.php';

$wcm_table_title = '' !== $wcm_active_type ? wcm_zb_type_label($wcm_active_type) : $wcm_meta['title'];
$wcm_table_desc = '每个爬虫的累计总数、热门路径和错误计数。';
$wcm_show_type = $wcm_meta['show_type'];

include __DIR__ . '/bot-table.php';
