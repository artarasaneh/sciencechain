<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * نقطه‌ی اتصال ماژول سئو به سئوی پایه‌ی هسته (۲۰۲۶-۱۱-۰۹، فاز ۴a). هسته هیچ پیاده‌سازی‌ای ندارد؛ ماژول «seo» وقتی فعال است
 * آن را در container ثبت می‌کند و هسته (PostController، App\Support\PageSeo، نقشه‌ی سایت) از طریق
 * App\Support\SeoExtension::get() صدایش می‌زند. بدون ماژول ⇒ همان رفتار قبلی هسته.
 */
interface SeoOverrides
{
    /**
     * آدرس مطلق تصویر اختصاصی شبکه‌های اجتماعی این نوشته/برگه (جای تصویر شاخص در og:image)، یا null.
     */
    public function ogImage(Model $model): ?string;

    /**
     * اعمال روی متای صفحه، بعد از متای پایه‌ی هسته (canonical/robots/og دلخواه).
     */
    public function apply(Model $model): void;

    /**
     * idهای این نوع (morph class) که نباید در نقشه‌ی سایت بیایند (noindex).
     *
     * @return array<int, int>
     */
    public function sitemapExcludedIds(string $morphClass): array;
}
