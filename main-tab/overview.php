<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

require_once __DIR__ . '/chart-helpers.php';

$wcm_days = wcm_zb_ui_days_2565_crawlmonitor();
$wcm_stats = \WCM\Reports_2565_crawlmonitor::periodStats($wcm_days);
$wcm_types = \WCM\Reports_2565_crawlmonitor::typeCounts($wcm_days);
$wcm_trend = \WCM\Reports_2565_crawlmonitor::trend($wcm_days);
$wcm_hourly = \WCM\Reports_2565_crawlmonitor::hourlyDistribution($wcm_days);
$wcm_top_bots = \WCM\Reports_2565_crawlmonitor::topBots($wcm_days, array(), 10);
$wcm_top_paths = \WCM\Reports_2565_crawlmonitor::topPaths($wcm_days, array(), 10);
$wcm_statuses = \WCM\Reports_2565_crawlmonitor::statusDistribution($wcm_days, array(), 10);
$wcm_top_ips = \WCM\Reports_2565_crawlmonitor::topIps($wcm_days, array(), 10);
$wcm_top_404 = \WCM\Reports_2565_crawlmonitor::top404Paths($wcm_days, array(), 10);
$wcm_vendors = \WCM\Reports_2565_crawlmonitor::vendorTotals($wcm_days, array(), 8);
$wcm_policy_hits = \WCM\Reports_2565_crawlmonitor::policyHits($wcm_days, 10);

$wcm_recent_result = \WCM\Reports_2565_crawlmonitor::recentPage($wcm_days, array(), (int) wcm_zb_ui_get_2565_crawlmonitor('wcm_recent_page', '1'), 20);
$wcm_recent = array();
foreach ($wcm_recent_result['items'] as $wcm_row) {
    if (is_array($wcm_row)) {
        $wcm_recent[] = wcm_zb_ui_hit_2565_crawlmonitor($wcm_row);
    }
}
$wcm_recent_total = (int) $wcm_recent_result['total'];
$wcm_recent_page = (int) $wcm_recent_result['page'];
$wcm_recent_pages = (int) $wcm_recent_result['pages'];
$wcm_recent_per_page = (int) $wcm_recent_result['per_page'];

$wcm_total = (int) $wcm_stats['total'];
$wcm_search = (int) $wcm_stats['search'];
$wcm_ai = (int) $wcm_stats['ai'];
$wcm_other = (int) $wcm_stats['other'];
$wcm_blocked = (int) $wcm_stats['blocked'];
$wcm_blocked_rate = (float) $wcm_stats['blocked_rate'];
$wcm_avg_ms = (int) $wcm_stats['avg_response_ms'];
$wcm_unique_paths = (int) $wcm_stats['unique_paths'];
$wcm_unique_bots = (int) $wcm_stats['unique_bots'];
$wcm_unique_ips = (int) $wcm_stats['unique_ips'];

$wcm_search_share = $wcm_total > 0 ? $wcm_search / $wcm_total * 100 : 0.0;
$wcm_ai_share = $wcm_total > 0 ? $wcm_ai / $wcm_total * 100 : 0.0;
$wcm_other_share = $wcm_total > 0 ? $wcm_other / $wcm_total * 100 : 0.0;

$wcm_empty_table = '该时间段未记录到爬虫流量。';
$wcm_hero_title = '概览';
$wcm_period_args = array();

include __DIR__ . '/hero.php';
?>

