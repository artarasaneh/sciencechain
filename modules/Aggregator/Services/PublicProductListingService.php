<?php

namespace Modules\Aggregator\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Aggregator\Models\AggRawProduct;

/**
 * فاز ۰۷b — منطق مشترک گروه‌بندی canonical + نماینده + فیلتر قیمت +
 * مرتب‌سازی + صفحه‌بندی بین PublicCatalogController (/products) و
 * PublicCategoryController (/product-categories/{slug}). قبلاً این منطق
 * عیناً در هر دو کنترلر جداگانه نوشته شده بود (فاز ۰۷)؛ حالا یک‌جا شده تا
 * دو صفحه هرگز از هم واگرا نشوند — همان الزام خود فاز ۰۷ («همان قانون
 * de-duplication بین دو صفحه»)، این‌بار در سطح کد هم رعایت می‌شود نه فقط
 * در رفتار.
 */
class PublicProductListingService
{
    private const PER_PAGE = 24;

    /**
     * @return array{price_min: ?float, price_max: ?float, sort: ?string}
     */
    public function filtersFrom(Request $request): array
    {
        return [
            'price_min' => $request->filled('price_min') ? (float) $request->get('price_min') : null,
            'price_max' => $request->filled('price_max') ? (float) $request->get('price_max') : null,
            'sort'      => $request->get('sort'),
        ];
    }

    /**
     * @param  Builder<AggRawProduct>  $query
     * @param  array{price_min: ?float, price_max: ?float, sort: ?string}  $filters
     */
    public function paginate(Builder $query, array $filters, Request $request): LengthAwarePaginator
    {
        $page = (int) $request->get('page', 1);

        $groups = $this->groupByCanonical($query);

        if ($filters['price_min'] !== null) {
            $groups = $groups->filter(fn ($group) => (float) $group->representative->price >= $filters['price_min']);
        }

        if ($filters['price_max'] !== null) {
            $groups = $groups->filter(fn ($group) => (float) $group->representative->price <= $filters['price_max']);
        }

        // مرتب‌سازی صریح قیمت فقط وقتی کاربر انتخاب کرده override می‌شود؛ در
        // غیر این صورت اولویت پیش‌فرض (created_at نزولی روی نماینده) حفظ می‌شود
        $groups = (match ($filters['sort']) {
            'price_asc'  => $groups->sortBy(fn ($group) => (float) $group->representative->price),
            'price_desc' => $groups->sortByDesc(fn ($group) => (float) $group->representative->price),
            default      => $groups->sortByDesc(fn ($group) => $group->representative->created_at),
        })->values();

        return new LengthAwarePaginator(
            $groups->forPage($page, self::PER_PAGE),
            $groups->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );
    }

    /**
     * فاز ۰۸b — نسخه‌ی مستقل و بدون صفحه‌بندی از homepage: همان قانون
     * de-duplication canonical بالا، بدون فیلتر قیمت/مرتب‌سازی کاربر، فقط
     * $limit گروه آخر بر اساس created_at نماینده (نزولی). مسیر کد کاملاً
     * جدا از paginate() نگه داشته شده تا تغییر آینده در یکی، دیگری را لمس نکند.
     *
     * @param  Builder<AggRawProduct>  $query
     * @return Collection<int, object{representative: AggRawProduct, member_count: int}>
     */
    public function latest(Builder $query, int $limit): Collection
    {
        return $this->groupByCanonical($query)
            ->sortByDesc(fn ($group) => $group->representative->created_at)
            ->values()
            ->take($limit);
    }

    /**
     * @param  Builder<AggRawProduct>  $query
     * @return Collection<int|string, object{representative: AggRawProduct, member_count: int}>
     */
    private function groupByCanonical(Builder $query): Collection
    {
        return $query->get()
            ->groupBy(fn (AggRawProduct $p) => $p->canonical_product_id ?? 'raw-' . $p->id)
            ->map(fn ($members) => (object) [
                // فروشگاه اصلی همیشه به‌عنوان نماینده‌ی گروه اولویت دارد؛ در
                // غیر این صورت اولین رکورد بر اساس id (فاز ۳)
                'representative' => $members->sortBy(fn (AggRawProduct $p) => [$p->site->is_primary_store ? 0 : 1, $p->id])->first(),
                'member_count'   => $members->count(),
            ]);
    }
}
