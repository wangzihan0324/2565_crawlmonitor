<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

require_once __DIR__ . '/../function/push-details.php';

$wcm_push_enabled = !empty($wcm_settings['push_enabled']);
$wcm_push_result = wcm_zb_push_page_2565_crawlmonitor((int) wcm_zb_ui_get_2565_crawlmonitor('paged', '1'), 20);

$wcm_push_rows = isset($wcm_push_result['items']) && is_array($wcm_push_result['items']) ? $wcm_push_result['items'] : array();
$wcm_push_total = isset($wcm_push_result['total']) ? (int) $wcm_push_result['total'] : 0;
$wcm_push_page = isset($wcm_push_result['page']) ? (int) $wcm_push_result['page'] : 1;
$wcm_push_pages = isset($wcm_push_result['pages']) ? (int) $wcm_push_result['pages'] : 1;
$wcm_push_per_page = isset($wcm_push_result['per_page']) ? (int) $wcm_push_result['per_page'] : 20;

$wcm_push_paths = array();
foreach ($wcm_push_rows as $wcm_push_row) {
    $wcm_push_paths[] = wcm_zb_push_url_path_2565_crawlmonitor(isset($wcm_push_row['url']) ? $wcm_push_row['url'] : '');
}
$wcm_push_crawlers = wcm_zb_push_crawlers_for_paths_2565_crawlmonitor($wcm_push_paths);

$wcm_push_state = function ($status) {
    $status = strtolower(trim((string) $status));
    if ('success' === $status) {
        return array('label' => '成功', 'tone' => 'ok');
    }
    if ('failed' === $status) {
        return array('label' => '失败', 'tone' => 'bad');
    }
    if ('' === $status) {
        return array('label' => '未配置', 'tone' => 'muted');
    }

    return array('label' => $status, 'tone' => 'muted');
};

$wcm_push_css_file = __DIR__ . '/../css/push-details.css';
$wcm_push_js_file = __DIR__ . '/../script/push-details.js';

if (is_file($wcm_push_css_file)) {
    echo '<link rel="stylesheet" href="' . wcm_zb_ui_e_2565_crawlmonitor($wcm_plugin_url . 'css/push-details.css?v=' . filemtime($wcm_push_css_file)) . '">' . "\n";
}
if (is_file($wcm_push_js_file)) {
    echo '<script src="' . wcm_zb_ui_e_2565_crawlmonitor($wcm_plugin_url . 'script/push-details.js?v=' . filemtime($wcm_push_js_file)) . '" defer></script>' . "\n";
}
?>

<form method="post" action="main.php?tab=push" class="wcm-zb-form" autocomplete="off">
    <input type="hidden" name="wcm_action" value="save_push">
    <input type="hidden" name="csrfToken" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($zbp->GetCSRFToken()); ?>">

    <section class="wcm-zb-card">
        <div class="wcm-zb-card-head">
            <div>
                <h3 class="wcm-zb-card-title">推送设置</h3>
            </div>
        </div>
        <div class="wcm-zb-card-body">
            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <label for="wcm-push-baidu-token">百度推送 Token</label>
                </div>
                <div class="wcm-zb-field-control">
                    <input class="wcm-zb-input wcm-zb-input--wide wcm-zb-mono" type="text" id="wcm-push-baidu-token" name="push_baidu_token"
                           value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_settings['push_baidu_token']); ?>" spellcheck="false" autocomplete="off">
                    <p class="wcm-zb-help">来自百度搜索资源平台的主动推送工具。留空则不推送百度。</p>
                </div>
            </div>

            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <label for="wcm-push-bing-key">Bing API Key</label>
                </div>
                <div class="wcm-zb-field-control">
                    <input class="wcm-zb-input wcm-zb-input--wide wcm-zb-mono" type="text" id="wcm-push-bing-key" name="push_bing_key"
                           value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_settings['push_bing_key']); ?>" spellcheck="false" autocomplete="off">
                    <p class="wcm-zb-help">来自 Bing Webmaster Tools。留空则不推送 Bing。</p>
                </div>
            </div>

            <div class="wcm-zb-field">
                <div class="wcm-zb-field-label">
                    <label for="wcm-push-enabled">启用搜索推送</label>
                </div>
                <div class="wcm-zb-field-control">
                    <input type="hidden" name="push_enabled" value="0">
                    <label class="wcm-zb-switch">
                        <input type="checkbox" id="wcm-push-enabled" name="push_enabled" value="1"<?php echo $wcm_push_enabled ? ' checked="checked"' : ''; ?>>
                        <span class="wcm-zb-switch-track" aria-hidden="true"></span>
                        <span class="wcm-zb-switch-text" data-wcm-on="已启用" data-wcm-off="未启用"><?php echo $wcm_push_enabled ? '已启用' : '未启用'; ?></span>
                    </label>
                    <p class="wcm-zb-help">关闭后不会发送推送请求。</p>
                </div>
            </div>
        </div>
    </section>

    <div class="wcm-zb-form-foot">
        <button type="submit" class="wcm-zb-btn wcm-zb-btn--primary">保存设置</button>
    </div>
