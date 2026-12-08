<?php

namespace App\Support\UserMerge;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * یک ادغام در جریان (حساب ادغامی ⇐ حساب ماندنی) برای کارهای ثبت‌شده در `UserReferences` — ۲۰۲۶-۱۲-۰۸.
 *
 * همه‌ی تغییرها با query builder است (بی رویداد مدل، بی ایمیل)، و هر چه جابه‌جا، پاک یا عوض شد در `log()`
 * می‌ماند تا برگرداندن دستی ممکن باشد. گزارش کنسول (`rows()`، `notes()`) فقط شمارش و شناسه دارد، نه نام،
 * ایمیل یا شماره.
 */
final class MergeContext
{
    /** شمارنده‌ی ردیف منتقل‌شده */
    public const MOVED = 'منتقل شد';

    /** شمارنده‌ی ردیفی که در هر دو حساب بود */
    public const JOINED = 'در هر دو حساب بود (یکی شد)';

    /** شمارنده‌ی ردیف پاک‌شده */
    public const DELETED = 'پاک شد';

    /** @var array<string, bool> */
    private array $tables = [];

    /** @var array<string, array<string, int>> بخش ⇐ (شمارنده ⇐ عدد) */
    private array $counts = [];

    /** @var list<string> */
    private array $notes = [];

    /** @var array<string, list<int|string>> `table.column` ⇐ شناسه‌ی ردیف‌های منتقل‌شده */
    private array $moved = [];

    /** @var array<string, list<array<string, mixed>>> جدول ⇐ ردیف‌های پاک‌شده (برای برگرداندن) */
    private array $deleted = [];

    /** @var array<string, array<int|string, array<string, mixed>>> جدول ⇐ شناسه ⇐ مقدار پیش از تغییر */
    private array $changed = [];

    /** @var array<string, list<int|string>> جدول ⇐ شناسه‌ی ردیف‌های ساخته‌شده */
    private array $created = [];

    /**
     * @param  User  $keep  حساب ماندنی
     * @param  User  $drop  حساب ادغامی (بعد از ادغام غیرفعال می‌شود)
     */
    public function __construct(
        public readonly User $keep,
        public readonly User $drop,
    ) {}

    /**
     * @return int
     */
    public function keepId(): int
    {
        return (int) $this->keep->getKey();
    }

    /**
     * @return int
     */
    public function dropId(): int
    {
        return (int) $this->drop->getKey();
    }

    /**
     * جدول روی این نصب هست؟ (ماژول نصب‌نشده ⇐ نه)
     *
     * @param  string  $table
     * @return bool
     */
    public function has(string $table): bool
    {
        return $this->tables[$table] ??= Schema::hasTable($table);
    }

    /**
     * جدول و ستون هر دو هستند؟
     *
     * @param  string  $table
     * @param  string  $column
     * @return bool
     */
    public function hasColumn(string $table, string $column): bool
    {
        return $this->has($table) && Schema::hasColumn($table, $column);
    }

    /**
     * ردیف‌های حساب ادغامی ⇐ حساب ماندنی.
     *
     * @param  string  $table
     * @param  string  $column
     * @param  string  $label
     * @return int تعداد
     */
    public function move(string $table, string $column, string $label): int
    {
        if (! $this->hasColumn($table, $column)) {
            return 0;
        }

        $query = DB::table($table)->where($column, $this->dropId());
        $ids = Schema::hasColumn($table, 'id') ? (clone $query)->orderBy('id')->pluck('id')->all() : [];
        $count = $query->update([$column => $this->keepId()]);

        if ($count > 0) {
            $this->count($label, self::MOVED, $count);
            $this->moved($table, $column, $ids);
        }

        return $count;
    }

    /**
     * مثل move برای جدولی که (کاربر + `$with`) یکتاست: ردیفی که حساب ماندنی هم دارد پاک می‌شود و
     * `$combine` می‌تواند پیش از آن چیزی از آن به ردیف ماندنی بدهد. جدول باید ستون `id` داشته باشد.
     *
     * @param  string  $table
     * @param  string  $column
     * @param  list<string>  $with
     * @param  string  $label
     * @param  (Closure(object, object): array<string, mixed>)|null  $combine  (ردیف ماندنی، ردیف ادغامی) ⇐ ستون‌های تازه‌ی ردیف ماندنی
     * @return void
     */
    public function moveUnique(string $table, string $column, array $with, string $label, ?Closure $combine = null): void
    {
        if (! $this->hasColumn($table, $column)) {
            return;
        }

        $key = static fn (object $row): string => (string) json_encode(array_map(
            static fn (string $field): ?string => $row->{$field} === null ? null : (string) $row->{$field},
            $with
        ));

        /** @var array<string, object> $kept */
        $kept = [];
        foreach (DB::table($table)->where($column, $this->keepId())->orderBy('id')->get() as $row) {
            $kept[$key($row)] ??= $row;
        }

        foreach (DB::table($table)->where($column, $this->dropId())->orderBy('id')->get() as $row) {
            $k = $key($row);
            if (! isset($kept[$k])) {
                DB::table($table)->where('id', $row->id)->update([$column => $this->keepId()]);
                $this->count($label, self::MOVED);
                $this->moved($table, $column, [$row->id]);
                $kept[$k] = (object) ([$column => $this->keepId()] + (array) $row);

                continue;
            }

            $target = $kept[$k];
            $updates = $combine !== null ? $combine($target, $row) : [];
            // اول پاک، چون ترکیب ممکن است مقدار یکتای همین ردیف را به ردیف ماندنی بدهد
            DB::table($table)->where('id', $row->id)->delete();
            $this->deleted($table, [$row]);
            $this->update($table, $target, $updates);
            $kept[$k] = (object) ($updates + (array) $target);
            $this->count($label, self::JOINED);
        }
    }

