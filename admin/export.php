<?php

require __DIR__ . '/../../../../zb_system/function/c_system_base.php';

$zbp->Load();

if ('GET' !== strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'))) {
    http_response_code(405);
    header('Allow: GET');
    header('Content-Type: text/plain; charset=utf-8');
    echo '仅支持 GET 请求。';
    exit;
}

if (!$zbp->CheckRights('root')) {
    $zbp->ShowError(6);
    die();
}

if (!$zbp->CheckPlugin('2565_crawlmonitor')) {
    $zbp->ShowError(48);
    die();
}

if (!wcm_zb_license_is_valid_2565_crawlmonitor()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '授权无效，无法导出。';
    exit;
}

$wcm_filters = \WCM\LogFilters_2565_crawlmonitor::fromArray($_GET);
$wcm_rows = \WCM\Storage_2565_crawlmonitor::exportHits($wcm_filters);

if (!headers_sent()) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="2565-crawl-monitor-logs-' . gmdate('Ymd-His') . '.csv"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

$wcm_output = fopen('php://output', 'w');
if (false === $wcm_output) {
    http_response_code(500);
    exit;
}

fwrite($wcm_output, "\xEF\xBB\xBF");

fputcsv(
    $wcm_output,
    array('时间（UTC）', '爬虫标识', '爬虫名称', '类型', '厂商', '方法', '路径', '查询字符串', '状态码', '响应时间（毫秒）', 'IP', '用户代理', '来源', '已屏蔽'),
    ',',
    '"',
    ''
);

$wcm_csv_cell = static function ($value): string {
    if (!is_scalar($value)) {
        return '';
    }
    $value = str_replace("\0", '', (string) $value);
    if ('' !== $value && (preg_match('/^[\t\r\n ]*[=+\-@]/', $value) || preg_match('/^[\t\r\n]/', $value))) {
        $value = "'" . $value;
    }

    return $value;
};

foreach ($wcm_rows as $wcm_row) {
    $wcm_line = array(
        gmdate('Y-m-d H:i:s', (int) $wcm_row['hit_Time']),
        (string) $wcm_row['hit_BotKey'],
        (string) $wcm_row['hit_BotName'],
        wcm_zb_type_label_2565_crawlmonitor((string) $wcm_row['hit_Type']),
        (string) $wcm_row['hit_Vendor'],
        (string) $wcm_row['hit_Method'],
        (string) $wcm_row['hit_Path'],
        (string) $wcm_row['hit_Query'],
        (int) $wcm_row['hit_Status'],
        (int) $wcm_row['hit_Duration'],
        (string) $wcm_row['hit_IP'],
        (string) $wcm_row['hit_UA'],
        (string) $wcm_row['hit_Referer'],
        empty($wcm_row['hit_Blocked']) ? '否' : '是',
    );

    fputcsv($wcm_output, array_map($wcm_csv_cell, $wcm_line), ',', '"', '');
}

fclose($wcm_output);
exit;
