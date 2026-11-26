<?php

namespace Modules\Translation\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * یک زبان سایت.
 *
 * @property int $id
 * @property string $code
 * @property string $url_prefix
 * @property string $name
 * @property string|null $native_name
 * @property string $locale
 * @property string $hreflang
 * @property string $direction
 * @property string|null $flag
 * @property bool $is_default
 * @property bool $is_active
 * @property int $order_column
 */
class Language extends Model
{
    protected $table = 'translation_languages';

    /** @var list<string> */
    protected $fillable = [
        'code', 'url_prefix', 'name', 'native_name', 'locale', 'hreflang',
        'direction', 'flag', 'is_default', 'is_active', 'order_column',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_default'   => 'boolean',
            'is_active'    => 'boolean',
            'order_column' => 'integer',
        ];
    }

    /**
     * فقط زبان‌های فعال، به ترتیب نمایش.
     *
     * @param  Builder<Language>  $q
     * @return Builder<Language>
     */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('order_column')->orderBy('id');
    }

    /**
     * مقدار تگ hreflang این زبان (اگر ست نشده باشد، خود کد زبان).
     */
    public function hreflangTag(): string
    {
        return $this->hreflang !== '' ? $this->hreflang : $this->code;
    }

    /**
     * لوکال لاراول این زبان (اگر ست نشده باشد، خود کد زبان).
     */
    public function appLocale(): string
    {
        return $this->locale !== '' ? $this->locale : $this->code;
    }

    /**
     * جهت نوشتار (پیش‌فرض rtl).
     */
    public function dir(): string
    {
        return $this->direction === 'ltr' ? 'ltr' : 'rtl';
    }

    /**
     * برچسب نمایشی در سوییچر: نام بومی زبان، وگرنه نام فارسی.
     */
    public function label(): string
    {
        return trim((string) $this->native_name) !== '' ? (string) $this->native_name : $this->name;
    }
}
