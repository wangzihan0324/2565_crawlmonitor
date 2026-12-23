<?php

if (!defined('ZBP_PATH')) {
    exit;
}

if (defined('WCM_ZB_PUSH_STORE_LOADED')) {
    return;
}
define('WCM_ZB_PUSH_STORE_LOADED', true);

function wcm_zb_push_table_2565_crawlmonitor(): string
{
    global $zbp;

    if (is_object($zbp) && isset($zbp->db) && is_object($zbp->db) && isset($zbp->db->dbpre)) {
        return (string) $zbp->db->dbpre . 'plugin_2565_crawlmonitor_pushes';
    }

    return 'plugin_2565_crawlmonitor_pushes';
}

function wcm_zb_push_datainfo_2565_crawlmonitor(): array
{
    return array(
        'ID'            => array('id', 'integer', '', 0),
        'PostID'        => array('post_id', 'integer', '', 0),
        'PostType'      => array('post_type', 'string', 20, 'post'),
        'Title'         => array('title', 'string', 255, ''),
        'Url'           => array('url', 'string', 2048, ''),
        'PublishedAt'   => array('published_at', 'integer', '', 0),
        'PushedAt'      => array('pushed_at', 'integer', '', 0),
        'BaiduStatus'   => array('baidu_status', 'string', 20, ''),
        'BaiduMessage'  => array('baidu_message', 'string', 1000, ''),
        'BingStatus'    => array('bing_status', 'string', 20, ''),
        'BingMessage'   => array('bing_message', 'string', 1000, ''),
        'BaiduHttpCode' => array('baidu_http_code', 'integer', '', 0),
        'BingHttpCode'  => array('bing_http_code', 'integer', '', 0),
    );
}

function wcm_zb_push_table_exists_2565_crawlmonitor(): bool
{
    global $zbp;

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db) || !method_exists($zbp->db, 'ExistTable')) {
        return false;
    }

    try {
        return (bool) $zbp->db->ExistTable(wcm_zb_push_table_2565_crawlmonitor());
    } catch (\Throwable $e) {
        return false;
    }
}

function wcm_zb_push_ensure_indexes_2565_crawlmonitor(): void
{
    global $zbp;

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db)) {
        return;
    }

    $table = wcm_zb_push_table_2565_crawlmonitor();
    $prefix = isset($zbp->db->dbpre) ? (string) $zbp->db->dbpre : '';
    $indexes = array(
        $prefix . 'plugin_2565_crawlmonitor_pushes_pushed_at' => 'pushed_at',
        $prefix . 'plugin_2565_crawlmonitor_pushes_post_id'   => 'post_id',
    );

    foreach ($indexes as $name => $column) {
        try {
            $sql = $zbp->db->sql->get()
                ->create($table)
                ->index(array($name => array($column)))
                ->sql;
            $zbp->db->Query($sql);
        } catch (\Throwable $e) {
            // 索引只用于加速；已存在或数据库不支持时忽略。
        }
    }
}

function wcm_zb_push_install_2565_crawlmonitor(): void
{
    global $zbp;

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db) || !method_exists($zbp->db, 'CreateTable')) {
        return;
    }

    $existed = wcm_zb_push_table_exists_2565_crawlmonitor();

    try {
        if (!$existed) {
            $zbp->db->CreateTable(wcm_zb_push_table_2565_crawlmonitor(), wcm_zb_push_datainfo_2565_crawlmonitor());
        }
    } catch (\Throwable $e) {
        return;
    }

    // 只在本次新建后补索引，避免重复激活时产生“索引已存在”的数据库提示。
    if (!$existed && wcm_zb_push_table_exists_2565_crawlmonitor()) {
        wcm_zb_push_ensure_indexes_2565_crawlmonitor();
    }
}

function wcm_zb_push_get_settings_2565_crawlmonitor(): array
{
    return \WCM\Settings_2565_crawlmonitor::all();
}

