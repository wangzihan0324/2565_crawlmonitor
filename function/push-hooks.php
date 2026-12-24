<?php

if (!defined('ZBP_PATH')) {
    exit;
}

if (defined('WCM_ZB_PUSH_HOOKS_LOADED')) {
    return;
}
define('WCM_ZB_PUSH_HOOKS_LOADED', true);

require_once __DIR__ . '/push-store.php';

require_once __DIR__ . '/push-client.php';

function wcm_zb_push_is_public_target_2565_crawlmonitor($post): bool
{
    if (!is_object($post)) {
        return false;
    }

    $type = isset($post->Type) ? (int) $post->Type : -1;
    if (0 !== $type && 1 !== $type) {
        return false;
    }

    return isset($post->Status) && 0 === (int) $post->Status;
}

// 只有本次从草稿转为公开的文章才推；编辑已公开文章不重复推送。
function wcm_zb_push_post_was_public_2565_crawlmonitor(int $id): bool
{
    global $zbp;

    if ($id <= 0) {
        return false;
    }

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db)) {
        return true;
    }

    try {
        $table = isset($zbp->table['Post']) ? $zbp->table['Post'] : '%pre%post';
        $sql = $zbp->db->sql->get()
            ->select($table)
            ->column(['log_Status'])
            ->where(['=', 'log_ID', $id])
            ->limit(1)
            ->sql;
        $rows = $zbp->db->Query($sql);
    } catch (\Throwable $e) {
        return true;
    }

    if (!is_array($rows) || !isset($rows[0]) || !is_array($rows[0])) {
        return false;
    }

    return isset($rows[0]['log_Status']) && 0 === (int) $rows[0]['log_Status'];
}

function wcm_zb_push_on_core_2565_crawlmonitor($post): void
{
    if (!is_object($post)) {
        return;
    }

    try {
        $type = isset($post->Type) ? (int) $post->Type : -1;
        if (0 !== $type && 1 !== $type) {
            return;
        }

        $candidates = &wcm_zb_push_candidates_2565_crawlmonitor();
        $key = spl_object_hash($post);
        if (isset($candidates[$key]) && $candidates[$key] === $post) {
            return;
        }

        $id = isset($post->ID) ? (int) $post->ID : 0;

        if ($id > 0 && wcm_zb_push_post_was_public_2565_crawlmonitor($id)) {
            unset($candidates[$key]);

            return;
        }

        $candidates[$key] = $post;
    } catch (\Throwable $e) {
        // 钩子中的任何错误都不能影响文章保存。
    }
}

function wcm_zb_push_on_succeed_2565_crawlmonitor($post): void
{
    if (!is_object($post)) {
        return;
    }

    try {
        $candidates = &wcm_zb_push_candidates_2565_crawlmonitor();
        $key = spl_object_hash($post);
        $marked = isset($candidates[$key]) && $candidates[$key] === $post;
        unset($candidates[$key]);

        if (!$marked) {
            return;
        }

        if (!wcm_zb_push_is_public_target_2565_crawlmonitor($post)) {
            return;
        }

        wcm_zb_push_post_2565_crawlmonitor($post);
    } catch (\Throwable $e) {
        // 推送失败/异常不能影响后台保存成功。
    }
}

function &wcm_zb_push_candidates_2565_crawlmonitor(): array
{
    static $candidates = [];

    return $candidates;
}

function wcm_zb_push_site_url_2565_crawlmonitor(): string
{
    global $zbp;

    $host = '';
    if (is_object($zbp)) {
        if (isset($zbp->host) && '' !== trim((string) $zbp->host)) {
            $host = (string) $zbp->host;
        } elseif (isset($zbp->option['ZC_BLOG_HOST'])) {
            $host = (string) $zbp->option['ZC_BLOG_HOST'];
        }
    }

    return rtrim($host, '/');
}

