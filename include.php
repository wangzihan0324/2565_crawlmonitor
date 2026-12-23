<?php

if (!defined('ZBP_PATH')) {
    exit;
}

require_once __DIR__ . '/class/crawler-detector.php';
require_once __DIR__ . '/class/settings.php';
require_once __DIR__ . '/class/storage.php';
require_once __DIR__ . '/class/log-filters.php';
require_once __DIR__ . '/class/blocker.php';
require_once __DIR__ . '/class/collector.php';
require_once __DIR__ . '/class/policy-file.php';
require_once __DIR__ . '/class/robots.php';
require_once __DIR__ . '/class/llms.php';
require_once __DIR__ . '/function.php';
require_once __DIR__ . '/class/license.php';
require_once __DIR__ . '/class/push.php';

RegisterPlugin('2565_crawlmonitor', 'ActivePlugin_2565_crawlmonitor');
