<?php

namespace Modules\Academy\Import\WooCommerce;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * جدول‌های وردپرس/ووکامرس مبدأ با پیشوند جدول خودشان — ۲۰۲۶-۱۲-۰۷.
 *
 * فقط خواندن. متا (کاربر، نوشته، دیدگاه) برای یک دسته‌ی شناسه با یک کوئری خوانده می‌شود، نه یکی‌یکی.
 */
final class WooTables
{
    /**
     * @param  string  $connection
     * @param  string  $prefix  پیشوند جدول‌های وردپرس، مثل `wp_`
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        public readonly string $connection,
        public readonly string $prefix = 'wp_',
    ) {
        if (preg_match('/^[A-Za-z0-9_]*$/', $prefix) !== 1) {
            throw new InvalidArgumentException('پیشوند جدول فقط حرف لاتین، رقم و زیرخط می‌پذیرد.');
        }
    }

    /**
     * کوئری روی یک جدول مبدأ.
     *
     * @param  string  $table  نام بدون پیشوند، مثل `posts`
     * @return Builder
     */
    public function table(string $table): Builder
    {
        return DB::connection($this->connection)->table($this->prefix . $table);
    }

    /**
     * نام کامل جدول‌ها، برای بررسی وجودشان.
     *
     * @param  list<string>  $tables
     * @return list<string>
     */
    public function names(array $tables): array
    {
        return array_map(fn (string $t): string => $this->prefix . $t, $tables);
    }

    /**
     * متای یک دسته از ردیف‌ها: شناسه ⇐ کلید ⇐ مقدار (اولین مقدار هر کلید).
     *
     * @param  string  $table  `usermeta`، `postmeta` یا `commentmeta`
     * @param  string  $foreignKey  `user_id`، `post_id` یا `comment_id`
     * @param  list<int>  $ids
     * @param  list<string>  $keys
     * @return array<int, array<string, string>>
     */
    public function meta(string $table, string $foreignKey, array $ids, array $keys): array
    {
        if ($ids === []) {
            return [];
        }

        $meta = [];
        // کلید اصلی usermeta در وردپرس `umeta_id` است و بقیه‌ی جدول‌های متا `meta_id`
        $rows = $this->table($table)->whereIn($foreignKey, $ids)->whereIn('meta_key', $keys)
            ->orderBy($table === 'usermeta' ? 'umeta_id' : 'meta_id')->get([$foreignKey, 'meta_key', 'meta_value']);
        foreach ($rows as $row) {
            $id = (int) $row->{$foreignKey};
            $meta[$id][$row->meta_key] ??= (string) $row->meta_value;
        }

        return $meta;
    }
}
