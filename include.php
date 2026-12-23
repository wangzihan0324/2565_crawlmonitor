<?php

if (!defined('ZBP_PATH')) {
    exit;
}

require_once __DIR__ . '/class/crawler-detector.php';

require_once __DIR__ . '/class/settings.php';

require_once __DIR__ . '/class/http.php';

require_once __DIR__ . '/class/storage-schema.php';

require_once __DIR__ . '/class/storage-stats.php';

require_once __DIR__ . '/class/storage.php';

require_once __DIR__ . '/class/log-filters.php';

require_once __DIR__ . '/class/blocker.php';

require_once __DIR__ . '/class/collector.php';

require_once __DIR__ . '/class/policy-fetch.php';

require_once __DIR__ . '/class/policy-file.php';

require_once __DIR__ . '/class/robots.php';

require_once __DIR__ . '/class/llms.php';

require_once __DIR__ . '/function.php';

require_once __DIR__ . '/function/license-api.php';

require_once __DIR__ . '/function/license-state.php';

require_once __DIR__ . '/function/license.php';

require_once __DIR__ . '/function/push-store.php';

require_once __DIR__ . '/function/push-client.php';

require_once __DIR__ . '/function/push-hooks.php';

require_once __DIR__ . '/function/push-details.php';

RegisterPlugin('2565_crawlmonitor', 'ActivePlugin_2565_crawlmonitor');
