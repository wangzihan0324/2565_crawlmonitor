<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

$wcm_robots_sync = \WCM\Robots_2565_crawlmonitor::sync();
$wcm_llms_sync = \WCM\Llms_2565_crawlmonitor::sync();
$wcm_robots_enabled = \WCM\Robots_2565_crawlmonitor::isEnabled();
$wcm_llms_enabled = \WCM\Llms_2565_crawlmonitor::isEnabled();
$wcm_robots_content = \WCM\Robots_2565_crawlmonitor::editableContent();
$wcm_llms_content = \WCM\Llms_2565_crawlmonitor::editableContent();
$wcm_robots_analysis = \WCM\Robots_2565_crawlmonitor::analyze($wcm_robots_content);
$wcm_llms_analysis = \WCM\Llms_2565_crawlmonitor::analyze($wcm_llms_content);
$wcm_robots_scan = \WCM\Robots_2565_crawlmonitor::lastScan();
$wcm_llms_scan = \WCM\Llms_2565_crawlmonitor::lastScan();
$wcm_robots_path = \WCM\Robots_2565_crawlmonitor::path();
$wcm_llms_path = \WCM\Llms_2565_crawlmonitor::path();
$wcm_robots_file_exists = '' !== $wcm_robots_path && is_file($wcm_robots_path);
$wcm_llms_file_exists = '' !== $wcm_llms_path && is_file($wcm_llms_path);
$wcm_robots_managed = \WCM\Robots_2565_crawlmonitor::isManaged();
$wcm_llms_managed = \WCM\Llms_2565_crawlmonitor::isManaged();
$wcm_robots_writable = '' !== $wcm_robots_path
    && ($wcm_robots_file_exists ? is_writable($wcm_robots_path) : is_writable(dirname($wcm_robots_path)));
$wcm_llms_writable = '' !== $wcm_llms_path
    && ($wcm_llms_file_exists ? is_writable($wcm_llms_path) : is_writable(dirname($wcm_llms_path)));
$wcm_robots_css = $zbp->host . 'zb_users/plugin/2565_crawlmonitor/css/robots.css';
$wcm_robots_css_ver = @filemtime(dirname(__DIR__) . '/css/robots.css');
$wcm_robots_token = $zbp->GetCSRFToken();
?>
<link rel="stylesheet" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_robots_css . '?v=' . (false === $wcm_robots_css_ver ? '1' : (string) $wcm_robots_css_ver)); ?>">

