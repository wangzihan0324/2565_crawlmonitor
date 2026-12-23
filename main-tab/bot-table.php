<?php

if (!defined('WCM_ZB_ADMIN')) {
    exit;
}

$wcm_bots = isset($wcm_bots) && is_array($wcm_bots) ? $wcm_bots : array();
$wcm_path_map = isset($wcm_top_paths_by_bot) && is_array($wcm_top_paths_by_bot) ? $wcm_top_paths_by_bot : array();
$wcm_show_type = !empty($wcm_show_type);
$wcm_table_title = isset($wcm_table_title) ? (string) $wcm_table_title : '所有爬虫';
$wcm_table_desc = isset($wcm_table_desc) ? (string) $wcm_table_desc : '';
?>
<section class="wcm-zb-card">
    <div class="wcm-zb-card-head">
        <div>
            <h3 class="wcm-zb-card-title"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_table_title); ?></h3>
            <?php if ('' !== $wcm_table_desc) { ?>
                <p class="wcm-zb-card-sub"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_table_desc); ?></p>
            <?php } ?>
        </div>
    </div>

    <div class="wcm-zb-card-body wcm-zb-card-body--table">
        <?php if (array() === $wcm_bots) { ?>
            <div class="wcm-zb-empty">
                <p>尚未记录到该分组的爬虫流量。</p>
            </div>
        <?php } else { ?>
            <div class="wcm-zb-table-wrap">
                <table class="wcm-zb-table wcm-zb-bot-table">
                    <thead>
                        <tr>
                            <th scope="col">爬虫</th>
                            <?php if ($wcm_show_type) { ?>
                                <th scope="col">类型</th>
                            <?php } ?>
                            <th scope="col">厂商</th>
                            <th scope="col">访问次数</th>
                            <th scope="col">最近出现</th>
                            <th scope="col">热门路径</th>
                            <th scope="col">4xx / 5xx</th>
                            <th scope="col">已屏蔽 (403)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($wcm_bots as $wcm_bot) {
                            if (!is_array($wcm_bot)) {
                                continue;
                            }

                            $wcm_key = isset($wcm_bot['bot_key']) ? (string) $wcm_bot['bot_key'] : '';
                            $wcm_name = isset($wcm_bot['bot_name']) ? trim((string) $wcm_bot['bot_name']) : '';
                            $wcm_type = isset($wcm_bot['bot_type']) ? (string) $wcm_bot['bot_type'] : '';
                            $wcm_vendor = isset($wcm_bot['vendor']) ? (string) $wcm_bot['vendor'] : '';
                            $wcm_paths = isset($wcm_path_map[$wcm_key]) && is_array($wcm_path_map[$wcm_key]) ? $wcm_path_map[$wcm_key] : array();
                            $wcm_client = isset($wcm_bot['client_errors']) ? (int) $wcm_bot['client_errors'] : 0;
                            $wcm_server = isset($wcm_bot['server_errors']) ? (int) $wcm_bot['server_errors'] : 0;
                            $wcm_hits = isset($wcm_bot['hits']) ? (int) $wcm_bot['hits'] : 0;
                            $wcm_last = isset($wcm_bot['last_seen']) ? (int) $wcm_bot['last_seen'] : 0;
                            $wcm_block = isset($wcm_bot['blocked']) ? (int) $wcm_bot['blocked'] : 0;
                            $wcm_label = '' !== $wcm_name ? $wcm_name : $wcm_key;
                            ?>
                            <tr>
                                <td>
                                    <?php if ('' !== $wcm_key) { ?>
                                        <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array('q' => $wcm_key))); ?>"><strong><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_label ? $wcm_label : '未知'); ?></strong></a>
                                    <?php } else { ?>
                                        <strong><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_label ? $wcm_label : '未知'); ?></strong>
                                    <?php } ?>
                                    <?php if ('' !== $wcm_name && '' !== $wcm_key && $wcm_name !== $wcm_key) { ?>
                                        <br><code class="wcm-zb-code"><?php echo wcm_zb_ui_e_2565_crawlmonitor($wcm_key); ?></code>
                                    <?php } ?>
                                </td>
                                <?php if ($wcm_show_type) { ?>
                                    <td><span class="wcm-zb-type <?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_tone_class_2565_crawlmonitor($wcm_type)); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_type_label_2565_crawlmonitor($wcm_type)); ?></span></td>
                                <?php } ?>
                                <td><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_vendor ? $wcm_vendor : '—'); ?></td>
                                <td><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_hits); ?></td>
                                <td class="wcm-zb-nowrap"><?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_time_2565_crawlmonitor($wcm_last, 'Y-m-d H:i')); ?></td>
                                <td>
                                    <?php if (array() === $wcm_paths) { ?>
                                        <span class="wcm-zb-muted">—</span>
                                    <?php } else { ?>
                                        <ul class="wcm-zb-top-paths">
                                            <?php foreach ($wcm_paths as $wcm_path_row) {
                                                if (!is_array($wcm_path_row)) {
                                                    continue;
                                                }
                                                $wcm_path = isset($wcm_path_row['request_path']) ? (string) $wcm_path_row['request_path'] : '';
                                                $wcm_path_hits = isset($wcm_path_row['hits']) ? (int) $wcm_path_row['hits'] : 0;
                                                ?>
                                                <li>
                                                    <a href="<?php echo wcm_zb_ui_e_2565_crawlmonitor(wcm_zb_ui_url_2565_crawlmonitor('logs', array('q' => $wcm_path))); ?>"><?php echo wcm_zb_ui_e_2565_crawlmonitor('' !== $wcm_path ? $wcm_path : '/'); ?></a>
                                                    <span class="wcm-zb-muted">(<?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_path_hits); ?>)</span>
                                                </li>
                                            <?php } ?>
                                        </ul>
                                    <?php } ?>
                                </td>
                                <td class="wcm-zb-nowrap"><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_client) . ' / ' . wcm_zb_ui_num_2565_crawlmonitor($wcm_server); ?></td>
                                <td><?php echo wcm_zb_ui_num_2565_crawlmonitor($wcm_block); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
</section>
