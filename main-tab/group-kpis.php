<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

$wcm_ps = isset($wcm_stats) && is_array($wcm_stats) ? $wcm_stats : array();

$wcm_kpi_total = isset($wcm_ps['total']) ? (int) $wcm_ps['total'] : 0;
$wcm_kpi_bots = isset($wcm_ps['unique_bots']) ? (int) $wcm_ps['unique_bots'] : 0;
$wcm_kpi_ips = isset($wcm_ps['unique_ips']) ? (int) $wcm_ps['unique_ips'] : 0;
$wcm_kpi_paths = isset($wcm_ps['unique_paths']) ? (int) $wcm_ps['unique_paths'] : 0;
$wcm_kpi_blocked = isset($wcm_ps['blocked']) ? (int) $wcm_ps['blocked'] : 0;
$wcm_kpi_rate = isset($wcm_ps['blocked_rate']) ? (float) $wcm_ps['blocked_rate'] : 0.0;
$wcm_kpi_avg = isset($wcm_ps['avg_response_ms']) ? (int) $wcm_ps['avg_response_ms'] : 0;
?>
<div class="wcm-zb-kpis wcm-zb-kpis--four">
    <article class="wcm-zb-kpi wcm-zb-kpi--slate">
        <div class="wcm-zb-kpi-top">
            <span class="wcm-zb-kpi-icon"><i class="icon-bar-chart" aria-hidden="true"></i></span>
            <span class="wcm-zb-kpi-label">总访问次数</span>
        </div>
        <div class="wcm-zb-kpi-value"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_kpi_total); ?></div>
        <div class="wcm-zb-kpi-meta">不同路径数：<?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_kpi_paths); ?></div>
    </article>

    <article class="wcm-zb-kpi wcm-zb-kpi--cyan">
        <div class="wcm-zb-kpi-top">
            <span class="wcm-zb-kpi-icon"><i class="icon-diagram-3" aria-hidden="true"></i></span>
            <span class="wcm-zb-kpi-label">不同爬虫数</span>
        </div>
        <div class="wcm-zb-kpi-value"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_kpi_bots); ?></div>
        <div class="wcm-zb-kpi-meta">不同 IP 数：<?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_kpi_ips); ?></div>
    </article>

    <article class="wcm-zb-kpi wcm-zb-kpi--rose">
        <div class="wcm-zb-kpi-top">
            <span class="wcm-zb-kpi-icon"><i class="icon-shield" aria-hidden="true"></i></span>
            <span class="wcm-zb-kpi-label">已屏蔽 (403)</span>
        </div>
        <div class="wcm-zb-kpi-value"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_kpi_blocked); ?></div>
        <div class="wcm-zb-kpi-meta">屏蔽率：<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_chart_decimal_2565_crawlmonitor($wcm_kpi_rate, 1)); ?>%</div>
    </article>

    <article class="wcm-zb-kpi wcm-zb-kpi--amber">
        <div class="wcm-zb-kpi-top">
            <span class="wcm-zb-kpi-icon"><i class="icon-stopwatch" aria-hidden="true"></i></span>
            <span class="wcm-zb-kpi-label">平均响应时间</span>
        </div>
        <div class="wcm-zb-kpi-value"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_kpi_avg); ?> 毫秒</div>
    </article>
</div>
