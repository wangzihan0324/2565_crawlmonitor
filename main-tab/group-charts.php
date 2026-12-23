<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

require_once __DIR__ . '/chart-helpers.php';

$wcm_group = isset($wcm_group) ? (string) $wcm_group : 'other';
$wcm_active_type = isset($wcm_active_type) ? (string) $wcm_active_type : '';
$wcm_trend = isset($wcm_trend) && is_array($wcm_trend) ? $wcm_trend : array();
$wcm_period_bots = isset($wcm_period_bots) && is_array($wcm_period_bots) ? $wcm_period_bots : array();
$wcm_statuses = isset($wcm_statuses) && is_array($wcm_statuses) ? $wcm_statuses : array();
$wcm_type_counts = isset($wcm_type_counts) && is_array($wcm_type_counts) ? $wcm_type_counts : array();

if ('search' === $wcm_group) {
    $wcm_series = array('search' => wcm_zb_type_label_2565_crawlmonitor('search'));
} elseif ('ai' === $wcm_group) {
    if (in_array($wcm_active_type, array('ai_training', 'ai_search', 'ai_assistant'), true)) {
        $wcm_series = array($wcm_active_type => wcm_zb_type_label_2565_crawlmonitor($wcm_active_type));
    } else {
        $wcm_series = array(
            'ai_training'  => wcm_zb_type_label_2565_crawlmonitor('ai_training'),
            'ai_search'    => wcm_zb_type_label_2565_crawlmonitor('ai_search'),
            'ai_assistant' => wcm_zb_type_label_2565_crawlmonitor('ai_assistant'),
        );
    }
} else {
    $wcm_series_type = '' !== $wcm_active_type ? $wcm_active_type : 'other';
    $wcm_series = array($wcm_series_type => wcm_zb_type_label_2565_crawlmonitor($wcm_series_type));
}

$wcm_trend_labels = isset($wcm_trend['labels']) && is_array($wcm_trend['labels']) ? array_values($wcm_trend['labels']) : array();
?>
<?php
wcm_zb_chart_render_2565_crawlmonitor(array(
    'id'       => 'group-trend',
    'title'    => '流量趋势',
    'desc'     => '所选时间段内随时间变化的请求数。',
    'has_data' => wcm_zb_chart_trend_has_data_2565_crawlmonitor($wcm_trend, array_keys($wcm_series)),
    'payload'  => array(
        'type'     => 'bar',
        'labels'   => $wcm_trend_labels,
        'datasets' => wcm_zb_chart_trend_datasets_2565_crawlmonitor($wcm_trend, $wcm_series),
        'options'  => array('stacked' => true, 'legend' => true),
    ),
));
?>
<div class="wcm-zb-grid <?php echo 'search' === $wcm_group ? 'wcm-zb-grid--two' : 'wcm-zb-grid--three'; ?>">
    <?php

    $wcm_bot_labels = array();
    $wcm_bot_data = array();
    $wcm_bot_colors = array();
    foreach ($wcm_period_bots as $wcm_bot_row) {
        if (!is_array($wcm_bot_row)) {
            continue;
        }
        $wcm_bot_name = isset($wcm_bot_row['bot_name']) ? trim((string) $wcm_bot_row['bot_name']) : '';
        $wcm_bot_key = isset($wcm_bot_row['bot_key']) ? (string) $wcm_bot_row['bot_key'] : '';
        $wcm_bot_labels[] = '' !== $wcm_bot_name ? $wcm_bot_name : ('' !== $wcm_bot_key ? $wcm_bot_key : '未知');
        $wcm_bot_data[] = isset($wcm_bot_row['hits']) ? (int) $wcm_bot_row['hits'] : 0;
        $wcm_bot_colors[] = wcm_zb_chart_type_color_2565_crawlmonitor(isset($wcm_bot_row['bot_type']) ? (string) $wcm_bot_row['bot_type'] : '');
    }

    wcm_zb_chart_render_2565_crawlmonitor(array(
        'id'       => 'group-top-bots',
        'title'    => '热门爬虫',
        'desc'     => '所选时间段内最活跃的爬虫。',
        'has_data' => !empty($wcm_bot_data) && array_sum($wcm_bot_data) > 0,
        'payload'  => array(
            'type'     => 'bar',
            'labels'   => $wcm_bot_labels,
            'datasets' => array(
                array(
                    'label'           => '访问次数',
                    'data'            => $wcm_bot_data,
                    'backgroundColor' => $wcm_bot_colors,
                    'borderRadius'    => 5,
                    'borderSkipped'   => false,
                    'maxBarThickness' => 24,
                ),
            ),
            'options'  => array('horizontal' => true, 'legend' => false),
        ),
    ));

    if ('ai' === $wcm_group || 'other' === $wcm_group) {
        $wcm_type_labels = array();
        $wcm_type_data = array();
        $wcm_type_colors = array();
        foreach ($wcm_type_counts as $wcm_type_slug => $wcm_type_hits) {
            if ((int) $wcm_type_hits <= 0) {
                continue;
            }
            $wcm_type_labels[] = wcm_zb_type_label_2565_crawlmonitor((string) $wcm_type_slug);
            $wcm_type_data[] = (int) $wcm_type_hits;
            $wcm_type_colors[] = wcm_zb_chart_type_color_2565_crawlmonitor((string) $wcm_type_slug);
        }

        wcm_zb_chart_render_2565_crawlmonitor(array(
            'id'       => 'group-type-distribution',
            'title'    => '爬虫类型分布',
            'has_data' => !empty($wcm_type_data),
            'payload'  => array(
                'type'     => 'doughnut',
                'labels'   => $wcm_type_labels,
                'datasets' => array(
                    array(
                        'label'           => '访问次数',
                        'data'            => $wcm_type_data,
                        'backgroundColor' => $wcm_type_colors,
                        'borderColor'     => '#ffffff',
                        'borderWidth'     => 2,
                        'hoverOffset'     => 6,
                        'cutout'          => '62%',
                    ),
                ),
                'options'  => array('legend' => true),
            ),
        ));
    }

    $wcm_status_labels = array();
    $wcm_status_data = array();
    $wcm_status_colors = array();
    foreach ($wcm_statuses as $wcm_status_row) {
        if (!is_array($wcm_status_row)) {
            continue;
        }
        $wcm_status_code = isset($wcm_status_row['status_code']) ? (int) $wcm_status_row['status_code'] : 0;
        $wcm_status_hits = isset($wcm_status_row['hits']) ? (int) $wcm_status_row['hits'] : 0;
        if ($wcm_status_hits <= 0) {
            continue;
        }
        $wcm_status_labels[] = (string) $wcm_status_code;
        $wcm_status_data[] = $wcm_status_hits;
        $wcm_status_colors[] = wcm_zb_chart_status_color_2565_crawlmonitor($wcm_status_code);
    }

    wcm_zb_chart_render_2565_crawlmonitor(array(
        'id'       => 'group-statuses',
        'title'    => '状态码分布',
        'has_data' => !empty($wcm_status_data),
        'payload'  => array(
            'type'     => 'doughnut',
            'labels'   => $wcm_status_labels,
            'datasets' => array(
                array(
                    'label'           => '访问次数',
                    'data'            => $wcm_status_data,
                    'backgroundColor' => $wcm_status_colors,
                    'borderColor'     => '#ffffff',
                    'borderWidth'     => 2,
                    'hoverOffset'     => 6,
                    'cutout'          => '62%',
                ),
            ),
            'options'  => array('legend' => true),
        ),
    ));
    ?>
</div>
