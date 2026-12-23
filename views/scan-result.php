<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

if (empty($wcm_scan) || !is_array($wcm_scan)) {
    return;
}

$wcm_kind = isset($wcm_kind) && 'llms' === $wcm_kind ? 'llms' : 'robots';
$wcm_result = isset($wcm_scan['result']) && is_array($wcm_scan['result']) ? $wcm_scan['result'] : array();
$wcm_cached = !empty($wcm_scan['cached']);
$wcm_time = isset($wcm_scan['fetched_at']) ? (int) $wcm_scan['fetched_at'] : time();
$wcm_filename = 'llms' === $wcm_kind ? 'llms.txt' : 'robots.txt';
$wcm_url = isset($wcm_result['url']) ? (string) $wcm_result['url'] : '';
$wcm_exists = !empty($wcm_result['exists']);
$wcm_status = isset($wcm_result['status']) ? (int) $wcm_result['status'] : 0;
$wcm_error = isset($wcm_result['error']) ? trim((string) $wcm_result['error']) : '';
$wcm_note = isset($wcm_result['note']) ? trim((string) $wcm_result['note']) : '';
$wcm_match = !empty($wcm_result['matches_local']);
$wcm_remote = isset($wcm_result['content']) ? (string) $wcm_result['content'] : '';
$wcm_physical = !empty($wcm_result['physical_exists']);
$wcm_physical_path = isset($wcm_result['physical_path']) ? (string) $wcm_result['physical_path'] : '';
$wcm_managed = !empty($wcm_result['physical_managed']);
$wcm_reasons = isset($wcm_result['conflict_reasons']) && is_array($wcm_result['conflict_reasons'])
    ? $wcm_result['conflict_reasons'] : array();
$wcm_reason_messages = array(
    'physical_file_exists' => '站点根目录已存在物理 ' . $wcm_filename . '。',
    'not_served' => '已启用插件 ' . $wcm_filename . ' 内容，但线上 URL 未提供该内容。',
    'remote_content_differs' => '线上内容与插件中配置的内容不同。',
    'unreachable' => '无法获取线上文件。',
    'disabled_but_served' => '插件已停用该内容，但线上 URL 仍返回了文件，可能是站点根目录的用户文件。',
    'license_invalid_but_served' => '授权无效，但线上 URL 仍返回了文件，可能是站点根目录的用户文件。',
);
?>
<div class="wcm-rb-scan">
    <h3>线上 <?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_filename); ?> 分析</h3>
    <p class="wcm-rb-muted">
        上次检查：<?php echo wcm_zb_ui_e_2565_crawlmonitor(date('Y-m-d H:i', $wcm_time)); ?><?php echo $wcm_cached ? '（缓存结果）' : ''; ?>
    </p>

    <?php if ('' !== $wcm_error) { ?>
        <div class="wcm-rb-note wcm-rb-note--error">
            <p>无法获取线上 <?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_filename); ?>：<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_error); ?></p>
        </div>
    <?php } ?>

    <?php if ('' !== $wcm_note) { ?>
        <div class="wcm-rb-note">
            <p><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_note); ?></p>
        </div>
    <?php } ?>

    <?php if (!empty($wcm_reasons)) { ?>
        <div class="wcm-rb-note wcm-rb-note--warn">
            <p><strong>可能的问题</strong></p>
            <ul>
                <?php foreach ($wcm_reasons as $wcm_reason) { ?>
                    <?php $wcm_reason = is_scalar($wcm_reason) ? (string) $wcm_reason : ''; ?>
                    <li><?php echo wcm_zb_ui_e_2565_crawlmonitor(isset($wcm_reason_messages[$wcm_reason]) ? $wcm_reason_messages[$wcm_reason] : $wcm_reason); ?></li>
                <?php } ?>
            </ul>
        </div>
    <?php } ?>

    <div class="wcm-rb-grid">
        <div class="wcm-rb-analysis-item">
            <h4>线上 URL</h4>
            <p>
                <?php if ('' !== $wcm_url && preg_match('#^https?://#i', $wcm_url)) { ?>
                    <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_url); ?></a>
                <?php } else { ?>
                    <span class="wcm-rb-muted">—</span>
                <?php } ?>
            </p>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>HTTP 状态</h4>
            <p>
                <?php if ($wcm_status > 0) { ?>
                    <span class="wcm-rb-badge wcm-rb-badge--<?php echo ($wcm_status >= 200 && $wcm_status < 300) ? 'ok' : 'warn'; ?>"><?php echo (int) $wcm_status; ?></span>
                <?php } else { ?>
                    <span class="wcm-rb-muted">—</span>
                <?php } ?>
            </p>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>文件存在</h4>
            <p><?php echo $wcm_exists ? '是' : '否'; ?></p>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>与配置内容一致</h4>
            <p><?php echo $wcm_match ? '是' : '否'; ?></p>
        </div>
        <div class="wcm-rb-analysis-item">
            <h4>物理文件</h4>
            <?php if ($wcm_physical) { ?>
                <p><?php echo $wcm_managed ? '由本插件写入：' : '不是本插件写入的内容：'; ?><code><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_physical_path); ?></code></p>
            <?php } else { ?>
                <p class="wcm-rb-muted">站点根目录没有物理文件。</p>
            <?php } ?>
        </div>
    </div>

    <?php if (isset($wcm_result['analysis']) && is_array($wcm_result['analysis'])) { ?>
        <h4>内容分析</h4>
        <?php
        $wcm_analysis = $wcm_result['analysis'];
        include __DIR__ . ('llms' === $wcm_kind ? '/llms-analysis.php' : '/robots-analysis.php');
        ?>
    <?php } ?>

    <?php if ($wcm_exists && '' !== trim($wcm_remote)) { ?>
        <details class="wcm-rb-details">
            <summary>显示线上内容</summary>
            <pre class="wcm-rb-pre"><?php echo wcm_zb_ui_e_2565_crawlmonitor(substr($wcm_remote, 0, 5000)); ?></pre>
        </details>
    <?php } ?>
</div>
