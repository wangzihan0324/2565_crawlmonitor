<?php

namespace WCM;

if (!defined('ZBP_PATH')) {
    exit;
}

final class LogFilters_2565_crawlmonitor
{
    public static function fromArray(array $source): array
    {
        $filters = array();

        $type = self::text($source, 'type');
        if ('ai' === $type || in_array($type, Storage_2565_crawlmonitor::types(), true)) {
            $filters['type'] = $type;
        }

        $q = self::text($source, 'q');
        if ('' !== $q) {
            $filters['q'] = self::clip($q, 100);
        }

        $bot = self::text($source, 'bot');
        if ('' !== $bot) {
            $filters['bot'] = self::clip($bot, 100);
        }

        $ip = self::text($source, 'ip');
        if ('' !== $ip) {
            $filters['ip'] = self::clip($ip, 64);
        }

        $status = (int) self::text($source, 'status');
        if ($status >= 100 && $status <= 599) {
            $filters['status'] = $status;
        }

        $from = self::date(self::text($source, 'from'));
        $to = self::date(self::text($source, 'to'));
        if ('' !== $from && '' !== $to && $from > $to) {
            list($from, $to) = array($to, $from);
        }
        if ('' !== $from) {
            $filters['from'] = $from;
        }
        if ('' !== $to) {
            $filters['to'] = $to;
        }

        $days = (int) self::text($source, 'days');
        if (in_array($days, array(7, 30, 90), true)) {
            $filters['days'] = $days;
        }

        $blocked = self::text($source, 'blocked');
        if ('0' === $blocked || '1' === $blocked) {
            $filters['blocked'] = $blocked;
        }

        return $filters;
    }

    private static function text(array $source, string $name): string
    {
        return isset($source[$name]) && is_scalar($source[$name]) ? trim((string) $source[$name]) : '';
    }

    private static function clip(string $value, int $length): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }

    private static function date(string $value): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $match)) {
            return '';
        }
        if (!checkdate((int) $match[2], (int) $match[3], (int) $match[1])) {
            return '';
        }

        return $value;
    }
}
