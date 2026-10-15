<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductAttribute;

/**
 * ابزارک «فیلتر کردن محصولات بر اساس صفت» — دقیقاً همون مفهوم ویجت Filter
 * Products by Attribute (Layered Nav) ووکامرس: مقادیر یک ویژگی واقعی
 * (جدول product_attributes، همون «ویژگی‌های محصول» پنل) که هرکدوم صفحه‌ی
 * فروشگاه رو با `attr[شناسه][]=مقدار` فیلتر می‌کنه — فیلتر واقعی سمت
 * `ShopController::index()`، بدون کوئری موازی.
 *
 * - «نوع نمایش»: `list` ⇒ فهرست لینک (کلیک دوباره روی مقدار فعال = برداشتنش)؛
 *   `dropdown` ⇒ select بومی که با انتخاب، صفحه رو فیلتر می‌کنه (تم فعال
 *   jQuery/select2 نداره — CLAUDE.md باگ باز #۳ — پس فقط یک مقدار در هر بار).
 * - «نوع جستجو»: `and` ⇒ `attr_query[شناسه]=and` (محصول همه‌ی مقادیر انتخاب‌شده
 *   رو داشته باشه)؛ `or` ⇒ بدون پارامتر (رفتار پیش‌فرض/قبلی کنترلر).
 *
 * Honest Gap (RULES.md ۴.۵): ویژگی ناموجود (حذف‌شده) یا ماژول Shop بدون جدول ⇒
 * null (هیچ‌چیز رندر نمی‌شه)؛ مقداری که هیچ محصول منتشرشده‌ای نداره نشون داده
 * نمی‌شه (مگر همین الان فعال باشه، تا قابل برداشتن بمونه) — عیناً «فیلتر امتیاز».
 * شمارش‌ها روی کل محصولات منتشرشده‌ست، نه نتیجه‌ی فیلترهای فعال دیگه.
 */
class WidgetAttributeFilter
{
    /**
     * @param array{attribute?:int|string, display?:string, queryType?:string} $opts
     * @return array{name:string, display:string, items:array<int, array{id:int, label:string, count:int, active:bool, url:string}>, anyUrl:string, hasActive:bool}|null
     */
    public static function build(array $opts = []): ?array
    {
        if (! Schema::hasTable('product_attributes')) {
            return null;
        }
        $attribute = ProductAttribute::with('values')->find((int) ($opts['attribute'] ?? 0));
        if (! $attribute) {
            return null;
        }

        $display = ($opts['display'] ?? 'list') === 'dropdown' ? 'dropdown' : 'list';
        $isAnd = ($opts['queryType'] ?? 'and') !== 'or';
        $attrId = $attribute->id;

        // شمارش واقعی: value_ids هر لینک محصولِ منتشرشده (یک کوئری، بدون JSON SQL)
        $counts = [];
        $links = \Modules\Shop\Models\ProductAttributeProduct::where('attribute_id', $attrId)
            ->whereIn('product_id', Product::where('status', 'published')->whereNotNull('published_at')->select('id'))
            ->get(['value_ids']);
        foreach ($links as $link) {
            foreach (array_unique(array_map('intval', (array) $link->value_ids)) as $vid) {
                $counts[$vid] = ($counts[$vid] ?? 0) + 1;
            }
        }

        $params = request()->except('page');
        $current = array_values(array_unique(array_map('intval', array_filter(
            (array) ($params['attr'][$attrId] ?? []),
            fn ($v) => is_numeric($v)
        ))));
        $hasRoute = Route::has('shop.index');

        // پارامترهای URL با مجموعه‌ی مقادیر جدید همین ویژگی (بقیه‌ی فیلترها دست‌نخورده)
        $urlFor = function (array $valueIds) use ($params, $attrId, $isAnd, $hasRoute): string {
            $p = $params;
            unset($p['attr'][$attrId], $p['attr_query'][$attrId]);
            if ($valueIds) {
                $p['attr'][$attrId] = array_values($valueIds);
                if ($isAnd) {
                    $p['attr_query'][$attrId] = 'and';
                }
            }
            foreach (['attr', 'attr_query'] as $k) {
                if (isset($p[$k]) && empty($p[$k])) {
                    unset($p[$k]);
                }
            }

            return $hasRoute ? route('shop.index', $p) : '#';
        };

        $items = [];
        foreach ($attribute->values as $value) {
            $active = in_array($value->id, $current, true);
            $count = $counts[$value->id] ?? 0;
            if ($count === 0 && ! $active) {
                continue;
            }
            $items[] = [
                'id'     => $value->id,
                'label'  => (string) $value->value,
                'count'  => $count,
                'active' => $active,
                'url'    => $display === 'dropdown'
                    ? $urlFor([$value->id])
                    : $urlFor($active ? array_diff($current, [$value->id]) : array_merge($current, [$value->id])),
            ];
        }

        return [
            'name'      => (string) $attribute->name,
            'display'   => $display,
            'items'     => $items,
            'anyUrl'    => $urlFor([]),
            'hasActive' => ! empty($current),
        ];
    }
}
