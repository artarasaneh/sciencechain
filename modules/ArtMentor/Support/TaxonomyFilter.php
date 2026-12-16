<?php

namespace Modules\ArtMentor\Support;

use App\Support\BuilderRuntime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * ویجت «فیلتر طبقه‌بندی» (taxonomy-filter؛ Taxonomy Filter المنتور پرو) — گام ۶ نقشه‌ی راه، ویجت ۴ از ۱۱
 * (۲۰۲۶-۱۲-۰۹). رفتار از روی دو فیلم پنل فارسی المنتور کاربر بازسازی شده؛ هیچ کد/CSS المنتور.
 *
 * ویجت به یک «شبکه حلقه»ی همان برگه وصل است (content.targetGrid = شناسه‌ی کانتینر شبکه) و فهرست دسته‌ها یا
 * برچسب‌های منبع همان شبکه (نوشته/محصول/پروژه) را نشان می‌دهد؛ کلیک ⇒ شبکه بدون رفرش با همان endpoint صفحه‌بندی
 * AJAX شبکه (PageBuilderController::loopGridWidgetPage) دوباره پر می‌شود و آدرس صفحه (history.replaceState) هم عوض
 * می‌شود تا همان نتیجه با بارگذاری دوباره/اشتراک لینک برگردد.
 *
 * پارامتر آدرس: pbf-{key}-{category|tag}=slug1,slug2 و برای «یا» pbf-{key}-{tax}-op=or (پیش‌فرض «و»)؛ key = هفت حرف
 * از md5 شناسه‌ی شبکه (شناسه‌های ویرایشگر بلندند). سرور فیلتر را در pbRenderLoopGridItems ‹ pbLoopGridQuery اعمال
 * می‌کند (_render_functions.blade.php)؛ تغییر فیلتر شماره‌ی صفحه‌ی شبکه را به ۱ برمی‌گرداند.
 *
 * نقشه‌ی فایل‌ها:
 *  - رندر سایت و کانواس نسخه‌ی ۲: views/widgets/taxonomy-filter.blade.php
 *  - CSS/رفتار سایت: public/css/artmentor/taxonomy-filter.css، public/js/artmentor/taxonomy-filter.js
 *  - پیش‌فرض‌ها و فهرست شبکه‌های ویرایشگر: Resources/js/widgets/taxonomy-filter.js؛ پنل: partials/widget-settings/taxonomy-filter.blade.php
 *  - کانواس: کلیک ⇒ پل ویرایشگر (canvas-v2.js ‹ filterQuery) بخش‌های شبکه و فیلترها را با همین پارامترها دوباره
 *    از سرور می‌گیرد (پیش‌نویس ویرایشگر، نه نسخه‌ی ذخیره‌شده).
 */
final class TaxonomyFilter
{
    /** پیشوند پارامترهای آدرس. */
    public const PREFIX = 'pbf-';

    /** طبقه‌بندی‌های قابل فیلتر (کلید داده و آدرس). */
    public const TAXONOMIES = ['category', 'tag'];

    /** منابع «شبکه حلقه» که طبقه‌بندی دارند (برگه و فهرست دسته‌ها ندارند). */
    public const KINDS = ['posts', 'products', 'projects'];

    /** حداکثر تعداد طبقه‌ی یک پارامتر (آدرس دست‌ساز). */
    private const MAX_TERMS = 30;

    /**
     * برچسب فارسی طبقه‌بندی‌های یک منبع (فیلد «طبقه بندی» پنل؛ نوشته‌ها همان واژه‌های پنل المنتور کاربر).
     *
     * @return array<string, string>
     */
    public static function taxonomyLabels(string $kind): array
    {
        return match ($kind) {
            'posts' => ['category' => 'دسته‌ها', 'tag' => 'برچسب‌ها'],
            'products' => ['category' => 'دسته‌های محصول', 'tag' => 'برچسب‌های محصول'],
            'projects' => ['category' => 'دسته‌های پروژه', 'tag' => 'برچسب‌های پروژه'],
            default => [],
        };
    }