</form>

<section class="wcm-zb-card wcm-zb-push-record-card">
    <div class="wcm-zb-card-head">
        <div>
            <h3 class="wcm-zb-card-title">推送记录</h3>
        </div>
        <span class="wcm-zb-card-tag"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_push_total); ?> 项</span>
    </div>
    <div class="wcm-zb-card-body wcm-zb-card-body--table">
        <?php if (array() === $wcm_push_rows) { ?>
            <div class="wcm-zb-empty">
                <span class="wcm-zb-empty-icon"><i class="icon-cloud-arrow-up" aria-hidden="true"></i></span>
                <p>暂无推送记录。</p>
            </div>
        <?php } else { ?>
            <div class="wcm-zb-table-wrap">
                <table class="wcm-zb-table wcm-zb-push-table wcm-zb-push-records">
                    <thead>
                    <tr>
                        <th scope="col">标题</th>
                        <th scope="col">URL</th>
                        <th scope="col">发布时间</th>
                        <th scope="col">推送结果</th>
                        <th scope="col">抓取爬虫</th>
                        <th scope="col">推送时间</th>
                        <th scope="col">操作</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($wcm_push_rows as $wcm_push_row) {
                        $wcm_row_title = '' !== (string) $wcm_push_row['title'] ? (string) $wcm_push_row['title'] : '（无标题）';
                        $wcm_row_url = (string) $wcm_push_row['url'];
                        $wcm_row_path = wcm_zb_push_url_path_2565_crawlmonitor($wcm_row_url);
                        $wcm_row_crawlers = isset($wcm_push_crawlers[$wcm_row_path]) ? $wcm_push_crawlers[$wcm_row_path] : array();
                        $wcm_row_crawler_count = count($wcm_row_crawlers);
                        $wcm_row_crawler_json = array();

                        foreach ($wcm_row_crawlers as $wcm_crawler) {
                            $wcm_row_crawler_json[] = array(
                                'name' => (string) $wcm_crawler['bot_name'],
                                'type' => wcm_zb_type_label_2565_crawlmonitor($wcm_crawler['bot_type']),
                                'hits' => (int) $wcm_crawler['hits'],
                                'time' => wcm_zb_ui_time_2565_crawlmonitor($wcm_crawler['last_hit'], 'Y-m-d H:i', '—'),
                            );
                        }

                        $wcm_row_published = wcm_zb_ui_time_2565_crawlmonitor($wcm_push_row['published_at'], 'Y-m-d H:i', '—');
                        $wcm_row_pushed = wcm_zb_ui_time_2565_crawlmonitor($wcm_push_row['pushed_at'], 'Y-m-d H:i', '—');
                        ?>
                        <tr>
                            <td class="wcm-zb-push-title-cell">
                                <span class="wcm-zb-push-title"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_row_title); ?></span>
                            </td>
                            <td class="wcm-zb-push-url-cell">
                                <?php if (preg_match('#^https?://#i', $wcm_row_url)) { ?>
                                    <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_row_url); ?>" target="_blank" rel="noopener noreferrer"><code><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_row_url); ?></code></a>
                                <?php } elseif ('' !== $wcm_row_url) { ?>
                                    <code><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_row_url); ?></code>
                                <?php } else { ?>
                                    <span>—</span>
                                <?php } ?>
                            </td>
                            <td class="wcm-zb-nowrap"><span class="wcm-zb-time"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_row_published); ?></span></td>
                            <td>
                                <div class="wcm-zb-push-state">
                                    <?php foreach (array('baidu' => '百度', 'bing' => 'Bing') as $wcm_push_service => $wcm_push_service_label) {
                                        $wcm_push_status = isset($wcm_push_row[$wcm_push_service . '_status']) ? (string) $wcm_push_row[$wcm_push_service . '_status'] : '';
                                        $wcm_push_message = isset($wcm_push_row[$wcm_push_service . '_message']) ? trim((string) $wcm_push_row[$wcm_push_service . '_message']) : '';
                                        $wcm_push_badge = $wcm_push_state($wcm_push_status);
                                        $wcm_push_tooltip = $wcm_push_message;
                                        if ('failed' === strtolower(trim($wcm_push_status))) {
                                            $wcm_push_tooltip = '' !== $wcm_push_message ? '推送失败：' . $wcm_push_message : '推送失败';
                                        }
                                        ?>
                                        <div class="wcm-zb-push-result"<?php echo '' !== $wcm_push_tooltip ? ' data-wcm-push-tip="' . wcm_zb_ui_e_2565_crawlmonitor($wcm_push_tooltip) . '" tabindex="0"' : ''; ?>>
                                            <span class="wcm-zb-badge wcm-zb-badge--<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_push_badge['tone']); ?>" aria-label="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_push_service_label . '：' . $wcm_push_badge['label'] . ('' !== $wcm_push_tooltip ? '。' . $wcm_push_tooltip : '')); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_push_service_label); ?></span>
                                        </div>
                                    <?php } ?>
                                </div>
                            </td>
                            <td class="wcm-zb-push-crawlers-cell">
                                <?php if (0 === $wcm_row_crawler_count) { ?>
                                    <span class="wcm-zb-push-muted">暂未被抓取</span>
                                <?php } else { ?>
                                    <span class="wcm-zb-push-crawler-count"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_row_crawler_count); ?> 个爬虫已抓取</span>
                                <?php } ?>
                            </td>
                            <td class="wcm-zb-nowrap"><span class="wcm-zb-time"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_row_pushed); ?></span></td>
                            <td class="wcm-zb-push-actions-cell">
                                <?php if (0 === $wcm_row_crawler_count) { ?>
                                    <span class="wcm-zb-push-muted">—</span>
                                <?php } else { ?>
                                    <button type="button"
                                            class="wcm-zb-btn wcm-zb-btn--ghost wcm-zb-btn--sm wcm-zb-push-detail-open"
                                            aria-haspopup="dialog"
                                            data-wcm-push-crawler
                                            data-wcm-push-title="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_row_title); ?>"
                                            data-wcm-push-url="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_row_url); ?>"
                                            data-wcm-push-published="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_row_published); ?>"
                                            data-wcm-push-pushed="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_row_pushed); ?>"
                                            data-wcm-push-crawlers="<?php echo wcm_zb_ui_e_2565_crawlmonitor((string) json_encode($wcm_row_crawler_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)); ?>"
                                    >查看爬虫</button>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>

            <nav class="wcm-zb-pager wcm-zb-push-pager" aria-label="推送记录分页">
                <span class="wcm-zb-pager-info">第 <?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_push_page); ?> 页，共 <?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_push_pages); ?> 页</span>
                <div class="wcm-zb-pager-links">
                    <?php if ($wcm_push_page > 1) { ?>
                        <a class="wcm-zb-pager-link" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('push', array('paged' => $wcm_push_page - 1))); ?>" rel="prev">上一页</a>
                    <?php } else { ?>
                        <span class="wcm-zb-pager-link is-disabled" aria-disabled="true">上一页</span>
                    <?php } ?>
                    <?php if ($wcm_push_page < $wcm_push_pages) { ?>
                        <a class="wcm-zb-pager-link" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('push', array('paged' => $wcm_push_page + 1))); ?>" rel="next">下一页</a>
                    <?php } else { ?>
                        <span class="wcm-zb-pager-link is-disabled" aria-disabled="true">下一页</span>
                    <?php } ?>
                </div>
                <span class="wcm-zb-pager-info">每页 <?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_push_per_page); ?> 条</span>
            </nav>
        <?php } ?>
    </div>
