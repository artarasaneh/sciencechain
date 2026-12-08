<?php

namespace Modules\Translation\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * محدودکردن کوئری‌های سمت سایت به زبان جاری.
 *
 * این یک scope سراسری است و روی **همه‌ی** کوئری‌های آن مدل اثر می‌گذارد — کنترلرهای هسته،
 * ویجت‌های آرت‌منتور، کوئری‌های ماژول فروشگاه، جستجو، فید، نقشه‌ی سایت و هر ماژول دیگری که
 * بعداً اضافه شود. همین دلیل اصلی انتخاب مدل «هر زبان یک رکورد» بود: هیچ ماژولی لازم نیست
 * از وجود چندزبانگی خبر داشته باشد.
 *
 * قاعده: رکورد بدون پیوند = زبان پیش‌فرض (پس محتوای قدیمیِ سایت‌های موجود در زبان پیش‌فرض
 * دیده می‌شود، بدون هیچ migration داده‌ای).
 *
 * خنثی‌سازی در صورت نیاز: `Model::withoutGlobalScope(LocaleScope::class)`.
 */
class LocaleScope implements Scope
{
    /**
     * @param  bool  $fallbackToUnlinked  رکورد بدون زبان در همه‌ی زبان‌ها دیده شود، نه فقط
     *                                    زبان پیش‌فرض (منو و ابزارک — `Translatable::TYPES`)
     */
    public function __construct(private readonly bool $fallbackToUnlinked = false) {}

    /**
     * @param  Builder<Model>  $builder
     * @param  Model  $model
     * @return void
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! Locales::multilingual() || self::offForCurrentRequest()) {
            return;
        }

        self::constrain($builder, Locales::currentCode(), $this->fallbackToUnlinked);
    }

    /**
     * آیا این درخواست یک **پنل مدیریتی** است؟
     *
     * پنل‌ها باید همه‌ی زبان‌ها را ببینند، نه فقط زبان آدرس. `TranslationServiceProvider`
     * هم همین را موقع boot چک می‌کند و اصلاً scope را اضافه نمی‌کند؛ این‌جا دوباره
     * چک می‌شود چون اگر مدل **پیش از** رسیدن درخواست boot شده باشد (تست‌ها،
     * ثبت دوباره‌ی provider، کارگر صف) آن چک با درخواست اشتباهی اجرا شده است.
     *
     * دام واقعی ۲۰۲۶-۱۲-۰۶ (اول در بای‌سل دیده شد): بدون `vendor/*`، فرم ویرایش
     * نسخه‌ی انگلیسی در پنل فروشنده ۴۰۴ می‌داد (route model binding هم از همین scope
     * رد می‌شود).
     *
     * @return bool
     */
    public static function offForCurrentRequest(): bool
    {
        if (! app()->bound('request')) {
            return false;
        }

        $request = app('request');

        return $request->is('admin', 'admin/*')
            || $request->is('vendor', 'vendor/*')
            || $request->is('api/*');
    }

    /**
     * محدودکردن یک کوئری به یک زبان **مشخص** (مستقل از زبان درخواست).
     *
     * جدا از `apply()` درآمد تا جای دیگری هم بتواند همین قاعده را بی‌کپی‌کردن استفاده
     * کند — فهرست‌های ادمین به تفکیک زبان (`AdminListLocale`) دقیقاً همان رکوردهایی را
     * نشان می‌دهند که سمت سایت در آن زبان دیده می‌شوند.
     *
     * @param  Builder<Model>  $builder
     * @param  string  $locale  کد زبان
     * @param  bool  $includeUnlinked  رکورد بدون هیچ پیوندی هم دیده شود (منو/ابزارک)
     * @return void
     */
    public static function constrain(Builder $builder, string $locale, bool $includeUnlinked = false): void
    {
        $model = $builder->getModel();
        $isDefault = $locale === Locales::defaultCode();
        $type = $model->getMorphClass();
        $keyColumn = $model->getTable() . '.' . $model->getKeyName();

        $exists = function (QueryBuilder $sub) use ($type, $keyColumn, $locale): void {
            $sub->selectRaw('1')
                ->from('translation_links')
                ->whereColumn('translation_links.translatable_id', $keyColumn)
                ->where('translation_links.translatable_type', $type)
                ->where('translation_links.locale', $locale);
        };

        $anyLink = function (QueryBuilder $sub) use ($type, $keyColumn): void {
            $sub->selectRaw('1')
                ->from('translation_links')
                ->whereColumn('translation_links.translatable_id', $keyColumn)
                ->where('translation_links.translatable_type', $type);
        };

        $builder->where(function (Builder $q) use ($exists, $anyLink, $isDefault, $includeUnlinked): void {
            $q->whereExists($exists);

            if ($isDefault || $includeUnlinked) {
                // زبان پیش‌فرض: محتوای بدون هیچ پیوندی هم مال خودش است.
                // منو/ابزارک: رکورد بدون زبان در هر زبانی دیده می‌شود (تا با افزودن زبان دوم،
                // منوی فعلی سایت از صفحه‌های آن زبان ناپدید نشود).
                $q->orWhereNotExists($anyLink);
            }
        });
    }
}
