@extends('frontend.layouts.theme')

@section('title', ($category?->name ?? 'فروشگاه') . ' | ' . bs_site_title())

@section('content')
@php
    // تنظیمات «فروشگاه ‹ تنظیمات بایگانی» از پنل Customizer قالب بوت‌استرپ
    $bsShopCols = (int) \App\Models\Setting::get('bootstrap_theme_shop_archive_columns', '3');
    $bsShopCols = in_array($bsShopCols, [2, 3, 4, 5, 6, 8], true) ? $bsShopCols : 3;
    // «نوع عنوان»: فقط disabled اثر دارد (حذف راهنمای مسیر و عنوان)؛ بقیه‌ی حالت‌ها = پیش‌فرض
    // «نوار دسته‌بندی‌ها»: disabled یا type-1..5 (هر ۵ طرح در DOM هستند؛ فقط انتخاب‌شده دیده می‌شود تا پیش‌نمایش زنده ممکن باشد)
    $bsCatBar = \App\Models\Setting::get('bootstrap_theme_shop_archive_category_bar', 'type-2');
    $bsCatBar = in_array($bsCatBar, ['disabled', 'type-1', 'type-2', 'type-3', 'type-4', 'type-5'], true) ? $bsCatBar : 'type-2';
    $bsCatItems = collect([['name' => 'همه محصولات', 'url' => route('shop.index'), 'active' => !$category, 'image' => null, 'icon' => 'fa-solid fa-store']])
        ->concat($categories->map(fn ($c) => ['name' => $c->name, 'url' => \App\Support\Permalinks::productCategoryUrl($c->slug), 'active' => $category?->id === $c->id, 'image' => $c->image ? asset('storage/' . $c->image) : null, 'icon' => 'fa-solid fa-tag']));
    // بج‌های «حراج»/«جدید» — از تنظیمات «فروشگاه ‹ تنظیمات بایگانی»
    $bsSaleBadgeMode = \App\Models\Setting::get('bootstrap_theme_shop_archive_sale_badge', 'text-percent');
    $bsNewBadgeOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_archive_new_badge_enabled', true), FILTER_VALIDATE_BOOLEAN);
    $bsNewBadgeDays = max(1, (int) \App\Models\Setting::get('bootstrap_theme_shop_archive_new_badge_days', 14));
    $bsSaleBadgeText = fn (int $pct) => match ($bsSaleBadgeMode) {
        'percent' => $pct . '%',
        'text-percent' => 'حراج ' . $pct . '%',
        default => $pct . '%-',
    };
    // «افکت هاور تصویر»: default/disabled = بدون افکت؛ zoom/blur روی تصویر اصلی؛ بقیه = تعویض با تصویر دوم گالری
    $bsImgHover = \App\Models\Setting::get('bootstrap_theme_shop_archive_image_hover_effect', 'appear-fast');
    $bsImgHover = in_array($bsImgHover, ['default','disabled','zoom-simple','fade-slow','appear-fast','flip-horizontal','flip-vertical','fade-up','fade-down','fade-left','fade-right','zoom-in','zoom-out','blur'], true) ? $bsImgHover : 'default';
    // کارت محصول: عنوان کوتاه (تک‌خط با …)، توضیح کوتاه، زیرعنوان (دسته‌بندی) و ۲ستونی موبایل
    $bsBool = fn (string $k, bool $d) => filter_var(\App\Models\Setting::get('bootstrap_theme_shop_archive_' . $k, $d), FILTER_VALIDATE_BOOLEAN);
    $bsShortTitle = $bsBool('short_title_enabled', false);
    $bsShortDesc = $bsBool('short_description_enabled', false);
    $bsMobileTwoCol = $bsBool('mobile_two_col', false);
    $bsSubtitle = \App\Models\Setting::get('bootstrap_theme_shop_archive_product_subtitle', 'category');
    // دکمه/آیکون‌های کارت: افزودن به سبد، علاقه‌مندی، مقایسه، نمایش سریع، بج ناموجود
    $bsIconWishlist = $bsBool('wishlist_icon_enabled', true);
    $bsIconCompare = $bsBool('compare_icon_enabled', true);
    $bsIconQuick = $bsBool('quickview_icon_enabled', true);
    $bsIconsCentered = $bsBool('hover_icons_centered', false);
    $bsSoldOutBadge = $bsBool('sold_out_badge_enabled', true);
    $bsHideSoldOutBuy = $bsBool('hide_sold_out_purchase', false);
    $bsAddToCartTitle = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_archive_add_to_cart_title', '')) ?: 'افزودن به سبد';
    // ترجمه‌ها/متن‌ها و اعلان سبد خرید
    $bsTrSoldOut = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_archive_translate_sold_out', 'فروخته شده')) ?: 'فروخته شده';
    $bsTrQuick = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_archive_translate_quickview', 'نمای سریع')) ?: 'نمای سریع';
    $bsCartNotice = $bsBool('cart_notice_enabled', true);
    // ابزارک‌های سایدبار (باز/بسته)، تغییر نمایش شبکه/لیست، نوار ارسال رایگان، متحرک فروش، توضیحات دسته
    $bsToggleMode = \App\Models\Setting::get('bootstrap_theme_shop_archive_widget_toggle_behavior', 'default');
    $bsToggleMode = in_array($bsToggleMode, ['default', 'hide-all', 'open-first'], true) ? $bsToggleMode : 'default';
    $bsGridToggle = $bsBool('grid_display_change', false);
    $bsFreeShipOn = $bsBool('free_shipping_bar_enabled', false);
    $bsFreeShipTitle = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_archive_translate_free_shipping', 'ارسال رایگان')) ?: 'ارسال رایگان';
    $bsFreeShipMin = null;
    try {
        $bsFreeShipMin = \Modules\Shop\Models\ShippingMethod::where('is_active', true)->where('free_shipping_threshold', '>', 0)->min('free_shipping_threshold');
    } catch (\Throwable $e) { $bsFreeShipMin = null; }
    $bsSaleAnimOn = $bsBool('sale_animation_enabled', true);
    $bsSaleAnimText = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_archive_sale_animation_text', ''));
    $bsDescBelow = $bsBool('description_below', false);
    $bsCatDescription = $category?->description ? strip_tags((string) $category->description) : '';
    // «کشویی شمارش» — وقتی فعاله، یک دراپ‌داون «تعداد نمایش» کنار «مرتب‌سازی»
    // نشون داده می‌شه تا بازدیدکننده خودش تعداد محصولات هر صفحه رو عوض کنه
    // (با ?per_page=، آینه‌ی همون الگوی ?sort= موجود). گزینه‌ها همیشه شامل
    // مقدار پیش‌فرض ادمین («تعداد محصولات») هم هست تا انتخاب فعلی در لیست باشه.
    $bsPerPageDropdownOn = $bsBool('accordion_dropdown', false);
    $bsPerPageOptions = array_values(array_unique(array_merge([12, 24, 48, 96], [max(1, min(50, (int) \App\Models\Setting::get('bootstrap_theme_shop_archive_products_per_page', 12)))])));
    sort($bsPerPageOptions);
    // «کاتالوگ محصول»: نمای برگه‌ی فروش/دسته + مرتب‌سازی پیش‌فرض
    $bsCatShopView = \App\Models\Setting::get('bootstrap_theme_shop_catalog_shop_view', 'products');
    $bsCatShopView = in_array($bsCatShopView, ['products', 'categories', 'products-categories'], true) ? $bsCatShopView : 'products';
    $bsCatCatView = \App\Models\Setting::get('bootstrap_theme_shop_catalog_category_view', 'products');
    $bsCatCatView = in_array($bsCatCatView, ['products', 'subcategories', 'products-subcategories'], true) ? $bsCatCatView : 'products';
    $bsCatCards = $category ? $subcategories : $categories;
    $bsCatMode = $category ? $bsCatCatView : $bsCatShopView; // products | (sub)categories | products-(sub)categories
    $bsShowCards = $bsCatCards->isNotEmpty() && $bsCatMode !== 'products';
    $bsShowProducts = ! $bsShowCards || str_starts_with($bsCatMode, 'products');
    $bsSortOptions = ['date-desc' => 'جدیدترین', 'date-asc' => 'قدیمی‌ترین', 'popular' => 'محبوب‌ترین', 'featured' => 'ویژه', 'top-rated' => 'امتیاز بالا', 'relevance' => 'ارتباط', 'price-asc' => 'ارزان‌ترین', 'price-desc' => 'گران‌ترین', 'discount-desc' => 'بیشترین تخفیف', 'discount-asc' => 'کمترین تخفیف', 'title-asc' => 'الفبا (الف تا ی)', 'title-desc' => 'الفبا (ی تا الف)'];
    // «محصول قیمتی یا عددی؟» (تنظیم صفحه‌ی محصول): خاموش = قیمت صفر → پیام استعلام و سبد غیرفعال
    $bsPricedOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_priced_or_numeric', true), FILTER_VALIDATE_BOOLEAN);
    $bsAskPhone = trim((string) \App\Models\Setting::get('footer_phone', ''));
    $bsShopTitleType = \App\Models\Setting::get('bootstrap_theme_shop_archive_title_type', 'default');
    $bsShopTitleOff = $bsShopTitleType === 'disabled';
    // «تصویر/کد کوتاه/محتوای برگه‌ی دلخواه»: محتوای سفارشی جای راهنمای مسیر و عنوان می‌نشیند؛
    // اگه محتوا خالی باشه، حالت پیش‌فرض نمایش داده می‌شه.
    $bsTitleContentFor = function (string $type, ?string $image, ?string $shortcode, $pageId): string {
        if ($type === 'custom-image' && $image) {
            return '<img src="' . e($image) . '" alt="" class="img-fluid w-100 rounded">';
        }
        if ($type === 'custom-shortcode' && $shortcode) {
            return $shortcode;
        }
        if ($type === 'custom-page-content' && is_numeric($pageId)) {
            return (string) \App\Models\Page::where('id', (int) $pageId)->where('status', 'published')->value('content');
        }
        return '';
    };
    $bsShopTitleCustom = $bsTitleContentFor(
        $bsShopTitleType,
        \App\Models\Setting::get('bootstrap_theme_shop_archive_title_image', ''),
        \App\Models\Setting::get('bootstrap_theme_shop_archive_title_shortcode', ''),
        \App\Models\Setting::get('bootstrap_theme_shop_archive_title_page', '')
    );
    // درخواست پیش‌نمایش زنده‌ی پنل برای انتخاب برگه (فقط برگه‌ی منتشرشده = محتوای عمومی)
    if (request()->filled('bs_preview_title_page')) {
        $bsShopTitleCustom = $bsTitleContentFor('custom-page-content', null, null, request('bs_preview_title_page'));
    }
    if ($bsShopTitleCustom !== '') { $bsShopTitleOff = true; }
    $bsShopTitleTag = \App\Models\Setting::get('bootstrap_theme_shop_archive_title_tag', 'h2');
    $bsShopTitleTag = in_array($bsShopTitleTag, ['disabled', 'h1', 'h2', 'h3', 'h4'], true) ? $bsShopTitleTag : 'h2';
    if ($bsShopTitleOff) { $bsShopTitleTag = 'disabled'; }
    // «نوار کناری» آرشیو: default/right = فیلترها سمت راست (RTL)، left = سمت چپ،
    // *-narrow = ستون کوچک‌تر، none/full-width/centered = بدون سایدبار،
    // both = فیلترها راست + دسته‌بندی‌ها چپ
    $bsShopSb = \App\Models\Setting::get('bootstrap_theme_shop_archive_sidebar', 'default');
    $bsShopSb = in_array($bsShopSb, ['default','none','full-width','centered','right','left','right-narrow','left-narrow','both'], true) ? $bsShopSb : 'default';
    $bsSbHas    = !in_array($bsShopSb, ['none', 'full-width', 'centered'], true);
    $bsSbBoth   = $bsShopSb === 'both';
    $bsSbNarrow = str_ends_with($bsShopSb, 'narrow');
    $bsSbLeft   = in_array($bsShopSb, ['left', 'left-narrow'], true);
    $bsSbMainClass = ($bsSbNarrow ? 'col-lg-2' : 'col-lg-3') . ($bsSbLeft ? ' order-lg-last' : '') . ($bsSbHas ? '' : ' d-none');
    $bsSbProdClass = $bsSbBoth ? 'col-lg-6' : ($bsSbHas ? ($bsSbNarrow ? 'col-lg-10' : 'col-lg-9') : 'col-12');
    $bsSbContainer = $bsShopSb === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4';
    $bsSbContainerStyle = $bsShopSb === 'centered' ? 'max-width:960px;' : '';
