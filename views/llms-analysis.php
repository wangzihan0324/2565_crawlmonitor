<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

if (empty($wcm_analysis) || !is_array($wcm_analysis)) {
    return;
}

$wcm_valid = !empty($wcm_analysis['valid']);
$wcm_warnings = isset($wcm_analysis['warnings']) && is_array($wcm_analysis['warnings']) ? $wcm_analysis['warnings'] : array();
$wcm_checks = isset($wcm_analysis['checks']) && is_array($wcm_analysis['checks']) ? $wcm_analysis['checks'] : array();
$wcm_sections = isset($wcm_analysis['sections']) && is_array($wcm_analysis['sections']) ? $wcm_analysis['sections'] : array();
$wcm_links = isset($wcm_analysis['links']) && is_array($wcm_analysis['links']) ? $wcm_analysis['links'] : array();
$wcm_title = isset($wcm_analysis['title']) ? (string) $wcm_analysis['title'] : '';
$wcm_summary = isset($wcm_analysis['summary']) ? (string) $wcm_analysis['summary'] : '';
$wcm_checks = array(
    'has_title' => !empty($wcm_checks['has_title']),
    'has_summary' => !empty($wcm_checks['has_summary']),
    'has_sections' => !empty($wcm_checks['has_sections']),
    'has_links' => !empty($wcm_checks['has_links']),
);
$wcm_check_labels = array(
    'has_title' => '包含一级标题',
    'has_summary' => '包含摘要引用块',
    'has_sections' => '包含章节标题',
    'has_links' => '包含 Markdown 链接',
);
?>
<div class="wcm-rb-analysis">
    <p class="wcm-rb-analysis-summary">
        <span class="wcm-rb-badge wcm-rb-badge--<?php echo $wcm_valid ? 'ok' : 'warn'; ?>">
            <?php echo $wcm_valid ? '有效' : '需要注意'; ?>
        </span>
        <?php if (isset($wcm_analysis['length'])) { ?>
            <span class="wcm-rb-muted"><?php echo wcm_zb_ui_num_2565_crawlmonitor((int) $wcm_analysis['length']); ?> 字节</span>
        <?php } ?>
    </p>

    <?php if (!empty($wcm_warnings)) { ?>
        <ul class="wcm-rb-warnings">
            <?php foreach ($wcm_warnings as $wcm_warning) { ?>
                <li><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_warning); ?></li>
            <?php } ?>
        </ul>
    <?php } ?>

    <div class="wcm-rb-grid">
        <div class="wcm-rb-analysis-item">
            <h4>标题</h4>
            <p><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_title ? $wcm_title : '—'); ?></p>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>摘要</h4>
            <p><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_summary ? $wcm_summary : '—'); ?></p>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>章节</h4>
            <?php if (empty($wcm_sections)) { ?>
                <p class="wcm-rb-muted">—</p>
            <?php } else { ?>
                <ul class="wcm-rb-tokens">
                    <?php foreach ($wcm_sections as $wcm_section) { ?>
                        <li><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_section); ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>检查项</h4>
            <ul class="wcm-rb-checks">
                <?php foreach ($wcm_checks as $wcm_check_key => $wcm_check_value) { ?>
                    <li>
                        <span class="wcm-rb-badge wcm-rb-badge--<?php echo $wcm_check_value ? 'ok' : 'warn'; ?>">
                            <?php echo $wcm_check_value ? '是' : '否'; ?>
                        </span>
                        <?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_check_labels[$wcm_check_key]); ?>
                    </li>
                <?php } ?>
            </ul>
        </div>
    </div>

    <?php if (!empty($wcm_links)) { ?>
        <details class="wcm-rb-details">
            <summary>显示 <?php echo wcm_zb_ui_num_2565_crawlmonitor(count($wcm_links)); ?> 个链接</summary>
            <ul class="wcm-rb-tokens">
                <?php foreach (array_slice($wcm_links, 0, 100) as $wcm_link) { ?>
                    <?php
                    $wcm_link_text = isset($wcm_link['text']) ? (string) $wcm_link['text'] : '';
                    $wcm_link_url = isset($wcm_link['url']) ? (string) $wcm_link['url'] : '';
                    $wcm_link_safe = '' !== $wcm_link_url
                        && (!preg_match('/^[a-z][a-z0-9+.-]*:/i', $wcm_link_url) || preg_match('#^https?://#i', $wcm_link_url));
                    ?>
                    <li>
                        <?php if ($wcm_link_safe) { ?>
                            <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_link_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_link_text ? $wcm_link_text : $wcm_link_url); ?></a>
                        <?php } else { ?>
                            <?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_link_text ? $wcm_link_text : $wcm_link_url); ?>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </details>
    <?php } ?>
</div>
