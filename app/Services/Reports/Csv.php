<?php

namespace App\Services\Reports;

final class Csv
{
    /** Neutralise spreadsheet formula injection. */
    public static function cell(mixed $v): string
    {
        $s = (string) $v;
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($s)) {
            $s = "'".$s;
        }

        return '"'.str_replace('"', '""', $s).'"';
    }

    /** @param list<string> $columns @param list<list<mixed>> $rows @param array<string,string> $meta */
    public static function render(array $columns, array $rows, array $meta): string
    {
        $out = [];
        foreach ($meta as $k => $v) {
            $out[] = self::cell('# '.$k.': '.$v);
        }
        $out[] = implode(',', array_map([self::class, 'cell'], $columns));
        foreach ($rows as $r) {
            $out[] = implode(',', array_map([self::class, 'cell'], $r));
        }

        return implode("\r\n", $out)."\r\n";
    }
}
