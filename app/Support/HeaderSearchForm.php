<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «فرم جستجوی سربرگ» — منبع واحد رندر فرم جستجوی المان «جستجو»ی سربرگ‌ساز،
 * به‌علاوه‌ی جزء «فرم جستجوی سربرگ» در «سرعت و عملکرد ‹ اجزای تأخیر رندر».
 *
 * مصرف‌کننده‌ها:
 *   - المان «جستجو»: bs_render_topbar_element() در app/helpers.php
 *     (آینه‌ی JS: bsHeaderSearchDeferred() در
 *     resources/themes/bootstrap-classic/views/frontend/partials/_header_search_assets.blade.php)
 *   - فرم جستجوی منوی موبایل (بوم خاموش #bsMobileMenu) در header.blade.php تم
 *
 * تأخیر رندر — تصمیم کاربر (۲۰۲۶-۱۰-۰۶): **فقط فرم‌های مخفی** (فرم داخل
 * کشویی المان «جستجو» و فرم داخل منوی موبایل) تا اولین تعامل یا باز شدن
 * کشویی/بوم خاموش داخل <template class="bs-hs-tpl"> می‌مونن. فرم‌های
 * همیشه-دیده‌شده (المان «جستجو» در حالت فرم، و فرم نوار ناوبری پیش‌فرض)
 * عمداً تأخیر نمی‌گیرن: جای خالیِ یک input کاربردی تا اولین تعامل، تجربه‌ی
 * بدی‌ه و لمسِ همون جای خالی فرم رو می‌سازه ولی فوکوسش نمی‌کنه.
 */
class HeaderSearchForm
{
    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ فرم جستجوی سربرگ».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_header_search_form', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * فرم جستجوی المان «جستجو» نوارها — همه‌ی تنظیمات پنل واقعی (قبلاً فقط UI+ذخیره بودن):
     * «فقط محصولات؟» ⇒ جستجو در فروشگاه (shop.index?q=) به‌جای جستجوی کل سایت؛ «انتخاب دسته‌بندی؟» ⇒ دراپ‌داون
     * دسته‌های محصول (?category=)؛ «جستجو ایجکس؟» ⇒ نتایج زنده زیر ورودی (/_bsc/search، «تعداد»/«بدون تصویر»/
     * «نگهدارنده» = آیکون آیتم‌های بدون تصویر). پیش‌فرض‌ها همون پیش‌فرض‌های پنل (defaultSearchFields).
     * آینه‌ی JS: bscSearchFormHtml() در layouts/app.blade.php قالب.
     *
     * @param  array<string, mixed>  $item
     */
    public static function elementForm(array $item): string
    {
        $title = trim((string) ($item['searchTitle'] ?? '')) ?: 'جستجو...';
        $products = self::productsOnly($item);
        $ajax = (bool) ($item['ajaxSearch'] ?? true);
        $cat = $products && (bool) ($item['categorySelect'] ?? true) ? self::categorySelect() : '';
        $live = $ajax
            ? ' data-bsc-live="1" data-products="' . ($products ? '1' : '0') . '" data-count="' . self::ajaxCount($item) . '" data-noimg="' . (! empty($item['noImage']) ? '1' : '0') . '" data-ph="' . e(trim((string) ($item['placeholderIcon'] ?? ''))) . '"'
            : '';

        return '<form action="' . e(self::action($products)) . '" method="GET" class="bsc-el-search-box d-flex align-items-center gap-1" role="search"' . $live . '>'
            . '<span class="bsc-el-search-input-icon"><i class="fa-solid fa-magnifying-glass"></i></span>'
            . $cat
            . '<input type="search" name="q" class="form-control form-control-sm bsc-el-search-input" placeholder="' . e($title) . '"' . ($ajax ? ' autocomplete="off"' : '') . '>'
            . ($ajax ? '<div class="dropdown-menu bsc-el-search-results"></div>' : '')
            . '</form>';
    }

    /**
     * «آیتم‌های پرطرفدار» + «عنوان پرطرفدار» (نوع آبشاری/تمام صفحه) — لینک جستجوی هر عبارت؛ «استایل پرطرفدارها» ⇒ قرص.
     *
     * @param  array<string, mixed>  $item
     */
    public static function trending(array $item): string
    {
        $terms = array_values(array_filter(array_map('trim', explode(',', str_replace('،', ',', (string) ($item['trendItems'] ?? ''))))));
        if ($terms === []) {
            return '';
        }
        $action = self::action(self::productsOnly($item));
        $cls = ! empty($item['trendingStyling']) ? 'btn btn-sm btn-light rounded-pill' : 'small';
        $title = trim((string) ($item['trendTitle'] ?? '')) ?: 'جستجوهای پرطرفدار';
        $html = '<div class="bsc-el-search-trend d-flex flex-wrap align-items-center gap-2 mt-2"><span class="bsc-el-search-trend-title small text-muted">' . e($title) . '</span>';
        foreach ($terms as $t) {
            $html .= '<a class="bsc-el-search-trend-item ' . $cls . '" href="' . e($action . '?q=' . rawurlencode($t)) . '">' . e($t) . '</a>';
        }

        return $html . '</div>';
    }

    /**
     * «فقط محصولات؟» (پیش‌فرض روشن) — فقط وقتی ماژول فروشگاه فعاله.
     *
     * @param  array<string, mixed>  $item
     */
    public static function productsOnly(array $item): bool
    {
        return (bool) ($item['onlyProducts'] ?? true) && function_exists('module_active') && module_active('shop') && \Illuminate\Support\Facades\Route::has('shop.index');
    }

    /**
     * مقصد فرم: فروشگاه یا جستجوی کل سایت.
     */
    public static function action(bool $products): string
    {
        return $products ? route('shop.index') : route('search');
    }

    /**
     * «تعداد» نتایج زنده (پیش‌فرض ۵، حداکثر ۲۰).
     *
     * @param  array<string, mixed>  $item
     */
    public static function ajaxCount(array $item): int
    {
        $n = (int) ($item['ajaxCount'] ?? 0);

        return $n > 0 ? min($n, 20) : 5;
    }

    /**
     * دسته‌های فعال سطح ۱ محصول ([{slug,name}]) — منبع دراپ‌داون و آینه‌ی JS (BSC_SEARCH_CATEGORIES).
     *
     * @return array<int, array{slug: string, name: string}>
     */
    public static function categories(): array
    {
        if (! function_exists('module_active') || ! module_active('shop')) {
            return [];
        }
        try {
            // ستون‌های is_active/order_column فقط در migration ماژول فروشگاه هستن؛ جدول قدیمی هسته (id/name/slug/
            // description/parent_id) اون‌ها رو نداره ⇒ فقط اگه وجود دارن استفاده می‌شن
            $schema = \Illuminate\Support\Facades\Schema::getColumnListing('product_categories');
            $q = \Modules\Shop\Models\ProductCategory::query()->whereNull('parent_id');
            if (in_array('is_active', $schema, true)) {
                $q->where('is_active', true);
            }
            if (in_array('order_column', $schema, true)) {
                $q->orderBy('order_column');
            }

            return $q->orderBy('name')->get(['slug', 'name'])
                ->map(fn ($c) => ['slug' => (string) $c->slug, 'name' => (string) $c->name])->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * دراپ‌داون «انتخاب دسته‌بندی» (پارامتر category همون فیلتر فروشگاه)؛ '' وقتی دسته‌ای نیست.
     */
    private static function categorySelect(): string
    {
        $cats = self::categories();
        if ($cats === []) {
            return '';
        }
        $html = '<select name="category" class="form-select form-select-sm bsc-el-search-cat" aria-label="دسته‌بندی"><option value="">همه‌ی دسته‌ها</option>';
        foreach ($cats as $c) {
            $html .= '<option value="' . e($c['slug']) . '">' . e($c['name']) . '</option>';
        }

        return $html . '</select>';
    }

    /**
     * نتایج زنده (/_bsc/search): محصولات (و در حالت «همه‌ی سایت» نوشته‌ها هم)، هر ردیف تصویر یا آیکون «نگهدارنده»
     * (کاشی «آیکون پست‌ها»)، با «مشاهده‌ی همه‌ی نتایج».
     */
    public static function results(string $q, bool $products, int $count, bool $noImage, string $placeholder, string $category = ''): string
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) {
            return '';
        }
        $count = max(1, min($count, 20));
        $rows = [];
        try {
            if (function_exists('module_active') && module_active('shop')) {
                $pq = \Modules\Shop\Models\Product::published()->where('title', 'like', '%' . $q . '%');
                if ($products && $category !== '') {
                    $pq->whereHas('categories', fn ($c) => $c->where('product_categories.slug', $category));
                }
                foreach ($pq->latest('id')->limit($count)->get() as $p) {
                    $rows[] = ['url' => \Illuminate\Support\Facades\Route::has('shop.show') ? route('shop.show', $p->slug) : '#', 'title' => (string) $p->title,
                        'img' => (string) ($p->main_image_url ?? ''), 'meta' => number_format((int) $p->price) . ' تومان'];
                }
            }
            if (! $products && count($rows) < $count) {
                foreach (\App\Models\Post::published()->where('title', 'like', '%' . $q . '%')->latest('id')->limit($count - count($rows))->get() as $p) {
                    $rows[] = ['url' => route('blog.show', $p->slug), 'title' => (string) $p->title,
                        'img' => $p->featured_image ? asset('storage/' . $p->featured_image) : '', 'meta' => ''];
                }
            }
        } catch (\Throwable $e) {
            $rows = [];
        }
        if ($rows === []) {
            return '<div class="bsc-el-search-empty small text-muted px-3 py-2">نتیجه‌ای پیدا نشد</div>';
        }
        $ph = $placeholder !== '' ? $placeholder : 'fa-regular fa-file-lines';
        $html = '';
        foreach ($rows as $r) {
            $thumb = $noImage ? '' : ($r['img'] !== '' ? '<img class="bsc-el-search-thumb" src="' . e($r['img']) . '" alt="">' : '<i class="' . e($ph) . ' bsc-el-search-post-icon" aria-hidden="true"></i>');
            $html .= '<a class="dropdown-item d-flex align-items-center gap-2 bsc-el-search-result" href="' . e($r['url']) . '">' . $thumb
                . '<span class="text-truncate flex-grow-1">' . e($r['title']) . '</span>'
                . ($r['meta'] !== '' ? '<small class="text-muted flex-shrink-0">' . e($r['meta']) . '</small>' : '') . '</a>';
        }
        $all = self::action($products) . '?q=' . rawurlencode($q) . ($products && $category !== '' ? '&category=' . rawurlencode($category) : '');

        return $html . '<div class="dropdown-divider"></div><a class="dropdown-item small text-center bsc-el-search-all" href="' . e($all) . '">مشاهده‌ی همه‌ی نتایج</a>';
    }

    /**
     * یک فرم «مخفی» (داخل کشویی/بوم خاموش): وقتی تأخیر روشنه داخل template.
     *
     * @param  string  $formHtml  HTML کامل فرم
     */
    public static function hidden(string $formHtml): string
    {
        return self::delayEnabled() ? '<template class="bs-hs-tpl">' . $formHtml . '</template>' : $formHtml;
    }
}
