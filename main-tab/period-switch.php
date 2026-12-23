<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

$wcm_periods = array(1 => '最近 24 小时', 7 => '最近 7 天', 30 => '最近 30 天');
if (90 === (int) $wcm_days) {
    $wcm_periods[90] = '最近 90 天';
}

$wcm_period_args = isset($wcm_period_args) && is_array($wcm_period_args) ? $wcm_period_args : array();
?>
<nav class="wcm-zb-period-switch" aria-label="流量时间范围">
    <?php foreach ($wcm_periods as $wcm_period_days => $wcm_period_label) {
        $wcm_period_on = (int) $wcm_period_days === (int) $wcm_days;
        $wcm_period_url = wcm_zb_ui_url_2565_crawlmonitor($wcm_tab, array_merge($wcm_period_args, array('days' => $wcm_period_days)));
        ?>
        <a class="wcm-zb-period-link<?php echo $wcm_period_on ? ' is-active' : ''; ?>"
           href="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_period_url); ?>"
           <?php echo $wcm_period_on ? 'aria-current="page"' : ''; ?>><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_period_label); ?></a>
    <?php } ?>
</nav>
