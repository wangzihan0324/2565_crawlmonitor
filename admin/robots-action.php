<?php

require __DIR__ . '/../../../../zb_system/function/c_system_base.php';
require __DIR__ . '/../../../../zb_system/function/c_system_admin.php';

$zbp->Load();

if (!$zbp->CheckRights('root')) {
    $zbp->ShowError(6);
    die();
}
if (!$zbp->CheckPlugin('2565_crawlmonitor')) {
    $zbp->ShowError(48);
    die();
}

$wcm_action = '';
if ('POST' === strtoupper((string) (isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : ''))
    && isset($_POST['wcm_action']) && is_scalar($_POST['wcm_action'])) {
    $wcm_action = preg_replace('/[^a-z_]/', '', strtolower((string) $_POST['wcm_action']));
}

$wcm_actions = array(
    'save_robots', 'generate_robots', 'overwrite_robots', 'scan_robots',
    'save_llms', 'generate_llms', 'overwrite_llms', 'scan_llms',
);
if (!in_array($wcm_action, $wcm_actions, true)) {
    Redirect('../main.php?tab=robots');
    exit;
}

CheckIsRefererValid();

if (!wcm_zb_license_is_valid_2565_crawlmonitor()) {
    $zbp->SetHint('bad', '当前授权无效，请先验证授权后再操作');
    Redirect('../main.php?tab=license');
    exit;
}

$wcm_kind = false === strpos($wcm_action, 'llms') ? 'robots' : 'llms';
$wcm_class = 'robots' === $wcm_kind ? '\\WCM\\Robots_2565_crawlmonitor' : '\\WCM\\Llms_2565_crawlmonitor';
$wcm_filename = 'robots' === $wcm_kind ? 'robots.txt' : 'llms.txt';
$wcm_task = substr($wcm_action, 0, strpos($wcm_action, '_'));

if (in_array($wcm_task, array('save', 'generate'), true)
    && isset($_POST['wcm_task']) && is_scalar($_POST['wcm_task'])) {
    $wcm_posted_task = preg_replace('/[^a-z]/', '', strtolower((string) $_POST['wcm_task']));
    if (in_array($wcm_posted_task, array('save', 'generate'), true)) {
        $wcm_task = $wcm_posted_task;
    }
}

if ('scan' === $wcm_task) {
    $wcm_scan = call_user_func(array($wcm_class, 'scan'));
    $wcm_result = isset($wcm_scan['result']) && is_array($wcm_scan['result']) ? $wcm_scan['result'] : array();
    $wcm_error = isset($wcm_result['error']) && is_scalar($wcm_result['error']) ? trim((string) $wcm_result['error']) : '';

    if ('' !== $wcm_error) {
        $zbp->SetHint('bad', '无法获取线上 ' . $wcm_filename . '：' . $wcm_error);
    } else {
        $zbp->SetHint('good', '已获取并分析线上 ' . $wcm_filename . '。');
    }

    Redirect('../main.php?tab=robots');
    exit;
}

if ('overwrite' === $wcm_task) {
    if (!isset($_POST['wcm_confirm']) || '1' !== (string) $_POST['wcm_confirm']) {
        $zbp->SetHint('bad', '请先确认覆盖已有文件');
        Redirect('../main.php?tab=robots');
        exit;
    }

    $wcm_result = call_user_func(array($wcm_class, 'overwrite'));
    if ('written' === $wcm_result['status']) {
        $wcm_backup = isset($wcm_result['backup']) && is_scalar($wcm_result['backup']) ? (string) $wcm_result['backup'] : '';
        $zbp->SetHint('good', '已备份 ' . basename($wcm_backup) . ' 并覆盖 ' . $wcm_filename . '。');
        call_user_func(array($wcm_class, 'clearScan'));
    } else {
        $zbp->SetHint('bad', $wcm_result['message']);
    }

    Redirect('../main.php?tab=robots');
    exit;
}

$wcm_enabled = isset($_POST[$wcm_kind . '_enabled'])
    && is_scalar($_POST[$wcm_kind . '_enabled'])
    && in_array(strtolower(trim((string) $_POST[$wcm_kind . '_enabled'])), array('1', 'true', 'on', 'yes'), true);

try {
    if ('generate' === $wcm_task) {
        $wcm_content = call_user_func(array($wcm_class, 'generate'));
    } else {
        $wcm_content = isset($_POST[$wcm_kind . '_content']) && is_scalar($_POST[$wcm_kind . '_content'])
            ? (string) $_POST[$wcm_kind . '_content']
            : '';
    }

    \WCM\Settings_2565_crawlmonitor::update(array(
        $wcm_kind . '_content' => $wcm_content,
        $wcm_kind . '_enabled' => $wcm_enabled,
    ));
} catch (\Throwable $e) {
    $zbp->SetHint('bad', '无法保存 ' . $wcm_filename . '。');
    Redirect('../main.php?tab=robots');
    exit;
}

call_user_func(array($wcm_class, 'clearScan'));
$wcm_result = call_user_func(array($wcm_class, 'sync'));

if (in_array($wcm_result['status'], array('conflict', 'error'), true) && '' !== $wcm_result['message']) {
    $zbp->SetHint('bad', $wcm_result['message']);
} elseif ('generate' === $wcm_task) {
    $zbp->SetHint('good', '已生成并保存 ' . $wcm_filename . '。');
} elseif ($wcm_enabled) {
    $zbp->SetHint('good', $wcm_filename . ' 已保存。');
} else {
    $zbp->SetHint('good', $wcm_filename . ' 已停用。');
}

Redirect('../main.php?tab=robots');
exit;