<div class="wcm-rb">
    <section class="wcm-rb-panel" id="wcm-rb-robots">
        <div class="wcm-rb-panel-head">
            <div>
                <h3 class="wcm-rb-panel-title">robots.txt</h3>
                <p class="wcm-rb-panel-desc">写入站点根目录的 robots.txt，由 Web 服务器直接提供。</p>
            </div>
            <div class="wcm-rb-badges">
                <span class="wcm-rb-badge wcm-rb-badge--<?php echo $wcm_robots_enabled ? 'ok' : 'muted'; ?>">
                    <?php echo $wcm_robots_enabled ? '已启用' : '已停用'; ?>
                </span>
                <span class="wcm-rb-badge wcm-rb-badge--<?php echo $wcm_robots_file_exists ? ($wcm_robots_managed ? 'ok' : 'warn') : 'muted'; ?>">
                    <?php echo $wcm_robots_file_exists ? ($wcm_robots_managed ? '已写入' : '已有其他文件') : '未写入'; ?>
                </span>
            </div>
        </div>

        <?php if (in_array($wcm_robots_sync['status'], array('conflict', 'error'), true) && '' !== $wcm_robots_sync['message']) { ?>
            <div class="wcm-rb-note wcm-rb-note--warn">
                <p><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_robots_sync['message']); ?></p>
            </div>
        <?php } ?>

        <?php if ($wcm_robots_enabled && !$wcm_robots_writable) { ?>
            <div class="wcm-rb-note wcm-rb-note--warn">
                <p>站点根目录不可写，无法保存 robots.txt。请检查目录权限。</p>
            </div>
        <?php } ?>

        <?php if ($wcm_robots_file_exists && !$wcm_robots_managed) { ?>
            <div class="wcm-rb-note wcm-rb-note--warn">
                <p>站点根目录已有的 robots.txt 不是本插件写入的内容，插件不会自动覆盖或删除它。Web 服务器可能会直接提供该文件。</p>
                <form method="post" action="admin/robots-action.php" data-wcm-confirm="将备份原 robots.txt，并用当前内容覆盖。确定继续？">
                    <input type="hidden" name="wcm_action" value="overwrite_robots">
                    <input type="hidden" name="wcm_confirm" value="1">
                    <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_robots_token); ?>">
                    <button type="submit" class="wcm-rb-btn wcm-rb-btn--sm">备份并覆盖 robots.txt</button>
                </form>
            </div>
        <?php } ?>

        <?php if ('' !== $wcm_robots_path) { ?>
            <p class="wcm-rb-file">
                文件：<code><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_robots_path); ?></code>
                <span class="wcm-rb-sep">·</span>
                <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(\WCM\Robots_2565_crawlmonitor::url()); ?>" target="_blank" rel="noopener noreferrer"><?php echo wcm_zb_ui_e_2565_crawlmonitor(\WCM\Robots_2565_crawlmonitor::url()); ?></a>
            </p>
        <?php } ?>

        <form method="post" action="admin/robots-action.php" class="wcm-rb-form" autocomplete="off">
            <input type="hidden" name="wcm_action" value="save_robots">
            <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_robots_token); ?>">

            <label class="wcm-rb-label" for="wcm-robots-content">robots.txt 内容</label>
            <textarea id="wcm-robots-content" name="robots_content" rows="16" class="wcm-rb-textarea" spellcheck="false"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_robots_content); ?></textarea>
            <p class="wcm-rb-help">留空保存会使用自动生成的内容。</p>

            <label class="wcm-rb-check">
                <input type="hidden" name="robots_enabled" value="0">
                <input type="checkbox" name="robots_enabled" value="1"<?php echo $wcm_robots_enabled ? ' checked="checked"' : ''; ?>>
                <span>启用 robots.txt</span>
            </label>

            <div class="wcm-rb-actions">
                <button type="submit" name="wcm_task" value="save" class="wcm-rb-btn wcm-rb-btn--primary">保存 robots.txt</button>
                <button type="submit" name="wcm_task" value="generate" class="wcm-rb-btn" data-wcm-confirm="用自动生成的内容替换当前 robots.txt 内容？">自动生成 robots.txt</button>
                <button type="submit" form="wcm-robots-scan-form" class="wcm-rb-btn">获取线上 robots.txt 并分析</button>
            </div>
        </form>

        <form id="wcm-robots-scan-form" method="post" action="admin/robots-action.php" hidden>
            <input type="hidden" name="wcm_action" value="scan_robots">
            <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_robots_token); ?>">
        </form>

        <details class="wcm-rb-details" open>
            <summary>分析当前内容</summary>
            <?php $wcm_analysis = $wcm_robots_analysis; include dirname(__DIR__) . '/views/robots-analysis.php'; ?>
        </details>

        <?php if (is_array($wcm_robots_scan)) { ?>
            <?php $wcm_scan = $wcm_robots_scan; $wcm_kind = 'robots'; include dirname(__DIR__) . '/views/scan-result.php'; ?>
        <?php } ?>
    </section>

    <section class="wcm-rb-panel" id="wcm-rb-llms">
        <div class="wcm-rb-panel-head">
            <div>
                <h3 class="wcm-rb-panel-title">llms.txt</h3>
                <p class="wcm-rb-panel-desc">写入站点根目录的 llms.txt，由 Web 服务器直接提供。</p>
            </div>
            <div class="wcm-rb-badges">
                <span class="wcm-rb-badge wcm-rb-badge--<?php echo $wcm_llms_enabled ? 'ok' : 'muted'; ?>">
                    <?php echo $wcm_llms_enabled ? '已启用' : '已停用'; ?>
                </span>
                <span class="wcm-rb-badge wcm-rb-badge--<?php echo $wcm_llms_file_exists ? ($wcm_llms_managed ? 'ok' : 'warn') : 'muted'; ?>">
                    <?php echo $wcm_llms_file_exists ? ($wcm_llms_managed ? '已写入' : '已有其他文件') : '未写入'; ?>
                </span>
            </div>
        </div>

        <?php if (in_array($wcm_llms_sync['status'], array('conflict', 'error'), true) && '' !== $wcm_llms_sync['message']) { ?>
            <div class="wcm-rb-note wcm-rb-note--warn">
                <p><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_llms_sync['message']); ?></p>
            </div>
        <?php } ?>

        <?php if ($wcm_llms_enabled && !$wcm_llms_writable) { ?>
            <div class="wcm-rb-note wcm-rb-note--warn">
                <p>站点根目录不可写，无法保存 llms.txt。请检查目录权限。</p>
            </div>
        <?php } ?>

        <?php if ($wcm_llms_file_exists && !$wcm_llms_managed) { ?>
            <div class="wcm-rb-note wcm-rb-note--warn">
                <p>站点根目录已有的 llms.txt 不是本插件写入的内容，插件不会自动覆盖或删除它。Web 服务器可能会直接提供该文件。</p>
                <form method="post" action="admin/robots-action.php" data-wcm-confirm="将备份原 llms.txt，并用当前内容覆盖。确定继续？">
                    <input type="hidden" name="wcm_action" value="overwrite_llms">
                    <input type="hidden" name="wcm_confirm" value="1">
                    <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_robots_token); ?>">
                    <button type="submit" class="wcm-rb-btn wcm-rb-btn--sm">备份并覆盖 llms.txt</button>
                </form>
            </div>
        <?php } ?>

        <?php if ('' !== $wcm_llms_path) { ?>
            <p class="wcm-rb-file">
                文件：<code><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_llms_path); ?></code>
                <span class="wcm-rb-sep">·</span>
                <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(\WCM\Llms_2565_crawlmonitor::url()); ?>" target="_blank" rel="noopener noreferrer"><?php echo wcm_zb_ui_e_2565_crawlmonitor(\WCM\Llms_2565_crawlmonitor::url()); ?></a>
            </p>
        <?php } ?>

        <form method="post" action="admin/robots-action.php" class="wcm-rb-form" autocomplete="off">
            <input type="hidden" name="wcm_action" value="save_llms">
            <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_robots_token); ?>">

            <label class="wcm-rb-label" for="wcm-llms-content">llms.txt 内容</label>
            <textarea id="wcm-llms-content" name="llms_content" rows="16" class="wcm-rb-textarea" spellcheck="false"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_llms_content); ?></textarea>
            <p class="wcm-rb-help">留空保存会使用自动生成的内容。</p>

            <label class="wcm-rb-check">
                <input type="hidden" name="llms_enabled" value="0">
                <input type="checkbox" name="llms_enabled" value="1"<?php echo $wcm_llms_enabled ? ' checked="checked"' : ''; ?>>
                <span>启用 llms.txt</span>
            </label>

            <div class="wcm-rb-actions">
                <button type="submit" name="wcm_task" value="save" class="wcm-rb-btn wcm-rb-btn--primary">保存 llms.txt</button>
                <button type="submit" name="wcm_task" value="generate" class="wcm-rb-btn" data-wcm-confirm="用自动生成的内容替换当前 llms.txt 内容？">自动生成 llms.txt</button>
                <button type="submit" form="wcm-llms-scan-form" class="wcm-rb-btn">获取线上 llms.txt 并分析</button>
            </div>
        </form>

        <form id="wcm-llms-scan-form" method="post" action="admin/robots-action.php" hidden>
            <input type="hidden" name="wcm_action" value="scan_llms">
            <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_robots_token); ?>">
        </form>

        <details class="wcm-rb-details" open>
            <summary>分析当前内容</summary>
            <?php $wcm_analysis = $wcm_llms_analysis; include dirname(__DIR__) . '/views/llms-analysis.php'; ?>
        </details>

        <?php if (is_array($wcm_llms_scan)) { ?>
            <?php $wcm_scan = $wcm_llms_scan; $wcm_kind = 'llms'; include dirname(__DIR__) . '/views/scan-result.php'; ?>
        <?php } ?>
    </section>
</div>
