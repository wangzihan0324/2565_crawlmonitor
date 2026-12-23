<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

$wcm_filter_types = wcm_zb_types_2565_crawlmonitor();
$wcm_filters = \WCM\LogFilters_2565_crawlmonitor::fromArray($_GET);

$wcm_type = isset($wcm_filters['type']) ? (string) $wcm_filters['type'] : '';
$wcm_q = isset($wcm_filters['q']) ? (string) $wcm_filters['q'] : '';
$wcm_bot = isset($wcm_filters['bot']) ? (string) $wcm_filters['bot'] : '';
$wcm_ip = isset($wcm_filters['ip']) ? (string) $wcm_filters['ip'] : '';
$wcm_status = isset($wcm_filters['status']) ? (int) $wcm_filters['status'] : 0;
$wcm_from = isset($wcm_filters['from']) ? (string) $wcm_filters['from'] : '';
$wcm_to = isset($wcm_filters['to']) ? (string) $wcm_filters['to'] : '';
$wcm_logs_days = isset($wcm_filters['days']) ? (int) $wcm_filters['days'] : 0;
$wcm_blocked = isset($wcm_filters['blocked']) ? (string) $wcm_filters['blocked'] : '';

$wcm_per_page = (int) wcm_zb_ui_get_2565_crawlmonitor('per_page', '20');
if (!in_array($wcm_per_page, array(20, 50, 100), true)) {
    $wcm_per_page = 20;
}

$wcm_page = (int) wcm_zb_ui_get_2565_crawlmonitor('paged', '1');
if ($wcm_page < 1) {
    $wcm_page = 1;
}

$wcm_result = array(
    'items'    => array(),
    'total'    => 0,
    'page'     => $wcm_page,
    'per_page' => $wcm_per_page,
    'pages'    => 0,
);
$wcm_queried = wcm_zb_hit_page_2565_crawlmonitor($wcm_filters, $wcm_page, $wcm_per_page);
if (is_array($wcm_queried)) {
    $wcm_result = array_merge($wcm_result, $wcm_queried);
}

$wcm_items = array();
foreach ($wcm_result['items'] as $wcm_row) {
    if (is_array($wcm_row)) {
        $wcm_items[] = wcm_zb_ui_hit_2565_crawlmonitor($wcm_row);
    }
}

$wcm_total = (int) $wcm_result['total'];
$wcm_pages = max(1, (int) $wcm_result['pages']);
$wcm_current_page = max(1, (int) $wcm_result['page']);
if ($wcm_current_page > $wcm_pages) {
    $wcm_current_page = $wcm_pages;
}
$wcm_per_page = max(1, (int) $wcm_result['per_page']);

$wcm_bot_options = wcm_zb_bot_options_2565_crawlmonitor();

$wcm_log_params = $wcm_filters;
if (20 !== $wcm_per_page) {
    $wcm_log_params['per_page'] = $wcm_per_page;
}

$wcm_has_filter = array() !== $wcm_filters;
$wcm_export_url = 'admin/export.php' . (array() === $wcm_filters ? '' : '?' . http_build_query($wcm_filters));

