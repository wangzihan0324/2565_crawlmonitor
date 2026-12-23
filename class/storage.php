<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

final class Storage
{
    public const TABLE = '%pre%plugin_2565_crawlmonitor_hits';

    public static function tableName(): string
    {
        global $zbp;

        return $zbp->db->dbpre . 'plugin_2565_crawlmonitor_hits';
    }

    public static function install(): bool
    {
        global $zbp;

        if (!is_object($zbp) || !isset($zbp->db)) {
            return false;
        }

        $existed = $zbp->db->ExistTable(self::TABLE);

        if (!$existed) {
            $datainfo = self::dataInfo();
            $zbp->db->CreateTable(self::TABLE, $datainfo);
        }

        $exists = $zbp->db->ExistTable(self::TABLE);

        if ($exists && !$existed) {
            self::ensureIndexes();
        }

        return $exists;
    }

    public static function dataInfo(): array
    {
        return array(
            'ID'       => array('hit_ID', 'integer', '', 0),
            'Time'     => array('hit_Time', 'integer', '', 0),
            'Method'   => array('hit_Method', 'string', 20, 'GET'),
            'Path'     => array('hit_Path', 'string', 1000, ''),
            'Query'    => array('hit_Query', 'string', '', ''),
            'Type'     => array('hit_Type', 'string', 40, 'other'),
            'BotKey'   => array('hit_BotKey', 'string', 120, ''),
            'BotName'  => array('hit_BotName', 'string', 250, ''),
            'Vendor'   => array('hit_Vendor', 'string', 250, ''),
            'Status'   => array('hit_Status', 'integer', '', 0),
            'IP'       => array('hit_IP', 'string', 64, ''),
            'UA'       => array('hit_UA', 'string', '', ''),
            'Referer'  => array('hit_Referer', 'string', 1000, ''),
            'Duration' => array('hit_Duration', 'integer', '', 0),
            'Blocked'  => array('hit_Blocked', 'boolean', '', false),
        );
    }

    private static function ensureIndexes(): void
    {
        global $zbp;

        $table = self::tableName();
        $indexes = array(
            $zbp->db->dbpre . 'plugin_2565_crawlmonitor_hits_time' => 'hit_Time',
            $zbp->db->dbpre . 'plugin_2565_crawlmonitor_hits_type' => 'hit_Type',
            $zbp->db->dbpre . 'plugin_2565_crawlmonitor_hits_ip'   => 'hit_IP',
        );

        foreach ($indexes as $name => $column) {
            try {
                $sql = $zbp->db->sql->get()
                    ->create($table)
                    ->index(array($name => array($column)))
                    ->sql;
                $zbp->db->Query($sql);
            } catch (\Throwable $e) {
                // 索引是优化项，不能影响插件安装。
            }
        }
    }

    public static function insert(array $row)
    {
        global $zbp;

        if (!is_object($zbp) || !isset($zbp->db)) {
            return false;
        }

        $data = self::normalizeRow($row);

        try {
            $sql = $zbp->db->sql->get()->insert(self::TABLE)->data($data)->sql;
            $id = (int) $zbp->db->Insert($sql);
        } catch (\Throwable $e) {
            return false;
        }

        return $id > 0 ? $id : false;
    }

    public static function update(int $id, array $data): void
    {
        global $zbp;

        if ($id <= 0 || !is_object($zbp) || !isset($zbp->db)) {
            return;
        }

        $allowed = array(
            'hit_Status', 'hit_Duration', 'hit_Blocked', 'hit_Type', 'hit_BotKey',
            'hit_BotName', 'hit_Vendor',
        );
        $fields = array();
        foreach ($data as $key => $value) {
            if (!in_array($key, $allowed, true)) {
                continue;
            }
            if ('hit_Status' === $key || 'hit_Duration' === $key) {
                $fields[$key] = (int) $value;
            } elseif ('hit_Blocked' === $key) {
                $fields[$key] = empty($value) ? 0 : 1;
            } else {
                $fields[$key] = self::clip($value, 250);
            }
        }

        if (array() === $fields) {
            return;
        }

        try {
            $sql = $zbp->db->sql->get()
                ->update(self::TABLE)
                ->data($fields)
                ->where(array('=', 'hit_ID', $id))
                ->sql;
            $zbp->db->Update($sql);
        } catch (\Throwable $e) {
            // 请求已经完成，更新失败也不能影响页面输出。
        }
    }

