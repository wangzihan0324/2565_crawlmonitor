<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

if (empty($wcm_type_filters) || !is_array($wcm_type_filters)) {
    return;
}
?>
<div class="wcm-zb-filter-bar">
    <div class="wcm-zb-filter-tabs" role="navigation" aria-label="按爬虫类型筛选">
        <?php foreach ($wcm_type_filters as $wcm_filter) {
            $wcm_filter_label = isset($wcm_filter['label']) ? (string) $wcm_filter['label'] : '';
            $wcm_filter_count = isset($wcm_filter['count']) ? (int) $wcm_filter['count'] : 0;
            $wcm_filter_url = isset($wcm_filter['url']) ? (string) $wcm_filter['url'] : '';
            $wcm_filter_active = !empty($wcm_filter['active']);
            ?>
            <a class="wcm-zb-filter-tab<?php echo $wcm_filter_active ? ' is-active' : ''; ?>"
               href="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_filter_url); ?>"
               <?php echo $wcm_filter_active ? 'aria-current="page"' : ''; ?>>
                <?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_filter_label); ?>
                <span class="wcm-zb-count"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_filter_count); ?></span>
            </a>
        <?php } ?>
    </div>
    <span class="wcm-zb-filter-note">累计总数</span>
</div>
