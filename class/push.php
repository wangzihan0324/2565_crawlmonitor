<?php

if (!defined('ZBP_PATH')) {
    exit;
}

if (defined('WCM_ZB_PUSH_LOADED')) {
    return;
}
define('WCM_ZB_PUSH_LOADED', true);

if (!defined('WCM_ZB_PUSH_HTTP_TIMEOUT')) {
    define('WCM_ZB_PUSH_HTTP_TIMEOUT', 15);
}

function wcm_zb_push_table(): string
{
    global $zbp;

    if (is_object($zbp) && isset($zbp->db) && is_object($zbp->db) && isset($zbp->db->dbpre)) {
        return (string) $zbp->db->dbpre . 'plugin_2565_crawlmonitor_pushes';
    }

    return 'plugin_2565_crawlmonitor_pushes';
}

function wcm_zb_push_datainfo(): array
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

function wcm_zb_push_table_exists(): bool
{
    global $zbp;

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db) || !method_exists($zbp->db, 'ExistTable')) {
        return false;
    }

    try {
        return (bool) $zbp->db->ExistTable(wcm_zb_push_table());
    } catch (\Throwable $e) {
        return false;
    }
}

function wcm_zb_push_ensure_indexes(): void
{
    global $zbp;

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db)) {
        return;
    }

    $table = wcm_zb_push_table();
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

function wcm_zb_push_install(): void
{
    global $zbp;

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db) || !method_exists($zbp->db, 'CreateTable')) {
        return;
    }

    $existed = wcm_zb_push_table_exists();

    try {
        if (!$existed) {
            $zbp->db->CreateTable(wcm_zb_push_table(), wcm_zb_push_datainfo());
        }
    } catch (\Throwable $e) {
        return;
    }

    // 只在本次新建后补索引，避免重复激活时产生“索引已存在”的数据库提示。
    if (!$existed && wcm_zb_push_table_exists()) {
        wcm_zb_push_ensure_indexes();
    }
}

function wcm_zb_push_get_settings(): array
{
    return \WCM\Settings::all();
}

function wcm_zb_push_rows(array $rows): array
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

function wcm_zb_push_recent(int $limit = 20): array
{
    global $zbp;

    $limit = max(1, min(200, $limit));

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db)) {
        return array();
    }

    if (!wcm_zb_push_table_exists()) {
        return array();
    }

    $table = wcm_zb_push_table();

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

    return is_array($rows) ? wcm_zb_push_rows($rows) : array();
}

function wcm_zb_push_count(): int
{
    global $zbp;

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db) || !wcm_zb_push_table_exists()) {
        return 0;
    }

    try {
        $sql = $zbp->db->sql->get()
            ->select(wcm_zb_push_table())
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

function wcm_zb_push_page(int $page = 1, int $per_page = 20): array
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

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db) || !wcm_zb_push_table_exists()) {
        return $result;
    }

    $total = wcm_zb_push_count();
    $pages = max(1, (int) ceil($total / $per_page));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per_page;

    try {
        // Z-Blog 的 limit() 双参数顺序是 (offset, limit)。
        $sql = $zbp->db->sql->get()
            ->select(wcm_zb_push_table())
            ->orderBy(array('pushed_at' => 'DESC', 'id' => 'DESC'))
            ->limit($offset, $per_page)
            ->sql;
        $rows = $zbp->db->Query($sql);
    } catch (\Throwable $e) {
        $rows = array();
    }

    $result['items'] = is_array($rows) ? wcm_zb_push_rows($rows) : array();
    $result['total'] = $total;
    $result['page'] = $page;
    $result['pages'] = $pages;

    return $result;
}

function wcm_zb_push_clip(string $value, int $length): string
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
function wcm_zb_push_plain_text($value, int $length): string
{
    $text = is_scalar($value) ? (string) $value : '';
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(strip_tags($text));

    return wcm_zb_push_clip($text, $length);
}

