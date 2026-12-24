<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

$wcm_collect = !empty($wcm_settings['collect_enabled']);
$wcm_retention_days = max(0, min(3650, (int) $wcm_settings['retention_days']));
$wcm_retention_max = max(0, min(10000000, (int) $wcm_settings['retention_max']));
$wcm_api_base = (string) $wcm_settings['license_api_base'];
?>

<form method="post" action="main.php?tab=settings" class="wcm-zb-form" autocomplete="off">
    <input type="hidden" name="wcm_action" value="save_settings">
    <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($zbp->GetCSRFToken()); ?>">

    <section class="wcm-zb-card">
        <div class="wcm-zb-card-head">
            <div>
                <h3 class="wcm-zb-card-title">数据采集</h3>
                <p class="wcm-zb-card-sub">只记录识别到的爬虫与疑似爬虫请求，普通访问不会写入日志。</p>
            </div>
        </div>
        <div class="wcm-zb-card-body">
            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <label for="wcm-collect-enabled">采集爬虫访问</label>
                    <p>关闭后，新的爬虫访问不会被记录，已有日志会保留。</p>
                </div>
                <div class="wcm-zb-field-control">
                    <input type="hidden" name="collect_enabled" value="0">
                    <label class="wcm-zb-switch">
                        <input type="checkbox" id="wcm-collect-enabled" name="collect_enabled" value="1"<?php echo $wcm_collect ? ' checked="checked"' : ''; ?>>
                        <span class="wcm-zb-switch-track" aria-hidden="true"></span>
                        <span class="wcm-zb-switch-text" data-wcm-on="已开启" data-wcm-off="已暂停"><?php echo $wcm_collect ? '已开启' : '已暂停'; ?></span>
                    </label>
                    <p class="wcm-zb-help">采集本身不会拦截访问；需要拦截请前往「自动屏蔽」。</p>
                </div>
            </div>
        </div>
    </section>

    <section class="wcm-zb-card">
        <div class="wcm-zb-card-head">
            <div>
                <h3 class="wcm-zb-card-title">数据保留</h3>
                <p class="wcm-zb-card-sub">按天数与记录数量清理旧日志，0 表示不启用对应的清理规则。</p>
            </div>
        </div>
        <div class="wcm-zb-card-body">
            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <label for="wcm-retention-days">保留天数</label>
                    <p>超过该天数的日志会被清理。</p>
                </div>
                <div class="wcm-zb-field-control">
                    <span class="wcm-zb-inline-field">
                        <input class="wcm-zb-input wcm-zb-input--num" type="number" id="wcm-retention-days" name="retention_days" min="0" max="3650" step="1" value="<?php echo (int) $wcm_retention_days; ?>">
                        <span class="wcm-zb-inline-unit">天</span>
                    </span>
                    <p class="wcm-zb-help">填 0 表示不按天数清理。默认 30 天。</p>
                </div>
            </div>

            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <label for="wcm-retention-max">最大记录数</label>
                    <p>日志超过该数量后只保留最新的记录。</p>
                </div>
                <div class="wcm-zb-field-control">
                    <span class="wcm-zb-inline-field">
                        <input class="wcm-zb-input wcm-zb-input--num wcm-zb-input--wide-num" type="number" id="wcm-retention-max" name="retention_max" min="0" max="10000000" step="1000" value="<?php echo (int) $wcm_retention_max; ?>">
                        <span class="wcm-zb-inline-unit">条</span>
                    </span>
                    <p class="wcm-zb-help">填 0 表示不按数量清理。默认 50000 条。</p>
                </div>
            </div>
        </div>
    </section>

    <section class="wcm-zb-card">
        <div class="wcm-zb-card-head">
            <div>
                <h3 class="wcm-zb-card-title">高级</h3>
                <p class="wcm-zb-card-sub">通常无需修改。仅支持 HTTPS 地址（本机调试可用 localhost / 127.0.0.1 的 HTTP）。修改后可在本页下方「授权码（可选）」重新验证。</p>
            </div>
        </div>
        <div class="wcm-zb-card-body">
            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <label for="wcm-license-api-base">授权 API 地址（可选）</label>
                    <p>仅在你手动验证授权码时使用；不影响插件其它功能。</p>
                </div>
                <div class="wcm-zb-field-control">
                    <input class="wcm-zb-input wcm-zb-input--wide wcm-zb-mono" type="text" id="wcm-license-api-base" name="license_api_base"
                           value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_api_base); ?>" placeholder="https://www.2565.cn" spellcheck="false" autocomplete="off">
                    <p class="wcm-zb-help">留空会恢复默认值 https://www.2565.cn。本地调试时也可以填写本地授权服务地址。</p>
                </div>
            </div>
        </div>
    </section>

    <div class="wcm-zb-form-foot">
        <button type="submit" class="wcm-zb-btn wcm-zb-btn--primary">保存设置</button>
    </div>
</form>

<section class="wcm-zb-card wcm-zb-danger-card">
    <div class="wcm-zb-card-head">
        <div>
            <h3 class="wcm-zb-card-title">清空日志</h3>
            <p class="wcm-zb-card-sub">删除全部爬虫命中记录。插件设置、自动屏蔽规则与已保存的授权信息不受影响。</p>
        </div>
    </div>
    <div class="wcm-zb-card-body">
        <form method="post" action="main.php?tab=settings"
              data-wcm-confirm="确定要清空全部爬虫日志吗？此操作无法撤销。">
            <input type="hidden" name="wcm_action" value="clear_logs">
            <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($zbp->GetCSRFToken()); ?>">
            <button type="submit" class="wcm-zb-btn wcm-zb-btn--danger">
                <i class="icon-trash" aria-hidden="true"></i>
                删除全部日志
            </button>
        </form>
    </div>
</section>

<?php require __DIR__ . '/license.php'; ?>
