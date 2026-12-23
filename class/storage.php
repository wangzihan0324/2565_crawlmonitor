<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

require_once __DIR__ . '/storage-schema.php';
require_once __DIR__ . '/storage-stats.php';

final class Storage_2565_crawlmonitor
{
    use StorageSchemaTrait_2565_crawlmonitor;
    use StorageStatsTrait_2565_crawlmonitor;

    public const TABLE = '%pre%plugin_2565_crawlmonitor_hits';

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

        $settings = Settings_2565_crawlmonitor::all();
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
        if (class_exists('\\WCM\\CrawlerDetector_2565_crawlmonitor')) {
            return CrawlerDetector_2565_crawlmonitor::TYPES;
        }

        return array(
            'search', 'ai_training', 'ai_search', 'ai_assistant', 'seo_tool', 'social',
            'monitoring', 'security', 'feed', 'other', 'unknown',
        );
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
