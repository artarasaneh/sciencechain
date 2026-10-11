<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Support\Collection;

/**
 * ابزارک «دسته‌ها» — دقیقاً مثل ویجت Categories خودِ وردپرس: فهرست واقعی
 * دسته‌بندی‌های وبلاگ (همون `App\Models\Category`ای که ابزارک «ابر برچسب»
 * هم برای taxonomy=category ازش استفاده می‌کنه)، با شمارش واقعی نوشته‌های
 * منتشرشده و پشتیبانی واقعی از سلسله‌مراتب (`Category::parent_id`).
 *
 * تفسیر گزارش‌شده (نه حدس): عیناً همون قاعده‌ی تثبیت‌شده‌ی «ابر برچسب»/
 * «بایگانی‌ها» — دسته‌ای که هیچ نوشته‌ی منتشرشده‌ای نداره اصلاً رندر
 * نمی‌شه (RULES.md ۴.۵). در حالت سلسله‌مراتب، اگه والدِ یک دسته‌ی
 * «قابل‌نمایش» خودش خالیه (صفر نوشته) و بنابراین حذف می‌شه، آن دسته به
 * نزدیک‌ترین نیای **قابل‌نمایش** (یا ریشه، اگه هیچ‌کدوم نبود) منتقل
 * می‌شه — تا درخت هیچ‌وقت یک «گره مُرده»ی خالی نشون نده.
 */
class WidgetCategories
{
    /**
     * @return Collection<int, array{id:int, name:string, slug:string, count:int, depth:int}>
     */
    public static function build(bool $hierarchy): Collection
    {
        $all = Category::active()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->orderBy('order_column')
            ->get();

        $visible = $all->filter(fn ($c) => $c->posts_count > 0)->keyBy('id');

        if (! $hierarchy) {
            return $visible->values()->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'count' => $c->posts_count,
                'depth' => 0,
            ])->values();
        }

        $byId = $all->keyBy('id');

        $nearestVisibleAncestorId = function (?int $parentId) use (&$nearestVisibleAncestorId, $byId, $visible): ?int {
            if ($parentId === null || ! $byId->has($parentId)) {
                return null;
            }
            if ($visible->has($parentId)) {
                return $parentId;
            }

            return $nearestVisibleAncestorId($byId[$parentId]->parent_id);
        };

        $childrenOf = [];
        foreach ($visible as $cat) {
            $effectiveParent = $nearestVisibleAncestorId($cat->parent_id) ?? 0;
            $childrenOf[$effectiveParent][] = $cat;
        }

        $result = [];
        $walk = function (int $parentKey, int $depth) use (&$walk, &$result, $childrenOf) {
            foreach ($childrenOf[$parentKey] ?? [] as $cat) {
                $result[] = [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'slug' => $cat->slug,
                    'count' => $cat->posts_count,
                    'depth' => $depth,
                ];
                $walk($cat->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return collect($result);
    }
}