function wcm_zb_push_to_timestamp($value, int $fallback = 0): int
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
function wcm_zb_push_save_record(array $record): int
{
    global $zbp;

    if (!is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db)) {
        return 0;
    }

    if (!wcm_zb_push_table_exists()) {
        wcm_zb_push_install();
        if (!wcm_zb_push_table_exists()) {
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
        $post_type = wcm_zb_push_clip($post_type, 20);
    }

    $pushed_at_raw = isset($record['pushed_at']) ? $record['pushed_at'] : (isset($record['time']) ? $record['time'] : $now);
    $published_at_raw = isset($record['published_at']) ? $record['published_at'] : $pushed_at_raw;
    $url_raw = isset($record['url']) && is_scalar($record['url']) ? (string) $record['url'] : '';

    $data = array(
        'post_id'         => isset($record['post_id']) ? max(0, (int) $record['post_id']) : 0,
        'post_type'       => $post_type,
        'title'           => wcm_zb_push_plain_text(isset($record['title']) ? $record['title'] : '', 255),
        'url'             => wcm_zb_push_clip(trim($url_raw), 2048),
        'published_at'    => wcm_zb_push_to_timestamp($published_at_raw, 0),
        'pushed_at'       => wcm_zb_push_to_timestamp($pushed_at_raw, $now),
        'baidu_status'    => wcm_zb_push_clip(isset($record['baidu_status']) ? (string) $record['baidu_status'] : '', 20),
        'baidu_message'   => wcm_zb_push_plain_text(isset($record['baidu_message']) ? $record['baidu_message'] : '', 1000),
        'bing_status'     => wcm_zb_push_clip(isset($record['bing_status']) ? (string) $record['bing_status'] : '', 20),
        'bing_message'    => wcm_zb_push_plain_text(isset($record['bing_message']) ? $record['bing_message'] : '', 1000),
        'baidu_http_code' => isset($record['baidu_http_code']) ? max(0, (int) $record['baidu_http_code']) : 0,
        'bing_http_code'  => isset($record['bing_http_code']) ? max(0, (int) $record['bing_http_code']) : 0,
    );

    try {
        if ($data['post_id'] > 0) {
            $sql = $zbp->db->sql->get()
                ->select(wcm_zb_push_table())
                ->column(array('id'))
                ->where(array('=', 'post_id', $data['post_id']))
                ->orderBy(array('id' => 'DESC'))
                ->limit(1)
                ->sql;
            $existing = $zbp->db->Query($sql);
            if (is_array($existing) && isset($existing[0]['id']) && (int) $existing[0]['id'] > 0) {
                $existing_id = (int) $existing[0]['id'];
                $update_sql = $zbp->db->sql->get()
                    ->update(wcm_zb_push_table())
                    ->data($data)
                    ->where(array(array('=', 'id', $existing_id)))
                    ->sql;
                $zbp->db->Update($update_sql);

                return $existing_id;
            }
        }

        $sql = $zbp->db->sql->get()
            ->insert(wcm_zb_push_table())
            ->data($data)
            ->sql;
        $id = (int) $zbp->db->Insert($sql);
    } catch (\Throwable $e) {
        return 0;
    }

    return $id > 0 ? $id : 0;
}

function wcm_zb_push_post_type_name(int $type): string
{
    return 1 === $type ? 'page' : 'post';
}

function wcm_zb_push_is_public_target($post): bool
{
    if (!is_object($post)) {
        return false;
    }

    $type = isset($post->Type) ? (int) $post->Type : -1;
    if (0 !== $type && 1 !== $type) {
        return false;
    }

    return isset($post->Status) && (int) $post->Status === 0;
}

// 只有本次从草稿转为公开的文章才推；编辑已公开文章不重复推送。
function wcm_zb_push_post_was_public(int $id): bool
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
            ->column(array('log_Status'))
            ->where(array('=', 'log_ID', $id))
            ->limit(1)
            ->sql;
        $rows = $zbp->db->Query($sql);
    } catch (\Throwable $e) {
        return true;
    }

    if (!is_array($rows) || !isset($rows[0]) || !is_array($rows[0])) {
        return false;
    }

    return isset($rows[0]['log_Status']) && (int) $rows[0]['log_Status'] === 0;
}

function wcm_zb_push_on_core($post): void
{
    if (!is_object($post)) {
        return;
    }

    try {
        $type = isset($post->Type) ? (int) $post->Type : -1;
        if (0 !== $type && 1 !== $type) {
            return;
        }

        $candidates = &wcm_zb_push_candidates();
        $key = spl_object_hash($post);
        if (isset($candidates[$key]) && $candidates[$key] === $post) {
            return;
        }

        $id = isset($post->ID) ? (int) $post->ID : 0;

        if ($id > 0 && wcm_zb_push_post_was_public($id)) {
            unset($candidates[$key]);

            return;
        }

        $candidates[$key] = $post;
    } catch (\Throwable $e) {
        // 钩子中的任何错误都不能影响文章保存。
    }
}

