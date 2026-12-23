<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

$wcm_blocking_types = $wcm_settings['blocking_types'];
$wcm_blocking_bots = $wcm_settings['blocking_bots'];
$wcm_blocking_ips = $wcm_settings['blocking_ips'];
$wcm_blocking_on = !empty($wcm_settings['blocking_enabled']);
$wcm_blocking_rules = array_merge($wcm_blocking_types, $wcm_blocking_bots, $wcm_blocking_ips);
$wcm_all_types = wcm_zb_types_2565_crawlmonitor();
?>

<div class="wcm-zb-note">
    <i class="icon-exclamation-triangle" aria-hidden="true"></i>
    <div>
        屏蔽依据 User-Agent、爬虫标识与 IP，User-Agent 可以被伪造，因此它不能替代 WAF 或 DDoS 防护。被屏蔽的请求在开启采集时仍会记录到请求日志中。
        <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array('blocked' => '1'))); ?>">查看已屏蔽日志</a>
    </div>
</div>

<?php if ($wcm_blocking_on && array() === $wcm_blocking_rules) { ?>
    <div class="wcm-zb-note wcm-zb-note--warn">
        <i class="icon-exclamation-triangle" aria-hidden="true"></i>
        <div><strong>自动屏蔽已开启，但还没有任何规则。</strong>请至少选择一个爬虫类型，或填写爬虫标识 / IP。</div>
    </div>
<?php } ?>

<form method="post" action="main.php?tab=blocking" class="wcm-zb-form" autocomplete="off">
    <input type="hidden" name="wcm_action" value="save_blocking">
    <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($zbp->GetCSRFToken()); ?>">

    <section class="wcm-zb-card">
        <div class="wcm-zb-card-head">
            <div>
                <h3 class="wcm-zb-card-title">屏蔽规则</h3>
                <p class="wcm-zb-card-sub">规则为空时不会拦截任何请求。</p>
            </div>
        </div>
        <div class="wcm-zb-card-body">
            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <label for="wcm-blocking-enabled">自动屏蔽</label>
                    <p>总开关。关闭后，下面的规则会保留但不会生效。</p>
                </div>
                <div class="wcm-zb-field-control">
                    <input type="hidden" name="blocking_enabled" value="0">
                    <label class="wcm-zb-switch">
                        <input type="checkbox" id="wcm-blocking-enabled" name="blocking_enabled" value="1"<?php echo $wcm_blocking_on ? ' checked="checked"' : ''; ?>>
                        <span class="wcm-zb-switch-track" aria-hidden="true"></span>
                        <span class="wcm-zb-switch-text" data-wcm-on="已启用" data-wcm-off="未启用"><?php echo $wcm_blocking_on ? '已启用' : '未启用'; ?></span>
                    </label>
                    <p class="wcm-zb-help">开启后，命中任意一条规则的请求会收到 HTTP 403 响应。</p>
                </div>
            </div>

            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <span id="wcm-blocking-types-label">按爬虫类型屏蔽</span>
                    <p>选中任意类型后，匹配该类型的爬虫都会被拦截。默认建议只屏蔽 AI 训练类爬虫。</p>
                </div>
                <div class="wcm-zb-field-control">
                    <div class="wcm-zb-field-tools">
                        <button type="button" class="wcm-zb-btn wcm-zb-btn--ghost wcm-zb-btn--sm" data-wcm-check-toggle="blocking_types[]">全选 / 取消全选</button>
                    </div>
                    <div class="wcm-zb-checks" role="group" aria-labelledby="wcm-blocking-types-label">
                        <?php foreach ($wcm_all_types as $wcm_type) { ?>
                            <label class="wcm-zb-check" title="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_type); ?>">
                                <input type="checkbox" name="blocking_types[]" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_type); ?>"<?php echo in_array($wcm_type, $wcm_blocking_types, true) ? ' checked="checked"' : ''; ?>>
                                <span><?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_type_label_2565_crawlmonitor($wcm_type)); ?></span>
                            </label>
                        <?php } ?>
                    </div>
                    <p class="wcm-zb-help">选择「搜索引擎」将同时屏蔽 Google、Bing、百度等搜索爬虫，请谨慎使用。</p>
                </div>
            </div>

            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <label for="wcm-blocking-bots">按爬虫标识（Bot key）屏蔽</label>
                    <p>每行或逗号分隔一个爬虫 key，大小写不敏感。</p>
                </div>
                <div class="wcm-zb-field-control">
                    <textarea id="wcm-blocking-bots" class="wcm-zb-textarea" name="blocking_bots" rows="5" spellcheck="false" placeholder="gptbot&#10;claudebot"><?php echo wcm_zb_ui_e_2565_crawlmonitor(implode("\n", $wcm_blocking_bots)); ?></textarea>
                    <p class="wcm-zb-help">例如 gptbot、claudebot、googlebot。使用爬虫的标识（key），不是 User-Agent 全文。</p>
                </div>
            </div>

            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <label for="wcm-blocking-ips">按 IP 地址屏蔽</label>
                    <p>每行一个 IPv4 / IPv6 地址，也支持 CIDR 网段。</p>
                </div>
                <div class="wcm-zb-field-control">
                    <textarea id="wcm-blocking-ips" class="wcm-zb-textarea" name="blocking_ips" rows="5" spellcheck="false" placeholder="203.0.113.10&#10;2001:db8::/32"><?php echo wcm_zb_ui_e_2565_crawlmonitor(implode("\n", $wcm_blocking_ips)); ?></textarea>
                    <p class="wcm-zb-help">例如 203.0.113.10 或 203.0.113.0/24。无效的 IP 地址会在保存时被忽略。</p>
                </div>
            </div>
        </div>
    </section>

    <div class="wcm-zb-form-foot">
        <button type="submit" class="wcm-zb-btn wcm-zb-btn--primary">保存屏蔽设置</button>
    </div>
</form>
