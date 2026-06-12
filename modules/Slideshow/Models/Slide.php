<?php

namespace Modules\Slideshow\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Slide extends Model
{
    protected $fillable = [
        'title',
        'subtitle',
        'description',
        'button_text',
        'button_url',
        'background_image',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /** فقط اسلایدهای فعال */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** مرتب‌سازی بر اساس sort_order */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** URL کامل تصویر بک‌گراند */
    public function getImageUrl(): string
    {
        if ($this->background_image) {
            return asset('uploads/slideshow/' . $this->background_image);
        }

        return 'https://placehold.co/1920x900/1a1a2e/C9A84C?text=Slide';
    }

    /** بررسی نصب بودن ماژول از جدول تنظیمات */
    public static function isModuleInstalled(): bool
    {
        try {
            return DB::table('slideshow_settings')
                ->where('key', 'is_installed')
                ->value('value') === '1';
        } catch (\Throwable) {
            return false;
        }
    }
}
