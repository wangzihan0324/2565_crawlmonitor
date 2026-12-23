<?php

if (!defined('ZBP_PATH')) {
    exit;
}

if (defined('WCM_ZB_PUSH_DETAILS_LOADED')) {
    return;
}
define('WCM_ZB_PUSH_DETAILS_LOADED', true);

if (!defined('WCM_ZB_PUSH_CRAWLER_LIMIT')) {
    define('WCM_ZB_PUSH_CRAWLER_LIMIT', 100);
}

function wcm_zb_push_url_path_2565_crawlmonitor($url): string
{
    $path = parse_url((string) $url, PHP_URL_PATH);
    if (!is_string($path) || '' === $path) {
        return '/';
    }

    return wcm_zb_push_normalize_path_2565_crawlmonitor($path);
}

function wcm_zb_push_normalize_path_2565_crawlmonitor($path): string
{
    $path = urldecode((string) $path);
    if ('' === $path) {
        return '/';
    }
    if ('/' !== substr($path, 0, 1)) {
        $path = '/' . $path;
    }

    return $path;
}

function wcm_zb_push_crawlers_for_paths_2565_crawlmonitor(array $paths): array
{
    global $zbp;

    $normalized = array();
    $variants = array();

    foreach ($paths as $rawPath) {
        $path = wcm_zb_push_normalize_path_2565_crawlmonitor($rawPath);
        if (!isset($normalized[$path])) {
            $normalized[$path] = array();
        }

        $bare = '/' === $path ? '/' : rtrim($path, '/');
        $variants[$bare] = $path;
        if ('/' !== $bare) {
            $variants[$bare . '/'] = $path;
        }
    }

    if (array() === $variants || !is_object($zbp) || !isset($zbp->db) || !is_object($zbp->db)) {
        return $normalized;
    }

    $table = class_exists('\\WCM\\Storage_2565_crawlmonitor')
        ? \WCM\Storage_2565_crawlmonitor::tableName()
        : $zbp->db->dbpre . 'wcm_hits';

    $sql = $zbp->db->sql->get()
        ->select($table)
        ->column(array('hit_Path', 'hit_BotKey'))
        ->max('hit_BotName', 'bot_name')
        ->max('hit_Type', 'bot_type')
        ->count('*', 'hits')
        ->max('hit_Time', 'last_hit')
        ->where(array('IN', 'hit_Path', array_keys($variants)))
        ->groupBy(array('hit_Path', 'hit_BotKey'))
        ->orderBy(array('hits' => 'DESC', 'hit_BotKey' => 'ASC'))
        ->limit(5000)
        ->sql;

    try {
        $rows = $zbp->db->Query($sql);
    } catch (\Throwable $e) {
        return $normalized;
    }

    if (!is_array($rows)) {
        return $normalized;
    }

    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['hit_Path'])) {
            continue;
        }

        $path = (string) $row['hit_Path'];
        if (!isset($variants[$path])) {
            continue;
        }

        $target = $variants[$path];
        $key = isset($row['hit_BotKey']) ? (string) $row['hit_BotKey'] : '';
        $name = isset($row['bot_name']) ? trim((string) $row['bot_name']) : '';
        $hits = isset($row['hits']) ? (int) $row['hits'] : 0;
        $lastHit = isset($row['last_hit']) ? (int) $row['last_hit'] : 0;

        if ('' === $name) {
            $name = '' !== $key ? $key : '未知爬虫';
        }

        if (isset($normalized[$target][$key])) {
            $normalized[$target][$key]['hits'] += $hits;
            if ($lastHit > $normalized[$target][$key]['last_hit']) {
                $normalized[$target][$key]['last_hit'] = $lastHit;
            }
            continue;
        }

        $normalized[$target][$key] = array(
            'bot_key'  => $key,
            'bot_name' => $name,
            'bot_type' => isset($row['bot_type']) ? (string) $row['bot_type'] : '',
            'hits'     => $hits,
            'last_hit' => $lastHit,
        );
    }

    foreach ($normalized as &$crawlers) {
        usort(
            $crawlers,
            static function (array $a, array $b): int {
                if ($a['hits'] === $b['hits']) {
                    return strcasecmp((string) $a['bot_name'], (string) $b['bot_name']);
                }

                return $b['hits'] <=> $a['hits'];
            }
        );

        if (count($crawlers) > WCM_ZB_PUSH_CRAWLER_LIMIT) {
            $crawlers = array_slice($crawlers, 0, WCM_ZB_PUSH_CRAWLER_LIMIT);
        }
    }
    unset($crawlers);

    return $normalized;
}
