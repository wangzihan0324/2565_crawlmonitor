<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

if (empty($wcm_analysis) || !is_array($wcm_analysis)) {
    return;
}

$wcm_valid = !empty($wcm_analysis['valid']);
$wcm_groups = isset($wcm_analysis['groups']) && is_array($wcm_analysis['groups']) ? $wcm_analysis['groups'] : array();
$wcm_agents = isset($wcm_analysis['agents']) && is_array($wcm_analysis['agents']) ? $wcm_analysis['agents'] : array();
$wcm_ai = isset($wcm_analysis['ai_agents']) && is_array($wcm_analysis['ai_agents']) ? $wcm_analysis['ai_agents'] : array();
$wcm_sitemaps = isset($wcm_analysis['sitemaps']) && is_array($wcm_analysis['sitemaps']) ? $wcm_analysis['sitemaps'] : array();
$wcm_unknown = isset($wcm_analysis['unknown_directives']) && is_array($wcm_analysis['unknown_directives']) ? $wcm_analysis['unknown_directives'] : array();
$wcm_allow = isset($wcm_analysis['allow']) && is_array($wcm_analysis['allow']) ? $wcm_analysis['allow'] : array();
$wcm_disallow = isset($wcm_analysis['disallow']) && is_array($wcm_analysis['disallow']) ? $wcm_analysis['disallow'] : array();
$wcm_warnings = isset($wcm_analysis['warnings']) && is_array($wcm_analysis['warnings']) ? $wcm_analysis['warnings'] : array();
?>
<div class="wcm-rb-analysis">
    <p class="wcm-rb-analysis-summary">
        <span class="wcm-rb-badge wcm-rb-badge--<?php echo $wcm_valid ? 'ok' : 'warn'; ?>">
            <?php echo $wcm_valid ? '有效' : '需要注意'; ?>
        </span>
        <span class="wcm-rb-muted"><?php echo wcm_zb_ui_num_2565_crawlmonitor(count($wcm_groups)); ?> 个用户代理分组</span>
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
            <h4>用户代理</h4>
            <?php if (empty($wcm_agents)) { ?>
                <p class="wcm-rb-muted">—</p>
            <?php } else { ?>
                <ul class="wcm-rb-tokens">
                    <?php foreach ($wcm_agents as $wcm_agent) { ?>
                        <li><code><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_agent); ?></code></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>AI 爬虫标识</h4>
            <?php if (empty($wcm_ai)) { ?>
                <p class="wcm-rb-muted">—</p>
            <?php } else { ?>
                <ul class="wcm-rb-tokens">
                    <?php foreach ($wcm_ai as $wcm_agent) { ?>
                        <li><code><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_agent); ?></code></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>站点地图</h4>
            <?php if (empty($wcm_sitemaps)) { ?>
                <p class="wcm-rb-muted">—</p>
            <?php } else { ?>
                <ul class="wcm-rb-tokens">
                    <?php foreach ($wcm_sitemaps as $wcm_sitemap) { ?>
                        <li><code><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_sitemap); ?></code></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>未知指令</h4>
            <?php if (empty($wcm_unknown)) { ?>
                <p class="wcm-rb-muted">—</p>
            <?php } else { ?>
                <ul class="wcm-rb-tokens">
                    <?php foreach ($wcm_unknown as $wcm_directive) { ?>
                        <li><code><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_directive); ?></code></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
    </div>

    <div class="wcm-rb-grid">
        <div class="wcm-rb-analysis-item">
            <h4>允许规则</h4>
            <?php if (empty($wcm_allow)) { ?>
                <p class="wcm-rb-muted">—</p>
            <?php } else { ?>
                <ul class="wcm-rb-tokens">
                    <?php foreach ($wcm_allow as $wcm_rule) { ?>
                        <li><code><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== (string) $wcm_rule ? (string) $wcm_rule : '/'); ?></code></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>禁止规则</h4>
            <?php if (empty($wcm_disallow)) { ?>
                <p class="wcm-rb-muted">—</p>
            <?php } else { ?>
                <ul class="wcm-rb-tokens">
                    <?php foreach ($wcm_disallow as $wcm_rule) { ?>
                        <li><code><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== (string) $wcm_rule ? (string) $wcm_rule : '/'); ?></code></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
    </div>

    <?php if (!empty($wcm_groups)) { ?>
        <details class="wcm-rb-details">
            <summary>显示 <?php echo wcm_zb_ui_num_2565_crawlmonitor(count($wcm_groups)); ?> 个用户代理分组</summary>
            <?php foreach ($wcm_groups as $wcm_group) { ?>
                <?php
                $wcm_group_agents = isset($wcm_group['agents']) && is_array($wcm_group['agents']) ? $wcm_group['agents'] : array();
                $wcm_group_rules = isset($wcm_group['rules']) && is_array($wcm_group['rules']) ? $wcm_group['rules'] : array();
                $wcm_crawl_delay = isset($wcm_group['crawl_delay']) && null !== $wcm_group['crawl_delay'] ? (string) $wcm_group['crawl_delay'] : '';
                ?>
                <div class="wcm-rb-group">
                    <p>
                        <strong>用户代理：</strong>
                        <?php echo wcm_zb_ui_e_2565_crawlmonitor(implode(', ', array_map('strval', $wcm_group_agents))); ?>
                    </p>
                    <?php if ('' !== $wcm_crawl_delay) { ?>
                        <p><strong>抓取延迟：</strong> <?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_crawl_delay); ?></p>
                    <?php } ?>
                    <?php if (!empty($wcm_group_rules)) { ?>
                        <ul class="wcm-rb-rules">
                            <?php foreach ($wcm_group_rules as $wcm_group_rule) { ?>
                                <?php
                                $wcm_rule_type = isset($wcm_group_rule['type']) ? strtolower((string) $wcm_group_rule['type']) : '';
                                $wcm_rule_path = isset($wcm_group_rule['path']) ? (string) $wcm_group_rule['path'] : '';
                                ?>
                                <li>
                                    <span class="wcm-rb-badge wcm-rb-badge--muted"><?php echo 'allow' === $wcm_rule_type ? '允许' : '禁止'; ?></span>
                                    <code><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_rule_path ? $wcm_rule_path : '/'); ?></code>
                                </li>
                            <?php } ?>
                        </ul>
                    <?php } ?>
                </div>
            <?php } ?>
        </details>
    <?php } ?>
</div>