    /**
     * برچسب‌های فهرست‌های پنل (و تست‌ها).
     *
     * @return array<string, array<string, string>>
     */
    public static function labels(): array
    {
        return [
            'direction' => ['horizontal' => 'افقی', 'vertical' => 'عمودی'],
            'logic' => ['and' => 'و', 'or' => 'یا'],
            'scroll' => ['off' => 'غیرفعال', 'on' => 'فعال'],
            'depth' => ['1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶'],
        ];
    }

    /**
     * کلید کوتاه شبکه در آدرس.
     */
    public static function key(string $gridId): string
    {
        return substr(md5($gridId), 0, 7);
    }

    /**
     * نام پارامتر آدرس یک طبقه‌بندی.
     */
    public static function param(string $gridId, string $tax): string
    {
        return self::PREFIX . self::key($gridId) . '-' . $tax;
    }

    /**
     * کانتینر «شبکه حلقه» با این شناسه در برگه‌ای که الان رندر می‌شود (کانواس: پیش‌نویس ویرایشگر —
     * PageRenderer::boot آن را در pb_page_containers می‌گذارد).
     *
     * @return array<string, mixed>|null
     */
    public static function grid(string $gridId): ?array
    {
        if ($gridId === '' || ! function_exists('pbFindLoopGridContainer')) {
            return null;
        }
        $containers = request()->attributes->get('pb_page_containers');
        if (! is_array($containers)) {
            $page = request()->attributes->get('pb_current_page');
            $containers = is_object($page) ? (array) ($page->config['containers'] ?? []) : [];
        }

        return pbFindLoopGridContainer($containers, $gridId);
    }

    /**
     * نوع محتوای شبکه (posts|products|projects) یا '' وقتی طبقه‌بندی ندارد.
     *
     * @param  array<string, mixed>  $grid
     */
    public static function kind(array $grid): string
    {
        $loopGrid = (array) ($grid['loopGrid'] ?? []);
        $kind = function_exists('pbLoopGridResolvedSource') ? pbLoopGridResolvedSource($loopGrid) : (string) ($loopGrid['source'] ?? 'posts');

        return in_array($kind, self::KINDS, true) ? $kind : '';
    }