$wcm_page_numbers = array();
if ($wcm_pages <= 7) {
    for ($wcm_i = 1; $wcm_i <= $wcm_pages; $wcm_i++) {
        $wcm_page_numbers[] = $wcm_i;
    }
} else {
    $wcm_page_numbers[] = 1;
    $wcm_start = max(2, $wcm_current_page - 1);
    $wcm_end = min($wcm_pages - 1, $wcm_current_page + 1);
    if ($wcm_start > 2) {
        $wcm_page_numbers[] = '…';
    }
    for ($wcm_i = $wcm_start; $wcm_i <= $wcm_end; $wcm_i++) {
        $wcm_page_numbers[] = $wcm_i;
    }
    if ($wcm_end < $wcm_pages - 1) {
        $wcm_page_numbers[] = '…';
    }
    $wcm_page_numbers[] = $wcm_pages;
}
?>
<form class="wcm-zb-filters" method="get" action="main.php">
    <input type="hidden" name="tab" value="logs">
    <label class="wcm-zb-filter">
        <span>类型</span>
        <select class="wcm-zb-select" name="type" data-wcm-autosubmit>
            <option value="">所有类型</option>
            <option value="ai"<?php echo 'ai' === $wcm_type ? ' selected' : ''; ?>>所有 AI 爬虫</option>
            <?php foreach ($wcm_filter_types as $wcm_filter_type) { ?>
                <option value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_filter_type); ?>"<?php echo $wcm_type === $wcm_filter_type ? ' selected' : ''; ?>>
                    <?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_type_label_2565_crawlmonitor($wcm_filter_type)); ?>
                </option>
            <?php } ?>
        </select>
    </label>
    <label class="wcm-zb-filter">
        <span>爬虫</span>
        <select class="wcm-zb-select" name="bot" data-wcm-autosubmit>
            <option value="">所有爬虫</option>
            <?php foreach ($wcm_bot_options as $wcm_bot_row) {
                $wcm_bot_key = isset($wcm_bot_row['bot_key']) ? (string) $wcm_bot_row['bot_key'] : '';
                $wcm_bot_name = isset($wcm_bot_row['bot_name']) ? (string) $wcm_bot_row['bot_name'] : '';
                $wcm_bot_label = '' !== $wcm_bot_name ? $wcm_bot_name : $wcm_bot_key;
                ?>
                <option value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_bot_key); ?>"<?php echo $wcm_bot === $wcm_bot_key ? ' selected' : ''; ?>>
                    <?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_bot_label); ?>
                </option>
            <?php } ?>
        </select>
    </label>
    <label class="wcm-zb-filter wcm-zb-filter--narrow">
        <span>状态码</span>
        <input class="wcm-zb-input" type="number" name="status" min="100" max="599" step="1" value="<?php echo $wcm_status > 0 ? (int) $wcm_status : ''; ?>" placeholder="例如 403">
    </label>
    <label class="wcm-zb-filter">
        <span>IP</span>
        <input class="wcm-zb-input" type="text" name="ip" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_ip); ?>">
    </label>
    <label class="wcm-zb-filter wcm-zb-filter--grow">
        <span>关键词</span>
        <input class="wcm-zb-input" type="search" name="q" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_q); ?>" placeholder="路径、查询字符串、爬虫名称或用户代理">
    </label>
    <label class="wcm-zb-filter">
        <span>起始日期</span>
        <input class="wcm-zb-input" type="date" name="from" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_from); ?>">
    </label>
    <label class="wcm-zb-filter">
        <span>结束日期</span>
        <input class="wcm-zb-input" type="date" name="to" value="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_to); ?>">
    </label>
    <label class="wcm-zb-filter">
        <span>时间范围</span>
        <select class="wcm-zb-select" name="days" data-wcm-autosubmit>
            <option value="0"<?php echo 0 === $wcm_logs_days ? ' selected' : ''; ?>>全部时间</option>
            <option value="7"<?php echo 7 === $wcm_logs_days ? ' selected' : ''; ?>>最近 7 天</option>
            <option value="30"<?php echo 30 === $wcm_logs_days ? ' selected' : ''; ?>>最近 30 天</option>
            <option value="90"<?php echo 90 === $wcm_logs_days ? ' selected' : ''; ?>>最近 90 天</option>
        </select>
    </label>
    <label class="wcm-zb-filter">
        <span>屏蔽状态</span>
        <select class="wcm-zb-select" name="blocked" data-wcm-autosubmit>
            <option value=""<?php echo '' === $wcm_blocked ? ' selected' : ''; ?>>全部</option>
            <option value="1"<?php echo '1' === $wcm_blocked ? ' selected' : ''; ?>>已屏蔽</option>
            <option value="0"<?php echo '0' === $wcm_blocked ? ' selected' : ''; ?>>未屏蔽</option>
        </select>
    </label>
    <label class="wcm-zb-filter wcm-zb-filter--narrow">
        <span>每页</span>
        <select class="wcm-zb-select" name="per_page" data-wcm-autosubmit>
            <option value="20"<?php echo 20 === $wcm_per_page ? ' selected' : ''; ?>>20</option>
            <option value="50"<?php echo 50 === $wcm_per_page ? ' selected' : ''; ?>>50</option>
            <option value="100"<?php echo 100 === $wcm_per_page ? ' selected' : ''; ?>>100</option>
        </select>
    </label>
    <div class="wcm-zb-filter-actions">
        <button type="submit" class="wcm-zb-btn wcm-zb-btn--primary">筛选</button>
        <a class="wcm-zb-btn wcm-zb-btn--ghost" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs')); ?>">重置筛选</a>
    </div>
</form>

