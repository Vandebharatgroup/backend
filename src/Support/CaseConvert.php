<?php

namespace App\Support;

class CaseConvert
{
    // snake_case DB row (assoc array) -> camelCase for JSON responses, recursively.
    public static function camelize($value)
    {
        if (is_array($value)) {
            if (self::isList($value)) {
                return array_map([self::class, 'camelize'], $value);
            }
            $out = [];
            foreach ($value as $k => $v) {
                $camelKey = preg_replace_callback('/_([a-z0-9])/', fn($m) => strtoupper($m[1]), $k);
                $out[$camelKey] = self::camelize($v);
            }
            return $out;
        }
        return $value;
    }

    private static function isList(array $arr): bool
    {
        if ($arr === []) return true;
        return array_keys($arr) === range(0, count($arr) - 1);
    }
}
