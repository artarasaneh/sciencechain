@extends('frontend.layouts.theme')

{{-- عنوان/توضیح سئوی دستی پنل محصول (product_metas) — Modules\Shop\Support\ProductSeo (۲۰۲۶-۱۲-۰۷) --}}
@section('title', \Modules\Shop\Support\ProductSeo::title($product) . ' | ' . bs_site_title())
@php \App\Support\SeoContext::set('product', \Modules\Shop\Support\ProductSeo::context($product)); @endphp

@section('content')
@php
    // تنظیمات «فروشگاه ‹ تنظیمات برای هر نوشته» از پنل Customizer قالب بوت‌استرپ
    // «معکوس» = چیدمان فعلی (گالری کنار شروع)، «پیش‌فرض» = جای گالری و اطلاعات عوض می‌شود.
    $bsSingleLayout = \App\Models\Setting::get('bootstrap_theme_shop_single_layout', 'reverse');
    $bsSingleLayout = in_array($bsSingleLayout, ['default', 'reverse'], true) ? $bsSingleLayout : 'reverse';
    // «disabled» = تگ پیش‌فرض قالب (h1) — عنوان محصول هرگز حذف نمی‌شود.
    $bsSingleTitleTag = \App\Models\Setting::get('bootstrap_theme_shop_single_title_tag', 'disabled');
    $bsSingleTitleTag = in_array($bsSingleTitleTag, ['h1', 'h2', 'h3', 'h4'], true) ? $bsSingleTitleTag : 'h1';
    $bsSingleRelCols = \App\Models\Setting::get('bootstrap_theme_shop_single_related_items_columns', 'col-4');
    $bsSingleRelCols = in_array($bsSingleRelCols, ['disabled', 'col-2', 'col-3', 'col-4', 'col-5', 'col-6'], true) ? $bsSingleRelCols : 'col-4';
    // زبانه‌های محصول: توضیحات + ارسال و بازگشت. «راهنمای اندازه»/«سوالات متداول» منبع محتوای واقعی
    // (بلوک ثابت) در پروژه ندارند، پس فعلاً رندر نمی‌شوند؛ «برند» هم چون محصول برند ندارد.
    $bsTabsLayout = \App\Models\Setting::get('bootstrap_theme_shop_single_product_tabs_layout', 'default');
    $bsTabsLayout = in_array($bsTabsLayout, ['default', 'vertical', 'centered'], true) ? $bsTabsLayout : 'default';
    $bsTabIcons = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_tab_icon_toggle', false), FILTER_VALIDATE_BOOLEAN);
    $bsTabsSticky = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_sticky_tabs', false), FILTER_VALIDATE_BOOLEAN);
    $bsShipOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_shipping_returns_tab', true), FILTER_VALIDATE_BOOLEAN);
    $bsShipTitle = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_single_shipping_returns_tab_title', 'ارسال و بازگرد')) ?: 'ارسال و بازگشت';
    // «راهنمای اندازه»: متن/HTML از پنل (گزینه‌ی محتوا disabled = تب پنهان)
    $bsSizeContent = (string) \App\Models\Setting::get('bootstrap_theme_shop_single_size_guide_html', '');
    $bsSizeOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_size_guide_tab', true), FILTER_VALIDATE_BOOLEAN)
        && \App\Models\Setting::get('bootstrap_theme_shop_single_size_guide_content', 'size-guide-purchase') !== 'disabled'
        && trim($bsSizeContent) !== '';
    $bsSizeTitle = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_single_size_guide_tab_title', 'راهنمای اندازه گیری')) ?: 'راهنمای اندازه گیری';
    // «سوالات متداول»: لیست پرسش/پاسخ از پنل؛ هر دو گزینه‌ی محتوا (faq-purchase/questions) همین لیست را نشان می‌دهند
    $bsFaqContent = \App\Models\Setting::get('bootstrap_theme_shop_single_faq_content', 'faq-purchase');
    $bsFaqOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_faq_tab', true), FILTER_VALIDATE_BOOLEAN)
        && $bsFaqContent !== 'disabled';
    $bsFaqTitle = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_single_faq_tab_title', 'سوالات متداول')) ?: 'سوالات متداول';
    $bsFaqItems = array_values(array_filter((array) json_decode((string) \App\Models\Setting::get('bootstrap_theme_shop_single_faq_items', '[]'), true), fn ($i) => is_array($i) && trim((string) ($i['q'] ?? '')) !== ''));
    $bsShipContent = (string) \App\Models\Setting::get('bootstrap_theme_shop_single_shipping_returns_content', '');
    // ویژگی‌های گالری/سبد و بلوک‌های محتوایی
    $bsSBool = fn (string $k, bool $d) => filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_' . $k, $d), FILTER_VALIDATE_BOOLEAN);
    $bsDisabledFeat = (array) json_decode((string) \App\Models\Setting::get('bootstrap_theme_shop_single_disable_features', '[]'), true);
    $bsFeatZoom = !in_array('hover-zoom', $bsDisabledFeat, true);
    $bsFeatLightbox = !in_array('lightbox', $bsDisabledFeat, true);
    $bsFeatSlider = !in_array('slider', $bsDisabledFeat, true);
    $bsFlexAdd = $bsSBool('flexbox_add_to_cart', true);
    $bsAjaxAdd = $bsSBool('ajax_add_to_cart', false);
    $bsGenericHtml = (string) \App\Models\Setting::get('bootstrap_theme_shop_single_generic_content_after_meta', '');
    $bsTrustTitle = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_single_trust_badges_title', ''));
    $bsTrustImage = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_single_trust_badges_image', ''));
    $bsPhoneBox = $bsSBool('phone_help_box', false);
    $bsPhone = (string) \App\Models\Setting::get('footer_phone', '');
    $bsRecentOn = $bsSBool('recently_viewed', true);
    // «نوار کناری» صفحه‌ی محصول: none/full-width/centered = بدون سایدبار؛ right/left(+narrow) = دسته‌بندی‌ها؛ both = مثل right
    $bsSingleSb = \App\Models\Setting::get('bootstrap_theme_shop_single_sidebar', 'none');
    $bsSingleSb = in_array($bsSingleSb, ['default','none','full-width','centered','right','left','right-narrow','left-narrow','both'], true) ? $bsSingleSb : 'none';
    $bsSbHas = !in_array($bsSingleSb, ['none', 'full-width', 'centered'], true);
    $bsSbNarrow = str_ends_with($bsSingleSb, 'narrow');
    $bsSbLeft = in_array($bsSingleSb, ['left', 'left-narrow'], true);
    $bsSbMainClass = $bsSbHas ? ($bsSbNarrow ? 'col-lg-10' : 'col-lg-9') : 'col-12';
    $bsSbAsideClass = ($bsSbNarrow ? 'col-lg-2' : 'col-lg-3') . (!$bsSbLeft ? ' order-lg-first' : '') . ($bsSbHas ? '' : ' d-none');
    $bsSbContainer = $bsSingleSb === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4';
    $bsSbContainerStyle = $bsSingleSb === 'centered' ? 'max-width:960px;' : '';
    $bsSbCategories = \Modules\Shop\Models\ProductCategory::whereNull('parent_id')->where('is_active', true)->orderBy('order_column')->get(['id', 'name', 'slug']);
    // «زبانه برند»: از ویژگی «برند» محصول (نام برند + لینک محصولات همان برند)
    $bsBrands = $product->brandValues();
    $bsBrandOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_brand_tab', false), FILTER_VALIDATE_BOOLEAN) && ! empty($bsBrands);
    // اولین زبانه‌ی قابل‌نمایش = فعال (توضیحات > ارسال > سوالات > راهنمای اندازه)
    $bsShipVis = $bsShipOn && $bsShipContent !== '';
    $bsFaqVis = $bsFaqOn && ($bsFaqContent === 'questions' || ! empty($bsFaqItems));
    $bsFirstTab = $product->description ? 'desc' : ($bsShipVis ? 'ship' : ($bsFaqVis ? 'faq' : ($bsSizeOn ? 'size' : ($bsBrandOn ? 'brand' : ''))));
    // «بینندگان زنده»: disabled / viewers (بینندگان فعال) / cart-adds (افزودن به سبد در ۷ روز اخیر)
    $bsLiveMode = \App\Models\Setting::get('bootstrap_theme_shop_single_live_visitors', 'cart-adds');
    $bsLiveMode = in_array($bsLiveMode, ['disabled', 'viewers', 'cart-adds'], true) ? $bsLiveMode : 'disabled';
    // «شمارش معکوس»: پایان حراج فلش فعال این محصول؛ عنوان از پنل (خالی = «پایان حراج تا»)
    $bsCountdownTitle = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_single_countdown_title', '')) ?: 'پایان حراج تا';
    // «محصول قیمتی یا عددی؟»: خاموش = محصولِ با قیمت صفر به‌جای «۰ تومان» پیام «برای استعلام قیمت تماس بگیرید» و سبد غیرفعال
    $bsPricedOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_priced_or_numeric', true), FILTER_VALIDATE_BOOLEAN);
    $bsZeroPrice = (int) $product->price <= 0;
    $bsAskPrice = $bsZeroPrice && ! $bsPricedOn;
    $bsAskPhone = trim((string) \App\Models\Setting::get('footer_phone', ''));
    $bsSingleSticky = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_sticky_add_to_cart', false), FILTER_VALIDATE_BOOLEAN);