<section class="wcm-zb-card">
    <div class="wcm-zb-card-head">
        <div>
            <h3 class="wcm-zb-card-title">请求日志</h3>
            <p class="wcm-zb-card-sub">
                <?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_total); ?> 条匹配记录 · 第 <?php echo (int) $wcm_current_page; ?> 页，共 <?php echo (int) $wcm_pages; ?> 页 · 每页 <?php echo (int) $wcm_per_page; ?> 条
            </p>
        </div>
        <a class="wcm-zb-btn wcm-zb-btn--primary" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_export_url); ?>">
            <i class="icon-download" aria-hidden="true"></i>
            导出 CSV
        </a>
    </div>
    <div class="wcm-zb-card-body wcm-zb-card-body--table">
        <?php if (array() === $wcm_items) { ?>
            <div class="wcm-zb-empty">
                <span class="wcm-zb-empty-icon"><i class="icon-list" aria-hidden="true"></i></span>
                <p>没有爬虫请求匹配当前筛选条件。</p>
                <?php if ($wcm_has_filter) { ?>
                    <div class="wcm-zb-empty-action">
                        <a class="wcm-zb-btn wcm-zb-btn--ghost" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs')); ?>">重置筛选</a>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="wcm-zb-table-wrap">
                <table class="wcm-zb-table wcm-zb-logs-table">
                    <thead>
                        <tr>
                            <th scope="col">时间</th>
                            <th scope="col">爬虫</th>
                            <th scope="col">类型</th>
                            <th scope="col">路径</th>
                            <th scope="col">状态</th>
                            <th scope="col">IP</th>
                            <th scope="col">用户代理摘要</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($wcm_items as $wcm_hit) {
                            $wcm_hit_path = '' !== $wcm_hit['path'] ? $wcm_hit['path'] : '/';
                            $wcm_hit_full = '' !== $wcm_hit['query'] ? $wcm_hit_path . '?' . ltrim($wcm_hit['query'], '?') : $wcm_hit_path;
                            $wcm_hit_name = '' !== $wcm_hit['bot_name'] ? $wcm_hit['bot_name'] : $wcm_hit['bot_key'];
                            ?>
                            <tr>
                                <td class="wcm-zb-nowrap"><?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_time_2565_crawlmonitor($wcm_hit['time'], 'Y-m-d H:i:s')); ?></td>
                                <td>
                                    <div class="wcm-zb-bot-cell">
                                        <span class="wcm-zb-bot-name" title="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit_name); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit_name); ?></span>
                                        <?php if ('' !== $wcm_hit['bot_name'] && '' !== $wcm_hit['bot_key'] && $wcm_hit['bot_name'] !== $wcm_hit['bot_key']) { ?>
                                            <span class="wcm-zb-bot-key"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit['bot_key']); ?></span>
                                        <?php } ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="wcm-zb-type <?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_tone_class_2565_crawlmonitor($wcm_hit['type'])); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_type_label_2565_crawlmonitor($wcm_hit['type'])); ?></span>
                                </td>
                                <td>
                                    <div class="wcm-zb-path-cell">
                                        <span class="wcm-zb-path" title="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit_full); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit_full); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="wcm-zb-status wcm-zb-status--<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_status_tone_2565_crawlmonitor($wcm_hit['status'])); ?>"><?php echo (int) $wcm_hit['status']; ?></span>
                                    <?php if ($wcm_hit['blocked']) { ?>
                                        <span class="wcm-zb-blocked-tag">已屏蔽</span>
                                    <?php } ?>
                                </td>
                                <td><span class="wcm-zb-ip" title="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit['ip']); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit['ip']); ?></span></td>
                                <td>
                                    <span class="wcm-zb-ua" title="<?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_hit['ua']); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_hit['ua'] ? $wcm_hit['ua'] : '—'); ?></span>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <nav class="wcm-zb-pager" aria-label="请求日志分页">
                <span class="wcm-zb-pager-info">第 <?php echo (int) $wcm_current_page; ?> 页，共 <?php echo (int) $wcm_pages; ?> 页</span>
                <div class="wcm-zb-pager-links">
                    <?php if ($wcm_current_page > 1) { ?>
                        <a class="wcm-zb-pager-link" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array_merge($wcm_log_params, array('paged' => $wcm_current_page - 1)))); ?>" rel="prev">上一页</a>
                    <?php } else { ?>
                        <span class="wcm-zb-pager-link is-disabled" aria-disabled="true">上一页</span>
                    <?php } ?>

                    <?php foreach ($wcm_page_numbers as $wcm_page_number) { ?>
                        <?php if ('…' === $wcm_page_number) { ?>
                            <span class="wcm-zb-pager-ellipsis" aria-hidden="true">…</span>
                        <?php } elseif ((int) $wcm_page_number === $wcm_current_page) { ?>
                            <span class="wcm-zb-pager-link is-active" aria-current="page"><?php echo (int) $wcm_page_number; ?></span>
                        <?php } else { ?>
                            <a class="wcm-zb-pager-link" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array_merge($wcm_log_params, array('paged' => (int) $wcm_page_number)))); ?>"><?php echo (int) $wcm_page_number; ?></a>
                        <?php } ?>
                    <?php } ?>

                    <?php if ($wcm_current_page < $wcm_pages) { ?>
                        <a class="wcm-zb-pager-link" href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array_merge($wcm_log_params, array('paged' => $wcm_current_page + 1)))); ?>" rel="next">下一页</a>
                    <?php } else { ?>
                        <span class="wcm-zb-pager-link is-disabled" aria-disabled="true">下一页</span>
                    <?php } ?>
                </div>
            </nav>
        <?php } ?>
    </div>
</section>
