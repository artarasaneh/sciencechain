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

    /**
     * عنوان کامل <title> از قالب ماژول برای زمینه‌ی App\Support\SeoContext، یا null = همان عنوان هسته (قالب سفارشی نشده).
     *
     * @param  array<string, mixed>  $context
     */
    public function title(array $context): ?string;

    /**
     * توضیحات متا از قالب ماژول (فقط وقتی صفحه توضیح اختصاصی ندارد)، یا null = همان رفتار هسته.
     *
     * @param  array<string, mixed>  $context
     */
    public function description(array $context): ?string;

    /**
     * نوع‌های فعال نقشه‌ی سایت (کلیدهای Front\SitemapController::TYPES و نوع‌های `App\Support\SitemapTypes`).
     *
     * @return array<int, string>
     */
    public function sitemapTypes(): array;

    /**
     * نوع schema.org انتخاب‌شده برای این نوشته/برگه (مثل Article، AboutPage)، یا null = پیش‌فرض هسته.
     */
    public function schemaType(Model $model): ?string;

    /**
     * HTML بلوک «سؤالات متداول» قابل‌مشاهده‌ی انتهای محتوا (همان سؤال‌های JSON-LD FAQPage)، یا '' .
     */
    public function faqHtml(Model $model): string;
}
