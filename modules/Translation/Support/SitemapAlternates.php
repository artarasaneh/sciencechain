<?php

namespace Modules\Translation\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * آدرس‌های هم‌ارز هر ردیف نقشه‌ی سایت (`xhtml:link rel="alternate" hreflang="…"`) — ۲۰۲۶-۱۱-۲۸.
 *
 * تا پیش از این، نقشه‌ی هر زبان فقط آدرس‌های همان زبان را داشت و هیچ‌جا نمی‌گفت که
 * `/darbare-ma` و `/en/about-us` یک صفحه در دو زبان‌اند. تگ‌های `hreflang` در `<head>` بودند
 * (`HeadTags`)، ولی مستندات گوگل هر دو راه را توصیه می‌کند و نقشه‌ی سایت مزیت مهمی دارد:
 * خزنده برای کشف رابطه‌ی زبان‌ها لازم نیست همه‌ی صفحه‌ها را واقعاً باز کند.
 *
 * قواعد (همان قواعد `HeadTags`، تا خروجی `<head>` و نقشه با هم نخوانند):
 * - self-reference اجباری است: زبان خودِ ردیف هم در فهرست می‌آید.
 * - `x-default` به نسخه‌ی زبان پیش‌فرض.
 * - فقط زبانی می‌آید که **واقعاً نسخه‌ی قابل‌ایندکس** دارد (پیش‌نویس/غیرفعال نه) — hreflang
 *   به صفحه‌ی ۴۰۴ در سرچ کنسول خطا می‌دهد (`RULES.md` ۴.۵).
 * - ردیفی که فقط یک نسخه دارد هیچ `xhtml:link` نمی‌گیرد (تگ تک‌عضوی بی‌معنی است).
 */
class SitemapAlternates
{
    /**
     * افزودن کلید `alternates` به ردیف‌های نقشه.
     *
     * @param  Collection<int, array<string, mixed>>  $urls
     * @return Collection<int, array<string, mixed>>
     */
    public static function resolve(Collection $urls): Collection
    {
        // نقشه‌ی سایت هرگز نباید به‌خاطر یک قابلیت جانبی ۵۰۰ بدهد: نصب نیمه‌کاره (جدول
        // پیوندها هنوز migrate نشده) یا هر خطای پیش‌بینی‌نشده ⇒ همان خروجی قبلی، بدون xhtml.
        try {
            if (! Locales::multilingual() || ! Schema::hasTable('translation_links')) {
                return $urls;
            }

            return self::apply($urls);
        } catch (Throwable) {
            return $urls;
        }
    }

    /**
     * افزودن `alternates` (بدنه‌ی واقعی `resolve()`).
     *
     * @param  Collection<int, array<string, mixed>>  $urls
     * @return Collection<int, array<string, mixed>>
     */
    private static function apply(Collection $urls): Collection
    {
        $families = self::families($urls);

        return $urls->map(function (array $row) use ($families) {
            $alternates = isset($row['alt_route'])
                ? self::forRoute((string) $row['alt_route'][0], (array) ($row['alt_route'][1] ?? []))
                : self::forModel($row['model'] ?? null, $families);

            if (count($alternates) >= 2) {
                $row['alternates'] = $alternates;
            }

            return $row;
        });
    }

    /**
     * خانواده‌ی ترجمه‌ی همه‌ی مدل‌های این صفحه، گروه‌شده بر اساس نوع — تعداد کوئری ثابت
     * (سه کوئری به ازای هر نوع)، نه به ازای هر ردیف.
     *
     * @param  Collection<int, array<string, mixed>>  $urls
     * @return array<string, array<int|string, array<string, Model>>>
     */
    private static function families(Collection $urls): array
    {
        $byType = [];
        foreach ($urls as $row) {
            $model = $row['model'] ?? null;
            if ($model instanceof Model) {
                $byType[$model->getMorphClass()][] = $model;
            }
        }

        $out = [];
        foreach ($byType as $type => $models) {
            $out[$type] = TranslationLinks::familiesFor(collect($models));
        }

        return $out;
    }

    /**
     * آدرس هم‌ارز یک رکورد در هر زبانی که نسخه‌ی قابل‌ایندکس دارد.
     *
     * @param  mixed  $model
     * @param  array<string, array<int|string, array<string, Model>>>  $families
     * @return array<int, array{hreflang: string, href: string}>
     */
    private static function forModel($model, array $families): array
    {
        if (! $model instanceof Model) {
            return [];
        }

        $family = $families[$model->getMorphClass()][$model->getKey()] ?? [];
        $defaultCode = Locales::defaultCode();
        $out = [];
        $xDefault = null;

        foreach (Locales::all() as $language) {
            $row = $family[$language->code] ?? null;
            if ($row === null || ! self::indexable($row)) {
                continue;
            }
            $url = Translatable::urlOf($row, $language);
            if ($url === null) {
                continue;
            }
            $out[] = ['hreflang' => $language->hreflangTag(), 'href' => $url];
            if ($language->code === $defaultCode) {
                $xDefault = $url;
            }
        }

        return self::withXDefault($out, $xDefault);
    }

    /**
     * آدرس هم‌ارز یک روت بدون مدل (صفحه‌ی اصلی، آرشیو نوشته‌ها) — این صفحه‌ها در هر زبان
     * وجود دارند، پس همه‌ی زبان‌های فعال می‌آیند.
     *
     * @param  string  $name
     * @param  array<string, mixed>  $params
     * @return array<int, array{hreflang: string, href: string}>
     */
    private static function forRoute(string $name, array $params): array
    {
        if (! \Illuminate\Support\Facades\Route::has($name)) {
            return [];
        }

        $defaultCode = Locales::defaultCode();
        $out = [];
        $xDefault = null;

        foreach (Locales::all() as $language) {
            $url = Locales::using($language, fn () => route($name, $params));
            $out[] = ['hreflang' => $language->hreflangTag(), 'href' => $url];
            if ($language->code === $defaultCode) {
                $xDefault = $url;
            }
        }

        return self::withXDefault($out, $xDefault);
    }

    /**
     * افزودن ردیف `x-default` (فقط وقتی بیش از یک زبان واقعاً هست).
     *
     * @param  array<int, array{hreflang: string, href: string}>  $out
     * @param  string|null  $xDefault
     * @return array<int, array{hreflang: string, href: string}>
     */
    private static function withXDefault(array $out, ?string $xDefault): array
    {
        if (count($out) >= 2 && $xDefault !== null) {
            $out[] = ['hreflang' => 'x-default', 'href' => $xDefault];
        }

        return $out;
    }

    /**
     * آیا این نسخه واقعاً روی سایت باز می‌شود؟
     *
     * خانواده‌ی ترجمه با `withoutGlobalScopes()` خوانده می‌شود (باید همه‌ی زبان‌ها را ببیند)،
     * پس پیش‌نویس و دسته‌ی غیرفعال هم داخلش است و باید همین‌جا کنار گذاشته شود.
     *
     * @param  Model  $row
     * @return bool
     */
    private static function indexable(Model $row): bool
    {
        $attributes = $row->getAttributes();

        if (array_key_exists('status', $attributes)) {
            if ((string) $attributes['status'] !== 'published') {
                return false;
            }
            // نوشته‌ی زمان‌بندی‌شده هنوز منتشر نشده (همان شرط `Post::published()`)
            if (array_key_exists('published_at', $attributes) && $attributes['published_at'] !== null
                && $row->published_at?->isFuture()) {
                return false;
            }

            return true;
        }

        if (array_key_exists('is_active', $attributes)) {
            return (bool) $attributes['is_active'];
        }

        return true;
    }
}
