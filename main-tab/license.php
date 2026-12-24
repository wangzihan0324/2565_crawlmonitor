<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

$wcm_license = wcm_zb_license_state_2565_crawlmonitor();

list($wcm_license_label, $wcm_license_tone) = wcm_zb_ui_license_label_2565_crawlmonitor($wcm_license);
$wcm_license_valid = !empty($wcm_license['valid']);

$wcm_user_center = wcm_zb_license_user_center_url_2565_crawlmonitor();
$wcm_site_host = (string) wcm_zb_license_site_host_2565_crawlmonitor();

$wcm_license_message = isset($wcm_license['message']) && is_scalar($wcm_license['message']) ? trim((string) $wcm_license['message']) : '';
$wcm_license_code = isset($wcm_license['code']) && is_scalar($wcm_license['code']) ? (string) $wcm_license['code'] : '';
$wcm_license_plan = isset($wcm_license['plan']) && is_scalar($wcm_license['plan']) ? (string) $wcm_license['plan'] : '';
$wcm_license_expires = isset($wcm_license['expires_at']) ? $wcm_license['expires_at'] : null;
$wcm_license_checked = isset($wcm_license['checked_at']) ? $wcm_license['checked_at'] : 0;
$wcm_license_last_error = isset($wcm_license['last_error']) && is_scalar($wcm_license['last_error']) ? trim((string) $wcm_license['last_error']) : '';
?>

<div id="wcm-license">
<div class="wcm-zb-note">
    <i class="icon-info" aria-hidden="true"></i>
    <div><strong>授权完全可选。</strong>不填写授权码也可以使用全部功能；只有点击「验证并保存」时才会访问 2565 授权服务，不会自动校验。</div>
</div>

<?php if ($wcm_license_valid && '' !== $wcm_license_last_error) { ?>
    <div class="wcm-zb-note wcm-zb-note--warn">
        <i class="icon-exclamation-triangle" aria-hidden="true"></i>
        <div><strong>最近一次校验遇到问题，但已保留上次有效授权。</strong><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_license_last_error); ?></div>
    </div>
<?php } ?>

<section class="wcm-zb-card wcm-zb-license-card">
    <div class="wcm-zb-license-banner wcm-zb-license-banner--<?php echo $wcm_license_valid ? 'valid' : 'invalid'; ?>">
        <span class="wcm-zb-license-icon"><i class="icon-<?php echo $wcm_license_valid ? 'shield-check' : 'key'; ?>" aria-hidden="true"></i></span>
        <div class="wcm-zb-license-copy">
            <h3 class="wcm-zb-license-title"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_license_label); ?></h3>
            <p class="wcm-zb-license-desc"><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_license_message ? $wcm_license_message : ($wcm_license_valid ? '授权已绑定。' : '未绑定授权码（不影响使用）。')); ?></p>
        </div>
        <a class="wcm-zb-license-center" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_user_center); ?>" target="_blank" rel="noopener noreferrer">
            2565 用户中心 <i class="icon-arrow-right-short" aria-hidden="true"></i>
        </a>
    </div>
    <div class="wcm-zb-card-body">
        <dl class="wcm-zb-kv">
            <div class="wcm-zb-kv-row">
                <dt>授权码</dt>
                <dd>
                    <?php if ('' !== $wcm_license_code) { ?>
                        <code class="wcm-zb-code"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_license_code); ?></code>
                    <?php } else { ?>
                        <span class="wcm-zb-muted">未绑定授权码（不影响使用）</span>
                    <?php } ?>
                </dd>
            </div>
            <div class="wcm-zb-kv-row">
                <dt>授权方案</dt>
                <dd><?php echo '' !== $wcm_license_plan ? wcm_zb_ui_e_2565_crawlmonitor($wcm_license_plan) : '<span class="wcm-zb-muted">—</span>'; ?></dd>
            </div>
            <div class="wcm-zb-kv-row">
                <dt>到期时间</dt>
                <dd><?php echo '' !== (string) $wcm_license_expires ? wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_time_2565_crawlmonitor($wcm_license_expires, 'Y-m-d H:i')) : '<span class="wcm-zb-muted">—</span>'; ?></dd>
            </div>
            <div class="wcm-zb-kv-row">
                <dt>最近校验</dt>
                <dd><?php echo wcm_zb_ui_time_2565_crawlmonitor($wcm_license_checked, 'Y-m-d H:i:s', '从未校验'); ?></dd>
            </div>
            <?php if ('' !== $wcm_license_last_error) { ?>
                <div class="wcm-zb-kv-row">
                    <dt>最近错误</dt>
                    <dd><span class="wcm-zb-error-text"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_license_last_error); ?></span></dd>
                </div>
            <?php } ?>
            <?php if ('' !== $wcm_site_host) { ?>
                <div class="wcm-zb-kv-row">
                    <dt>绑定站点</dt>
                    <dd><code class="wcm-zb-code"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_site_host); ?></code></dd>
                </div>
            <?php } ?>
        </dl>
    </div>
</section>

<section class="wcm-zb-card">
    <div class="wcm-zb-card-head">
        <div>
            <h3 class="wcm-zb-card-title">绑定授权码（可选）</h3>
            <p class="wcm-zb-card-sub">只有点击「验证并保存」时才会调用 2565 授权服务；不填写也不影响任何功能。</p>
        </div>
    </div>
    <div class="wcm-zb-card-body">
        <form method="post" action="main.php?tab=settings" class="wcm-zb-license-form" autocomplete="off">
            <input type="hidden" name="wcm_action" value="license_verify">
            <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($zbp->GetCSRFToken()); ?>">
            <label class="wcm-zb-license-form-label" for="wcm-license-code">授权码</label>
            <div class="wcm-zb-license-form-row">
                <input class="wcm-zb-input wcm-zb-input--wide wcm-zb-mono" type="text" id="wcm-license-code" name="license_code"
                       value="" placeholder="粘贴 2565 授权码" spellcheck="false" autocomplete="off" required>
                <button type="submit" class="wcm-zb-btn wcm-zb-btn--primary">验证并保存</button>
            </div>
            <p class="wcm-zb-help">授权码只保存在本机数据库中。验证会发送授权码、站点 host 和软件标识 zblog；不验证时不会发起请求。</p>
        </form>
    </div>
</section>

<section class="wcm-zb-card wcm-zb-license-clear">
    <div class="wcm-zb-card-head">
        <div>
            <h3 class="wcm-zb-card-title">清除已保存的授权码</h3>
            <p class="wcm-zb-card-sub">只移除本机保存的授权信息；采集、屏蔽、策略文件、推送和其它设置都不受影响。</p>
        </div>
    </div>
    <div class="wcm-zb-card-body">
        <form method="post" action="main.php?tab=settings"
              data-wcm-confirm="确定要清除本机保存的授权信息吗？所有功能和其它设置都不受影响。">
            <input type="hidden" name="wcm_action" value="license_clear">
            <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($zbp->GetCSRFToken()); ?>">
            <button type="submit" class="wcm-zb-btn wcm-zb-btn--danger">
                <i class="icon-trash" aria-hidden="true"></i>
                清除授权信息
            </button>
        </form>
    </div>
</section>
</div>