<div class="wcm-zb-kpis">
    <article class="wcm-zb-kpi wcm-zb-kpi--slate">
        <div class="wcm-zb-kpi-top">
            <span class="wcm-zb-kpi-icon"><i class="icon-bar-chart" aria-hidden="true"></i></span>
            <span class="wcm-zb-kpi-label">总访问次数</span>
        </div>
        <div class="wcm-zb-kpi-value"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_total); ?></div>
        <div class="wcm-zb-kpi-meta">不同路径数：<?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_unique_paths); ?><br>不同爬虫数：<?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_unique_bots); ?> · 不同 IP 数：<?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_unique_ips); ?></div>
    </article>

    <article class="wcm-zb-kpi wcm-zb-kpi--indigo">
        <div class="wcm-zb-kpi-top">
            <span class="wcm-zb-kpi-icon"><i class="icon-search" aria-hidden="true"></i></span>
            <span class="wcm-zb-kpi-label">搜索爬虫</span>
        </div>
        <div class="wcm-zb-kpi-value"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_search); ?></div>
        <div class="wcm-zb-kpi-meta">占全部访问 <?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_chart_decimal_2565_crawlmonitor($wcm_search_share, 1)); ?>%</div>
    </article>

    <article class="wcm-zb-kpi wcm-zb-kpi--violet">
        <div class="wcm-zb-kpi-top">
            <span class="wcm-zb-kpi-icon"><i class="icon-lightning" aria-hidden="true"></i></span>
            <span class="wcm-zb-kpi-label">AI 爬虫</span>
        </div>
        <div class="wcm-zb-kpi-value"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_ai); ?></div>
        <div class="wcm-zb-kpi-meta">占全部访问 <?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_chart_decimal_2565_crawlmonitor($wcm_ai_share, 1)); ?>%</div>
    </article>

    <article class="wcm-zb-kpi wcm-zb-kpi--cyan">
        <div class="wcm-zb-kpi-top">
            <span class="wcm-zb-kpi-icon"><i class="icon-globe" aria-hidden="true"></i></span>
            <span class="wcm-zb-kpi-label">其他爬虫</span>
        </div>
        <div class="wcm-zb-kpi-value"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_other); ?></div>
        <div class="wcm-zb-kpi-meta">占全部访问 <?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_chart_decimal_2565_crawlmonitor($wcm_other_share, 1)); ?>%</div>
    </article>

    <article class="wcm-zb-kpi wcm-zb-kpi--rose">
        <div class="wcm-zb-kpi-top">
            <span class="wcm-zb-kpi-icon"><i class="icon-shield" aria-hidden="true"></i></span>
            <span class="wcm-zb-kpi-label">已屏蔽 (403)</span>
        </div>
        <div class="wcm-zb-kpi-value"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_blocked); ?></div>
        <div class="wcm-zb-kpi-meta">屏蔽率：<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_chart_decimal_2565_crawlmonitor($wcm_blocked_rate, 1)); ?>%</div>
    </article>

    <article class="wcm-zb-kpi wcm-zb-kpi--amber">
        <div class="wcm-zb-kpi-top">
            <span class="wcm-zb-kpi-icon"><i class="icon-stopwatch" aria-hidden="true"></i></span>
            <span class="wcm-zb-kpi-label">平均响应时间</span>
        </div>
        <div class="wcm-zb-kpi-value"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_avg_ms); ?> 毫秒</div>
    </article>
</div>

<?php
$wcm_trend_series = array(
    'search'       => wcm_zb_type_label_2565_crawlmonitor('search'),
    'ai_training'  => wcm_zb_type_label_2565_crawlmonitor('ai_training'),
    'ai_search'    => wcm_zb_type_label_2565_crawlmonitor('ai_search'),
    'ai_assistant' => wcm_zb_type_label_2565_crawlmonitor('ai_assistant'),
    'other'        => wcm_zb_type_label_2565_crawlmonitor('other'),
);

wcm_zb_chart_render_2565_crawlmonitor(array(
    'id'       => 'overview-trend',
    'title'    => '流量趋势',
    'desc'     => '所选时间段内随时间变化的请求数。',
    'has_data' => wcm_zb_chart_trend_has_data_2565_crawlmonitor($wcm_trend, array_keys($wcm_trend_series)),
    'payload'  => array(
        'type'     => 'bar',
        'labels'   => $wcm_trend['labels'],
        'datasets' => wcm_zb_chart_trend_datasets_2565_crawlmonitor($wcm_trend, $wcm_trend_series),
        'options'  => array('stacked' => true, 'legend' => true),
    ),
));
?>