function wcm_zb_push_rows_2565_crawlmonitor(array $rows): array
{
    $out = array();

    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }

        $pushed_at = isset($row['pushed_at']) ? (int) $row['pushed_at'] : 0;
        $published_at = isset($row['published_at']) ? (int) $row['published_at'] : 0;

        $out[] = array(
            'id'                 => isset($row['id']) ? (int) $row['id'] : 0,
            'post_id'            => isset($row['post_id']) ? (int) $row['post_id'] : 0,
            'post_type'          => isset($row['post_type']) ? (string) $row['post_type'] : '',
            'title'              => isset($row['title']) ? (string) $row['title'] : '',
            'url'                => isset($row['url']) ? (string) $row['url'] : '',
            'published_at'       => $published_at,
            'pushed_at'          => $pushed_at,
            'time'               => $pushed_at,
            'published_at_text'  => $published_at > 0 ? date('Y-m-d H:i:s', $published_at) : '',
            'pushed_at_text'     => $pushed_at > 0 ? date('Y-m-d H:i:s', $pushed_at) : '',
            'time_text'          => $pushed_at > 0 ? date('Y-m-d H:i:s', $pushed_at) : '',
            'baidu_status'       => isset($row['baidu_status']) ? (string) $row['baidu_status'] : '',
            'baidu_message'      => isset($row['baidu_message']) ? (string) $row['baidu_message'] : '',
            'bing_status'        => isset($row['bing_status']) ? (string) $row['bing_status'] : '',
            'bing_message'       => isset($row['bing_message']) ? (string) $row['bing_message'] : '',
            'baidu_http_code'    => isset($row['baidu_http_code']) ? (int) $row['baidu_http_code'] : 0,
            'bing_http_code'     => isset($row['bing_http_code']) ? (int) $row['bing_http_code'] : 0,
        );
    }

    return $out;
}

function wcm_zb_push_recent_2565_crawlmonitor(int $limit = 20): array
{
    global $zbp;

    $limit = max(1, min(200, $limit));

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db)) {
        return array();
    }

    if (!wcm_zb_push_table_exists_2565_crawlmonitor()) {
        return array();
    }

    $table = wcm_zb_push_table_2565_crawlmonitor();

    try {
        $sql = $zbp->db->sql->get()
            ->select($table)
            ->orderBy(array('pushed_at' => 'DESC', 'id' => 'DESC'))
            ->limit($limit)
            ->sql;
        $rows = $zbp->db->Query($sql);
    } catch (\Throwable $e) {
        return array();
    }

    return is_array($rows) ? wcm_zb_push_rows_2565_crawlmonitor($rows) : array();
}

function wcm_zb_push_count_2565_crawlmonitor(): int
{
    global $zbp;

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db) || !wcm_zb_push_table_exists_2565_crawlmonitor()) {
        return 0;
    }

    try {
        $sql = $zbp->db->sql->get()
            ->select(wcm_zb_push_table_2565_crawlmonitor())
            ->count('*', 'total')
            ->sql;
        $rows = $zbp->db->Query($sql);
    } catch (\Throwable $e) {
        return 0;
    }

    if (!is_array($rows) || !isset($rows[0]) || !is_array($rows[0])) {
        return 0;
    }

    $values = array_values($rows[0]);

    return isset($values[0]) ? (int) $values[0] : 0;
}

function wcm_zb_push_page_2565_crawlmonitor(int $page = 1, int $per_page = 20): array
{
    global $zbp;

    $per_page = max(1, min(100, $per_page));
    $page = max(1, $page);

    $result = array(
        'items'    => array(),
        'total'    => 0,
        'page'     => 1,
        'per_page' => $per_page,
        'pages'    => 1,
    );

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db) || !wcm_zb_push_table_exists_2565_crawlmonitor()) {
        return $result;
    }

    $total = wcm_zb_push_count_2565_crawlmonitor();
    $pages = max(1, (int) ceil($total / $per_page));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per_page;

    try {
        // Z-Blog 的 limit() 双参数顺序是 (offset, limit)。
        $sql = $zbp->db->sql->get()
            ->select(wcm_zb_push_table_2565_crawlmonitor())
            ->orderBy(array('pushed_at' => 'DESC', 'id' => 'DESC'))
            ->limit($offset, $per_page)
            ->sql;
        $rows = $zbp->db->Query($sql);
    } catch (\Throwable $e) {
        $rows = array();
    }

    $result['items'] = is_array($rows) ? wcm_zb_push_rows_2565_crawlmonitor($rows) : array();
    $result['total'] = $total;
    $result['page'] = $page;
    $result['pages'] = $pages;

    return $result;
}

function wcm_zb_push_clip_2565_crawlmonitor(string $value, int $length): string
{
    if ($length < 1) {
        return '';
    }

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $length, 'UTF-8');
    }

    return substr($value, 0, $length);
}

// Z-Blog 保存标题时会做 htmlspecialchars，推送前还原成纯文本。
function wcm_zb_push_plain_text_2565_crawlmonitor($value, int $length): string
{
    $text = is_scalar($value) ? (string) $value : '';
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(strip_tags($text));

    return wcm_zb_push_clip_2565_crawlmonitor($text, $length);
}