    /**
     * پاک‌کردن ردیف‌های حساب ادغامی.
     *
     * @param  string  $table
     * @param  string  $column
     * @param  string  $label
     * @param  bool  $keepCopy  نسخه‌ای در گزارش ادغام بماند؟ (نشست و توکن نه: راز است و برگرداندنی نیست)
     * @return int
     */
    public function deleteRows(string $table, string $column, string $label, bool $keepCopy = false): int
    {
        if (! $this->hasColumn($table, $column)) {
            return 0;
        }

        $query = DB::table($table)->where($column, $this->dropId());
        if ($keepCopy) {
            $this->deleted($table, (clone $query)->get());
        }
        $count = $query->delete();
        if ($count > 0) {
            $this->count($label, self::DELETED, $count);
        }

        return $count;
    }

    /**
     * به‌روزرسانی یک ردیف با نگه‌داشتن مقدار قبلی در گزارش.
     *
     * @param  string  $table
     * @param  object  $row  ردیف فعلی با ستون `id`
     * @param  array<string, mixed>  $values
     * @return void
     */
    public function update(string $table, object $row, array $values): void
    {
        $before = array_intersect_key((array) $row, $values);
        $values = array_filter($values, static fn ($value, string $field): bool => ! array_key_exists($field, $before) || ! self::same($before[$field], $value), ARRAY_FILTER_USE_BOTH);
        if ($values === []) {
            return;
        }

        $this->changed($table, $row->id, array_intersect_key($before, $values));
        DB::table($table)->where('id', $row->id)->update($values);
    }

    /**
     * برابری مقدار ستون، مستقل از نوعی که درایور برمی‌گرداند ('5' و 5 یکی‌اند؛ null فقط با null).
     *
     * @param  mixed  $a
     * @param  mixed  $b
     * @return bool
     */
    private static function same(mixed $a, mixed $b): bool
    {
        if ($a === null || $b === null) {
            return $a === $b;
        }

        return (string) $a === (string) $b;
    }

    /**
     * یکی (یا بیشتر) به شمارنده‌ی یک بخش.
     *
     * @param  string  $section
     * @param  string  $counter
     * @param  int  $by
     * @return void
     */
    public function count(string $section, string $counter, int $by = 1): void
    {
        $this->counts[$section][$counter] = ($this->counts[$section][$counter] ?? 0) + $by;
    }

    /**
     * یادداشت بی‌نام؛ هرگز نام، ایمیل یا شماره.
     *
     * @param  string  $note
     * @return void
     */
    public function note(string $note): void
    {
        if (! in_array($note, $this->notes, true)) {
            $this->notes[] = $note;
        }
    }

    /**
     * @param  string  $table
     * @param  string  $column
     * @param  iterable<int|string>  $ids
     * @return void
     */
    public function moved(string $table, string $column, iterable $ids): void
    {
        foreach ($ids as $id) {
            $this->moved["{$table}.{$column}"][] = $id;
        }
    }

    /**
     * @param  string  $table
     * @param  iterable<object|array<string, mixed>>  $rows
     * @return void
     */
    public function deleted(string $table, iterable $rows): void
    {
        foreach ($rows as $row) {
            $this->deleted[$table][] = (array) $row;
        }
    }

    /**
     * @param  string  $table
     * @param  int|string  $id
     * @param  array<string, mixed>  $before
     * @return void
     */
    public function changed(string $table, int|string $id, array $before): void
    {
        // اولین مقدار «پیش از ادغام» است؛ تغییر دوم همان ردیف آن را نمی‌پوشاند
        $this->changed[$table][$id] = ($this->changed[$table][$id] ?? []) + $before;
    }

    /**
     * @param  string  $table
     * @param  int|string  $id
     * @return void
     */
    public function created(string $table, int|string $id): void
    {
        $this->created[$table][] = $id;
    }

    /**
     * مقدار یک شمارنده (برای تست و خلاصه).
     *
     * @param  string  $section
     * @param  string  $counter
     * @return int
     */
    public function get(string $section, string $counter): int
    {
        return $this->counts[$section][$counter] ?? 0;
    }

    /**
     * ردیف‌های جدول خروجی: [بخش، شمارنده، عدد].
     *
     * @return list<array{0: string, 1: string, 2: int}>
     */
    public function rows(): array
    {
        $rows = [];
        foreach ($this->counts as $section => $counters) {
            foreach ($counters as $counter => $value) {
                $rows[] = [$section, $counter, $value];
            }
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public function notes(): array
    {
        return $this->notes;
    }

    /**
     * همه‌ی جزئیات برای فایل گزارش (برگرداندن دستی): شناسه‌های منتقل‌شده، ردیف‌های پاک‌شده و مقدار پیشین.
     *
     * @return array<string, mixed>
     */
    public function log(): array
    {
        return [
            'keep'    => $this->keepId(),
            'drop'    => $this->dropId(),
            'counts'  => $this->counts,
            'notes'   => $this->notes,
            'moved'   => $this->moved,
            'deleted' => $this->deleted,
            'changed' => $this->changed,
            'created' => $this->created,
        ];
    }
}