@endphp
<style>
    .bs-rel-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.5rem; }
    @media (min-width: 768px) { .bs-rel-grid { grid-template-columns: repeat(var(--bs-rel-cols, 4), minmax(0, 1fr)); } }
    #bsTabsWrap[data-tab-icons="0"] .bs-tab-icon { display: none; }
    #bsTabsNav.bs-tabs-sticky { position: sticky; top: 0; z-index: 1020; background: #fff; }
    @media (min-width: 768px) { #bsTabsWrap.bs-tabs-vertical { display: flex; gap: 1.5rem; align-items: flex-start; } #bsTabsWrap.bs-tabs-vertical > .nav { flex-direction: column; flex: 0 0 220px; border-bottom: 0; } #bsTabsWrap.bs-tabs-vertical > .tab-content { flex: 1 1 auto; min-width: 0; } }
    /* رنگ‌های پیش‌فرض با :where (اولویت صفر) تا رنگ‌های «طرح‌ها برای هر نوشته» بتوانند بدون !important غالب شوند */
    :where(.bs-price-cur) { color: var(--bs-primary); }
    :where(.bs-price-old, .bs-single-right-text, .bs-single-tab-content) { color: var(--bs-secondary-color); }
    #productGallery[data-zoom="1"] .carousel-item img { transition: transform .2s ease; }
    #productGallery[data-zoom="1"]:hover .carousel-item.active img { transform: scale(1.8); }
    #productGallery[data-lightbox="1"] .carousel-item img { cursor: zoom-in; }
    [data-feat-slider="0"] .carousel-item { display: block !important; margin-bottom: .5rem; }
    [data-feat-slider="0"] .carousel-control-prev, [data-feat-slider="0"] .carousel-control-next, [data-feat-slider="0"] #bsGalleryThumbs { display: none !important; }
    #bsLightbox { position: fixed; inset: 0; background: rgba(0,0,0,.85); z-index: 2000; display: none; align-items: center; justify-content: center; cursor: zoom-out; }
    #bsLightbox.is-open { display: flex; }
    #bsLightbox img { max-width: 92vw; max-height: 92vh; }
    #bsStickyBar { position: fixed; bottom: 0; inset-inline: 0; z-index: 1030; background: #fff; border-top: 1px solid rgba(0,0,0,.1); box-shadow: 0 -2px 10px rgba(0,0,0,.08); transform: translateY(100%); transition: transform .25s ease; }
    #bsStickyBar.is-visible { transform: none; }
</style>
<div id="bsSingleContainer" class="bs-single-container {{ $bsSbContainer }}" style="{{ $bsSbContainerStyle }}">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item"><a href="{{ route('shop.index') }}" class="text-decoration-none">فروشگاه</a></li>
            @if($product->categories->isNotEmpty())
                <li class="breadcrumb-item">
                    <a href="{{ \App\Support\Permalinks::productCategoryUrl($product->categories->first()->slug) }}" class="text-decoration-none">
                        {{ $product->categories->first()->name }}
                    </a>
                </li>
            @endif
            <li class="breadcrumb-item active">{{ $product->title }}</li>
        </ol>
    </nav>

    <div class="row g-4">
    <div id="bsSingleMain" class="{{ $bsSbMainClass }}">

    <div class="row g-5">
        {{-- ═══ گالری تصاویر ═══ --}}
        <div id="bsSingleGallery" data-feat-slider="{{ $bsFeatSlider ? 1 : 0 }}" class="col-lg-6 {{ $bsSingleLayout === 'default' ? 'order-lg-last' : '' }}">
            @php $bsGalleryImages = $product->images->isNotEmpty() ? $product->images : collect(); @endphp
            <div id="productGallery" data-zoom="{{ $bsFeatZoom ? 1 : 0 }}" data-lightbox="{{ $bsFeatLightbox ? 1 : 0 }}" class="carousel slide border rounded overflow-hidden mb-2" data-bs-ride="false">
                <div class="carousel-inner">
                    @forelse($bsGalleryImages as $i => $image)
                        <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                            <img src="{{ $image->url }}" class="d-block w-100 bs-single-image" alt="{{ $product->title }}" style="aspect-ratio:1/1;object-fit:contain;">
                        </div>
                    @empty
                        <div class="carousel-item active">
                            <img src="{{ $product->main_image_url }}" class="d-block w-100 bs-single-image" alt="{{ $product->title }}" style="aspect-ratio:1/1;object-fit:contain;">
                        </div>
                    @endforelse
                </div>
                {{-- همیشه رندر می‌شوند (با ≤۱ عکس مخفی) تا انتخاب متغیرِ دارای گالری بتواند نمایششان دهد --}}
                <button class="carousel-control-prev" type="button" data-bs-target="#productGallery" data-bs-slide="prev" @if($bsGalleryImages->count() <= 1) style="display:none" @endif>
                    <span class="carousel-control-prev-icon"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#productGallery" data-bs-slide="next" @if($bsGalleryImages->count() <= 1) style="display:none" @endif>
                    <span class="carousel-control-next-icon"></span>
                </button>
            </div>
            <div id="bsGalleryThumbs" class="d-flex gap-2" @if($bsGalleryImages->count() <= 1) style="display:none" @endif>
                @if($bsGalleryImages->count() > 1)
                    @foreach($bsGalleryImages as $i => $image)
                        <button type="button" data-bs-target="#productGallery" data-bs-slide-to="{{ $i }}"
                                class="btn p-0 border rounded overflow-hidden {{ $i === 0 ? 'border-primary border-2' : '' }}" style="width:64px;height:64px;">
                            <img src="{{ $image->url }}" class="w-100 h-100" alt="" style="object-fit:cover;">
                        </button>
                    @endforeach
                @endif
            </div>
        </div>

        {{-- ═══ اطلاعات محصول ═══ --}}
        <div class="col-lg-6 bs-single-info">
            <{{ $bsSingleTitleTag }} id="bsSingleTitle" class="h3 mb-2 bs-single-title">{{ $product->title }}</{{ $bsSingleTitleTag }}>

            @if($product->sku)
                <div class="small mb-3 bs-single-right-text">کد محصول: {{ $product->sku }}</div>
            @endif

            @if($bsZeroPrice)
                <div data-bs-price-ask class="alert alert-secondary py-2 mb-3" @if(!$bsAskPrice) style="display:none" @endif>برای استعلام قیمت تماس بگیرید@if($bsAskPhone !== ''): <strong dir="ltr">{{ $bsAskPhone }}</strong>@endif</div>
            @endif
            <div data-bs-price-row class="d-flex align-items-center gap-3 mb-3" @if($bsAskPrice) style="display:none !important" @endif>
                @php $bsOnSale = $product->compare_price > $product->price; @endphp
                <span class="fs-3 fw-bold bs-price-cur {{ $bsOnSale ? 'bs-single-sale-price' : 'bs-single-price' }}">{{ $product->formatted_price }}</span>
                @if($bsOnSale)
                    <span class="fs-6 text-decoration-line-through bs-price-old bs-single-price">{{ \App\Support\Price::number($product->compare_price) }} تومان</span>
                    <span class="badge bg-danger">{{ $product->discount_percent }}% تخفیف</span>
                @endif
            </div>

            <div class="mb-3">
                @if($product->isInStock())
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="fa-solid fa-check me-1"></i> موجود در انبار
                    </span>
                @else
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">ناموجود</span>
                @endif
            </div>

            <div id="bsCountdown" data-end="{{ $flashEndsAt ? $flashEndsAt * 1000 : '' }}" class="alert alert-danger py-2 mb-3 bs-countdown" @if(!$flashEndsAt) style="display:none" @endif>
                <div class="small fw-semibold mb-1" data-bs-countdown-title>{{ $bsCountdownTitle }}</div>
                <div class="d-flex gap-2 justify-content-center fw-bold fs-5" dir="ltr">
                    <span><b data-cd="d">00</b><small class="d-block fw-normal">روز</small></span><span>:</span>
                    <span><b data-cd="h">00</b><small class="d-block fw-normal">ساعت</small></span><span>:</span>
                    <span><b data-cd="m">00</b><small class="d-block fw-normal">دقیقه</small></span><span>:</span>
                    <span><b data-cd="s">00</b><small class="d-block fw-normal">ثانیه</small></span>
                </div>
            </div>

            <div id="bsLiveVisitors" data-mode="{{ $bsLiveMode }}" data-viewers="{{ (int) ($liveViewers ?? 0) }}" data-cart-adds="{{ (int) ($liveCartAdds ?? 0) }}" data-url="{{ route('shop.viewing', $product->id) }}" class="small mb-3 bs-live-visitors" style="display:none"><i class="fa-solid fa-eye me-1"></i><span data-bs-live-text></span></div>

            @if($product->short_description)
                <p class="bs-single-right-text">{{ $product->short_description }}</p>
            @endif

            @if(module_active('shop'))
                <form id="bsSingleCartForm" data-ajax="{{ $bsAjaxAdd ? 1 : 0 }}" action="{{ route('shop.cart.add') }}" method="POST" class="{{ $bsFlexAdd ? 'd-flex align-items-center gap-2 flex-wrap' : '' }} mb-4">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    @php $bsVariations = $product->variations->where('is_active', true); @endphp
                    @if($bsVariations->isNotEmpty())
                        <select name="variation_id" class="form-select mb-2 w-100 bs-single-variations" required>
                            <option value="">انتخاب گزینه…</option>
                            @foreach($bsVariations as $bsVar)
                                @php $bsVarImgs = collect((array) ($bsVar->images ?? []))->filter()->map(fn ($p) => asset('storage/' . $p))->values(); @endphp
                                <option value="{{ $bsVar->id }}" data-images="{{ $bsVarImgs->toJson() }}" data-description="{{ $bsVar->description }}">{{ collect($bsVar->attributes ?? [])->map(fn ($v, $k) => $k . ': ' . $v)->implode('، ') ?: $bsVar->sku }} — {{ \App\Support\Price::number((int) $bsVar->price) }} تومان</option>
                            @endforeach
                        </select>
                        {{-- توضیحات اختصاصی متغیر انتخاب‌شده (با JS پایین همین فایل پر می‌شود) --}}
                        <div id="bsVarDesc" class="small text-muted mb-2" style="white-space:pre-line;display:none"></div>
                    @endif
                    <div class="input-group {{ $bsFlexAdd ? '' : 'mb-2' }}" style="width:150px;flex:none;">
                        <button type="button" class="btn btn-outline-secondary bs-single-negative" data-bs-qty="-1" aria-label="کم کردن">−</button>
                        <input type="number" name="quantity" value="1" min="1" max="100" class="form-control text-center bs-single-qty">
                        <button type="button" class="btn btn-outline-secondary bs-single-positive" data-bs-qty="1" aria-label="زیاد کردن">+</button>
                    </div>
                    <button type="submit" class="btn btn-primary bs-single-add-to-cart {{ $bsFlexAdd ? 'flex-grow-1' : 'w-100' }}" data-bs-cart-btn data-instock="{{ $product->isInStock() ? 1 : 0 }}" data-zero="{{ $bsZeroPrice ? 1 : 0 }}" {{ ($product->isInStock() && ! $bsAskPrice) ? '' : 'disabled' }}>
                        <i class="fa-solid fa-cart-plus me-1"></i> افزودن به سبد خرید
                    </button>
                    <div class="d-flex gap-2 {{ $bsFlexAdd ? '' : 'mt-2' }}">
                        <button type="submit" formaction="{{ route('shop.compare.toggle', $product->id) }}" formnovalidate class="btn btn-outline-secondary bs-single-compare" title="مقایسه"><i class="fa-solid fa-code-compare"></i></button>
                        <button type="submit" formaction="{{ route('shop.account.wishlist.toggle', $product->id) }}" formnovalidate class="btn btn-outline-secondary bs-single-wishlist" title="علاقه‌مندی"><i class="fa-regular fa-heart"></i></button>
                    </div>
                </form>
                <div id="bsAjaxMsg" class="alert py-2 small" style="display:none" role="alert"></div>
            @endif

            @if($product->categories->isNotEmpty())
                <div class="small bs-single-meta bs-single-right-text">
                    دسته‌بندی:
                    @foreach($product->categories as $cat)
                        <a href="{{ \App\Support\Permalinks::productCategoryUrl($cat->slug) }}" class="text-decoration-none">{{ $cat->name }}</a>@if(!$loop->last), @endif
                    @endforeach
                </div>
            @endif

            <div id="bsGenericAfterMeta" class="mt-3" @if($bsGenericHtml === '') style="display:none" @endif>{!! $bsGenericHtml !!}</div>

            <div id="bsTrustBadges" class="mt-3 text-center" @if($bsTrustTitle === '' && $bsTrustImage === '') style="display:none" @endif>
                <div data-bs-trust-title class="small fw-semibold mb-2" @if($bsTrustTitle === '') style="display:none" @endif>{{ $bsTrustTitle }}</div>
                <img data-bs-trust-image src="{{ $bsTrustImage }}" alt="" class="img-fluid" @if($bsTrustImage === '') style="display:none" @endif>
            </div>

            <div id="bsPhoneBox" class="alert alert-info mt-3 mb-0 py-2" @if(!($bsPhoneBox && $bsPhone !== '')) style="display:none" @endif>
                <i class="fa-solid fa-phone me-1"></i> برای راهنمایی خرید تماس بگیرید: <strong dir="ltr">{{ $bsPhone }}</strong>
            </div>
        </div>
    </div>

    {{-- ═══ زبانه‌های محصول (توضیحات / ارسال و بازگشت) ═══ --}}
    @if($product->description || $bsShipContent !== '' || $bsFaqItems || $bsSizeOn || $bsBrandOn || $bsBrands || $bsFaqVis)
        <div class="row mt-5"><div class="col-lg-9">
            <div id="bsTabsWrap" data-tab-icons="{{ $bsTabIcons ? 1 : 0 }}" class="bs-single-tabs {{ $bsTabsLayout === 'vertical' ? 'bs-tabs-vertical' : '' }}">
                <ul id="bsTabsNav" class="nav nav-tabs mb-3 {{ $bsTabsLayout === 'centered' ? 'justify-content-center' : '' }} {{ $bsTabsSticky ? 'bs-tabs-sticky' : '' }}" role="tablist">
                    @if($product->description)
                        <li class="nav-item" role="presentation" data-bs-tabitem="description"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#bsTabDescription" type="button" role="tab"><i class="fa-solid fa-file-lines bs-tab-icon me-1"></i>توضیحات محصول</button></li>
                    @endif
                    <li class="nav-item" role="presentation" data-bs-tabitem="shipping" @if(!$bsShipOn || $bsShipContent === '') style="display:none" @endif><button class="nav-link {{ $bsFirstTab === 'ship' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#bsTabShipping" type="button" role="tab" data-bs-tab-btn><i class="fa-solid fa-truck-fast bs-tab-icon me-1"></i><span data-bs-tab-title>{{ $bsShipTitle }}</span></button></li>
                    <li class="nav-item" role="presentation" data-bs-tabitem="size" @if(!$bsSizeOn) style="display:none" @endif><button class="nav-link {{ $bsFirstTab === 'size' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#bsTabSize" type="button" role="tab" data-bs-size-btn><i class="fa-solid fa-ruler bs-tab-icon me-1"></i><span data-bs-size-title>{{ $bsSizeTitle }}</span></button></li>
                    <li class="nav-item" role="presentation" data-bs-tabitem="brand" @if(!$bsBrandOn) style="display:none" @endif><button class="nav-link {{ $bsFirstTab === 'brand' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#bsTabBrand" type="button" role="tab"><i class="fa-solid fa-copyright bs-tab-icon me-1"></i>برند</button></li>
                    <li class="nav-item" role="presentation" data-bs-tabitem="faq" @if(!$bsFaqVis) style="display:none" @endif><button class="nav-link {{ $bsFirstTab === 'faq' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#bsTabFaq" type="button" role="tab" data-bs-faq-btn><i class="fa-solid fa-circle-question bs-tab-icon me-1"></i><span data-bs-faq-title>{{ $bsFaqTitle }}</span></button></li>
                </ul>
                <div class="tab-content bs-single-tab-content">
                    @if($product->description)
                        <div class="tab-pane fade show active" id="bsTabDescription" role="tabpanel">{!! $product->description !!}</div>
                    @endif
                    <div class="tab-pane fade {{ $bsFirstTab === 'ship' ? 'show active' : '' }}" id="bsTabShipping" role="tabpanel" data-bs-tab-content>{!! \App\Support\ProductTabs::open($bsFirstTab === 'ship') !!}{!! $bsShipContent !!}{!! \App\Support\ProductTabs::close($bsFirstTab === 'ship') !!}</div>
                    <div class="tab-pane fade {{ $bsFirstTab === 'size' ? 'show active' : '' }}" id="bsTabSize" role="tabpanel" data-bs-size-content>{!! \App\Support\ProductTabs::open($bsFirstTab === 'size') !!}{!! $bsSizeContent !!}{!! \App\Support\ProductTabs::close($bsFirstTab === 'size') !!}</div>
                    <div class="tab-pane fade {{ $bsFirstTab === 'brand' ? 'show active' : '' }}" id="bsTabBrand" role="tabpanel">{!! \App\Support\ProductTabs::open($bsFirstTab === 'brand') !!}
                        @foreach($bsBrands as $bsBr)
                            <div class="d-flex gap-3 align-items-start mb-3">
                                @if(!empty($bsBr['logo_url']))<img src="{{ $bsBr['logo_url'] }}" alt="{{ $bsBr['name'] }}" style="max-width:110px;max-height:70px;object-fit:contain" class="flex-none">@endif
                                <div>
                                    <strong>{{ $bsBr['name'] }}</strong>
                                    @if(!empty($bsBr['description']))<p class="small mb-1 mt-1">{!! nl2br(e($bsBr['description'])) !!}</p>@endif
                                    <a href="{{ !empty($bsBr['slug']) ? route('shop.index', ['brand' => $bsBr['slug']]) : route('shop.index', ['attr' => [$bsBr['attribute_id'] => [$bsBr['id']]]]) }}" class="small">مشاهده‌ی محصولات این برند</a>
                                </div>
                            </div>
                        @endforeach
                    {!! \App\Support\ProductTabs::close($bsFirstTab === 'brand') !!}</div>
                    <div class="tab-pane fade {{ $bsFirstTab === 'faq' ? 'show active' : '' }}" id="bsTabFaq" role="tabpanel">{!! \App\Support\ProductTabs::open($bsFirstTab === 'faq') !!}
                        {{-- «سوالات»: پرسش و پاسخ واقعی مشتریان (تأییدشده‌ها) + فرم پرسیدن --}}
                        <div data-bs-faq-customer @if($bsFaqContent !== 'questions') style="display:none" @endif>
                            @if(session('bs_question_ok'))<div class="alert alert-success py-2 small">{{ session('bs_question_ok') }}</div>@endif
                            @if($errors->has('question') || $errors->has('name'))<div class="alert alert-danger py-2 small">{{ $errors->first('question') ?: $errors->first('name') }}</div>@endif
                            @forelse(($questions ?? collect()) as $q)
                                <div class="border rounded p-3 mb-2">
                                    <div class="fw-semibold"><i class="fa-regular fa-circle-question me-1"></i>{{ $q->question }}</div>
                                    <div class="small mb-1"><span class="opacity-75">{{ $q->name }}</span></div>
                                    @if($q->answer)<div class="mt-2 ps-3 border-start"><i class="fa-solid fa-reply me-1"></i>{{ $q->answer }}</div>@endif
                                </div>
                            @empty
                                <p class="small opacity-75">هنوز پرسشی ثبت نشده است.</p>
                            @endforelse
                            <form method="POST" action="{{ route('shop.questions.store', $product->id) }}" class="mt-3">
                                @csrf
                                <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
                                @guest
                                    <input type="text" name="name" class="form-control mb-2" placeholder="نام شما" maxlength="100" value="{{ old('name') }}" required>
                                @endguest
                                <textarea name="question" class="form-control mb-2" rows="3" placeholder="پرسش خود را درباره‌ی این محصول بنویسید…" minlength="5" maxlength="1000" required>{{ old('question') }}</textarea>
                                <button type="submit" class="btn btn-outline-primary btn-sm">ثبت پرسش</button>
                            </form>
                        </div>
                        <div class="accordion" id="bsFaqAccordion" data-bs-faq-list @if($bsFaqContent === 'questions') style="display:none" @endif>
                            @foreach($bsFaqItems as $fi => $faq)
                                <div class="accordion-item">
                                    <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#bsFaq{{ $fi }}">{{ $faq['q'] }}</button></h3>
                                    <div id="bsFaq{{ $fi }}" class="accordion-collapse collapse" data-bs-parent="#bsFaqAccordion"><div class="accordion-body">{!! nl2br(e($faq['a'] ?? '')) !!}</div></div>
                                </div>
                            @endforeach
                        </div>
                    {!! \App\Support\ProductTabs::close($bsFirstTab === 'faq') !!}</div>
                </div>
            </div>
            {{-- «سرعت و عملکرد ‹ تب های مخفی محصولات»: ساخت محتوای زبانه‌های غیرفعال --}}
            @if(\App\Support\ProductTabs::delayEnabled())
                @include('frontend.partials._product_tabs_assets')
            @endif
        </div></div>
    @endif

    {{-- ═══ محصولات مشابه ═══ --}}
    @if($related->isNotEmpty())
        <div id="bsSingleRelated" class="mt-5" @if($bsSingleRelCols === 'disabled') style="display:none" @endif>
            <h2 class="h5 border-bottom pb-2 mb-4">محصولات مشابه</h2>
            <div class="bs-rel-grid" id="bsSingleRelGrid" style="--bs-rel-cols: {{ $bsSingleRelCols === 'disabled' ? 4 : (int) substr($bsSingleRelCols, 4) }};">
                @foreach($related as $relatedProduct)
                    <div>
                        <div class="card h-100 border-0 shadow-sm">
                            <a href="{{ route('shop.show', $relatedProduct->slug) }}" class="text-decoration-none">
                                <img src="{{ $relatedProduct->main_image_url }}" class="bs-thumb card-img-top" alt="{{ $relatedProduct->title }}">
                            </a>
                            <div class="card-body">
                                <a href="{{ route('shop.show', $relatedProduct->slug) }}" class="text-decoration-none text-dark">
                                    <h3 class="h6 mb-2 text-truncate">{{ $relatedProduct->title }}</h3>
                                </a>
                                <span class="fw-bold text-primary">{{ $relatedProduct->formatted_price }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    {{-- ═══ اخیراً مشاهده‌شده ═══ --}}
    @if(isset($recent) && $recent->isNotEmpty())
        <div id="bsRecentlyViewed" class="mt-5" @if(!$bsRecentOn) style="display:none" @endif>
            <h2 class="h5 border-bottom pb-2 mb-4">اخیراً مشاهده شده</h2>
            <div class="bs-rel-grid" style="--bs-rel-cols: 4;">
                @foreach($recent as $rp)
                    <div class="card h-100 border-0 shadow-sm">
                        <a href="{{ route('shop.show', $rp->slug) }}" class="text-decoration-none"><img src="{{ $rp->main_image_url }}" class="bs-thumb card-img-top" alt="{{ $rp->title }}"></a>
                        <div class="card-body"><a href="{{ route('shop.show', $rp->slug) }}" class="text-decoration-none text-dark"><h3 class="h6 mb-2 text-truncate">{{ $rp->title }}</h3></a><span class="fw-bold text-primary">{{ $rp->formatted_price }}</span></div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    </div>
    <aside id="bsSingleSidebar" class="{{ $bsSbAsideClass }}">
        <div class="card">
            <div class="card-header fw-bold">دسته‌بندی‌ها</div>
            <div class="list-group list-group-flush">
                <a href="{{ route('shop.index') }}" class="list-group-item list-group-item-action">همه محصولات</a>
                @foreach($bsSbCategories as $bsSc)
                    <a href="{{ \App\Support\Permalinks::productCategoryUrl($bsSc->slug) }}" class="list-group-item list-group-item-action {{ $product->categories->contains('id', $bsSc->id) ? 'active' : '' }}">{{ $bsSc->name }}</a>
                @endforeach
            </div>
        </div>
    </aside>
    </div>

    {{-- دکمه‌ی مداد ویرایش (فقط ادمین) — منطق مشترک در partial؛ هر ردیف: [سلکتور، عنوان، id فیلد تنظیمات، کلید استایل GSE] --}}
    @include('frontend.partials._admin_edit_pencils', [
        'bsEditSettingsPage' => 'shop-single-settings',
        'bsEditMap' => [
        ['#productGallery', 'گالری', 'disable-features', 'shop-single-style-image'],
        ['#bsSingleTitle', 'عنوان', 'pbcShopSingleTitleTag', 'shop-single-style-title'],
        ['[data-bs-price-row]', 'قیمت', 'pbcShopSinglePricedOrNumeric', 'shop-single-style-price'],
        ['#bsCountdown', 'شمارش معکوس', 'pbcShopSingleCountdownTitle', null],
        ['#bsLiveVisitors', 'بینندگان زنده', 'pbcShopSingleLiveVisitors', null],
        ['p.bs-single-right-text', 'متن راست', null, 'shop-single-right-text'],
        ['.bs-single-variations', 'متغیرها', null, 'shop-single-variations'],
        ['.bs-single-qty', 'ورودی تعداد', null, 'shop-single-quantity-input'],
        ['.bs-single-add-to-cart', 'افزودن به سبد', 'pbcShopSingleFlexboxAddToCart', 'shop-single-style-add-to-cart'],
        ['.bs-single-compare', 'مقایسه', null, 'shop-single-style-compare'],
        ['.bs-single-wishlist', 'علاقه\u200cمندی', null, 'shop-single-style-wishlist'],
        ['.bs-single-meta', 'لینک\u200cهای متا', null, 'shop-single-meta-links'],
        ['#bsGenericAfterMeta', 'محتوای پس از متا', 'pbcShopSingleGenericContentAfterMeta', null],
        ['#bsTrustBadges', 'نشان\u200cهای اعتماد', 'pbcShopSingleTrustBadgesTitle', null],
        ['#bsPhoneBox', 'کمک تلفنی', 'pbcShopSinglePhoneHelpBox', null],
        ['#bsTabsNav', 'زبانه\u200cها', 'pbcShopSingleProductTabsLayout', 'shop-single-tabs'],
        ['#bsTabsWrap .tab-content', 'محتوای زبانه', null, 'shop-single-tab-content'],
        ['#bsSingleRelated', 'محصولات مشابه', 'pbcShopSingleRelatedItemsColumnsBtn', null],
        ['#bsRecentlyViewed', 'اخیراً مشاهده\u200cشده', 'pbcShopSingleRecentlyViewed', null],
        ['#bsStickyBar', 'نوار چسبان سبد', 'pbcShopSingleStickyAddToCart', 'shop-single-sticky-add-to-cart'],
        ['#bsSingleSidebar', 'نوار کناری', 'pbcShopSingleSidebarBtn', null]
        ],
    ])

    <div id="bsLightbox"><img alt=""></div>
    <script>
        (function () {
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-qty]'), function (b) {
                b.addEventListener('click', function () {
                    var q = b.closest('.input-group').querySelector('input[name=quantity]'), v = (parseInt(q.value, 10) || 1) + parseInt(b.getAttribute('data-bs-qty'), 10);
                    q.value = Math.max(1, Math.min(100, v));
                });
            });
            // بعد از ثبت پرسش (redirect با #bsTabFaq) زبانه‌ی سوالات باز شود
            // (بعد از load تا اسکریپت Bootstrap آماده باشد)
            if (location.hash === '#bsTabFaq') { window.addEventListener('load', function () { var fb = document.querySelector('[data-bs-target="#bsTabFaq"]'); if (fb) fb.click(); }); }
            // «شمارش معکوس»: هر ثانیه از data-end (میلی‌ثانیه‌ی epoch) تا پایان حراج؛ پایان‌یافته = مخفی
            var cd = document.getElementById('bsCountdown');
            function bsCountdownTick() {
                if (!cd) return;
                var end = parseInt(cd.getAttribute('data-end'), 10);
                if (!end) return;
                var left = Math.max(0, Math.floor((end - Date.now()) / 1000));
                if (left <= 0) { cd.style.display = 'none'; return; }
                var p = function (n) { return String(n).padStart(2, '0'); };
                cd.querySelector('[data-cd=d]').textContent = p(Math.floor(left / 86400));
                cd.querySelector('[data-cd=h]').textContent = p(Math.floor(left % 86400 / 3600));
                cd.querySelector('[data-cd=m]').textContent = p(Math.floor(left % 3600 / 60));
                cd.querySelector('[data-cd=s]').textContent = p(left % 60);
            }
            window.bsCountdownTick = bsCountdownTick;
            bsCountdownTick(); setInterval(bsCountdownTick, 1000);
            // «بینندگان زنده»: متن بر اساس حالت؛ در حالت viewers هر ۲۵ ثانیه ضربان به سرور می‌رود
            var lv = document.getElementById('bsLiveVisitors');
            function bsLiveRender() {
                if (!lv) return;
                var m = lv.getAttribute('data-mode'), n = 0, t = '';
                if (m === 'viewers') { n = parseInt(lv.getAttribute('data-viewers'), 10) || 0; t = n + ' نفر در حال مشاهده‌ی این محصول هستند'; }
                else if (m === 'cart-adds') { n = parseInt(lv.getAttribute('data-cart-adds'), 10) || 0; t = n + ' نفر در ۷ روز اخیر این محصول را به سبد خود اضافه کرده‌اند'; }
                lv.querySelector('[data-bs-live-text]').textContent = t;
                lv.style.display = (m !== 'disabled' && n > 0) ? '' : 'none';
            }
            function bsLivePing() {
                if (!lv || lv.getAttribute('data-mode') !== 'viewers') return;
                var tk = document.querySelector('meta[name=csrf-token]');
                fetch(lv.getAttribute('data-url'), { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': tk ? tk.content : '' } })
                    .then(function (r) { return r.json(); }).then(function (j) { lv.setAttribute('data-viewers', j.count); bsLiveRender(); }).catch(function () {});
            }
            window.bsLiveRefresh = function () { bsLiveRender(); bsLivePing(); }; // برای پیش‌نمایش زنده‌ی پنل
            bsLiveRender(); bsLivePing();
            setInterval(function () { if (!document.hidden) bsLivePing(); }, 25000);
            var g = document.getElementById('productGallery'), lb = document.getElementById('bsLightbox');
            if (g) {
                g.addEventListener('mousemove', function (e) {
                    if (g.getAttribute('data-zoom') !== '1') return;
                    var img = g.querySelector('.carousel-item.active img'); if (!img) return;
                    var r = g.getBoundingClientRect();
                    img.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + '% ' + ((e.clientY - r.top) / r.height * 100) + '%';
                });
                g.addEventListener('click', function (e) {
                    if (g.getAttribute('data-lightbox') !== '1' || e.target.tagName !== 'IMG') return;
                    lb.querySelector('img').src = e.target.src; lb.classList.add('is-open');
                });
            }
            if (lb) lb.addEventListener('click', function () { lb.classList.remove('is-open'); });
            // گالری/توضیحات اختصاصی متغیر: انتخاب متغیرِ دارای عکس، گالری اصلی را با عکس‌های
            // همان متغیر جایگزین می‌کند؛ متغیر بدون عکس یا «انتخاب گزینه…» گالری اصلی محصول را برمی‌گرداند.
            var vsel = document.querySelector('.bs-single-variations'), gin = g && g.querySelector('.carousel-inner'),
                gth = document.getElementById('bsGalleryThumbs'), vdesc = document.getElementById('bsVarDesc');
            if (vsel && gin) {
                var orig = { inner: gin.innerHTML, thumbs: gth ? gth.innerHTML : '', count: gin.children.length };
                var galleryCount = function (n) {
                    Array.prototype.forEach.call(g.querySelectorAll('.carousel-control-prev, .carousel-control-next'), function (b) { b.style.display = n > 1 ? '' : 'none'; });
                    if (gth) gth.style.display = n > 1 ? '' : 'none';
                };
                var galleryBuild = function (urls) {
                    var alt = (document.getElementById('bsSingleTitle') || {}).textContent || '';
                    gin.innerHTML = ''; if (gth) gth.innerHTML = '';
                    urls.forEach(function (u, i) {
                        var item = document.createElement('div'); item.className = 'carousel-item' + (i === 0 ? ' active' : '');
                        var img = document.createElement('img'); img.src = u; img.alt = alt.trim(); img.className = 'd-block w-100 bs-single-image';
                        img.style.aspectRatio = '1/1'; img.style.objectFit = 'contain';
                        item.appendChild(img); gin.appendChild(item);
                        if (!gth || urls.length < 2) return;
                        var t = document.createElement('button'); t.type = 'button'; t.setAttribute('data-bs-target', '#productGallery'); t.setAttribute('data-bs-slide-to', i);
                        t.className = 'btn p-0 border rounded overflow-hidden' + (i === 0 ? ' border-primary border-2' : ''); t.style.width = '64px'; t.style.height = '64px';
                        var ti = document.createElement('img'); ti.src = u; ti.alt = ''; ti.className = 'w-100 h-100'; ti.style.objectFit = 'cover';
                        t.appendChild(ti); gth.appendChild(t);
                    });
                    galleryCount(urls.length);
                };
                var onVariation = function () {
                    var o = vsel.options[vsel.selectedIndex], urls = [];
                    try { urls = JSON.parse((o && o.getAttribute('data-images')) || '[]'); } catch (e) { urls = []; }
                    var d = (o && o.getAttribute('data-description')) || '';
                    if (vdesc) { vdesc.textContent = d; vdesc.style.display = d ? '' : 'none'; }
                    if (urls.length) { galleryBuild(urls); } else { gin.innerHTML = orig.inner; if (gth) gth.innerHTML = orig.thumbs; galleryCount(orig.count); }
                };
                vsel.addEventListener('change', onVariation);
                if (vsel.value) onVariation(); // بازگردانی فرم توسط مرورگر (back/refresh)
            }
            var form = document.getElementById('bsSingleCartForm'), msg = document.getElementById('bsAjaxMsg');
            if (form) form.addEventListener('submit', function (e) {
                if (form.getAttribute('data-ajax') !== '1') return;
                if (e.submitter && !e.submitter.classList.contains('bs-single-add-to-cart')) return; // مقایسه/علاقه‌مندی: ارسال عادی
                e.preventDefault();
                fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name=_token]').value }, body: new FormData(form) })
                    .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                    .then(function (res) {
                        var ok = res.ok && res.j.success;
                        msg.className = 'alert py-2 small alert-' + (ok ? 'success' : 'danger'); msg.textContent = res.j.message || ''; msg.style.display = '';
                        if (ok && window.bsSetCartCount) window.bsSetCartCount(res.j.count);
                        if (window.bsToast) window.bsToast(res.j.message || (ok ? 'به سبد اضافه شد.' : 'خطا در افزودن به سبد'), ok, ok ? @json(route('shop.cart.index')) : null);
                    })
                    .catch(function () { form.setAttribute('data-ajax', '0'); form.submit(); });
            });
        })();
    </script>

    {{-- نوار چسبان «افزودن به سبد» — بعد از خروج فرم اصلی از دید نمایش داده می‌شود --}}
    @if(module_active('shop'))
        <div id="bsStickyBar" class="py-2" @if(!$bsSingleSticky) style="display:none" @endif>
            <div class="container d-flex align-items-center gap-3">
                <div class="flex-grow-1 text-truncate fw-semibold">{{ $product->title }}</div>
                <div class="text-primary fw-bold d-none d-sm-block">{{ $product->formatted_price }}</div>
                <form action="{{ route('shop.cart.add') }}" method="POST" class="m-0">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}"><input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn btn-primary bs-single-sticky-cart" data-bs-cart-btn data-instock="{{ $product->isInStock() ? 1 : 0 }}" data-zero="{{ $bsZeroPrice ? 1 : 0 }}" {{ ($product->isInStock() && ! $bsAskPrice) ? '' : 'disabled' }}><i class="fa-solid fa-cart-plus me-1"></i> افزودن به سبد خرید</button>
                </form>
            </div>
        </div>
        <script>
            (function () {
                var bar = document.getElementById('bsStickyBar'), form = document.getElementById('bsSingleCartForm');
                if (!bar || !form) return;
                function upd() { bar.classList.toggle('is-visible', form.getBoundingClientRect().bottom < 0); }
                window.addEventListener('scroll', upd, { passive: true }); upd();
            })();
        </script>
    @endif

    @include('frontend.partials._share_icons', ['bsShareType' => 'product', 'bsShareTitle' => $product->name ?? ''])
</div>
@endsection
