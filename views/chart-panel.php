<?php

if (!defined('WCM_ZB_ADMIN') || !isset($wcm_chart_id)) {
    exit;
}
?>
<section class="wcm-zb-card wcm-zb-chart-panel">
    <div class="wcm-zb-card-head">
        <div>
            <h3 class="wcm-zb-card-title"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_chart_title); ?></h3>
            <?php if ('' !== $wcm_chart_desc) { ?>
                <p class="wcm-zb-card-sub"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_chart_desc); ?></p>
            <?php } ?>
        </div>
    </div>
    <div class="wcm-zb-card-body">
        <?php if (!$wcm_chart_has_data) { ?>
            <div class="wcm-zb-empty"><p>该时间段没有数据。</p></div>
        <?php } else { ?>
            <div class="wcm-zb-chart-box"><canvas id="wcm-chart-<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_chart_id); ?>" role="img" aria-label="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_chart_title); ?>"></canvas></div>
            <script type="application/json" id="wcm-chart-data-<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_chart_id); ?>" data-wcm-chart="wcm-chart-<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_chart_id); ?>"><?php echo $wcm_chart_json; ?></script>
        <?php } ?>
    </div>
</section>
