<?php

if (!defined('ZBP_PATH') || !isset($wcm_blocker_css_url)) {
    exit;
}
?><!doctype html><html lang="zh-CN"><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow"><meta name="viewport" content="width=device-width,initial-scale=1"><title>403 Forbidden</title><link rel="stylesheet" href="<?php echo htmlspecialchars($wcm_blocker_css_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></head><body><div class="wcm-403"><h1>403 Forbidden</h1><p>此请求已被 2565 爬虫监控拦截。</p></div></body></html>
