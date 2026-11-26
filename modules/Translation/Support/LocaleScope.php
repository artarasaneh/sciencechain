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
        if (! Locales::multilingual()) {
            return;
        }

        $locale = Locales::currentCode();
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

        $builder->where(function (Builder $q) use ($exists, $anyLink, $isDefault): void {
            $q->whereExists($exists);

            if ($isDefault || $this->fallbackToUnlinked) {
                // زبان پیش‌فرض: محتوای بدون هیچ پیوندی هم مال خودش است.
                // منو/ابزارک: رکورد بدون زبان در هر زبانی دیده می‌شود (تا با افزودن زبان دوم،
                // منوی فعلی سایت از صفحه‌های آن زبان ناپدید نشود).
                $q->orWhereNotExists($anyLink);
            }
        });
    }
}