function wcm_zb_push_on_succeed($post): void
{
    if (!is_object($post)) {
        return;
    }

    try {
        $candidates = &wcm_zb_push_candidates();
        $key = spl_object_hash($post);
        $marked = isset($candidates[$key]) && $candidates[$key] === $post;
        unset($candidates[$key]);

        if (!$marked) {
            return;
        }

        if (!wcm_zb_push_is_public_target($post)) {
            return;
        }

        wcm_zb_push_post($post);
    } catch (\Throwable $e) {
        // 推送失败/异常不能影响后台保存成功。
    }
}

function &wcm_zb_push_candidates(): array
{
    static $candidates = array();

    return $candidates;
}

function wcm_zb_push_site_url(): string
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

function wcm_zb_push_http_post(string $url, string $body, array $headers = array(), $timeout = null): array
{
    $timeout = ($timeout === null) ? (int) WCM_ZB_PUSH_HTTP_TIMEOUT : (int) $timeout;
    if ($timeout < 1) {
        $timeout = 15;
    }

    $user_agent = '2565-crawl-monitor/1.0 (Z-BlogPHP)';

    if (function_exists('curl_init')) {
        try {
            $ch = curl_init($url);
            if (false === $ch) {
                return array('ok' => false, 'code' => 0, 'body' => '', 'error' => 'cURL 初始化失败');
            }

            curl_setopt_array($ch, array(
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT      => $user_agent,
            ));

            $response = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $error = '';
            if (false === $response) {
                $error = (string) curl_error($ch);
                if ('' === $error) {
                    $error = 'cURL 请求失败';
                }
            }

            if (PHP_VERSION_ID < 80000) {
                curl_close($ch);
            }

            if (false === $response) {
                return array('ok' => false, 'code' => $code, 'body' => '', 'error' => $error);
            }

            $response_body = (string) $response;

            return array(
                'ok'    => ($code >= 200 && $code < 300),
                'code'  => $code,
                'body'  => $response_body,
                'error' => '',
            );
        } catch (\Throwable $e) {
            return array('ok' => false, 'code' => 0, 'body' => '', 'error' => $e->getMessage());
        }
    }

    // 没有 curl：使用 PHP stream wrapper。
    try {
        $context = stream_context_create(array(
            'http' => array(
                'method'          => 'POST',
                'header'          => implode("\r\n", $headers),
                'content'         => $body,
                'timeout'         => $timeout,
                'ignore_errors'   => true,
                'follow_location' => 0,
                'max_redirects'   => 1,
                'protocol_version'=> 1.1,
                'user_agent'      => $user_agent,
            ),
        ));

        $warning = '';
        set_error_handler(function ($severity, $message) use (&$warning) {
            $warning = (string) $message;

            return true;
        });
        try {
            $response = file_get_contents($url, false, $context);
        } finally {
            restore_error_handler();
        }

        $code = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $header_line) {
                if (is_string($header_line) && preg_match('#^HTTP/\S+\s+(\d{3})#i', $header_line, $match)) {
                    $code = (int) $match[1];
                }
            }
        }

        if (false === $response) {
            if ('' === $warning) {
                $warning = 'HTTP 请求失败';
            }

            return array('ok' => false, 'code' => $code, 'body' => '', 'error' => $warning);
        }

        $response_body = (string) $response;

        return array(
            'ok'    => ($code >= 200 && $code < 300),
            'code'  => $code,
            'body'  => $response_body,
            'error' => '',
        );
    } catch (\Throwable $e) {
        return array('ok' => false, 'code' => 0, 'body' => '', 'error' => $e->getMessage());
    }
}

function wcm_zb_push_normalize_http_response($response): array
{
    if (!is_array($response)) {
        return array('ok' => false, 'code' => 0, 'body' => '', 'error' => 'HTTP 响应无效');
    }

    $code = isset($response['code']) ? (int) $response['code'] : 0;
    $body = isset($response['body']) ? (string) $response['body'] : '';
    $error = isset($response['error']) ? (string) $response['error'] : '';
    $ok = isset($response['ok']) ? (bool) $response['ok'] : ($code >= 200 && $code < 300);

    return array('ok' => $ok, 'code' => $code, 'body' => $body, 'error' => $error);
}

