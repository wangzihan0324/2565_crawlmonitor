<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

class Reports_2565_crawlmonitor
{
    private static function table(): string
    {
        return Storage_2565_crawlmonitor::tableName();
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
     * 给 SQL 链式对象追加时间与类型筛选条件。
     *
     * @param \SQL__Global $query
     *
     * @return \SQL__Global
     */
    private static function applyWhere($query, int $days, array $types)
    {
        if ($days > 0) {
            $query->where(array('>=', 'hit_Time', time() - $days * 86400));
        }

        if (array() !== $types) {
            $allowed = Storage_2565_crawlmonitor::types();
            $list = array();
            foreach ($types as $type) {
                if (is_scalar($type) && in_array((string) $type, $allowed, true)) {
                    $list[] = (string) $type;
                }
            }
            if (array() !== $list) {
                $query->where(array('IN', 'hit_Type', $list));
            }
        }

        return $query;
    }

    private static function timezone(): \DateTimeZone
    {
        global $zbp;

        $name = isset($zbp->option['ZC_TIME_ZONE_NAME']) ? (string) $zbp->option['ZC_TIME_ZONE_NAME'] : '';
        if ('' !== $name) {
            try {
                return new \DateTimeZone($name);
            } catch (\Throwable $e) {
                // 使用默认时区。
            }
        }

        return new \DateTimeZone(date_default_timezone_get());
    }

    public static function periodStats(int $days, array $types = array()): array
    {
        $q = self::query()->select(self::table())
            ->count('*', 'total')
            ->sum("CASE WHEN hit_Type = 'search' THEN 1 ELSE 0 END", 'search')
            ->sum("CASE WHEN hit_Type IN ('ai_training','ai_search','ai_assistant') THEN 1 ELSE 0 END", 'ai')
            ->sum("CASE WHEN hit_Type = 'ai_training' THEN 1 ELSE 0 END", 'ai_training')
            ->sum("CASE WHEN hit_Type = 'ai_search' THEN 1 ELSE 0 END", 'ai_search')
            ->sum("CASE WHEN hit_Type = 'ai_assistant' THEN 1 ELSE 0 END", 'ai_assistant')
            ->sum("CASE WHEN hit_Status = 403 THEN 1 ELSE 0 END", 'blocked')
            ->count('DISTINCT hit_BotKey', 'unique_bots')
            ->count('DISTINCT hit_IP', 'unique_ips')
            ->count('DISTINCT hit_Path', 'unique_paths')
            ->avg('CASE WHEN hit_Duration > 0 THEN hit_Duration END', 'avg_response_ms');
        self::applyWhere($q, $days, $types);

        $rows = self::rows($q);
        $row = isset($rows[0]) ? $rows[0] : array();

        $total = isset($row['total']) ? (int) $row['total'] : 0;
        $search = isset($row['search']) ? (int) $row['search'] : 0;
        $ai = isset($row['ai']) ? (int) $row['ai'] : 0;
        $blocked = isset($row['blocked']) ? (int) $row['blocked'] : 0;

        return array(
            'total'           => $total,
            'search'          => $search,
            'ai'              => $ai,
            'other'           => max(0, $total - $search - $ai),
            'blocked'         => $blocked,
            'ai_training'     => isset($row['ai_training']) ? (int) $row['ai_training'] : 0,
            'ai_search'       => isset($row['ai_search']) ? (int) $row['ai_search'] : 0,
            'ai_assistant'    => isset($row['ai_assistant']) ? (int) $row['ai_assistant'] : 0,
            'unique_bots'     => isset($row['unique_bots']) ? (int) $row['unique_bots'] : 0,
            'unique_ips'      => isset($row['unique_ips']) ? (int) $row['unique_ips'] : 0,
            'unique_paths'    => isset($row['unique_paths']) ? (int) $row['unique_paths'] : 0,
            'avg_response_ms' => isset($row['avg_response_ms']) ? (int) round((float) $row['avg_response_ms']) : 0,
            'blocked_rate'    => $total > 0 ? round($blocked / $total * 100, 1) : 0.0,
        );
    }

    public static function typeCounts(int $days = 0, array $types = array()): array
    {
        $q = self::query()->select(self::table())
            ->column('hit_Type')
            ->count('*', 'hits');
        self::applyWhere($q, $days, $types)
            ->groupBy('hit_Type')
            ->orderBy(array('hits' => 'DESC', 'hit_Type' => 'ASC'));
        $rows = self::rows($q);

        $out = array();
        foreach ($rows as $row) {
            $type = isset($row['hit_Type']) ? (string) $row['hit_Type'] : '';
            if ('' === $type) {
                $type = 'other';
            }
            $out[$type] = isset($row['hits']) ? (int) $row['hits'] : 0;
        }

        return $out;
    }

    public static function topBots(int $days, array $types = array(), int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));

