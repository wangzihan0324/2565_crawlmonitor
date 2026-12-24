<?php

require __DIR__ . '/../../../../zb_system/function/c_system_base.php';

$zbp->Load();

require_once __DIR__ . '/../class/settings.php';

$wcm_indexnow_key = '';

try {
    $wcm_indexnow_key = \WCM\Settings_2565_crawlmonitor::get('push_indexnow_key', '');
} catch (\Throwable $e) {
    $wcm_indexnow_key = '';
}

$wcm_indexnow_valid = is_string($wcm_indexnow_key)
    && \WCM\Settings_2565_crawlmonitor::isIndexNowKeyValid($wcm_indexnow_key);

http_response_code($wcm_indexnow_valid ? 200 : 404);

// Key 文件必须只输出 Key 本身，清掉加载期间可能存在的缓冲区内容。
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: text/plain; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!$wcm_indexnow_valid) {
    exit;
}

echo $wcm_indexnow_key;

exit;