function wcm_zb_push_parse_baidu_response($response): array
{
    $response = wcm_zb_push_normalize_http_response($response);
    $code = $response['code'];
    $body = trim($response['body']);

    if ('' !== $response['error']) {
        return array('status' => 'failed', 'message' => wcm_zb_push_plain_text($response['error'], 1000), 'http_code' => $code);
    }

    if ($code < 200 || $code >= 300) {
        return array(
            'status'    => 'failed',
            'message'   => wcm_zb_push_plain_text('HTTP ' . $code . ('' !== $body ? ': ' . $body : ''), 1000),
            'http_code' => $code,
        );
    }

    $data = json_decode($body, true);

    if (!is_array($data)) {
        return array(
            'status'    => 'failed',
            'message'   => wcm_zb_push_plain_text('HTTP ' . $code . '：返回内容无法解析：' . $body, 1000),
            'http_code' => $code,
        );
    }

    $is_error = false;
    if (isset($data['success']) && (int) $data['success'] < 1) {
        $is_error = true;
    }
    if (isset($data['error']) && '' !== (string) $data['error'] && '0' !== (string) $data['error']) {
        $is_error = true;
    }

    if ($is_error) {
        $detail = array();
        foreach (array('message', 'not_same_site', 'not_valid') as $key) {
            if (!isset($data[$key])) {
                continue;
            }

            if (is_array($data[$key])) {
                $value = trim(implode(', ', array_map('strval', $data[$key])));
            } elseif (is_scalar($data[$key])) {
                $value = trim((string) $data[$key]);
            } else {
                $value = '';
            }

            if ('' !== $value) {
                $detail[] = $value;
            }
        }

        if (isset($data['error']) && '' !== (string) $data['error']) {
            array_unshift($detail, 'error ' . (string) $data['error']);
        }

        $message = 'HTTP ' . $code . ': ' . (count($detail) > 0 ? implode('; ', $detail) : 'success=0');

        return array('status' => 'failed', 'message' => wcm_zb_push_plain_text($message, 1000), 'http_code' => $code);
    }

    return array('status' => 'success', 'message' => wcm_zb_push_plain_text($body, 1000), 'http_code' => $code);
}

function wcm_zb_push_parse_bing_response($response): array
{
    $response = wcm_zb_push_normalize_http_response($response);
    $code = $response['code'];
    $body = trim($response['body']);

    if ('' !== $response['error']) {
        return array('status' => 'failed', 'message' => wcm_zb_push_plain_text($response['error'], 1000), 'http_code' => $code);
    }

    if ($code < 200 || $code >= 300) {
        return array(
            'status'    => 'failed',
            'message'   => wcm_zb_push_plain_text('HTTP ' . $code . ('' !== $body ? ': ' . $body : ''), 1000),
            'http_code' => $code,
        );
    }

    $data = json_decode($body, true);
    if (is_array($data) && (!empty($data['ErrorCode']) || !empty($data['Message']))) {
        $message = 'HTTP ' . $code . ': ErrorCode '
            . (isset($data['ErrorCode']) ? (string) $data['ErrorCode'] : '0')
            . ': ' . (isset($data['Message']) ? (string) $data['Message'] : '');

        return array('status' => 'failed', 'message' => wcm_zb_push_plain_text($message, 1000), 'http_code' => $code);
    }

    return array('status' => 'success', 'message' => wcm_zb_push_plain_text($body, 1000), 'http_code' => $code);
}

function wcm_zb_push_baidu(string $site_url, string $token, string $url): array
{
    // 百度要求 site 值保持原样（不编码），接口沿用 HTTP。
    $endpoint = 'http://data.zz.baidu.com/urls?site=' . $site_url . '&token=' . rawurlencode($token);
    $response = wcm_zb_push_http_post($endpoint, $url, array('Content-Type: text/plain'));

    return wcm_zb_push_parse_baidu_response($response);
}

function wcm_zb_push_bing(string $site_url, string $key, string $url): array
{
    $base = rtrim($site_url, '/');
    $attempts = array($base . '/', $base);
    $messages = array();
    $last_code = 0;

    foreach ($attempts as $candidate) {
        $endpoint = 'https://ssl.bing.com/webmaster/api.svc/json/SubmitUrl?apikey=' . rawurlencode($key);
        $payload = json_encode(array('siteUrl' => $candidate, 'url' => $url));

        if (!is_string($payload)) {
            return array('status' => 'failed', 'message' => '无法编码 Bing 请求', 'http_code' => 0);
        }

        $response = wcm_zb_push_http_post(
            $endpoint,
            $payload,
            array(
                'Content-Type: application/json; charset=utf-8',
                'Accept: application/json',
                'charset: utf-8',
            )
        );
        $result = wcm_zb_push_parse_bing_response($response);
        $last_code = (int) $result['http_code'];

        if ('success' === $result['status']) {
            return $result;
        }

        $messages[] = 'siteUrl=' . $candidate . ': ' . $result['message'];
    }

    return array(
        'status'    => 'failed',
        'message'   => wcm_zb_push_plain_text(implode(' | ', $messages), 1000),
        'http_code' => $last_code,
    );
}

