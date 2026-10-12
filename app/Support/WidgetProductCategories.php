<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Modules\Shop\Models\ProductCategory;

/**
 * ابزارک «دسته‌های محصولات» — دقیقاً مثل ویجت Product Categories خودِ
 * ووکامرس (معادل ماژول Shop این پروژه): فهرست واقعی
 * `Modules\Shop\Models\ProductCategory` (همون مدلی که ابزارک «ابر برچسب»
 * هم برای taxonomy=product_category ازش استفاده می‌کنه)، با
 * سلسله‌مراتب واقعی (`parent_id`)، شمارش واقعی محصولات منتشرشده، و —
 * برخلاف ابزارک خواهرش «دسته‌ها» — همه‌ی این رفتارها از طریق چک‌باکس
 * واقعی قابل کنترلن (نه هاردکد RULES.md ۴.۵):
 *
 * - «عدم نمایش دسته‌های خالی» (hideEmpty): پیش‌فرض خاموش (طبق عکس
 *   مرجع) — یعنی برخلاف ابزارک «دسته‌ها»، اینجا دسته‌ی بدون محصول هم
 *   به‌صورت پیش‌فرض نشون داده می‌شه (چون صفحه‌ی واقعی `shop.category`
 *   برای هر دسته‌ای وجود داره، حتی خالی — پس این «جعل داده» نیست).
 * - «سلسله مراتب را نشان بده» (hierarchy): همون الگوی re-homing ابزارک
 *   «دسته‌ها» وقتی hideEmpty هم فعاله (اگه غیرفعاله، چیزی برای
 *   re-home کردن نیست، درخت واقعی دست‌نخورده می‌مونه).
 * - «بیشترین عمق» (maxDepth): ۰/خالی = بدون محدودیت؛ در غیر این صورت
 *   فقط عمق‌های کوچیک‌تر از maxDepth نشون داده می‌شن (۱ = فقط ریشه‌ها).
 * - «فقط زیرمجموعه‌های دسته فعلی» (currentChildrenOnly): تفسیر
 *   گزارش‌شده (نه حدس) — «دسته‌ی فعلی» فقط وقتی معنی داره که همین
 *   درخواست واقعاً روی صفحه‌ی یک دسته (`route('shop.category', slug)`)
 *   باشه؛ در غیر این صورت (چون ابزارک می‌تونه روی هر صفحه‌ای مثل فوتر
 *   سراسری ظاهر بشه) طبق رفتار واقعیِ افزونه‌های مشابه، این قید نادیده
 *   گرفته می‌شه و فهرست کامل عادی نشون داده می‌شه — نه این‌که هیچی رندر
 *   نشه یا یک دسته‌ی حدسی انتخاب بشه.
 */
class WidgetProductCategories
{
    /**
     * @param array{sortBy?:string, hierarchy?:bool, hideEmpty?:bool, currentChildrenOnly?:bool, maxDepth?:int, currentCategorySlug?:?string} $opts
     * @return Collection<int, array{id:int, name:string, slug:string, count:int, depth:int}>
     */
    public static function build(array $opts = []): Collection
    {
        $sortBy = $opts['sortBy'] ?? 'name';
        $hierarchy = (bool) ($opts['hierarchy'] ?? false);
        $hideEmpty = (bool) ($opts['hideEmpty'] ?? false);
        $currentChildrenOnly = (bool) ($opts['currentChildrenOnly'] ?? false);
        $maxDepth = (int) ($opts['maxDepth'] ?? 0);

        $query = ProductCategory::active()->withCount(['products' => fn ($q) => $q->published()]);
        $query = $sortBy === 'custom' ? $query->orderBy('order_column') : $query->orderBy('name');
        $all = $query->get();

        $rootParentId = null;
        if ($currentChildrenOnly) {
            $currentId = self::currentCategoryId($opts['currentCategorySlug'] ?? null, $all);
            if ($currentId !== null) {
                $rootParentId = $currentId;
            }
        }

        $visibleAll = $hideEmpty ? $all->filter(fn ($c) => $c->products_count > 0) : $all;
        $visible = $visibleAll->keyBy('id');
        $byId = $all->keyBy('id');

        if (! $hierarchy) {
            $flat = $rootParentId === null
                ? $visible->values()
                : $visible->values()->filter(fn ($c) => self::isDescendantOf($c->id, $rootParentId, $byId));

            return $flat->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug,
                'count' => $c->products_count, 'depth' => 0,
            ])->values();
        }

        $nearestVisibleAncestorId = function (?int $parentId) use (&$nearestVisibleAncestorId, $byId, $visible, $rootParentId): ?int {
            if ($parentId === null || $parentId === $rootParentId || ! $byId->has($parentId)) {
                return null;
            }
            if ($visible->has($parentId)) {
                return $parentId;
            }

            return $nearestVisibleAncestorId($byId[$parentId]->parent_id);
        };

        $childrenOf = [];
        foreach ($visible as $cat) {
            if ($rootParentId !== null && ! self::isDescendantOf($cat->id, $rootParentId, $byId)) {
                continue;
            }
            $effectiveParent = $nearestVisibleAncestorId($cat->parent_id) ?? 0;
            $childrenOf[$effectiveParent][] = $cat;
        }

        $result = [];
        $walk = function (int $parentKey, int $depth) use (&$walk, &$result, $childrenOf, $maxDepth) {
            if ($maxDepth > 0 && $depth >= $maxDepth) {
                return;
            }
            foreach ($childrenOf[$parentKey] ?? [] as $cat) {
                $result[] = [
                    'id' => $cat->id, 'name' => $cat->name, 'slug' => $cat->slug,
                    'count' => $cat->products_count, 'depth' => $depth,
                ];
                $walk($cat->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return collect($result);
    }

    private static function currentCategoryId(?string $slugOverride, Collection $all): ?int
    {
        $slug = $slugOverride;
        if ($slug === null) {
            $route = request()?->route();
            if (! $route || $route->getName() !== 'shop.category') {
                return null;
            }
            $slug = $route->parameter('slug');
        }
        if (! $slug) {
            return null;
        }

        return $all->firstWhere('slug', $slug)?->id;
    }

    private static function isDescendantOf(int $categoryId, int $ancestorId, Collection $byId): bool
    {
        $cursor = $byId->get($categoryId)?->parent_id;
        while ($cursor !== null) {
            if ($cursor === $ancestorId) {
                return true;
            }
            $cursor = $byId->get($cursor)?->parent_id;
        }

        return false;
    }
}