        $q = self::query()->select(self::table())
            ->column(array('hit_BotKey' => 'bot_key'))
            ->max('hit_BotName', 'bot_name')
            ->max('hit_Type', 'bot_type')
            ->max('hit_Vendor', 'vendor')
            ->count('*', 'hits');
        self::applyWhere($q, $days, $types)
            ->groupBy('hit_BotKey')
            ->orderBy(array('hits' => 'DESC', 'hit_BotKey' => 'ASC'))
            ->limit($limit);

        return self::rows($q);
    }

    public static function topPaths(int $days, array $types = array(), int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));

        $q = self::query()->select(self::table())
            ->column(array('hit_Path' => 'request_path'))
            ->count('*', 'hits');
        self::applyWhere($q, $days, $types)
            ->groupBy('hit_Path')
            ->orderBy(array('hits' => 'DESC', 'hit_Path' => 'ASC'))
            ->limit($limit);

        return self::rows($q);
    }

    public static function statusDistribution(int $days, array $types = array(), int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));

        $q = self::query()->select(self::table())
            ->column(array('hit_Status' => 'status_code'))
            ->count('*', 'hits');
        self::applyWhere($q, $days, $types)
            ->groupBy('hit_Status')
            ->orderBy(array('hits' => 'DESC', 'hit_Status' => 'ASC'))
            ->limit($limit);

        return self::rows($q);
    }

    public static function topIps(int $days, array $types = array(), int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));

        $q = self::query()->select(self::table())
            ->column(array('hit_IP' => 'ip'))
            ->count('*', 'hits')
            ->count('DISTINCT hit_BotKey', 'bots')
            ->max('hit_Time', 'last_seen')
            ->sum("CASE WHEN hit_Status = 403 THEN 1 ELSE 0 END", 'blocked');
        self::applyWhere($q, $days, $types)
            ->where(array('<>', 'hit_IP', ''))
            ->groupBy('hit_IP')
            ->orderBy(array('hits' => 'DESC', 'hit_IP' => 'ASC'))
            ->limit($limit);

        return self::rows($q);
    }

    public static function vendorTotals(int $days, array $types = array(), int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));

        $q = self::query()->select(self::table())
            ->column(array('hit_Vendor' => 'vendor'))
            ->count('*', 'hits')
            ->count('DISTINCT hit_BotKey', 'bots')
            ->sum("CASE WHEN hit_Status = 403 THEN 1 ELSE 0 END", 'blocked');
        self::applyWhere($q, $days, $types)
            ->where(array('<>', 'hit_Vendor', ''))
            ->groupBy('hit_Vendor')
            ->orderBy(array('hits' => 'DESC', 'hit_Vendor' => 'ASC'))
            ->limit($limit);

        return self::rows($q);
    }

    public static function top404Paths(int $days, array $types = array(), int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));

        $q = self::query()->select(self::table())
            ->column(array('hit_Path' => 'request_path'))
            ->count('*', 'hits')
            ->count('DISTINCT hit_BotKey', 'bots')
            ->max('hit_Time', 'last_seen');
        self::applyWhere($q, $days, $types)
            ->where(array('=', 'hit_Status', 404))
            ->groupBy('hit_Path')
            ->orderBy(array('hits' => 'DESC', 'hit_Path' => 'ASC'))
            ->limit($limit);

        return self::rows($q);
    }

    public static function policyHits(int $days, int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));

        $q = self::query()->select(self::table())
            ->column(array('hit_Path' => 'request_path'))
            ->count('*', 'hits')
            ->max('hit_Time', 'last_seen')
            ->where(array(
                'OR',
                array('IN', 'hit_Path', array('/robots.txt', '/llms.txt')),
                array('LIKE', 'hit_Path', '%/robots.txt'),
                array('LIKE', 'hit_Path', '%/llms.txt'),
                array('LIKE', 'hit_Path', '/sitemap%'),
                array('LIKE', 'hit_Path', '/wp-sitemap%'),
            ));
        self::applyWhere($q, $days, array())
            ->groupBy('hit_Path')
            ->orderBy(array('hits' => 'DESC', 'hit_Path' => 'ASC'))
            ->limit($limit);

        return self::rows($q);
    }

    public static function botStats(array $types, int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));

        $q = self::query()->select(self::table())
            ->column(array('hit_BotKey' => 'bot_key'))
            ->max('hit_BotName', 'bot_name')
            ->max('hit_Type', 'bot_type')
            ->max('hit_Vendor', 'vendor')
            ->count('*', 'hits')
            ->max('hit_Time', 'last_seen')
            ->sum("CASE WHEN hit_Status = 403 THEN 1 ELSE 0 END", 'blocked')
            ->sum('CASE WHEN hit_Status BETWEEN 300 AND 399 THEN 1 ELSE 0 END', 'redirects')
            ->sum('CASE WHEN hit_Status BETWEEN 400 AND 499 THEN 1 ELSE 0 END', 'client_errors')
            ->sum('CASE WHEN hit_Status >= 500 THEN 1 ELSE 0 END', 'server_errors');
        self::applyWhere($q, 0, $types)
            ->groupBy('hit_BotKey')
            ->orderBy(array('hits' => 'DESC', 'last_seen' => 'DESC'))
            ->limit($limit);

        return self::rows($q);
    }

    public static function topPathsByBot(array $botKeys, int $perBot = 3): array
    {
        $perBot = max(1, min(25, $perBot));
        $out = array();

        foreach (array_slice(array_values(array_unique(array_map('strval', $botKeys))), 0, 100) as $key) {
            if ('' === $key) {
                $out[$key] = array();
                continue;
            }

            $q = self::query()->select(self::table())
                ->column(array('hit_Path' => 'request_path'))
                ->count('*', 'hits')
                ->where(array('=', 'hit_BotKey', $key))
                ->groupBy('hit_Path')
                ->orderBy(array('hits' => 'DESC', 'hit_Path' => 'ASC'))
                ->limit($perBot);
            $out[$key] = self::rows($q);
        }

        return $out;
    }

    public static function recentPage(int $days, array $types = array(), int $page = 1, int $perPage = 20): array
    {
        $perPage = max(1, min(100, $perPage));

        $count = self::rows(
            self::applyWhere(self::query()->select(self::table())->count('*', 'num'), $days, $types)
        );
        $total = isset($count[0]['num']) ? (int) $count[0]['num'] : 0;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $items = self::rows(
            self::applyWhere(self::query()->select(self::table()), $days, $types)
                ->orderBy(array('hit_Time' => 'DESC', 'hit_ID' => 'DESC'))
                ->limit($offset, $perPage)
        );

        return array(
            'items'    => $items,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => $pages,
        );
    }

    public static function trend(int $days, array $types = array()): array
    {
        $tz = self::timezone();
        $now = new \DateTimeImmutable('now', $tz);
        $hourly = $days <= 1;

        if ($hourly) {
            $end = $now->setTime((int) $now->format('H'), 0, 0);
            $start = $end->modify('-23 hours');
            $count = 24;
            $labelFormat = 'H:00';
            $keyFormat = 'Y-m-d H';
            $step = '+1 hour';
        } else {
            $count = max(1, min(365, $days));
            $end = $now->setTime(0, 0, 0);
            $start = $end->modify('-' . ($count - 1) . ' days');
            $labelFormat = 'm-d';
            $keyFormat = 'Y-m-d';
            $step = '+1 day';
        }

        $labels = array();
        $index = array();
        $cursor = $start;
        for ($i = 0; $i < $count; $i++) {
            $labels[] = $cursor->format($labelFormat);
            $index[$cursor->format($keyFormat)] = $i;
            $cursor = $cursor->modify($step);
        }

        $series = array(
            'search'       => array_fill(0, $count, 0),
            'ai_training'  => array_fill(0, $count, 0),
            'ai_search'    => array_fill(0, $count, 0),
            'ai_assistant' => array_fill(0, $count, 0),
            'other'        => array_fill(0, $count, 0),
            'blocked'      => array_fill(0, $count, 0),
        );

        $q = self::query()->select(self::table())
            ->column('hit_Time')
            ->column('hit_Type')
            ->column('hit_Status');
        self::applyWhere($q, 0, $types)
            ->where(array('>=', 'hit_Time', $start->getTimestamp()));
        $rows = self::rows($q);

        foreach ($rows as $row) {
            $time = isset($row['hit_Time']) ? (int) $row['hit_Time'] : 0;
            if ($time <= 0) {
                continue;
            }
            $key = (new \DateTimeImmutable('@' . $time))->setTimezone($tz)->format($keyFormat);
            if (!isset($index[$key])) {
                continue;
            }

            $position = $index[$key];
            $type = isset($row['hit_Type']) ? (string) $row['hit_Type'] : '';
            if ('search' === $type) {
                $series['search'][$position]++;
            } elseif (in_array($type, array('ai_training', 'ai_search', 'ai_assistant'), true)) {
                $series[$type][$position]++;
            } else {
                $series['other'][$position]++;
            }
            if (isset($row['hit_Status']) && 403 === (int) $row['hit_Status']) {
                $series['blocked'][$position]++;
            }
        }

        $series['labels'] = $labels;
        $series['hourly'] = $hourly;

        return $series;
    }

    public static function hourlyDistribution(int $days, array $types = array()): array
    {
        $tz = self::timezone();
        $values = array_fill(0, 24, 0);

        $rows = self::rows(
            self::applyWhere(self::query()->select(self::table())->column('hit_Time'), $days, $types)
        );

        foreach ($rows as $row) {
            $time = isset($row['hit_Time']) ? (int) $row['hit_Time'] : 0;
            if ($time <= 0) {
                continue;
            }
            $hour = (int) (new \DateTimeImmutable('@' . $time))->setTimezone($tz)->format('G');
            $values[$hour]++;
        }

        $labels = array();
        for ($hour = 0; $hour < 24; $hour++) {
            $labels[] = sprintf('%02d:00', $hour);
        }

        return array('labels' => $labels, 'values' => $values);
    }
}
