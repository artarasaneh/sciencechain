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

    // -------------------------------------------------------------------------
    // Static Methods
    // -------------------------------------------------------------------------

    /**
     * مقدار یک تنظیم را بر اساس کلید برمی‌گرداند
     * نوع داده را بر اساس فیلد type به طور خودکار تبدیل می‌کند
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        if ($setting === null) {
            return $default;
        }

        return static::castValue($setting->value, $setting->type);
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
