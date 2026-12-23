<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

trait StorageStatsTrait_2565_crawlmonitor
{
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
}