<div class="wcm-zb-grid wcm-zb-grid--three">
    <?php
    $wcm_type_labels = array();
    $wcm_type_data = array();
    $wcm_type_colors = array();
    foreach ($wcm_types as $wcm_type_slug => $wcm_type_hits) {
        if ((int) $wcm_type_hits <= 0) {
            continue;
        }
        $wcm_type_labels[] = wcm_zb_type_label_2565_crawlmonitor((string) $wcm_type_slug);
        $wcm_type_data[] = (int) $wcm_type_hits;
        $wcm_type_colors[] = wcm_zb_chart_type_color_2565_crawlmonitor((string) $wcm_type_slug);
    }

    wcm_zb_chart_render_2565_crawlmonitor(array(
        'id'       => 'overview-types',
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

    $wcm_ai_labels = array(
        wcm_zb_type_label_2565_crawlmonitor('ai_training'),
        wcm_zb_type_label_2565_crawlmonitor('ai_search'),
        wcm_zb_type_label_2565_crawlmonitor('ai_assistant'),
    );
    $wcm_ai_data = array(
        (int) $wcm_stats['ai_training'],
        (int) $wcm_stats['ai_search'],
        (int) $wcm_stats['ai_assistant'],
    );
    $wcm_ai_colors = array(
        wcm_zb_chart_type_color_2565_crawlmonitor('ai_training'),
        wcm_zb_chart_type_color_2565_crawlmonitor('ai_search'),
        wcm_zb_chart_type_color_2565_crawlmonitor('ai_assistant'),
    );

    wcm_zb_chart_render_2565_crawlmonitor(array(
        'id'       => 'overview-ai-split',
        'title'    => 'AI 爬虫构成',
        'has_data' => array_sum($wcm_ai_data) > 0,
        'payload'  => array(
            'type'     => 'doughnut',
            'labels'   => $wcm_ai_labels,
            'datasets' => array(
                array(
                    'label'           => '访问次数',
                    'data'            => $wcm_ai_data,
                    'backgroundColor' => $wcm_ai_colors,
                    'borderColor'     => '#ffffff',
                    'borderWidth'     => 2,
                    'hoverOffset'     => 6,
                    'cutout'          => '62%',
                ),
            ),
            'options'  => array('legend' => true),
        ),
    ));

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
        'id'       => 'overview-statuses',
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

<div class="wcm-zb-grid wcm-zb-grid--two">
    <?php
    $wcm_bot_labels = array();
    $wcm_bot_data = array();
    $wcm_bot_colors = array();
    foreach ($wcm_top_bots as $wcm_bot_row) {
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
        'id'       => 'overview-top-bots',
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

    $wcm_vendor_labels = array();
    $wcm_vendor_data = array();
    foreach ($wcm_vendors as $wcm_vendor_row) {
        if (!is_array($wcm_vendor_row)) {
            continue;
        }
        $wcm_vendor_name = isset($wcm_vendor_row['vendor']) ? (string) $wcm_vendor_row['vendor'] : '';
        $wcm_vendor_hits = isset($wcm_vendor_row['hits']) ? (int) $wcm_vendor_row['hits'] : 0;
        if ('' === $wcm_vendor_name || $wcm_vendor_hits <= 0) {
            continue;
        }
        $wcm_vendor_labels[] = $wcm_vendor_name;
        $wcm_vendor_data[] = $wcm_vendor_hits;
    }

    wcm_zb_chart_render_2565_crawlmonitor(array(
        'id'       => 'overview-vendors',
        'title'    => '厂商分布',
        'has_data' => !empty($wcm_vendor_data),
        'payload'  => array(
            'type'     => 'bar',
            'labels'   => $wcm_vendor_labels,
            'datasets' => array(
                array(
                    'label'           => '访问次数',
                    'data'            => $wcm_vendor_data,
                    'backgroundColor' => '#8b5cf6',
                    'borderRadius'    => 5,
                    'borderSkipped'   => false,
                    'maxBarThickness' => 24,
                ),
            ),
            'options'  => array('horizontal' => true, 'legend' => false),
        ),
    ));
    ?>
</div>

<?php
wcm_zb_chart_render_2565_crawlmonitor(array(
    'id'       => 'overview-hourly',
    'title'    => '按小时分布',
    'desc'     => '按站点时区统计一天中各小时的请求数。',
    'has_data' => !empty($wcm_hourly['values']) && array_sum($wcm_hourly['values']) > 0,
    'payload'  => array(
        'type'     => 'bar',
        'labels'   => $wcm_hourly['labels'],
        'datasets' => array(
            array(
                'label'           => '访问次数',
                'data'            => $wcm_hourly['values'],
                'backgroundColor' => '#6366f1',
                'borderRadius'    => 5,
                'borderSkipped'   => false,
                'maxBarThickness' => 18,
            ),
        ),
        'options'  => array('legend' => false),
    ),
));
?>

<div class="wcm-zb-grid wcm-zb-grid--two">
    <section class="wcm-zb-card">
        <div class="wcm-zb-card-head">
            <div><h3 class="wcm-zb-card-title">热门路径</h3></div>
        </div>
        <div class="wcm-zb-card-body wcm-zb-card-body--table">
            <?php if (array() === $wcm_top_paths) { ?>
                <div class="wcm-zb-empty"><p><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_empty_table); ?></p></div>
            <?php } else { ?>
                <div class="wcm-zb-table-wrap">
                    <table class="wcm-zb-table">
                        <thead><tr><th scope="col">路径</th><th scope="col">访问次数</th></tr></thead>
                        <tbody>
                        <?php foreach ($wcm_top_paths as $wcm_path_row) {
                            $wcm_path = isset($wcm_path_row['request_path']) ? (string) $wcm_path_row['request_path'] : '';
                            $wcm_path_label = '' !== $wcm_path ? $wcm_path : '/';
                            ?>
                            <tr>
                                <td>
                                    <div class="wcm-zb-path-cell">
                                        <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array('q' => $wcm_path_label))); ?>"><code class="wcm-zb-code" title="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_path_label); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_path_label); ?></code></a>
                                    </div>
                                </td>
                                <td><?php echo wcm_zb_ui_num_2565_crawlmonitor(isset($wcm_path_row['hits']) ? (int) $wcm_path_row['hits'] : 0); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </section>

    <section class="wcm-zb-card">
        <div class="wcm-zb-card-head">
            <div><h3 class="wcm-zb-card-title">热门 404 路径</h3></div>
        </div>
        <div class="wcm-zb-card-body wcm-zb-card-body--table">
            <?php if (array() === $wcm_top_404) { ?>
                <div class="wcm-zb-empty"><p><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_empty_table); ?></p></div>
            <?php } else { ?>
                <div class="wcm-zb-table-wrap">
                    <table class="wcm-zb-table">
                        <thead>
                        <tr>
                            <th scope="col">路径</th>
                            <th scope="col">访问次数</th>
                            <th scope="col">爬虫</th>
                            <th scope="col">最近出现</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($wcm_top_404 as $wcm_404_row) {
                            $wcm_404_path = isset($wcm_404_row['request_path']) ? (string) $wcm_404_row['request_path'] : '';
                            $wcm_404_label = '' !== $wcm_404_path ? $wcm_404_path : '/';
                            $wcm_404_last = isset($wcm_404_row['last_seen']) ? (int) $wcm_404_row['last_seen'] : 0;
                            ?>
                            <tr>
                                <td>
                                    <div class="wcm-zb-path-cell">
                                        <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array('q' => $wcm_404_label))); ?>"><code class="wcm-zb-code" title="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_404_label); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_404_label); ?></code></a>
                                    </div>
                                </td>
                                <td><?php echo wcm_zb_ui_num_2565_crawlmonitor(isset($wcm_404_row['hits']) ? (int) $wcm_404_row['hits'] : 0); ?></td>
                                <td><?php echo wcm_zb_ui_num_2565_crawlmonitor(isset($wcm_404_row['bots']) ? (int) $wcm_404_row['bots'] : 0); ?></td>
                                <td class="wcm-zb-nowrap"><?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_time_2565_crawlmonitor($wcm_404_last, 'Y-m-d H:i')); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </section>
