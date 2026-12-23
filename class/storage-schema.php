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
}
