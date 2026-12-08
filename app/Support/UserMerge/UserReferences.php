<?php

namespace App\Support\UserMerge;

use App\Models\User;
use Closure;
use InvalidArgumentException;

/**
 * رجیستری ارجاع‌ها به کاربر برای ادغام دو حساب یک نفر (`users:merge`) — ۲۰۲۶-۱۲-۰۸.
 *
 * هر ماژول در boot() provider خودش ثبت می‌کند با ستون‌هایی که به `users` اشاره می‌کنند چه شود (هسته
 * جدول‌های خودش را در `UserMerger::coreHandlers()` دارد):
 *
 * - `move()`: ردیف‌های حساب ادغامی به حساب ماندنی می‌روند.
 * - `moveUnique()`: همان، برای جدولی که (کاربر + ستون‌های دیگر) یکتاست؛ ردیفی که در هر دو حساب هست
 *   یکی می‌شود (ردیف حساب ماندنی می‌ماند، `$combine` می‌تواند چیزی از ردیف دیگر به آن بدهد).
 * - `delete()`: ردیف‌های حساب ادغامی پاک می‌شوند (نشست، توکن).
 * - `register()`: هر کار دیگر (کیف پول، ثبت‌نام دوره، …) با یک closure روی `MergeContext`.
 * - `guard()`: حسابی که ادغامش بی `--force` نباید انجام شود (مدیر، نویسنده، فروشنده)؛ برای هر دو حساب.
 * - `blocker()`: ادغامی که حتی با `--force` ممکن نیست (مثلاً هر دو حساب فروشنده‌اند).
 *
 * ستونی که کلید خارجی به `users` دارد یا نامش `user_id`/`*_user_id` است و هیچ ثبتی آن را پوشش نمی‌دهد،
 * ادغام را متوقف می‌کند اگر حساب ادغامی ردیفی در آن دارد: بهتر از اینکه داده بی‌صاحب بماند.
 */
final class UserReferences
{
    /** @var array<string, array{columns: list<string>, label: string, handler: Closure(MergeContext): void}> */
    private static array $handlers = [];

    /** @var array<string, Closure(User): ?string> */
    private static array $guards = [];

    /** @var array<string, Closure(User, User): ?string> */
    private static array $blockers = [];

    /**
     * ثبت یک کار ادغام (ثبت دوباره‌ی همان کلید جای قبلی را می‌گیرد). ترتیب اجرا ترتیب ثبت است.
     *
     * @param  string  $key  کلید یکتا، مثلاً «shop-wallet»
     * @param  list<string>  $columns  ستون‌هایی که پوشش می‌دهد، به شکل `table.column`
     * @param  string  $label  نام بخش در گزارش
     * @param  Closure(MergeContext): void  $handler
     * @return void
     *
     * @throws InvalidArgumentException
     */
    public static function register(string $key, array $columns, string $label, Closure $handler): void
    {
        foreach ($columns as $column) {
            if (preg_match('/^[a-z0-9_]+\.[a-z0-9_]+$/', $column) !== 1) {
                throw new InvalidArgumentException("User reference column [{$column}] must look like table.column.");
            }
        }

        self::$handlers[$key] = ['columns' => array_values($columns), 'label' => $label, 'handler' => $handler];
    }

    /**
     * ردیف‌های حساب ادغامی به حساب ماندنی می‌روند.
     *
     * @param  string  $table
     * @param  string  $column
     * @param  string  $label
     * @return void
     */
    public static function move(string $table, string $column, string $label): void
    {
        self::register("{$table}.{$column}", ["{$table}.{$column}"], $label,
            static fn (MergeContext $ctx) => $ctx->move($table, $column, $label));
    }

    /**
     * مثل move برای جدولی که (کاربر + `$with`) در آن یکتاست.
     *
     * @param  string  $table
     * @param  string  $column
     * @param  list<string>  $with  ستون‌های دیگر کلید یکتا (null با null برابر است)
     * @param  string  $label
     * @param  (Closure(object, object): array<string, mixed>)|null  $combine  (ردیف ماندنی، ردیف ادغامی) ⇐ ستون‌هایی که روی ردیف ماندنی نوشته می‌شوند
     * @return void
     */
    public static function moveUnique(string $table, string $column, array $with, string $label, ?Closure $combine = null): void
    {
        self::register("{$table}.{$column}", ["{$table}.{$column}"], $label,
            static fn (MergeContext $ctx) => $ctx->moveUnique($table, $column, $with, $label, $combine));
    }

    /**
     * ردیف‌های حساب ادغامی پاک می‌شوند.
     *
     * @param  string  $table
     * @param  string  $column
     * @param  string  $label
     * @return void
     */
    public static function delete(string $table, string $column, string $label): void
    {
        self::register("{$table}.{$column}", ["{$table}.{$column}"], $label,
            static fn (MergeContext $ctx) => $ctx->deleteRows($table, $column, $label));
    }

    /**
     * حسابی که فقط با `--force` ادغام می‌شود (روی هر دو حساب سنجیده می‌شود).
     *
     * @param  string  $key
     * @param  Closure(User): ?string  $check  دلیل (بی داده‌ی شخصی)، یا null
     * @return void
     */
    public static function guard(string $key, Closure $check): void
    {
        self::$guards[$key] = $check;
    }

    /**
     * ادغامی که حتی با `--force` انجام نمی‌شود.
     *
     * @param  string  $key
     * @param  Closure(User, User): ?string  $check  (ماندنی، ادغامی) ⇐ دلیل، یا null
     * @return void
     */
    public static function blocker(string $key, Closure $check): void
    {
        self::$blockers[$key] = $check;
    }

    /**
     * @return array<string, array{columns: list<string>, label: string, handler: Closure(MergeContext): void}>
     */
    public static function handlers(): array
    {
        return self::$handlers;
    }

    /**
     * @return array<string, Closure(User): ?string>
     */
    public static function guards(): array
    {
        return self::$guards;
    }

    /**
     * @return array<string, Closure(User, User): ?string>
     */
    public static function blockers(): array
    {
        return self::$blockers;
    }

    /**
     * حذف یک کار، نگهبان یا مانع با همان کلید.
     *
     * @param  string  $key
     * @return void
     */
    public static function forget(string $key): void
    {
        unset(self::$handlers[$key], self::$guards[$key], self::$blockers[$key]);
    }

    /**
     * پاک‌کردن همه (فقط برای تست).
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$handlers = [];
        self::$guards = [];
        self::$blockers = [];
    }
}
