<?php

namespace Modules\Academy\Import;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * اتصال دیتابیس مبدأ واردکننده — ۲۰۲۶-۱۲-۰۷.
 *
 * دو راه: نام اتصالی که در `config/database.php` تعریف شده (`--connection`)، یا فقط نام
 * دیتابیس دیگری روی همان سرور دیتابیس سایت (`--database`)؛ دومی همان روال روز تعویض است:
 * دامپ در دیتابیس موقتی کنار دیتابیس سایت لود و بعد از ورود حذف می‌شود.
 *
 * مبدأ فقط خوانده می‌شود. اتصالی که همان دیتابیس سایت باشد رد می‌شود، وگرنه یک اشتباه
 * تایپی کافی بود تا واردکننده جدول‌های سایت را «مبدأ» بخواند.
 */
final class SourceConnection
{
    /** نام اتصال موقتی که برای `--database` ساخته می‌شود */
    public const TEMPORARY = 'academy_import_source';

    /**
     * نام اتصال مبدأ را برمی‌گرداند و مطمئن می‌شود همان دیتابیس سایت نیست.
     *
     * @param  string|null  $connection  اتصال تعریف‌شده
     * @param  string|null  $database  یا نام دیتابیس روی همان سرور
     * @return string
     *
     * @throws InvalidArgumentException
     */
    public static function resolve(?string $connection, ?string $database): string
    {
        $connection = trim((string) $connection);
        $database = trim((string) $database);
        $site = (string) config('database.default');

        if ($connection !== '' && $database !== '') {
            throw new InvalidArgumentException('فقط یکی از --connection یا --database را بده.');
        }

        if ($connection !== '') {
            if (! is_array(config("database.connections.{$connection}"))) {
                throw new InvalidArgumentException("اتصال «{$connection}» در config/database.php نیست.");
            }
            if ($connection === $site || self::sameDatabase($connection, $site)) {
                throw new InvalidArgumentException('اتصال مبدأ همان دیتابیس سایت است.');
            }

            return $connection;
        }

        if ($database === '') {
            throw new InvalidArgumentException('مبدأ مشخص نیست: --connection یا --database لازم است.');
        }

        $base = config("database.connections.{$site}");
        if (! is_array($base) || ! in_array($base['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            throw new InvalidArgumentException('--database فقط وقتی کار می‌کند که دیتابیس سایت MySQL یا MariaDB باشد؛ در غیر این صورت --connection بده.');
        }
        if ($database === ($base['database'] ?? null)) {
            throw new InvalidArgumentException('دیتابیس مبدأ همان دیتابیس سایت است.');
        }

        config(['database.connections.' . self::TEMPORARY => array_merge($base, ['database' => $database])]);
        DB::purge(self::TEMPORARY);

        return self::TEMPORARY;
    }

    /**
     * جدول‌هایی که در مبدأ نیستند (خالی یعنی آماده).
     *
     * @param  string  $connection
     * @param  list<string>  $tables
     * @return list<string>
     */
    public static function missingTables(string $connection, array $tables): array
    {
        $schema = Schema::connection($connection);

        return array_values(array_filter($tables, fn (string $table): bool => ! $schema->hasTable($table)));
    }

    /**
     * آیا دو اتصال به یک دیتابیس اشاره می‌کنند؟ (هاست، پورت و نام دیتابیس یکی)
     *
     * @param  string  $a
     * @param  string  $b
     * @return bool
     */
    private static function sameDatabase(string $a, string $b): bool
    {
        $x = (array) config("database.connections.{$a}");
        $y = (array) config("database.connections.{$b}");

        $key = fn (array $c): string => implode('|', [
            $c['driver'] ?? '', $c['host'] ?? '', $c['port'] ?? '', $c['database'] ?? '',
        ]);

        // دیتابیس حافظه‌ای sqlite در هر اتصال جداست، پس هم‌نامی‌اش یعنی یکی بودن نیست
        if (($x['database'] ?? null) === ':memory:') {
            return false;
        }

        return $key($x) === $key($y);
    }
}