function wcm_zb_push_post($post)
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

        if (!is_object($post) || !wcm_zb_push_is_public_target($post)) {
            return null;
        }

        $settings = wcm_zb_push_get_settings();

        // 设置键 push_enabled 是总开关；core 的默认值是 false。
        if (empty($settings['push_enabled'])) {
            return null;
        }

        $baidu_token = isset($settings['push_baidu_token']) && is_scalar($settings['push_baidu_token'])
            ? trim((string) $settings['push_baidu_token'])
            : '';
        $bing_key = isset($settings['push_bing_key']) && is_scalar($settings['push_bing_key'])
            ? trim((string) $settings['push_bing_key'])
            : '';

        if ('' === $baidu_token && '' === $bing_key) {
            return null;
        }

        try {
            if (!wcm_zb_license_is_valid()) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        $url = trim((string) $post->Url);
        if ('' === $url) {
            return null;
        }

        $site_url = wcm_zb_push_site_url();
        $baidu = array('status' => '', 'message' => '', 'http_code' => 0);
        $bing = array('status' => '', 'message' => '', 'http_code' => 0);

        if ('' !== $baidu_token) {
            try {
                $baidu = wcm_zb_push_baidu($site_url, $baidu_token, $url);
            } catch (\Throwable $e) {
                $baidu = array('status' => 'failed', 'message' => wcm_zb_push_plain_text($e->getMessage(), 1000), 'http_code' => 0);
            }
        }

        if ('' !== $bing_key) {
            try {
                $bing = wcm_zb_push_bing($site_url, $bing_key, $url);
            } catch (\Throwable $e) {
                $bing = array('status' => 'failed', 'message' => wcm_zb_push_plain_text($e->getMessage(), 1000), 'http_code' => 0);
            }
        }

        $now = time();
        $post_id = isset($post->ID) ? (int) $post->ID : 0;
        $post_type = isset($post->Type) ? (int) $post->Type : 0;
        $published_at = isset($post->PostTime) ? (int) $post->PostTime : 0;
        if ($published_at <= 0) {
            $published_at = $now;
        }

        $record = array(
            'post_id'         => $post_id,
            'post_type'       => wcm_zb_push_post_type_name($post_type),
            'title'           => wcm_zb_push_plain_text(isset($post->Title) ? $post->Title : '', 255),
            'url'             => wcm_zb_push_clip($url, 2048),
            'published_at'    => $published_at,
            'pushed_at'       => $now,
            'time'            => $now,
            'baidu_status'    => (string) $baidu['status'],
            'baidu_message'   => (string) $baidu['message'],
            'bing_status'     => (string) $bing['status'],
            'bing_message'    => (string) $bing['message'],
            'baidu_http_code' => isset($baidu['http_code']) ? (int) $baidu['http_code'] : 0,
            'bing_http_code'  => isset($bing['http_code']) ? (int) $bing['http_code'] : 0,
        );

        $id = wcm_zb_push_save_record($record);
        if ($id > 0) {
            $record['id'] = $id;
        }

        return $record;
    } catch (\Throwable $e) {
        return null;
    }
}

function wcm_zb_push_register_hooks(): void
{
    if (!function_exists('Add_Filter_Plugin')) {
        return;
    }

    $hooks = array(
        'Filter_Plugin_PostArticle_Core'    => 'wcm_zb_push_on_core',
        'Filter_Plugin_PostArticle_Succeed' => 'wcm_zb_push_on_succeed',
        'Filter_Plugin_PostPage_Core'       => 'wcm_zb_push_on_core',
        'Filter_Plugin_PostPage_Succeed'    => 'wcm_zb_push_on_succeed',
        'Filter_Plugin_PostPost_Core'       => 'wcm_zb_push_on_core',
        'Filter_Plugin_PostPost_Succeed'    => 'wcm_zb_push_on_succeed',
    );

    foreach ($hooks as $hook => $callback) {
        Add_Filter_Plugin($hook, $callback);
    }
}

// 本文件被 include 时也立即挂上钩子；core 的 ActivePlugin 随后再次调用
// wcm_zb_push_register_hooks() 是幂等的（Add_Filter_Plugin 按回调名去重）。
if (function_exists('Add_Filter_Plugin')) {
    wcm_zb_push_register_hooks();
}
