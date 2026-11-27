<?php

namespace App\Support;

/** Holds the current school (tenant) id. Unset = fail closed: tenant-scoped models return nothing. */
final class Tenant
{
    private static ?int $id = null;

    public static function id(): ?int
    {
        return self::$id;
    }

    public static function set(?int $id): void
    {
        self::$id = $id;
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $fn
     * @return T
     */
    public static function run(?int $id, \Closure $fn): mixed
    {
        $prev = self::$id;
        self::$id = $id;
        try {
            return $fn();
        } finally {
            self::$id = $prev;
        }
    }
}