</div>

<div class="wcm-zb-grid wcm-zb-grid--two">
    <section class="wcm-zb-card">
        <div class="wcm-zb-card-head">
            <div><h3 class="wcm-zb-card-title">热门 IP</h3></div>
        </div>
        <div class="wcm-zb-card-body wcm-zb-card-body--table">
            <?php if (array() === $wcm_top_ips) { ?>
                <div class="wcm-zb-empty"><p><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_empty_table); ?></p></div>
            <?php } else { ?>
                <div class="wcm-zb-table-wrap">
                    <table class="wcm-zb-table">
                        <thead>
                        <tr>
                            <th scope="col">IP</th>
                            <th scope="col">访问次数</th>
                            <th scope="col">爬虫</th>
                            <th scope="col">最近出现</th>
                            <th scope="col">已屏蔽 (403)</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($wcm_top_ips as $wcm_ip_row) {
                            $wcm_ip_value = isset($wcm_ip_row['ip']) ? (string) $wcm_ip_row['ip'] : '';
                            $wcm_ip_last = isset($wcm_ip_row['last_seen']) ? (int) $wcm_ip_row['last_seen'] : 0;
                            $wcm_ip_block = isset($wcm_ip_row['blocked']) ? (int) $wcm_ip_row['blocked'] : 0;
                            ?>
                            <tr>
                                <td class="wcm-zb-nowrap">
                                    <?php if ('' !== $wcm_ip_value) { ?>
                                        <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array('q' => $wcm_ip_value))); ?>"><code class="wcm-zb-code"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_ip_value); ?></code></a>
                                    <?php } else { ?>
                                        <span class="wcm-zb-muted">—</span>
                                    <?php } ?>
                                </td>
                                <td><?php echo wcm_zb_ui_num_2565_crawlmonitor(isset($wcm_ip_row['hits']) ? (int) $wcm_ip_row['hits'] : 0); ?></td>
                                <td><?php echo wcm_zb_ui_num_2565_crawlmonitor(isset($wcm_ip_row['bots']) ? (int) $wcm_ip_row['bots'] : 0); ?></td>
                                <td class="wcm-zb-nowrap"><?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_time_2565_crawlmonitor($wcm_ip_last, 'Y-m-d H:i')); ?></td>
                                <td>
                                    <?php if ($wcm_ip_block > 0) { ?>
                                        <span class="wcm-zb-badge wcm-zb-badge--bad"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_ip_block); ?></span>
                                    <?php } else { ?>
                                        <span class="wcm-zb-muted">—</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </section>

    <section class="wcm-zb-card">
        <div class="wcm-zb-card-head">
            <div>
                <h3 class="wcm-zb-card-title">策略文件访问</h3>
                <p class="wcm-zb-card-sub">robots.txt、llms.txt 和站点地图请求。</p>
            </div>
        </div>
        <div class="wcm-zb-card-body wcm-zb-card-body--table">
            <?php if (array() === $wcm_policy_hits) { ?>
                <div class="wcm-zb-empty"><p><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_empty_table); ?></p></div>
            <?php } else { ?>
                <div class="wcm-zb-table-wrap">
                    <table class="wcm-zb-table">
                        <thead><tr><th scope="col">路径</th><th scope="col">访问次数</th><th scope="col">最近出现</th></tr></thead>
                        <tbody>
                        <?php foreach ($wcm_policy_hits as $wcm_policy_row) {
                            $wcm_policy_path = isset($wcm_policy_row['request_path']) ? (string) $wcm_policy_row['request_path'] : '';
                            $wcm_policy_label = '' !== $wcm_policy_path ? $wcm_policy_path : '/';
                            $wcm_policy_last = isset($wcm_policy_row['last_seen']) ? (int) $wcm_policy_row['last_seen'] : 0;
                            ?>
                            <tr>
                                <td>
                                    <div class="wcm-zb-path-cell">
                                        <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array('q' => $wcm_policy_label))); ?>"><code class="wcm-zb-code" title="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_policy_label); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_policy_label); ?></code></a>
                                    </div>
                                </td>
                                <td><?php echo wcm_zb_ui_num_2565_crawlmonitor(isset($wcm_policy_row['hits']) ? (int) $wcm_policy_row['hits'] : 0); ?></td>
                                <td class="wcm-zb-nowrap"><?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_time_2565_crawlmonitor($wcm_policy_last, 'Y-m-d H:i')); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </section>
