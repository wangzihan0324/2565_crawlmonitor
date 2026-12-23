<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

trait StorageSchemaTrait_2565_crawlmonitor
{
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
        return [
            'ID'       => ['hit_ID', 'integer', '', 0],
            'Time'     => ['hit_Time', 'integer', '', 0],
            'Method'   => ['hit_Method', 'string', 20, 'GET'],
            'Path'     => ['hit_Path', 'string', 1000, ''],
            'Query'    => ['hit_Query', 'string', '', ''],
            'Type'     => ['hit_Type', 'string', 40, 'other'],
            'BotKey'   => ['hit_BotKey', 'string', 120, ''],
            'BotName'  => ['hit_BotName', 'string', 250, ''],
            'Vendor'   => ['hit_Vendor', 'string', 250, ''],
            'Status'   => ['hit_Status', 'integer', '', 0],
            'IP'       => ['hit_IP', 'string', 64, ''],
            'UA'       => ['hit_UA', 'string', '', ''],
            'Referer'  => ['hit_Referer', 'string', 1000, ''],
            'Duration' => ['hit_Duration', 'integer', '', 0],
            'Blocked'  => ['hit_Blocked', 'boolean', '', false],
        ];
    }

    private static function ensureIndexes(): void
    {
        global $zbp;

        $table = self::tableName();
        $indexes = [
            $zbp->db->dbpre . 'plugin_2565_crawlmonitor_hits_time' => 'hit_Time',
            $zbp->db->dbpre . 'plugin_2565_crawlmonitor_hits_type' => 'hit_Type',
            $zbp->db->dbpre . 'plugin_2565_crawlmonitor_hits_ip'   => 'hit_IP',
        ];

        foreach ($indexes as $name => $column) {
            try {
                $sql = $zbp->db->sql->get()
                    ->create($table)
                    ->index([$name => [$column]])
                    ->sql;
                $zbp->db->Query($sql);
            } catch (\Throwable $e) {
                // 索引是优化项，不能影响插件安装。
            }
        }
    }
}
