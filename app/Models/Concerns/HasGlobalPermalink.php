<?php

namespace App\Models\Concerns;

use App\Support\Permalinks;

/**
 * نامک این مدل در فضای آدرس مشترک /{slug} (برگه‌ها + نوشته‌ها + محصولات) یکتا
 * می‌ماند: اگر نامک رزرو یا متعلق به محتوای دیگری باشد، موقع ذخیره -2، -3 ...
 * می‌گیرد.
 *
 * ⚠️ باید در لیست use **بعد از** HasSlug (spatie) بیاید: listenerها به ترتیب
 * ثبت اجرا می‌شوند و نامک خودکار spatie در همان رویداد creating ساخته می‌شود.
 */
trait HasGlobalPermalink
{
    /**
     * ثبت listenerهای creating/updating
     */
    public static function bootHasGlobalPermalink(): void
    {
        $ensure = function ($model): void {
            $slug = (string) ($model->slug ?? '');

            // صفحات سیستمی (__header__، __footer__، ...) هرگز آدرس عمومی ندارند
            if ($slug === '' || str_starts_with($slug, '__')) {
                return;
            }

            // مدلی که فقط گاهی بدون پیشوند است (دسته‌بندی) خودش می‌گوید الان در فضای /{slug} هست یا نه
            if (method_exists($model, 'usesGlobalPermalink') && ! $model->usesGlobalPermalink()) {
                return;
            }

            if ($model->exists && ! $model->isDirty('slug')) {
                return;
            }

            $model->slug = Permalinks::uniqueSlug($slug, $model);
        };

        static::creating($ensure);
        static::updating($ensure);
    }
}
