@extends('frontend.layouts.theme')

@section('title', $product->title . ' | ' . site_name())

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
    $bsTabsSticky = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_sticky_tabs', false), FILTER_VALIDATE_BOOLEAN);
    $bsShipOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_shipping_returns_tab', true), FILTER_VALIDATE_BOOLEAN);
    $bsShipTitle = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_single_shipping_returns_tab_title', 'ارسال و بازگرد')) ?: 'ارسال و بازگشت';
    $bsShipContent = (string) \App\Models\Setting::get('bootstrap_theme_shop_single_shipping_returns_content', '');
    $bsSingleSticky = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_single_sticky_add_to_cart', false), FILTER_VALIDATE_BOOLEAN);
@endphp
<style>
    .bs-rel-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.5rem; }
    @media (min-width: 768px) { .bs-rel-grid { grid-template-columns: repeat(var(--bs-rel-cols, 4), minmax(0, 1fr)); } }
    #bsTabsNav.bs-tabs-sticky { position: sticky; top: 0; z-index: 1020; background: #fff; }
    @media (min-width: 768px) { #bsTabsWrap.bs-tabs-vertical { display: flex; gap: 1.5rem; align-items: flex-start; } #bsTabsWrap.bs-tabs-vertical > .nav { flex-direction: column; flex: 0 0 220px; border-bottom: 0; } #bsTabsWrap.bs-tabs-vertical > .tab-content { flex: 1 1 auto; min-width: 0; } }
    #bsStickyBar { position: fixed; bottom: 0; inset-inline: 0; z-index: 1030; background: #fff; border-top: 1px solid rgba(0,0,0,.1); box-shadow: 0 -2px 10px rgba(0,0,0,.08); transform: translateY(100%); transition: transform .25s ease; }
    #bsStickyBar.is-visible { transform: none; }
</style>
<div id="bsSingleContainer" class="container py-4">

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

    <div class="row g-5">
        {{-- ═══ گالری تصاویر ═══ --}}
        <div id="bsSingleGallery" class="col-lg-6 {{ $bsSingleLayout === 'default' ? 'order-lg-last' : '' }}">
            @php $bsGalleryImages = $product->images->isNotEmpty() ? $product->images : collect(); @endphp
            <div id="productGallery" class="carousel slide border rounded overflow-hidden mb-2" data-bs-ride="false">
                <div class="carousel-inner">
                    @forelse($bsGalleryImages as $i => $image)
                        <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                            <img src="{{ $image->url }}" class="d-block w-100" alt="{{ $product->title }}" style="aspect-ratio:1/1;object-fit:contain;">
                        </div>
                    @empty
                        <div class="carousel-item active">
                            <img src="{{ $product->main_image_url }}" class="d-block w-100" alt="{{ $product->title }}" style="aspect-ratio:1/1;object-fit:contain;">
                        </div>
                    @endforelse
                </div>
                @if($bsGalleryImages->count() > 1)
                    <button class="carousel-control-prev" type="button" data-bs-target="#productGallery" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon"></span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#productGallery" data-bs-slide="next">
                        <span class="carousel-control-next-icon"></span>
                    </button>
                @endif
            </div>
            @if($bsGalleryImages->count() > 1)
                <div class="d-flex gap-2">
                    @foreach($bsGalleryImages as $i => $image)
                        <button type="button" data-bs-target="#productGallery" data-bs-slide-to="{{ $i }}"
                                class="btn p-0 border rounded overflow-hidden {{ $i === 0 ? 'border-primary border-2' : '' }}" style="width:64px;height:64px;">
                            <img src="{{ $image->url }}" class="w-100 h-100" alt="" style="object-fit:cover;">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ═══ اطلاعات محصول ═══ --}}
        <div class="col-lg-6">
            <{{ $bsSingleTitleTag }} id="bsSingleTitle" class="h3 mb-2">{{ $product->title }}</{{ $bsSingleTitleTag }}>

            @if($product->sku)
                <div class="text-muted small mb-3">کد محصول: {{ $product->sku }}</div>
            @endif

            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="fs-3 fw-bold text-primary">{{ $product->formatted_price }}</span>
                @if($product->compare_price > $product->price)
                    <span class="fs-6 text-decoration-line-through text-muted">{{ number_format($product->compare_price) }} تومان</span>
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

            @if($product->short_description)
                <p class="text-muted">{{ $product->short_description }}</p>
            @endif

            @if(module_active('shop'))
                <form id="bsSingleCartForm" action="{{ route('shop.cart.add') }}" method="POST" class="d-flex align-items-center gap-2 mb-4">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="number" name="quantity" value="1" min="1" max="100" class="form-control" style="width:90px;">
                    <button type="submit" class="btn btn-primary flex-grow-1" {{ $product->isInStock() ? '' : 'disabled' }}>
                        <i class="fa-solid fa-cart-plus me-1"></i> افزودن به سبد خرید
                    </button>
                </form>
            @endif

            @if($product->categories->isNotEmpty())
                <div class="small text-muted">
                    دسته‌بندی:
                    @foreach($product->categories as $cat)
                        <a href="{{ \App\Support\Permalinks::productCategoryUrl($cat->slug) }}" class="text-decoration-none">{{ $cat->name }}</a>@if(!$loop->last), @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ═══ زبانه‌های محصول (توضیحات / ارسال و بازگشت) ═══ --}}
    @if($product->description || $bsShipContent !== '')
        <div class="row mt-5"><div class="col-lg-9">
            <div id="bsTabsWrap" class="{{ $bsTabsLayout === 'vertical' ? 'bs-tabs-vertical' : '' }}">
                <ul id="bsTabsNav" class="nav nav-tabs mb-3 {{ $bsTabsLayout === 'centered' ? 'justify-content-center' : '' }} {{ $bsTabsSticky ? 'bs-tabs-sticky' : '' }}" role="tablist">
                    @if($product->description)
                        <li class="nav-item" role="presentation" data-bs-tabitem="description"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#bsTabDescription" type="button" role="tab">توضیحات محصول</button></li>
                    @endif
                    <li class="nav-item" role="presentation" data-bs-tabitem="shipping" @if(!$bsShipOn || $bsShipContent === '') style="display:none" @endif><button class="nav-link {{ $product->description ? '' : 'active' }}" data-bs-toggle="tab" data-bs-target="#bsTabShipping" type="button" role="tab" data-bs-tab-title>{{ $bsShipTitle }}</button></li>
                </ul>
                <div class="tab-content">
                    @if($product->description)
                        <div class="tab-pane fade show active text-muted" id="bsTabDescription" role="tabpanel">{!! $product->description !!}</div>
                    @endif
                    <div class="tab-pane fade {{ $product->description ? '' : 'show active' }} text-muted" id="bsTabShipping" role="tabpanel" data-bs-tab-content>{!! $bsShipContent !!}</div>
                </div>
            </div>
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
                                <img src="{{ $relatedProduct->main_image_url }}" class="card-img-top" alt="{{ $relatedProduct->title }}" style="aspect-ratio:1/1;object-fit:cover;">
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
    {{-- نوار چسبان «افزودن به سبد» — بعد از خروج فرم اصلی از دید نمایش داده می‌شود --}}
    @if(module_active('shop'))
        <div id="bsStickyBar" class="py-2" @if(!$bsSingleSticky) style="display:none" @endif>
            <div class="container d-flex align-items-center gap-3">
                <div class="flex-grow-1 text-truncate fw-semibold">{{ $product->title }}</div>
                <div class="text-primary fw-bold d-none d-sm-block">{{ $product->formatted_price }}</div>
                <form action="{{ route('shop.cart.add') }}" method="POST" class="m-0">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}"><input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn btn-primary" {{ $product->isInStock() ? '' : 'disabled' }}><i class="fa-solid fa-cart-plus me-1"></i> افزودن به سبد خرید</button>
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
</div>
@endsection
