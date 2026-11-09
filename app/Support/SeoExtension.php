<?php

namespace App\Support;

use App\Contracts\SeoOverrides;

/**
 * دسترسی هسته به پیاده‌سازی ماژول سئو (App\Contracts\SeoOverrides) — null وقتی ماژول نصب/فعال نیست.
 */
class SeoExtension
{
    /**
     * پیاده‌سازی ثبت‌شده یا null.
     *
     * @return SeoOverrides|null
     */
    public static function get(): ?SeoOverrides
    {
        return app()->bound(SeoOverrides::class) ? app(SeoOverrides::class) : null;
    }
}