@endphp
<style>
    .bs-shop-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 1.5rem; }
    @media (max-width: 767.98px) { .bs-shop-grid[data-mobile-cols="2"] { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .bs-short-desc { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .bs-img-wrap { position: relative; overflow: hidden; perspective: 800px; }
    .bs-img-wrap img { transition: transform .4s ease, filter .4s ease; }
    .bs-img-wrap .bs-img-hover { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: 0; pointer-events: none; transition: opacity .4s ease, transform .4s ease; }
    [data-hover="zoom-simple"] .bs-img-wrap:hover img.bs-img-main { transform: scale(1.08); }
    [data-hover="zoom-in"] .bs-img-wrap:hover img.bs-img-main { transform: scale(1.2); }
    [data-hover="zoom-out"] .bs-img-wrap img.bs-img-main { transform: scale(1.15); }
    [data-hover="zoom-out"] .bs-img-wrap:hover img.bs-img-main { transform: scale(1); }
    [data-hover="blur"] .bs-img-wrap:hover img.bs-img-main { filter: blur(3px); }
    [data-hover="fade-slow"] .bs-img-hover { transition-duration: .9s; }
    [data-hover="appear-fast"] .bs-img-hover { transition-duration: .12s; }
    [data-hover="flip-horizontal"] .bs-img-hover { transform: rotateY(90deg); }
    [data-hover="flip-vertical"] .bs-img-hover { transform: rotateX(90deg); }
    [data-hover="fade-up"] .bs-img-hover { transform: translateY(20%); }
    [data-hover="fade-down"] .bs-img-hover { transform: translateY(-20%); }
    [data-hover="fade-left"] .bs-img-hover { transform: translateX(-20%); }
    [data-hover="fade-right"] .bs-img-hover { transform: translateX(20%); }
    [data-hover="fade-slow"] .bs-img-wrap:hover .bs-img-hover,
    [data-hover="appear-fast"] .bs-img-wrap:hover .bs-img-hover,
    [data-hover="flip-horizontal"] .bs-img-wrap:hover .bs-img-hover,
    [data-hover="flip-vertical"] .bs-img-wrap:hover .bs-img-hover,
    [data-hover="fade-up"] .bs-img-wrap:hover .bs-img-hover,
    [data-hover="fade-down"] .bs-img-wrap:hover .bs-img-hover,
    [data-hover="fade-left"] .bs-img-wrap:hover .bs-img-hover,
    [data-hover="fade-right"] .bs-img-wrap:hover .bs-img-hover { opacity: 1; transform: none; }
    /* رنگ‌های پیش‌فرض با :where (اولویت صفر) تا رنگ‌های «استایل دهی آرشیوی» بدون !important غالب شوند */
    :where(.bs-arch-category, .bs-arch-short-desc, .bs-arch-result-count, .bs-price-old) { color: var(--bs-secondary-color); }
    :where(.bs-price-cur) { color: var(--bs-primary); }
    :where(.bs-arch-catbar-icon) { color: var(--bs-primary); }
    :where(.bs-cb4) { background: var(--bs-tertiary-bg); color: var(--bs-body-color); }
    :where(.bs-cb4.is-active) { background: var(--bs-primary); color: #fff; }
    :where(.bs-arch-rating) { color: #f5a623; }
    .bs-img-wrap > a { display: block; }
    .bs-shop-grid[data-view="list"] { grid-template-columns: minmax(0, 1fr) !important; }
    .bs-shop-grid[data-view="list"] .card { flex-direction: row; }
    .bs-shop-grid[data-view="list"] .bs-img-wrap { width: 200px; flex: none; }
    .bs-shop-grid[data-view="list"] .card-body { flex: 1 1 auto; }
    @keyframes bsSalePulse { 0%,100% { opacity: 1; transform: scale(1); } 50% { opacity: .75; transform: scale(1.02); } }
    .bs-sale-anim { animation: bsSalePulse 1.6s ease-in-out infinite; }
    [data-bs-widget-toggle] { cursor: pointer; user-select: none; }
    .bs-icons { position: absolute; top: 50%; inset-inline-start: .5rem; transform: translateY(-50%); display: flex; flex-direction: column; gap: .4rem; opacity: 0; transition: opacity .25s ease; z-index: 3; }
    .bs-img-wrap:hover .bs-icons { opacity: 1; }
    [data-icons-centered="1"] .bs-icons { top: auto; bottom: .75rem; inset-inline-start: 50%; transform: translateX(50%); flex-direction: row; }
    [dir="ltr"] [data-icons-centered="1"] .bs-icons, html:not([dir="rtl"]) [data-icons-centered="1"] .bs-icons { transform: translateX(-50%); }
    .bs-icons form { margin: 0; }
    .bs-icons .btn { width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
    @media (hover: none) { .bs-icons { opacity: 1; } }
    @media (min-width: 768px) { .bs-shop-grid { grid-template-columns: repeat(var(--bs-shop-cols, 3), minmax(0, 1fr)); } }
</style>
<div id="bsShopContainer" class="bs-arch-container {{ $bsSbContainer }}" style="{{ $bsSbContainerStyle }}">

    <div id="bsShopTitleBlock" class="mb-3" @if($bsShopTitleCustom === '') style="display:none" @endif>{!! $bsShopTitleCustom !!}</div>

    {{-- اعلان سبد خرید: پیام موفقیت/خطای افزودن به سبد (flash) --}}
    @if($bsCartNotice && (session('success') || session('error')))
        <div class="alert alert-{{ session('error') ? 'danger' : 'success' }} alert-dismissible bs-msg bs-arch-cart-notice" role="alert" data-bs-cart-notice>
            <i class="fa-solid {{ session('error') ? 'fa-triangle-exclamation' : 'fa-circle-check' }} bs-msg-icon me-1"></i>{{ session('error') ?? session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button>
        </div>
    @endif

    <nav id="bsShopBreadcrumb" aria-label="breadcrumb" class="mb-3" @if($bsShopTitleOff) style="display:none" @endif>
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item"><a href="{{ route('shop.index') }}" class="text-decoration-none">فروشگاه</a></li>
            @if($category)
                <li class="breadcrumb-item active">{{ $category->name }}</li>
            @endif
        </ol>
    </nav>

    <div class="row g-4">
        {{-- ═══ سایدبار فیلترها ═══ --}}
        <div id="bsSbMain" class="{{ $bsSbMainClass }}">
            <form method="GET" action="{{ route('shop.index') }}">
                @if(request('q'))
                    <input type="hidden" name="q" value="{{ request('q') }}">
                @endif

                @php ob_start(); @endphp
                <div class="card mb-3">
                    <div class="card-header fw-bold d-flex justify-content-between" data-bs-widget-toggle>دسته‌بندی‌ها <i class="fa-solid fa-chevron-down small"></i></div>
                    <div class="list-group list-group-flush" data-bs-widget-body>
                        <a href="{{ route('shop.index') }}"
                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ !$category ? 'active' : '' }}">
                            همه محصولات
                        </a>
                        @foreach($categories as $cat)
                            <a href="{{ \App\Support\Permalinks::productCategoryUrl($cat->slug) }}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $category?->id === $cat->id ? 'active' : '' }}">
                                {{ $cat->name }}
                                <span class="badge bg-secondary rounded-pill">{{ $cat->products_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                @php $bsCatsHtml = ob_get_clean(); @endphp
                <div id="bsSbCatsInMain" class="{{ $bsSbBoth ? 'd-none' : '' }}">{!! $bsCatsHtml !!}</div>

                @if($category)
                    <input type="hidden" name="category" value="{{ $category->slug }}">
                @endif

                @if($filterableAttributes->isNotEmpty())
                    <div class="card mb-3">
                        <div class="card-header fw-bold d-flex justify-content-between" data-bs-widget-toggle>ویژگی‌ها <i class="fa-solid fa-chevron-down small"></i></div>
                        <div class="card-body" data-bs-widget-body>
                            @foreach($filterableAttributes as $attribute)
                                <div class="mb-3">
                                    <div class="small fw-semibold mb-2">{{ $attribute->name }}</div>
                                    @foreach($attribute->values as $value)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox"
                                                   name="attr[{{ $attribute->id }}][]" value="{{ $value->id }}"
                                                   id="attr-{{ $value->id }}"
                                                   {{ in_array($value->id, (array) ($attrFilters[$attribute->id] ?? [])) ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="attr-{{ $value->id }}">
                                                {{ $value->value }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="card mb-3">
                    <div class="card-body">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="inStock"
                                   {{ request()->boolean('in_stock') ? 'checked' : '' }}>
                            <label class="form-check-label small" for="inStock">فقط کالاهای موجود</label>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">اعمال فیلتر</button>
            </form>
        </div>

        <div id="bsSbCats" class="col-lg-3 order-lg-last {{ $bsSbBoth ? '' : 'd-none' }}">{!! $bsCatsHtml !!}</div>

        {{-- ═══ لیست محصولات ═══ --}}
        <div id="bsSbProducts" class="{{ $bsSbProdClass }}">
            {{-- ═══ نوار دسته‌بندی‌ها ═══ --}}
            <div id="bsCatBar" class="mb-3" @if($bsCatBar === 'disabled') style="display:none" @endif>
                <div data-catbar="type-1" class="d-flex flex-wrap gap-2" @if($bsCatBar !== 'type-1') style="display:none !important" @endif>
                    @foreach($bsCatItems as $it)
                        <a href="{{ $it['url'] }}" class="btn btn-sm rounded-pill bs-arch-catbar-item {{ $it['active'] ? 'btn-primary' : 'btn-outline-primary' }}">{{ $it['name'] }}</a>
                    @endforeach
                </div>
                <ul data-catbar="type-2" class="nav nav-tabs" @if($bsCatBar !== 'type-2') style="display:none !important" @endif>
                    @foreach($bsCatItems as $it)
                        <li class="nav-item"><a href="{{ $it['url'] }}" class="nav-link bs-arch-catbar-item {{ $it['active'] ? 'active' : '' }}">{{ $it['name'] }}</a></li>
                    @endforeach
                </ul>
                <div data-catbar="type-3" class="d-flex gap-3 overflow-auto pb-2" @if($bsCatBar !== 'type-3') style="display:none !important" @endif>
                    @foreach($bsCatItems as $it)
                        <a href="{{ $it['url'] }}" class="card text-center text-decoration-none p-2 flex-shrink-0 bs-arch-catbar-item {{ $it['active'] ? 'border-primary' : '' }}" style="min-width:96px">
                            @if($it['image'])
                                <img src="{{ $it['image'] }}" alt="" class="mx-auto rounded bs-arch-catbar-icon" style="width:48px;height:48px;object-fit:cover">
                            @else
                                <i class="{{ $it['icon'] }} fs-3 mx-auto bs-arch-catbar-icon" style="line-height:48px"></i>
                            @endif
                            <span class="small mt-1 text-truncate">{{ $it['name'] }}</span>
                        </a>
                    @endforeach
                </div>
                <div data-catbar="type-4" class="d-flex flex-nowrap gap-2 overflow-auto pb-1" @if($bsCatBar !== 'type-4') style="display:none !important" @endif>
                    @foreach($bsCatItems as $it)
                        <a href="{{ $it['url'] }}" class="d-inline-block rounded-pill border text-decoration-none flex-shrink-0 px-3 py-2 small bs-arch-catbar-item bs-cb4 {{ $it['active'] ? 'is-active' : '' }}">{{ $it['name'] }}</a>
                    @endforeach
                </div>
                <div data-catbar="type-5" class="list-group" @if($bsCatBar !== 'type-5') style="display:none !important" @endif>
                    @foreach($bsCatItems as $it)
                        <a href="{{ $it['url'] }}" class="list-group-item list-group-item-action bs-arch-catbar-item {{ $it['active'] ? 'active' : '' }}">{{ $it['name'] }}</a>
                    @endforeach
                </div>
            </div>

            {{-- نوار ارسال رایگان --}}
            <div id="bsFreeShipBar" class="alert alert-success py-2 mb-3" @if(!($bsFreeShipOn && $bsFreeShipMin)) style="display:none" @endif>
                <i class="fa-solid fa-truck-fast me-1"></i>
                <span data-bs-freeship-title>{{ $bsFreeShipTitle }}</span>
                <span>برای خرید بالای <strong>{{ number_format((int) $bsFreeShipMin) }}</strong> تومان</span>
            </div>

            {{-- متحرک فروش --}}
            <div id="bsSaleAnim" class="bs-sale-anim bs-arch-sale-anim alert alert-danger text-center fw-bold py-2 mb-3" @if(!($bsSaleAnimOn && $bsSaleAnimText !== '')) style="display:none" @endif>{{ $bsSaleAnimText }}</div>

            {{-- توضیحات دسته (بالا؛ با «توضیحات زیر» پایین لیست می‌رود) --}}
            <p id="bsCatDescTop" class="text-muted" @if($bsCatDescription === '' || $bsDescBelow) style="display:none" @endif>{{ $bsCatDescription }}</p>

            <div class="d-flex justify-content-between align-items-center mb-3">
                @php $bsShopTitleEl = $bsShopTitleTag === 'disabled' ? 'h2' : $bsShopTitleTag; @endphp
                <{{ $bsShopTitleEl }} id="bsShopTitle" class="h5 mb-0" @if($bsShopTitleTag === 'disabled') style="display:none" @endif>{{ $category?->name ?? 'همه محصولات' }} <span class="small bs-arch-result-count">({{ $products->total() }} محصول)</span></{{ $bsShopTitleEl }}>

                <div id="bsViewToggle" class="btn-group btn-group-sm ms-2" role="group" @if(!$bsGridToggle) style="display:none" @endif>
                    <button type="button" class="btn btn-outline-secondary active bs-arch-view-toggle" data-bs-view="grid" title="شبکه‌ای"><i class="fa-solid fa-grip"></i></button>
                    <button type="button" class="btn btn-outline-secondary bs-arch-view-toggle" data-bs-view="list" title="لیستی"><i class="fa-solid fa-list"></i></button>
                </div>

                <form method="GET" action="{{ route('shop.index') }}" class="d-flex align-items-center gap-2">
                    @foreach(request()->except('sort', 'page', 'per_page') as $key => $value)
                        @if(is_array($value))
                            @foreach($value as $subKey => $subValue)
                                @if(is_array($subValue))
                                    @foreach($subValue as $v)
                                        <input type="hidden" name="{{ $key }}[{{ $subKey }}][]" value="{{ $v }}">
                                    @endforeach
                                @else
                                    <input type="hidden" name="{{ $key }}[{{ $subKey }}]" value="{{ $subValue }}">
                                @endif
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <span id="bsPerPageWrap" class="d-flex align-items-center gap-2" @if(!$bsPerPageDropdownOn) style="display:none" @endif>
                        <label class="small text-muted mb-0">نمایش:</label>
                        <select name="per_page" id="bsPerPageSelect" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                            @foreach($bsPerPageOptions as $pp)
                                <option value="{{ $pp }}" {{ $products->perPage() === $pp ? 'selected' : '' }}>{{ $pp }} محصول</option>
                            @endforeach
                        </select>
                    </span>
                    <label class="small text-muted mb-0">مرتب‌سازی:</label>
                    <select name="sort" id="bsSortSelect" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                        @foreach($bsSortOptions as $sk => $sl)
                            <option value="{{ $sk }}" {{ ($sort ?? 'date-desc') === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            {{-- کارت دسته‌ها/زیردسته‌ها (تنظیمات «نمای برگه فروش»/«نمایش دسته» کاتالوگ محصول) --}}
            @if($category)<span data-bs-is-category hidden></span>@endif
            <div id="bsCatCards" class="row g-3 mb-4" @if(!$bsShowCards) style="display:none" @endif>
                @foreach($bsCatCards as $cc)
                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="{{ \App\Support\Permalinks::productCategoryUrl($cc->slug) }}" class="card h-100 text-center text-decoration-none border-0 shadow-sm p-3">
                            @if($cc->image)<img src="{{ asset('storage/' . $cc->image) }}" alt="" class="mx-auto rounded mb-2" style="width:64px;height:64px;object-fit:cover">@else<i class="fa-solid fa-tag fs-2 text-primary mb-2"></i>@endif
                            <span class="text-dark fw-semibold">{{ $cc->name }}</span>
                            <span class="small text-muted">{{ $cc->products_count ?? 0 }} محصول</span>
                        </a>
                    </div>
                @endforeach
            </div>

            <div id="bsProductsWrap" @if(!$bsShowProducts) style="display:none" @endif>
            @if($products->isEmpty())
                <div class="alert alert-light border text-center py-5">محصولی با این فیلتر پیدا نشد.</div>
            @else
                <div class="bs-shop-grid" id="bsShopGrid" data-icons-centered="{{ $bsIconsCentered ? 1 : 0 }}" data-mobile-cols="{{ $bsMobileTwoCol ? 2 : 1 }}" data-hover="{{ $bsImgHover }}" style="--bs-shop-cols: {{ $bsShopCols }};">
                    @foreach($products as $product)
                        <div class="bs-shop-item" data-p-price="{{ (int) $product->price }}" data-p-title="{{ $product->title }}" data-p-date="{{ $product->published_at?->timestamp ?? 0 }}" data-p-discount="{{ (int) $product->discount_percent }}" data-p-featured="{{ $product->is_featured ? 1 : 0 }}" data-p-id="{{ $product->id }}">
                            <div class="card h-100 border-0 shadow-sm bs-arch-product">
                                <div class="position-relative bs-img-wrap">
                                    <a href="{{ route('shop.show', $product->slug) }}" class="text-decoration-none">
                                        <img src="{{ $product->main_image_url }}" class="bs-thumb card-img-top bs-img-main bs-arch-image" alt="{{ $product->title }}">
                                        @php $bsSecondImg = $product->images->first(fn ($im) => $im->id !== $product->mainImage?->id); @endphp
                                        @if($bsSecondImg)
                                            <img src="{{ asset('storage/' . $bsSecondImg->image_path) }}" class="bs-img-hover" alt="" loading="lazy">
                                        @endif
                                        @if($product->discount_percent > 0)
                                            <span data-bs-sale-badge="{{ (int) $product->discount_percent }}" class="badge bg-danger position-absolute top-0 end-0 m-2 bs-arch-sale-badge">{{ $bsSaleBadgeText((int) $product->discount_percent) }}</span>
                                        @endif
                                        @php $bsAgeDays = $product->published_at ? (int) floor(abs(now()->diffInDays($product->published_at))) : 9999; @endphp
                                        <span data-bs-new-badge="{{ $bsAgeDays }}" class="badge bg-success position-absolute top-0 start-0 m-2 bs-arch-new-badge" @if(!($bsNewBadgeOn && $bsAgeDays <= $bsNewBadgeDays)) style="display:none" @endif>جدید</span>
                                        @php $bsInStock = $product->isInStock(); @endphp
                                        @if(!$bsInStock)
                                            <span data-bs-soldout-badge class="badge bg-secondary position-absolute bottom-0 end-0 m-2" @if(!$bsSoldOutBadge) style="display:none" @endif>{{ $bsTrSoldOut }}</span>
                                        @endif
                                    </a>
                                    <div class="bs-icons">
                                        <form method="POST" action="{{ route('shop.account.wishlist.toggle', $product->id) }}" data-bs-icon="wishlist" @if(!$bsIconWishlist) style="display:none" @endif>@csrf<button type="submit" class="btn btn-light rounded-circle shadow-sm bs-arch-icon bs-arch-wishlist" title="علاقه‌مندی"><i class="fa-regular fa-heart"></i></button></form>
                                        <form method="POST" action="{{ route('shop.compare.toggle', $product->id) }}" data-bs-icon="compare" @if(!$bsIconCompare) style="display:none" @endif>@csrf<button type="submit" class="btn btn-light rounded-circle shadow-sm bs-arch-icon bs-arch-compare" title="مقایسه"><i class="fa-solid fa-code-compare"></i></button></form>
                                        <a href="{{ route('shop.show', $product->slug) }}" data-bs-icon="quickview" data-bs-qv class="btn btn-light rounded-circle shadow-sm bs-arch-icon bs-arch-quickview" data-bs-quick-label title="{{ $bsTrQuick }}" @if(!$bsIconQuick) style="display:none" @endif><i class="fa-regular fa-eye"></i></a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    @php $bsCatNameOnly = $product->categories->first()?->name; $bsBrandName = $product->brandValues()[0]['name'] ?? null; $bsCatName = $bsSubtitle === 'brand' ? $bsBrandName : ($bsSubtitle === 'category' ? $bsCatNameOnly : null); @endphp
                                    <div data-bs-subtitle data-cat="{{ $bsCatNameOnly }}" data-brand="{{ $bsBrandName }}" class="small mb-1 bs-arch-category" @if(!$bsCatName) style="display:none" @endif>{{ $bsCatName }}</div>
                                    <a href="{{ route('shop.show', $product->slug) }}" class="text-decoration-none text-dark">
                                        <h2 data-bs-card-title class="h6 mb-2 bs-arch-title {{ $bsShortTitle ? 'text-truncate' : '' }}">{{ $product->title }}</h2>
                                    </a>
                                    @if($product->short_description)
                                        <p data-bs-short-desc class="small mb-2 bs-short-desc bs-arch-short-desc" @if(!$bsShortDesc) style="display:none" @endif>{{ strip_tags($product->short_description) }}</p>
                                    @endif
                                    @if($product->rating_avg)
                                        <div class="bs-arch-rating small mb-1" title="{{ number_format((float) $product->rating_avg, 1) }}">
                                            @for($st = 1; $st <= 5; $st++)<i class="fa-{{ $st <= round((float) $product->rating_avg) ? 'solid' : 'regular' }} fa-star"></i>@endfor
                                        </div>
                                    @endif
                                    @php $bsCardZero = (int) $product->price <= 0; $bsCardAsk = $bsCardZero && ! $bsPricedOn; @endphp
                                    @if($bsCardZero)
                                        <div data-bs-price-ask class="small fw-semibold" @if(!$bsCardAsk) style="display:none" @endif>برای استعلام قیمت تماس بگیرید@if($bsAskPhone !== ''): <span dir="ltr">{{ $bsAskPhone }}</span>@endif</div>
                                    @endif
                                    <div data-bs-price-row class="d-flex align-items-center gap-2" @if($bsCardAsk) style="display:none !important" @endif>
                                        @php $bsCardSale = $product->compare_price > $product->price; @endphp
                                        <span class="fw-bold bs-price-cur {{ $bsCardSale ? 'bs-arch-sale-price' : 'bs-arch-price' }}">{{ $product->formatted_price }}</span>
                                        @if($bsCardSale)
                                            <span class="text-decoration-line-through small bs-price-old bs-arch-price">{{ number_format($product->compare_price) }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-3">
                                        @if(!$bsInStock)
                                            <button type="button" data-bs-buy="soldout" class="btn btn-sm btn-secondary w-100 bs-arch-add" disabled @if($bsHideSoldOutBuy) style="display:none" @endif>{{ $bsTrSoldOut }}</button>
                                        @elseif($product->variations->isNotEmpty())
                                            <a href="{{ route('shop.show', $product->slug) }}" data-bs-buy="options" class="btn btn-sm btn-primary w-100 bs-arch-add">انتخاب گزینه‌ها</a>
                                        @else
                                            <form method="POST" action="{{ route('shop.cart.add') }}">@csrf
                                                <input type="hidden" name="product_id" value="{{ $product->id }}"><input type="hidden" name="quantity" value="1">
                                                <button type="submit" data-bs-buy="cart" data-zero="{{ $bsCardZero ? 1 : 0 }}" class="btn btn-sm btn-primary w-100 bs-arch-add" @if($bsCardAsk) disabled @endif><span data-bs-buy-label>{{ $bsAddToCartTitle }}</span></button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $products->links('pagination::bootstrap-5') }}
                </div>
            @endif
            </div>
            <p id="bsCatDescBottom" class="text-muted mt-4" @if($bsCatDescription === '' || !$bsDescBelow) style="display:none" @endif>{{ $bsCatDescription }}</p>
        </div>
    </div>
</div>
{{-- پاپ‌آپ نمایش سریع + مینی‌سبد آرشیو --}}
<style>
    #bsQvModal, #bsMiniCart { position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 2000; display: none; align-items: center; justify-content: center; padding: 1rem; }
    #bsQvModal.is-open, #bsMiniCart.is-open { display: flex; }
    #bsMiniCart { align-items: flex-start; justify-content: flex-end; background: transparent; pointer-events: none; }
    #bsMiniCart .bs-arch-cart-mini { pointer-events: auto; margin-top: 4rem; }
    /* ظاهر پیش‌فرض با :where (اولویت صفر) تا استایل‌های «استایل دهی آرشیوی» (پاپ آپ / سبد کوچک) غالب شوند */
    :where(.bs-arch-popup, .bs-arch-cart-mini) { background: var(--bs-body-bg, #fff); color: var(--bs-body-color, #212529); border-radius: .5rem; box-shadow: 0 10px 40px rgba(0,0,0,.25); padding: 1.25rem; }
    .bs-arch-popup, .bs-arch-cart-mini { position: relative; }
    .bs-arch-popup { width: min(720px, 100%); max-height: 90vh; overflow: auto; }
    .bs-arch-cart-mini { width: min(340px, 100%); }
</style>
<div id="bsQvModal"><div class="bs-arch-popup" role="dialog" aria-modal="true"><button type="button" class="btn-close position-absolute top-0 end-0 m-2" data-popup-close aria-label="بستن"></button><div data-qv-body></div></div></div>
<div id="bsMiniCart"><div class="bs-arch-cart-mini" role="dialog"><button type="button" class="btn-close position-absolute top-0 end-0 m-2" data-popup-close aria-label="بستن"></button><div data-mini-body></div>
    <div class="d-flex gap-2"><a href="{{ route('shop.cart.index') }}" class="btn btn-outline-primary btn-sm flex-grow-1">مشاهده سبد</a><a href="{{ route('shop.checkout.address') }}" class="btn btn-primary btn-sm flex-grow-1" data-bs-checkout-label>{{ trim((string) \App\Models\Setting::get('bootstrap_theme_shop_archive_translate_checkout', 'تسویه حساب')) ?: 'تسویه حساب' }}</a></div></div></div>
<script>
    (function () {
        // ابزارک‌های سایدبار: default = همه باز، hide-all = همه بسته، open-first = فقط اولی باز
        window.bsApplyWidgetToggle = function (mode) {
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-widget-body]'), function (b, i) {
                b.style.display = (mode === 'hide-all' || (mode === 'open-first' && i > 0)) ? 'none' : '';
            });
        };
        document.addEventListener('click', function (e) {
            var h = e.target.closest('[data-bs-widget-toggle]'); if (!h) return;
            var b = h.parentNode.querySelector('[data-bs-widget-body]'); if (b) b.style.display = (b.style.display === 'none') ? '' : 'none';
        });
        window.bsApplyWidgetToggle(@json($bsToggleMode));
        // تغییر نمایش شبکه/لیست
        var grid = document.getElementById('bsShopGrid');
        document.querySelectorAll('[data-bs-view]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (grid) grid.setAttribute('data-view', btn.getAttribute('data-bs-view'));
                document.querySelectorAll('[data-bs-view]').forEach(function (x) { x.classList.toggle('active', x === btn); });
            });
        });
    })();

        // ═══ پاپ‌آپ «نمایش سریع» و «سبد خرید کوچک» آرشیو (کلاس‌های .bs-arch-popup / .bs-arch-cart-mini برای استایل پنل) ═══
        var qvBox = document.getElementById('bsQvModal'), miniBox = document.getElementById('bsMiniCart');
        function bsClosePopups() { if (qvBox) qvBox.classList.remove('is-open'); if (miniBox) miniBox.classList.remove('is-open'); }
        function bsOpenQuickView(item) {
            var body = qvBox.querySelector('[data-qv-body]'); body.innerHTML = '';
            var img = item.querySelector('.bs-img-main'), titleEl = item.querySelector('[data-bs-card-title]');
            var link = item.querySelector('a[href]'), desc = item.querySelector('[data-bs-short-desc]'), price = item.querySelector('[data-bs-price-row]');
            var ask = item.querySelector('[data-bs-price-ask]'), buy = item.querySelector('.mt-3');
            var row = document.createElement('div'); row.className = 'row g-3';
            var c1 = document.createElement('div'); c1.className = 'col-md-5';
            if (img) { var im = document.createElement('img'); im.src = img.src; im.alt = ''; im.className = 'img-fluid rounded w-100'; c1.appendChild(im); }
            var c2 = document.createElement('div'); c2.className = 'col-md-7';
            var h = document.createElement('h3'); h.className = 'h5'; h.textContent = titleEl ? titleEl.textContent.trim() : ''; c2.appendChild(h);
            if (desc && desc.textContent.trim()) { var p = document.createElement('p'); p.className = 'small'; p.textContent = desc.textContent.trim(); c2.appendChild(p); }
            if (price) c2.appendChild(price.cloneNode(true)).style.removeProperty('display');
            if (ask && getComputedStyle(ask).display !== 'none') c2.appendChild(ask.cloneNode(true));
            if (buy) { var b = buy.cloneNode(true); b.className = 'mt-3'; c2.appendChild(b); }
            var full = document.createElement('a'); full.href = link ? link.href : '#'; full.className = 'd-inline-block mt-3 small'; full.textContent = 'مشاهده‌ی صفحه‌ی کامل محصول'; c2.appendChild(full);
            row.appendChild(c1); row.appendChild(c2); body.appendChild(row);
            bsClosePopups(); qvBox.classList.add('is-open');
        }
        function bsShowMiniCart(withNotice) {
            fetch(@json(route('shop.cart.mini')), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    var body = miniBox.querySelector('[data-mini-body]'); body.innerHTML = '';
                    if (withNotice) { var n = document.createElement('div'); n.className = 'alert alert-success py-2 small'; n.textContent = 'محصول به سبد خرید اضافه شد.'; body.appendChild(n); }
                    (j.items || []).forEach(function (it) {
                        var r = document.createElement('div'); r.className = 'd-flex align-items-center gap-2 mb-2';
                        var im = document.createElement('img'); im.src = it.image; im.alt = ''; im.width = 44; im.height = 44; im.style.objectFit = 'cover'; im.className = 'rounded';
                        var t = document.createElement('div'); t.className = 'small flex-grow-1 text-truncate'; t.textContent = it.title + ' × ' + it.quantity;
                        r.appendChild(im); r.appendChild(t); body.appendChild(r);
                    });
                    var sum = document.createElement('div'); sum.className = 'fw-bold small mb-2'; sum.textContent = (j.count || 0) + ' کالا — جمع: ' + Number(j.subtotal || 0).toLocaleString('fa-IR') + ' تومان'; body.appendChild(sum);
                    bsClosePopups(); miniBox.classList.add('is-open');
                }).catch(function () {});
        }
        document.addEventListener('click', function (e) {
            var qv = e.target.closest('[data-bs-qv]');
            if (qv) { e.preventDefault(); var item = qv.closest('.bs-shop-item'); if (item) bsOpenQuickView(item); return; }
            if (e.target.closest('[data-popup-close]') || e.target === qvBox || e.target === miniBox) bsClosePopups();
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') bsClosePopups(); });
        // افزودن به سبد بدون رفرش (کارت آرشیو و فرم داخل پاپ‌آپ نمایش سریع) → مینی‌سبد
        document.addEventListener('submit', function (e) {
            var f = e.target; if (!f.matches || !f.querySelector('[data-bs-buy="cart"]')) return;
            e.preventDefault();
            var tk = f.querySelector('[name=_token]');
            fetch(f.action, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': tk ? tk.value : '' }, body: new FormData(f) })
                .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                .then(function (res) {
                    if (res.ok && res.j.success) { if (window.bsSetCartCount) window.bsSetCartCount(res.j.count); bsShowMiniCart(@json($bsCartNotice)); }
                    else { bsClosePopups(); alert((res.j && res.j.message) || 'خطا در افزودن به سبد'); }
                })
                .catch(function () { f.submit(); });
        });
        window.bsShopPopupPreview = function (type) {
            if (type === 'close') { bsClosePopups(); return; }
            if (type === 'qv') { var it = document.querySelector('.bs-shop-item'); if (it) bsOpenQuickView(it); }
            if (type === 'mini') bsShowMiniCart(true);
        };
</script>

{{-- دکمه‌ی مداد ویرایش (فقط ادمین) — منطق مشترک در partial --}}
@include('frontend.partials._admin_edit_pencils', [
    'bsEditSettingsPage' => 'shop-archive-settings',
    'bsEditMap' => [
        ['#bsShopBreadcrumb', 'نوع عنوان', 'pbcShopTitleTypeBtn', null],
        ['#bsShopTitle', 'تگ عنوان', 'pbcShopTitleTag', null],
        ['#bsSbMain', 'نوار کناری', 'pbcShopSidebarBtn', null],
        ['#bsSbMain [data-bs-widget-toggle]', 'ابزارک‌های سایدبار', 'pbcShopWidgetToggleBehavior', null],
        ['#bsCatBar', 'نوار دسته‌بندی', 'pbcShopCategoryBar', 'shop-archive-category-bar-items'],
        ['.bs-arch-catbar-icon', 'آیکون نوار دسته‌بندی', null, 'shop-archive-category-bar-icon'],
        ['#bsSaleAnim', 'متحرک فروش', 'pbcShopSaleAnimationEnabled', 'shop-archive-sale-animation'],
        ['#bsFreeShipBar', 'نوار ارسال رایگان', 'pbcShopFreeShippingBarEnabled', null],
        ['#bsViewToggle', 'شبکه/لیست', 'pbcShopGridDisplayChange', 'shop-archive-view-toggle'],
        ['.bs-arch-result-count', 'تعداد نتایج', null, 'shop-archive-result-count'],
        ['[data-bs-cart-notice]', 'اعلان سبد', 'pbcShopCartNoticeEnabled', 'shop-archive-cart-notice'],
        ['#bsShopGrid', 'ستون‌ها و تعداد در صفحه', 'pbcShopColumnsBtn', 'shop-archive-container'],
        ['.bs-arch-product', 'کارت محصول', 'pbcShopProductsPerPageNum', 'shop-archive-products'],
        ['.bs-arch-image', 'تصویر / هاور', 'pbcShopImageHoverEffect', 'shop-archive-image'],
        ['.bs-arch-sale-badge', 'نشان حراج', 'pbcShopSaleBadge', 'shop-archive-sale-badge'],
        ['.bs-arch-new-badge', 'نشان جدید', 'pbcShopNewBadgeEnabled', 'shop-archive-new-badge'],
        ['.bs-arch-category', 'زیرعنوان کارت', 'pbcShopProductSubtitle', 'shop-archive-category'],
        ['.bs-arch-title', 'عنوان کارت', 'pbcShopShortTitleEnabled', 'shop-archive-title'],
        ['.bs-arch-short-desc', 'توضیح کوتاه', 'pbcShopShortDescriptionEnabled', 'shop-archive-short-description'],
        ['.bs-arch-rating', 'ستاره‌ها', null, 'shop-archive-rating'],
        ['.bs-arch-price', 'قیمت', null, 'shop-archive-price'],
        ['.bs-arch-sale-price', 'قیمت حراج', null, 'shop-archive-sale-price'],
        ['.bs-arch-add', 'افزودن به سبد', 'pbcShopAddToCartTitle', 'shop-archive-add-to-cart'],
        ['.bs-icons', 'آیکون‌های هاور', 'pbcShopHoverIconsCentered', 'shop-archive-icons']
    ],
])
@endsection