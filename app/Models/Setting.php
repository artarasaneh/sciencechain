<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Setting extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'description',
    ];

    /**
     * قلاب اختیاری تبدیل مقدار موقع خواندن (ماژول چندزبانگی) — null یعنی رفتار عادی.
     *
     * @var (callable(string, mixed): mixed)|null
     */
    protected static $valueResolver = null;

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * هر نوشتن (save/delete) حافظه‌ی درخواست‌محور get() رو خالی می‌کنه.
     */
    protected static function booted(): void
    {
        static::saved(fn () => app(\App\Support\SettingsMemo::class)->flush());
        static::deleted(fn () => app(\App\Support\SettingsMemo::class)->flush());
    }

    /**
     * مقدار یک تنظیم را بر اساس کلید برمی‌گرداند
     * نوع داده را بر اساس فیلد type به طور خودکار تبدیل می‌کند
     *
     * همه‌ی تنظیمات یک‌بار در هر درخواست با یک کوئری خونده می‌شن
     * (App\Support\SettingsMemo) — قبلاً هر فراخوانی یک کوئری جدا بود.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $row = app(\App\Support\SettingsMemo::class)->row($key);

        $value = $row === null ? $default : static::castValue($row[0], $row[1]);

        return static::$valueResolver !== null ? (static::$valueResolver)($key, $value) : $value;
    }

    /**
     * قلاب «تغییر مقدار یک تنظیم در لحظه‌ی خواندن» — برای ماژول چندزبانگی (ترجمه‌ی عنوان
     * سایت، شعار، متن دکمه‌های کاستومایزر و … در هر زبان) بدون دست‌زدن به هیچ ویو/کنترلری.
     *
     * بدون ماژول، `$valueResolver` همیشه null است و این متد هیچ رفتاری را عوض نمی‌کند.
     *
     * @param  callable(string, mixed): mixed|null  $resolver
     * @return void
     */
    public static function resolveValueUsing(?callable $resolver): void
    {
        static::$valueResolver = $resolver;
    }

    /**
     * مقدار یک تنظیم را ذخیره یا به‌روزرسانی می‌کند
     */
    public static function set(string $key, mixed $value): static
    {
        $serialized = is_array($value) || is_object($value)
            ? json_encode($value, JSON_UNESCAPED_UNICODE)
            : (string) $value;

        return static::updateOrCreate(
            ['key' => $key],
            ['value' => $serialized]
        );
    }

    /**
     * تمام تنظیمات یک گروه را به صورت key => value برمی‌گرداند
     *
     * @return Collection<string, mixed>
     */
    public static function getGroup(string $group): Collection
    {
        return static::where('group', $group)
            ->get()
            ->mapWithKeys(fn (Setting $setting) => [
                $setting->key => static::castValue($setting->value, $setting->type),
            ]);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * مقدار رشته‌ای را بر اساس نوع تعریف‌شده تبدیل می‌کند
     */
    private static function castValue(?string $value, string $type): mixed
    {
        return match ($type) {
            'integer' => (int) $value,
            'float'   => (float) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json'    => json_decode($value, true),
            'array'   => json_decode($value, true),
            default   => $value,
        };
    }
}