    public static function recentHits(int $limit = 20): array
    {
        $limit = max(1, min(200, $limit));

        $q = self::query()->select(self::tableName())
            ->orderBy(array('hit_ID' => 'DESC'))
            ->limit($limit);

        return self::rows($q);
    }

    public static function botOptions(int $limit = 500): array
    {
        $limit = max(1, min(500, $limit));

        $q = self::query()->select(self::tableName())
            ->column(array('hit_BotKey' => 'bot_key'))
            ->max('hit_BotName', 'bot_name')
            ->max('hit_Type', 'bot_type')
            ->count('*', 'hits')
            ->where(array('<>', 'hit_BotKey', ''))
            ->groupBy('hit_BotKey')
            ->orderBy(array('hits' => 'DESC', 'hit_BotKey' => 'ASC'))
            ->limit($limit);

        return self::rows($q);
    }

    public static function getHit(int $id)
    {
        if ($id <= 0) {
            return null;
        }

        $q = self::query()->select(self::tableName())
            ->where(array('=', 'hit_ID', $id))
            ->limit(1);
        $rows = self::rows($q);

        return isset($rows[0]) ? $rows[0] : null;
    }

    public static function stats(int $days = 30): array
    {
        global $zbp;

        $types = self::types();
        $table = self::tableName();
        $now = time();
        $days = (int) $days;

        $allByType = self::typeCounts();
        $allTotal = array_sum($allByType);
        $blocked = self::scalar(
            self::query()->select($table)
                ->count('*', 'num')
                ->where(array('=', 'hit_Blocked', 1))
        );

        $window = $days > 0 ? $days : 0;
        $periodByType = self::typeCounts($window > 0 ? $now - $window * 86400 : 0);
        $periodTotal = array_sum($periodByType);

        $tz = self::timezone();
        $todayStart = (new \DateTimeImmutable('today', $tz))->getTimestamp();
        $today = self::scalar(
            self::query()->select($table)
                ->count('*', 'num')
                ->where(array('>=', 'hit_Time', $todayStart))
        );

        $dailyDays = $days > 0 ? min($days, 365) : 30;
        $daily = self::dailyCounts(max(1, $dailyDays), $tz);

        $summary = self::summarize($allByType);
        $periodSummary = self::summarize($periodByType);
        // 把没有命中的类型也补 0，方便后台直接遍历类型列表。
        foreach ($types as $type) {
            if (!isset($allByType[$type])) {
                $allByType[$type] = 0;
            }
            if (!isset($periodByType[$type])) {
                $periodByType[$type] = 0;
            }
        }
        ksort($allByType);
        ksort($periodByType);

        return array(
            'days'             => $days,
            'total'            => $allTotal,
            'today'            => $today,
            'blocked'          => $blocked,
            'search'           => $summary['search'],
            'ai'               => $summary['ai'],
            'other'            => $summary['other'],
            'by_type'          => $allByType,
            'daily'            => $daily,
            'period_total'     => $periodTotal,
            'period_search'    => $periodSummary['search'],
            'period_ai'        => $periodSummary['ai'],
            'period_other'     => $periodSummary['other'],
            'period_by_type'   => $periodByType,
        );
    }