function wcm_zb_push_post_2565_crawlmonitor($post)
{
    global $zbp;

    try {
        if (!is_object($post)) {
            $post_id = (int) $post;
            if ($post_id <= 0 || !is_object($zbp) || !method_exists($zbp, 'GetPostByID')) {
                return null;
            }
            $post = $zbp->GetPostByID($post_id);
        }

        if (!is_object($post) || !wcm_zb_push_is_public_target_2565_crawlmonitor($post)) {
            return null;
        }

        $settings = wcm_zb_push_get_settings_2565_crawlmonitor();

        // 设置键 push_enabled 是总开关；core 的默认值是 false。
        if (empty($settings['push_enabled'])) {
            return null;
        }

        $baidu_token = isset($settings['push_baidu_token']) && is_scalar($settings['push_baidu_token'])
            ? trim((string) $settings['push_baidu_token'])
            : '';
        $indexnow_key = isset($settings['push_indexnow_key']) && is_scalar($settings['push_indexnow_key'])
            ? trim((string) $settings['push_indexnow_key'])
            : '';

        if ('' === $baidu_token && '' === $indexnow_key) {
            return null;
        }

        try {
            if (!wcm_zb_license_is_valid_2565_crawlmonitor()) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        $url = trim((string) $post->Url);
        if ('' === $url) {
            return null;
        }

        $site_url = wcm_zb_push_site_url_2565_crawlmonitor();
        $baidu = ['status' => '', 'message' => '', 'http_code' => 0];
        $indexnow = ['status' => '', 'message' => '', 'http_code' => 0];

        if ('' !== $baidu_token) {
            try {
                $baidu = wcm_zb_push_baidu_2565_crawlmonitor($site_url, $baidu_token, $url);
            } catch (\Throwable $e) {
                $baidu = ['status' => 'failed', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($e->getMessage(), 1000), 'http_code' => 0];
            }
        }

        if ('' !== $indexnow_key) {
            try {
                $indexnow = wcm_zb_push_indexnow_2565_crawlmonitor($site_url, $indexnow_key, $url);
            } catch (\Throwable $e) {
                $indexnow = ['status' => 'failed', 'message' => wcm_zb_push_plain_text_2565_crawlmonitor($e->getMessage(), 1000), 'http_code' => 0];
            }
        }

        $now = time();
        $post_id = isset($post->ID) ? (int) $post->ID : 0;
        $post_type = isset($post->Type) ? (int) $post->Type : 0;
        $published_at = isset($post->PostTime) ? (int) $post->PostTime : 0;
        if ($published_at <= 0) {
            $published_at = $now;
        }

        $record = [
            'post_id'         => $post_id,
            'post_type'       => wcm_zb_push_post_type_name_2565_crawlmonitor($post_type),
            'title'           => wcm_zb_push_plain_text_2565_crawlmonitor(isset($post->Title) ? $post->Title : '', 255),
            'url'             => wcm_zb_push_clip_2565_crawlmonitor($url, 2048),
            'published_at'    => $published_at,
            'pushed_at'       => $now,
            'time'            => $now,
            'baidu_status'    => (string) $baidu['status'],
            'baidu_message'   => (string) $baidu['message'],
            // bing_* 是旧表列名，继续承载 IndexNow 推送结果以兼容现有数据表。
            'bing_status'     => (string) $indexnow['status'],
            'bing_message'    => (string) $indexnow['message'],
            'baidu_http_code' => isset($baidu['http_code']) ? (int) $baidu['http_code'] : 0,
            'bing_http_code'  => isset($indexnow['http_code']) ? (int) $indexnow['http_code'] : 0,
        ];

        $id = wcm_zb_push_save_record_2565_crawlmonitor($record);
        if ($id > 0) {
            $record['id'] = $id;
        }

        return $record;
    } catch (\Throwable $e) {
        return null;
    }
}

function wcm_zb_push_register_hooks_2565_crawlmonitor(): void
{
    if (!function_exists('Add_Filter_Plugin')) {
        return;
    }

    $hooks = [
        'Filter_Plugin_PostArticle_Core'    => 'wcm_zb_push_on_core_2565_crawlmonitor',
        'Filter_Plugin_PostArticle_Succeed' => 'wcm_zb_push_on_succeed_2565_crawlmonitor',
        'Filter_Plugin_PostPage_Core'       => 'wcm_zb_push_on_core_2565_crawlmonitor',
        'Filter_Plugin_PostPage_Succeed'    => 'wcm_zb_push_on_succeed_2565_crawlmonitor',
        'Filter_Plugin_PostPost_Core'       => 'wcm_zb_push_on_core_2565_crawlmonitor',
        'Filter_Plugin_PostPost_Succeed'    => 'wcm_zb_push_on_succeed_2565_crawlmonitor',
    ];

    foreach ($hooks as $hook => $callback) {
        Add_Filter_Plugin($hook, $callback);
    }
}

// 本文件被 include 时也立即挂上钩子；core 的 ActivePlugin 随后再次调用
// wcm_zb_push_register_hooks_2565_crawlmonitor() 是幂等的（Add_Filter_Plugin 按回调名去重）。
if (function_exists('Add_Filter_Plugin')) {
    wcm_zb_push_register_hooks_2565_crawlmonitor();
}