    /**
     * فیلترهای فعال یک شبکه از آدرس درخواست.
     *
     * @return array<string, array{terms: list<string>, op: string}>
     */
    public static function active(string $gridId): array
    {
        if ($gridId === '') {
            return [];
        }
        $out = [];
        foreach (self::TAXONOMIES as $tax) {
            $name = self::param($gridId, $tax);
            $raw = request()->query($name);
            if (! is_string($raw) || trim($raw) === '') {
                continue;
            }
            $terms = array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)), fn ($s) => $s !== '')));
            if (! $terms) {
                continue;
            }
            $out[$tax] = [
                'terms' => array_slice($terms, 0, self::MAX_TERMS),
                'op' => request()->query($name . '-op') === 'or' ? 'or' : 'and',
            ];
        }

        return $out;
    }

    /**
     * فیلترها را روی کوئری شبکه اعمال می‌کند. «یا» ⇒ یکی از طبقه‌ها؛ «و» ⇒ همه‌ی طبقه‌ها؛ دسته‌ی والد زیردسته‌هایش را هم
     * در بر می‌گیرد (مثل آرشیو دسته‌ی سایت). طبقه‌ی ناشناخته (نامک حذف‌شده) نادیده گرفته می‌شود.
     *
     * @param  Builder  $q
     * @param  array<string, array{terms: list<string>, op: string}>  $filters
     */
    public static function apply($q, string $kind, array $filters): void
    {
        if (! in_array($kind, self::KINDS, true)) {
            return;
        }
        foreach ($filters as $tax => $f) {
            if (! in_array($tax, self::TAXONOMIES, true)) {
                continue;
            }
            $groups = self::idGroups($kind, $tax, (array) ($f['terms'] ?? []));
            if (! $groups) {
                continue;
            }
            if (($f['op'] ?? 'and') === 'or') {
                self::constrain($q, $kind, $tax, array_values(array_unique(array_merge(...$groups))));
            } else {
                foreach ($groups as $ids) {
                    self::constrain($q, $kind, $tax, $ids);
                }
            }
        }
    }

    /**
     * فهرست طبقه‌های ویجت به ترتیب درخت (والد، سپس فرزندانش).
     *
     * @param  array{showEmpty?: bool, children?: bool, depth?: int, limit?: int}  $opt
     * @return list<array{slug: string, name: string, depth: int}>
     */
    public static function terms(string $kind, string $tax, array $opt = []): array
    {
        $model = self::model($kind, $tax);
        if ($model === null) {
            return [];
        }
        $hier = self::hierarchical($kind, $tax);
        $q = $model::query();
        if ($tax === 'category') {
            $q->where('is_active', true); // هر سه جدول دسته ستون is_active دارند؛ برچسب‌ها ندارند
        }
        $q->withCount([self::itemsRelation($kind, $tax) . ' as pb_items' => fn ($r) => $r->published()]);
        $tax === 'category' ? $q->orderBy('order_column')->orderBy('name') : $q->orderBy('name');
        $rows = $q->get();

        // شمار هر طبقه با زیرطبقه‌هایش (پنهان کردن «موارد خالی» دسته‌ی والدی که فقط زیردسته‌اش مطلب دارد را پنهان نکند)
        $byId = [];
        foreach ($rows as $r) {
            $byId[$r->id] = ['slug' => (string) $r->slug, 'name' => (string) $r->name, 'parent' => $hier ? ($r->parent_id ?: null) : null, 'count' => (int) $r->pb_items, 'kids' => []];
        }
        $roots = [];
        foreach ($byId as $id => $node) {
            $p = $node['parent'];
            if ($p !== null && isset($byId[$p])) {
                $byId[$p]['kids'][] = $id;
            } else {
                $roots[] = $id;
            }
        }
        $total = function (int $id, array $seen = []) use (&$total, &$byId): int {
            if (isset($seen[$id])) {
                return 0;
            }
            $seen[$id] = true;
            $n = $byId[$id]['count'];
            foreach ($byId[$id]['kids'] as $k) {
                $n += $total($k, $seen);
            }

            return $n;
        };

        $showEmpty = ! empty($opt['showEmpty']);
        $maxDepth = ! empty($opt['children']) ? max(1, min(6, (int) ($opt['depth'] ?? 1))) : 0;
        $limit = max(0, (int) ($opt['limit'] ?? 0));
        $out = [];
        $walk = function (array $ids, int $depth, array $seen) use (&$walk, &$out, &$byId, $total, $showEmpty, $maxDepth): void {
            foreach ($ids as $id) {
                if (isset($seen[$id])) {
                    continue;
                }
                if (! $showEmpty && $total($id) === 0) {
                    continue;
                }
                $out[] = ['slug' => $byId[$id]['slug'], 'name' => $byId[$id]['name'], 'depth' => $depth];
                if ($depth < $maxDepth) {
                    $walk($byId[$id]['kids'], $depth + 1, $seen + [$id => true]);
                }
            }
        };
        $walk($roots, 0, []);

        return $limit > 0 ? array_slice($out, 0, $limit) : $out;
    }

    /**
     * CSS/JS ویجت — یک‌بار در هر صفحه.
     */
    public static function assets(): string
    {
        $attrs = request()->attributes;
        if ($attrs->get('pb_tf_assets')) {
            return '';
        }
        $attrs->set('pb_tf_assets', true);
        $a = fn (string $p) => e(BuilderRuntime::asset($p));

        return '<link rel="stylesheet" href="' . $a('css/artmentor/taxonomy-filter.css') . '">'
             . '<script src="' . $a('js/artmentor/taxonomy-filter.js') . '" defer></script>';
    }

    // ── داخلی ─────────────────────────────────────────────────────────────

    /**
     * مدل طبقه‌بندی.
     *
     * @return class-string<Model>|null
     */
    private static function model(string $kind, string $tax): ?string
    {
        $map = [
            'posts' => ['category' => \App\Models\Category::class, 'tag' => \App\Models\Tag::class],
            'products' => ['category' => \Modules\Shop\Models\ProductCategory::class, 'tag' => \Modules\Shop\Models\ProductTag::class],
            'projects' => ['category' => \App\Models\ProjectCategory::class, 'tag' => \App\Models\ProjectTag::class],
        ];
        $cls = $map[$kind][$tax] ?? null;

        return ($cls !== null && class_exists($cls)) ? $cls : null;
    }

    /** دسته‌های نوشته و محصول درختی‌اند (parent_id)؛ دسته‌ی پروژه و برچسب‌ها تخت. */
    private static function hierarchical(string $kind, string $tax): bool
    {
        return $tax === 'category' && in_array($kind, ['posts', 'products'], true);
    }

    /** رابطه‌ی طبقه ⇒ آیتم‌ها (برای شمار منتشرشده‌ها). */
    private static function itemsRelation(string $kind, string $tax): string
    {
        return match ($kind) {
            'products' => 'products',
            'projects' => 'projects',
            default => 'posts',
        };
    }

    /**
     * هر نامک ⇒ شناسه‌های خودش و (برای دسته‌های درختی) همه‌ی زیرشاخه‌هایش.
     *
     * @param  list<string>  $slugs
     * @return list<list<int>>
     */
    private static function idGroups(string $kind, string $tax, array $slugs): array
    {
        $model = self::model($kind, $tax);
        $slugs = array_values(array_filter(array_map('strval', $slugs), fn ($s) => $s !== ''));
        if ($model === null || ! $slugs) {
            return [];
        }
        $found = $model::query()->whereIn('slug', $slugs)->pluck('id', 'slug')->all();
        if (! $found) {
            return [];
        }
        $children = [];
        if (self::hierarchical($kind, $tax)) {
            foreach ($model::query()->whereNotNull('parent_id')->get(['id', 'parent_id']) as $r) {
                $children[(int) $r->parent_id][] = (int) $r->id;
            }
        }
        $groups = [];
        foreach ($slugs as $slug) {
            if (! isset($found[$slug])) {
                continue;
            }
            $ids = [];
            $stack = [(int) $found[$slug]];
            while ($stack) {
                $id = array_pop($stack);
                if (isset($ids[$id])) {
                    continue;
                }
                $ids[$id] = true;
                foreach ($children[$id] ?? [] as $k) {
                    $stack[] = $k;
                }
            }
            $groups[] = array_keys($ids);
        }

        return $groups;
    }

    /**
     * شرط «یکی از این شناسه‌ها».
     *
     * @param  Builder  $q
     * @param  list<int>  $ids
     */
    private static function constrain($q, string $kind, string $tax, array $ids): void
    {
        if ($kind === 'posts' && $tax === 'category') {
            $q->whereIn('category_id', $ids);
        } elseif ($kind === 'projects' && $tax === 'category') {
            $q->whereIn('project_category_id', $ids);
        } elseif ($kind === 'products' && $tax === 'category') {
            $q->whereHas('categories', fn ($c) => $c->whereIn('product_categories.id', $ids));
        } else {
            $table = ['posts' => 'tags', 'products' => 'product_tags', 'projects' => 'project_tags'][$kind];
            $q->whereHas('tags', fn ($t) => $t->whereIn($table . '.id', $ids));
        }
    }
}