</section>

<div class="wcm-zb-push-modal" id="wcm-push-crawler-modal" hidden>
    <div class="wcm-zb-push-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="wcm-push-crawler-title">
        <div class="wcm-zb-push-modal-head">
            <div class="wcm-zb-push-modal-heading">
                <h2 class="wcm-zb-push-modal-title" id="wcm-push-crawler-title">抓取爬虫</h2>
                <p class="wcm-zb-push-modal-page" id="wcm-push-crawler-page"></p>
                <p class="wcm-zb-push-modal-url"><code id="wcm-push-crawler-url"></code></p>
            </div>
            <button type="button" class="wcm-zb-push-modal-close" aria-label="关闭">&times;</button>
        </div>
        <div class="wcm-zb-push-modal-times">
            <div class="wcm-zb-push-modal-time">
                <span class="wcm-zb-push-modal-time-label">发布时间</span>
                <strong id="wcm-push-crawler-published"></strong>
            </div>
            <div class="wcm-zb-push-modal-time">
                <span class="wcm-zb-push-modal-time-label">推送时间</span>
                <strong id="wcm-push-crawler-pushed"></strong>
            </div>
        </div>
        <div class="wcm-zb-table-wrap wcm-zb-push-modal-table-wrap">
            <table class="wcm-zb-table wcm-zb-push-detail-table">
                <thead>
                <tr>
                    <th scope="col">爬虫</th>
                    <th scope="col">类型</th>
                    <th scope="col">抓取次数</th>
                    <th scope="col">最近抓取时间</th>
                </tr>
                </thead>
                <tbody id="wcm-push-crawler-list"></tbody>
            </table>
        </div>
    </div>
</div>