function wcm_zb_push_to_timestamp_2565_crawlmonitor($value, int $fallback = 0): int
{
    if (is_numeric($value)) {
        $timestamp = (int) $value;
        if ($timestamp > 9999999999) {
            $timestamp = (int) floor($timestamp / 1000);
        }

        return $timestamp > 0 ? $timestamp : $fallback;
    }

    if (is_string($value) && '' !== trim($value)) {
        $timestamp = strtotime($value);
        if (false !== $timestamp) {
            return (int) $timestamp;
        }
    }

    return $fallback;
}

// 同一 post_id 只保留一条，重推时覆盖。
function wcm_zb_push_save_record_2565_crawlmonitor(array $record): int
{
    global $zbp;

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db)) {
        return 0;
    }

    if (!wcm_zb_push_table_exists_2565_crawlmonitor()) {
        wcm_zb_push_install_2565_crawlmonitor();
        if (!wcm_zb_push_table_exists_2565_crawlmonitor()) {
            return 0;
        }
    }

    $now = time();
    $post_type = isset($record['post_type']) ? $record['post_type'] : 'post';
    if (is_numeric($post_type)) {
        $post_type = ((int) $post_type === 1) ? 'page' : 'post';
    }
    $post_type = strtolower(trim((string) $post_type));
    if ('article' === $post_type) {
        $post_type = 'post';
    }
    if (!in_array($post_type, array('post', 'page'), true)) {
        $post_type = wcm_zb_push_clip_2565_crawlmonitor($post_type, 20);
    }

    $pushed_at_raw = isset($record['pushed_at']) ? $record['pushed_at'] : (isset($record['time']) ? $record['time'] : $now);
    $published_at_raw = isset($record['published_at']) ? $record['published_at'] : $pushed_at_raw;
    $url_raw = isset($record['url']) && is_scalar($record['url']) ? (string) $record['url'] : '';

    $data = array(
        'post_id'         => isset($record['post_id']) ? max(0, (int) $record['post_id']) : 0,
        'post_type'       => $post_type,
        'title'           => wcm_zb_push_plain_text_2565_crawlmonitor(isset($record['title']) ? $record['title'] : '', 255),
        'url'             => wcm_zb_push_clip_2565_crawlmonitor(trim($url_raw), 2048),
        'published_at'    => wcm_zb_push_to_timestamp_2565_crawlmonitor($published_at_raw, 0),
        'pushed_at'       => wcm_zb_push_to_timestamp_2565_crawlmonitor($pushed_at_raw, $now),
        'baidu_status'    => wcm_zb_push_clip_2565_crawlmonitor(isset($record['baidu_status']) ? (string) $record['baidu_status'] : '', 20),
        'baidu_message'   => wcm_zb_push_plain_text_2565_crawlmonitor(isset($record['baidu_message']) ? $record['baidu_message'] : '', 1000),
        'bing_status'     => wcm_zb_push_clip_2565_crawlmonitor(isset($record['bing_status']) ? (string) $record['bing_status'] : '', 20),
        'bing_message'    => wcm_zb_push_plain_text_2565_crawlmonitor(isset($record['bing_message']) ? $record['bing_message'] : '', 1000),
        'baidu_http_code' => isset($record['baidu_http_code']) ? max(0, (int) $record['baidu_http_code']) : 0,
        'bing_http_code'  => isset($record['bing_http_code']) ? max(0, (int) $record['bing_http_code']) : 0,
    );

    try {
        if ($data['post_id'] > 0) {
            $sql = $zbp->db->sql->get()
                ->select(wcm_zb_push_table_2565_crawlmonitor())
                ->column(array('id'))
                ->where(array('=', 'post_id', $data['post_id']))
                ->orderBy(array('id' => 'DESC'))
                ->limit(1)
                ->sql;
            $existing = $zbp->db->Query($sql);
            if (is_array($existing) && isset($existing[0]['id']) && (int) $existing[0]['id'] > 0) {
                $existing_id = (int) $existing[0]['id'];
                $update_sql = $zbp->db->sql->get()
                    ->update(wcm_zb_push_table_2565_crawlmonitor())
                    ->data($data)
                    ->where(array(array('=', 'id', $existing_id)))
                    ->sql;
                $zbp->db->Update($update_sql);

                return $existing_id;
            }
        }

        $sql = $zbp->db->sql->get()
            ->insert(wcm_zb_push_table_2565_crawlmonitor())
            ->data($data)
            ->sql;
        $id = (int) $zbp->db->Insert($sql);
    } catch (\Throwable $e) {
        return 0;
    }

    return $id > 0 ? $id : 0;
}

function wcm_zb_push_post_type_name_2565_crawlmonitor(int $type): string
{
    return 1 === $type ? 'page' : 'post';
}