    public static function hitPage(array $filters = array(), int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $table = self::tableName();
        $conditions = self::whereConditions($filters);

        $total = self::scalar(
            self::query()->select($table)->count('*', 'num')->where($conditions)
        );
        $pages = $perPage > 0 ? (int) ceil($total / $perPage) : 0;
        if ($pages > 0 && $page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * $perPage;
        $rows = self::rows(
            self::query()->select($table)->where($conditions)
                ->orderBy(array('hit_ID' => 'DESC'))
                ->limit($offset, $perPage)
        );

        return array(
            'items'    => $rows,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => $pages,
        );
    }

    public static function exportHits(array $filters = array()): array
    {
        return self::rows(
            self::query()->select(self::tableName())
                ->where(self::whereConditions($filters))
                ->orderBy(array('hit_ID' => 'DESC'))
        );
    }

    public static function clearHits(): int
    {
        global $zbp;

        $table = self::tableName();
        $count = self::scalar(self::query()->select($table)->count('*', 'num'));
        try {
            $sql = $zbp->db->sql->get()->delete($table)->sql;
            $zbp->db->Delete($sql);
        } catch (\Throwable $e) {
            return 0;
        }

        return $count;
    }

    public static function applyRetention(): int
    {
        global $zbp;

        $settings = Settings::all();
        $table = self::tableName();
        $before = self::scalar(self::query()->select($table)->count('*', 'num'));

        $days = isset($settings['retention_days']) ? (int) $settings['retention_days'] : 0;
        if ($days > 0) {
            $cutoff = time() - $days * 86400;
            try {
                $sql = $zbp->db->sql->get()
                    ->delete($table)
                    ->where(array('<', 'hit_Time', $cutoff))
                    ->sql;
                $zbp->db->Delete($sql);
            } catch (\Throwable $e) {
                // 保留策略不能影响后台或前台请求。
            }
        }

        $max = isset($settings['retention_max']) ? (int) $settings['retention_max'] : 0;
        if ($max > 0) {
            $count = self::scalar(self::query()->select($table)->count('*', 'num'));
            if ($count > $max) {
                $offset = $max - 1;
                $cutoffRow = self::rows(
                    self::query()->select($table)
                        ->column('hit_ID')
                        ->orderBy(array('hit_ID' => 'DESC'))
                        ->limit($offset, 1)
                );
                if (isset($cutoffRow[0]['hit_ID'])) {
                    $cutoffId = (int) $cutoffRow[0]['hit_ID'];
                    if ($cutoffId > 0) {
                        try {
                            $sql = $zbp->db->sql->get()
                                ->delete($table)
                                ->where(array('<', 'hit_ID', $cutoffId))
                                ->sql;
                            $zbp->db->Delete($sql);
                        } catch (\Throwable $e) {
                        }
                    }
                }
            }
        }

        $after = self::scalar(self::query()->select($table)->count('*', 'num'));

        return max(0, $before - $after);
    }

    private static function query()
    {
        global $zbp;

        return $zbp->db->sql->get();
    }

    /**
     * @param \SQL__Global $query
     */
    private static function rows($query): array
    {
        global $zbp;

        try {
            $rows = $zbp->db->Query($query->sql);
        } catch (\Throwable $e) {
            return array();
        }

        return is_array($rows) ? $rows : array();
    }

    /**
     * @param \SQL__Global $query
     */
    private static function scalar($query): int
    {
        $rows = self::rows($query);
        if (!isset($rows[0])) {
            return 0;
        }
        $row = $rows[0];
        if (isset($row['num'])) {
            return (int) $row['num'];
        }
        $value = current($row);

        return is_scalar($value) ? (int) $value : 0;
    }

    private static function typeCounts(int $since = 0): array
    {
        $q = self::query()->select(self::tableName())
            ->column('hit_Type')
            ->count('*', 'num');
        if ($since > 0) {
            $q->where(array('>=', 'hit_Time', $since));
        }
        $rows = self::rows($q->groupBy('hit_Type'));
        $counts = array();
        foreach ($rows as $row) {
            $type = isset($row['hit_Type']) ? (string) $row['hit_Type'] : 'other';
            if ('' === $type) {
                $type = 'other';
            }
            $counts[$type] = isset($counts[$type]) ? $counts[$type] + (int) $row['num'] : (int) $row['num'];
        }

        return $counts;
    }

    private static function summarize(array $byType): array
    {
        $search = isset($byType['search']) ? (int) $byType['search'] : 0;
        $ai = 0;
        foreach (array('ai_training', 'ai_search', 'ai_assistant') as $type) {
            $ai += isset($byType[$type]) ? (int) $byType[$type] : 0;
        }
        $total = array_sum($byType);

        return array(
            'search' => $search,
            'ai'     => $ai,
            'other'  => max(0, (int) $total - $search - $ai),
        );
    }

    private static function dailyCounts(int $days, \DateTimeZone $tz): array
    {
        $days = max(1, $days);
        $start = (new \DateTimeImmutable('today', $tz))
            ->modify('-' . ($days - 1) . ' days')
            ->getTimestamp();

        $buckets = array();
        for ($i = $days - 1; $i >= 0; $i--) {
            $key = (new \DateTimeImmutable('today', $tz))->modify('-' . $i . ' days')->format('Y-m-d');
            $buckets[$key] = 0;
        }

        $rows = self::rows(
            self::query()->select(self::tableName())
                ->column('hit_Time')
                ->where(array('>=', 'hit_Time', $start))
                ->orderBy(array('hit_Time' => 'ASC'))
        );
        foreach ($rows as $row) {
            $time = isset($row['hit_Time']) ? (int) $row['hit_Time'] : 0;
            if ($time <= 0) {
                continue;
            }
            $key = (new \DateTimeImmutable('@' . $time))->setTimezone($tz)->format('Y-m-d');
            if (array_key_exists($key, $buckets)) {
                $buckets[$key]++;
            }
        }

        $daily = array();
        foreach ($buckets as $date => $count) {
            $daily[] = array('date' => $date, 'count' => $count);
        }

        return $daily;
    }

    /**
     * 把筛选项转换为 Z-Blog SQL 链式对象可直接使用的 where 条件。
     * 字段名全部来自固定白名单，值均由 builder 负责转义。
     *
     * @return array
     */
    private static function whereConditions(array $filters): array
    {
        $conditions = array();

        if (isset($filters['type']) && is_scalar($filters['type'])) {
            $type = trim((string) $filters['type']);
            if ('' !== $type) {
                if ('ai' === $type) {
                    $conditions[] = array('IN', 'hit_Type', array('ai_training', 'ai_search', 'ai_assistant'));
                } elseif ('search_ai' === $type) {
                    $conditions[] = array('IN', 'hit_Type', array('search', 'ai_training', 'ai_search', 'ai_assistant'));
                } elseif ('all' !== $type) {
                    $conditions[] = array('=', 'hit_Type', $type);
                }
            }
        }

        if (isset($filters['types']) && is_array($filters['types'])) {
            $allowed = self::types();
            $list = array();
            foreach ($filters['types'] as $type) {
                if (is_scalar($type) && in_array((string) $type, $allowed, true)) {
                    $list[] = (string) $type;
                }
            }
            if (array() !== $list) {
                $conditions[] = array('IN', 'hit_Type', $list);
            }
        }

        if (isset($filters['group']) && is_scalar($filters['group'])) {
            $group = (string) $filters['group'];
            if ('search' === $group) {
                $conditions[] = array('=', 'hit_Type', 'search');
            } elseif ('ai' === $group) {
                $conditions[] = array('IN', 'hit_Type', array('ai_training', 'ai_search', 'ai_assistant'));
            } elseif ('other' === $group) {
                $conditions[] = array('NOT IN', 'hit_Type', array('search', 'ai_training', 'ai_search', 'ai_assistant'));
            }
        }

        if (isset($filters['bot']) && is_scalar($filters['bot'])) {
            $bot = trim((string) $filters['bot']);
            if ('' !== $bot) {
                $conditions[] = array('=', 'hit_BotKey', $bot);
            }
        }

        if (isset($filters['ip']) && is_scalar($filters['ip'])) {
            $ip = trim((string) $filters['ip']);
            if ('' !== $ip) {
                $conditions[] = array('LIKE', 'hit_IP', '%' . $ip . '%');
            }
        }

        if (isset($filters['q']) && is_scalar($filters['q'])) {
            $needle = trim((string) $filters['q']);
            if ('' !== $needle) {
                $or = array('OR');
                foreach (array('hit_Path', 'hit_Query', 'hit_BotName', 'hit_BotKey', 'hit_Vendor', 'hit_UA', 'hit_IP') as $column) {
                    $or[] = array('LIKE', $column, '%' . $needle . '%');
                }
                $conditions[] = $or;
            }
        }

        if (isset($filters['method']) && is_scalar($filters['method'])) {
            $method = strtoupper(trim((string) $filters['method']));
            if ('' !== $method) {
                $conditions[] = array('=', 'hit_Method', $method);
            }
        }

        if (isset($filters['blocked']) && '' !== (string) $filters['blocked']) {
            $blocked = (string) $filters['blocked'];
            if ('0' === $blocked || '1' === $blocked) {
                $conditions[] = array('=', 'hit_Blocked', (int) $blocked);
            }
        }

        if (isset($filters['status']) && is_numeric($filters['status'])) {
            $status = (int) $filters['status'];
            if ($status >= 100 && $status <= 599) {
                $conditions[] = array('=', 'hit_Status', $status);
            }
        }

        if (isset($filters['days']) && is_numeric($filters['days']) && (int) $filters['days'] > 0) {
            $conditions[] = array('>=', 'hit_Time', time() - (int) $filters['days'] * 86400);
        }
        if (isset($filters['from']) && is_scalar($filters['from'])) {
            $from = (string) $filters['from'];
            if (is_numeric($from)) {
                if ((int) $from > 0) {
                    $conditions[] = array('>=', 'hit_Time', (int) $from);
                }
            } else {
                $ts = self::dateTimestamp($from, false);
                if ($ts > 0) {
                    $conditions[] = array('>=', 'hit_Time', $ts);
                }
            }
        }
        if (isset($filters['to']) && is_scalar($filters['to'])) {
            $to = (string) $filters['to'];
            if (is_numeric($to)) {
                if ((int) $to > 0) {
                    $conditions[] = array('<=', 'hit_Time', (int) $to);
                }
            } else {
                $ts = self::dateTimestamp($to, true);
                if ($ts > 0) {
                    $conditions[] = array('<', 'hit_Time', $ts);
                }
            }
        }

        return $conditions;
    }

    private static function normalizeRow(array $row): array
    {
        $aliases = array(
            'time'     => 'hit_Time',
            'method'   => 'hit_Method',
            'path'     => 'hit_Path',
            'query'    => 'hit_Query',
            'type'     => 'hit_Type',
            'bot_key'  => 'hit_BotKey',
            'bot_name' => 'hit_BotName',
            'vendor'   => 'hit_Vendor',
            'status'   => 'hit_Status',
            'ip'       => 'hit_IP',
            'ua'       => 'hit_UA',
            'referer'  => 'hit_Referer',
            'duration' => 'hit_Duration',
            'blocked'  => 'hit_Blocked',
        );

        $value = static function ($key) use ($row) {
            return array_key_exists($key, $row) ? $row[$key] : null;
        };

        $get = static function (string $short, string $long, $default = '') use ($row, $aliases) {
            if (array_key_exists($long, $row)) {
                return $row[$long];
            }
            if (array_key_exists($short, $row)) {
                return $row[$short];
            }

            return $default;
        };

        $time = (int) $get('time', 'hit_Time', time());
        if ($time <= 0) {
            $time = time();
        }
        $type = $get('type', 'hit_Type', 'other');
        $type = is_scalar($type) ? (string) $type : 'other';
        if ('' === $type) {
            $type = 'other';
        }

        $data = array(
            'hit_Time'     => $time,
            'hit_Method'   => strtoupper(self::clip($get('method', 'hit_Method', 'GET'), 20)),
            'hit_Path'     => self::clip($get('path', 'hit_Path', ''), 1000),
            'hit_Query'    => self::clip($get('query', 'hit_Query', ''), 4000),
            'hit_Type'     => self::clip($type, 40),
            'hit_BotKey'   => self::clip($get('bot_key', 'hit_BotKey', ''), 120),
            'hit_BotName'  => self::clip($get('bot_name', 'hit_BotName', ''), 250),
            'hit_Vendor'   => self::clip($get('vendor', 'hit_Vendor', ''), 250),
            'hit_Status'   => max(0, (int) $get('status', 'hit_Status', 0)),
            'hit_IP'       => self::clip($get('ip', 'hit_IP', ''), 64),
            'hit_UA'       => self::clip($get('ua', 'hit_UA', ''), 4000),
            'hit_Referer'  => self::clip($get('referer', 'hit_Referer', ''), 1000),
            'hit_Duration' => max(0, (int) $get('duration', 'hit_Duration', 0)),
            'hit_Blocked'  => empty($get('blocked', 'hit_Blocked', 0)) ? 0 : 1,
        );

        return $data;
    }

    public static function types(): array
    {
        if (class_exists('\\WCM\\CrawlerDetector')) {
            return CrawlerDetector::TYPES;
        }

        return array(
            'search', 'ai_training', 'ai_search', 'ai_assistant', 'seo_tool', 'social',
            'monitoring', 'security', 'feed', 'other', 'unknown',
        );
    }

    private static function timezone(): \DateTimeZone
    {
        global $zbp;

        $name = '';
        if (is_object($zbp) && isset($zbp->option['ZC_TIME_ZONE_NAME'])) {
            $name = (string) $zbp->option['ZC_TIME_ZONE_NAME'];
        }
        if ('' !== $name) {
            try {
                return new \DateTimeZone($name);
            } catch (\Throwable $e) {
            }
        }

        try {
            return new \DateTimeZone(date_default_timezone_get());
        } catch (\Throwable $e) {
            return new \DateTimeZone('UTC');
        }
    }

    private static function dateTimestamp(string $date, bool $end): int
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $match)) {
            return 0;
        }
        if (!checkdate((int) $match[2], (int) $match[3], (int) $match[1])) {
            return 0;
        }

        try {
            $datetime = new \DateTimeImmutable($date . ' 00:00:00', self::timezone());
            if ($end) {
                $datetime = $datetime->modify('+1 day');
            }

            return $datetime->getTimestamp();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private static function clip($value, int $length): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = (string) $value;
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $length);
        }

        return substr($value, 0, $length);
    }
}