</div>

<section class="wcm-zb-card" id="wcm-recent-requests">
    <div class="wcm-zb-card-head">
        <div><h3 class="wcm-zb-card-title">最近的爬虫请求</h3></div>
    </div>
    <div class="wcm-zb-card-body wcm-zb-card-body--table">
        <?php if (array() === $wcm_recent) { ?>
            <div class="wcm-zb-empty"><p><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_empty_table); ?></p></div>
        <?php } else { ?>
            <div class="wcm-zb-table-wrap">
                <table class="wcm-zb-table">
                    <thead>
                    <tr>
                        <th scope="col">时间</th>
                        <th scope="col">爬虫</th>
                        <th scope="col">类型</th>
                        <th scope="col">路径</th>
                        <th scope="col">状态</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($wcm_recent as $wcm_hit) {
                        $wcm_hit_path = '' !== $wcm_hit['path'] ? $wcm_hit['path'] : '/';
                        $wcm_hit_name = '' !== $wcm_hit['bot_name'] ? $wcm_hit['bot_name'] : ($wcm_hit['bot_key'] !== '' ? $wcm_hit['bot_key'] : '未知');
                        ?>
                        <tr>
                            <td class="wcm-zb-nowrap"><?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_time_2565_crawlmonitor($wcm_hit['time'], 'Y-m-d H:i')); ?></td>
                            <td>
                                <?php if ('' !== $wcm_hit['bot_key']) { ?>
                                    <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array('q' => $wcm_hit['bot_key']))); ?>"><strong><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit_name); ?></strong></a>
                                <?php } else { ?>
                                    <strong><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit_name); ?></strong>
                                <?php } ?>
                            </td>
                            <td><span class="wcm-zb-type <?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_tone_class_2565_crawlmonitor($wcm_hit['type'])); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_type_label_2565_crawlmonitor($wcm_hit['type'])); ?></span></td>
                            <td>
                                <div class="wcm-zb-path-cell">
                                    <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array('q' => $wcm_hit_path))); ?>"><code class="wcm-zb-code" title="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit_path); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit_path); ?></code></a>
                                </div>
                            </td>
                            <td><span class="wcm-zb-status wcm-zb-status--<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_status_tone_2565_crawlmonitor($wcm_hit['status'])); ?>"><?php echo (int) $wcm_hit['status']; ?></span></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>

            <nav class="wcm-zb-pager" aria-label="最近请求分页">
                <span class="wcm-zb-pager-info">第 <?php echo (int) $wcm_recent_page; ?> 页，共 <?php echo (int) $wcm_recent_pages; ?> 页 · 共 <?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_recent_total); ?> 条 · 每页 <?php echo (int) $wcm_recent_per_page; ?> 条</span>
                <div class="wcm-zb-pager-links">
                    <?php if ($wcm_recent_page > 1) { ?>
                        <a class="wcm-zb-pager-link" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('overview', array('days' => $wcm_days, 'wcm_recent_page' => $wcm_recent_page - 1)) . '#wcm-recent-requests'); ?>" rel="prev">上一页</a>
                    <?php } else { ?>
                        <span class="wcm-zb-pager-link is-disabled" aria-disabled="true">上一页</span>
                    <?php } ?>
                    <?php if ($wcm_recent_page < $wcm_recent_pages) { ?>
                        <a class="wcm-zb-pager-link" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('overview', array('days' => $wcm_days, 'wcm_recent_page' => $wcm_recent_page + 1)) . '#wcm-recent-requests'); ?>" rel="next">下一页</a>
                    <?php } else { ?>
                        <span class="wcm-zb-pager-link is-disabled" aria-disabled="true">下一页</span>
                    <?php } ?>
                </div>
            </nav>
        <?php } ?>
    </div>
</section>
