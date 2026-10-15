<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Modules\Shop\Models\ProductAttributeValue;

/**
 * ابزارک «فیلترهای فعال محصول» — دقیقاً همون مفهوم ویجت Active Product
 * Filters خودِ ووکامرس: فهرست فیلترهایی که همین الان روی صفحه‌ی فروشگاه
 * اعمال شدن، هرکدوم یک لینک که فقط همون فیلتر رو برمی‌داره (بقیه‌ی
 * پارامترها حفظ می‌شن).
 *
 * تفسیر گزارش‌شده، نه حدس: فقط فیلترهایی که `ShopController::index()`
 * واقعاً اعمال می‌کنه و ابزارک/فرم فیلتر واقعی دارن شمرده می‌شن —
 * `price_min`/`price_max` («فیلتر بر اساس قیمت»)، `min_rating` («فیلتر بر
 * اساس امتیاز»)، `attr[..][]` (ویژگی‌های سایدبار فروشگاه) و `in_stock`
 * («فقط کالاهای موجود» سایدبار). دسته/برند/جستجو (`category`/`brand`/`q`)
 * عیناً مثل ووکامرس «زمینه‌ی صفحه»ان نه فیلتر لایه‌ای، پس اینجا نیستن.
 *
 * Honest Gap (RULES.md ۴.۵): وقتی هیچ فیلتری فعال نیست، فهرست خالیه و
 * چیزی رندر نمی‌شه (ووکامرس هم در این حالت ویجت رو نشون نمی‌ده). مقدار
 * ویژگیِ ناموجود (شناسه‌ی جعلی در URL) برچسب ساختگی نمی‌گیره، حذف می‌شه.
 */
class WidgetActiveProductFilters
{
    /**
     * @return Collection<int, array{label:string, url:string}>
     */
    public static function build(): Collection
    {
        $request = request();
        $hasRoute = Route::has('shop.index');
        $params = $request->except('page');
        $url = fn (array $p) => $hasRoute ? route('shop.index', $p) : '#';

        $items = collect();

        // ویژگی‌ها: هر مقدار انتخاب‌شده یک آیتم جدا (مثل ووکامرس)
        $attr = array_filter((array) $request->query('attr', []));
        $valueIds = collect($attr)->flatten()->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (int) $v)->unique();
        $values = $valueIds->isEmpty()
            ? collect()
            : ProductAttributeValue::with('attribute')->whereIn('id', $valueIds)->get()->keyBy('id');
        foreach ($attr as $attributeId => $ids) {
            foreach ((array) $ids as $valueId) {
                $value = $values->get((int) $valueId);
                if (! $value || (int) $value->attribute_id !== (int) $attributeId) {
                    continue;
                }
                $p = $params;
                $p['attr'][$attributeId] = array_values(array_filter(
                    (array) $p['attr'][$attributeId],
                    fn ($v) => (int) $v !== (int) $valueId
                ));
                if (empty($p['attr'][$attributeId])) {
                    // «نوع جستجو»ی همون ویژگی (attr_query، ابزارک «فیلتر بر اساس صفت») هم بی‌معنی می‌شه
                    unset($p['attr'][$attributeId], $p['attr_query'][$attributeId]);
                }
                foreach (['attr', 'attr_query'] as $k) {
                    if (isset($p[$k]) && empty($p[$k])) {
                        unset($p[$k]);
                    }
                }
                $items->push([
                    'label' => ($value->attribute?->name ? $value->attribute->name . ': ' : '') . $value->value,
                    'url'   => $url($p),
                ]);
            }
        }

        if ($request->filled('price_min')) {
            $items->push([
                'label' => 'حداقل قیمت: ' . number_format(max(0, (int) $request->query('price_min'))),
                'url'   => $url(array_diff_key($params, ['price_min' => 1])),
            ]);
        }
        if ($request->filled('price_max')) {
            $items->push([
                'label' => 'حداکثر قیمت: ' . number_format(max(0, (int) $request->query('price_max'))),
                'url'   => $url(array_diff_key($params, ['price_max' => 1])),
            ]);
        }

        // همون clamp ِ ShopController::index() برای min_rating
        if ($minRating = (int) $request->query('min_rating', 0)) {
            $items->push([
                'label' => 'امتیاز ' . max(1, min(5, $minRating)) . ' و بالاتر',
                'url'   => $url(array_diff_key($params, ['min_rating' => 1])),
            ]);
        }

        if ($request->boolean('in_stock')) {
            $items->push([
                'label' => 'فقط کالاهای موجود',
                'url'   => $url(array_diff_key($params, ['in_stock' => 1])),
            ]);
        }

        return $items;
    }
}
