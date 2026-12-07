@extends('frontend.layouts.theme')

{{-- عنوان سئوی دستی دسته (product_categories.meta_title) — Modules\Shop\Support\ProductSeo (۲۰۲۶-۱۲-۰۷) --}}
@section('title', ($category ? \Modules\Shop\Support\ProductSeo::categoryTitle($category, '') . ' — ' : '') . 'فروشگاه | ' . site_name())

@section('content')
            {{-- breadcrumb --}}
            <div class="block-header block-header--has-breadcrumb block-header--has-title">
                <div class="container">
                    <div class="block-header__body">
                        <nav class="breadcrumb block-header__breadcrumb" aria-label="breadcrumb">
                            <ol class="breadcrumb__list">
                                <li class="breadcrumb__spaceship-safe-area" role="presentation"></li>
                                <li class="breadcrumb__item breadcrumb__item--parent breadcrumb__item--first">
                                    <a href="{{ route('home') }}" class="breadcrumb__item-link">خانه</a>
                                </li>
                                @if($category)
                                <li class="breadcrumb__item breadcrumb__item--parent">
                                    <a href="{{ route('shop.index') }}" class="breadcrumb__item-link">فروشگاه</a>
                                </li>
                                <li class="breadcrumb__item breadcrumb__item--current breadcrumb__item--last" aria-current="page">
                                    <span class="breadcrumb__item-link">{{ $category->name }}</span>
                                </li>
                                @else
                                <li class="breadcrumb__item breadcrumb__item--current breadcrumb__item--last" aria-current="page">
                                    <span class="breadcrumb__item-link">فروشگاه</span>
                                </li>
                                @endif
                                <li class="breadcrumb__title-safe-area" role="presentation"></li>
                            </ol>
                        </nav>
                        <h1 class="block-header__title">{{ $category ? $category->name : 'فروشگاه' }}</h1>
                    </div>
                </div>
            </div>

            <div class="block">
                <div class="container">
                    <div class="block-split">
                        {{-- sidebar --}}
                        <div class="sidebar sidebar--offcanvas--always">
                            <div class="sidebar__backdrop"></div>
                            <div class="sidebar__body">
                                <div class="sidebar__header">
                                    <div class="sidebar__title">فیلترها</div>
                                    <button class="sidebar__close" type="button">
                                        <svg width="12" height="12"><path d="M10.8,10.8L10.8,10.8c-0.4,0.4-1,0.4-1.4,0L6,7.4l-3.4,3.4c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L4.6,6L1.2,2.6c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L6,4.6l3.4-3.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L7.4,6l3.4,3.4C11.2,9.8,11.2,10.4,10.8,10.8z" /></svg>
                                    </button>
                                </div>
                                <div class="sidebar__content">
                                    <div class="widget widget-filters widget-filters--offcanvas--always" data-collapse data-collapse-opened-class="filter--opened">
                                        <div class="widget__header widget-filters__header">
                                            <h4>فیلترها</h4>
                                        </div>
                                        <div class="widget-filters__list">
                                            {{-- فیلتر دسته‌بندی --}}
                                            <div class="widget-filters__item">
                                                <div class="filter filter--opened" data-collapse-item>
                                                    <button type="button" class="filter__title" data-collapse-trigger>
                                                        دسته‌بندی‌ها
                                                        <span class="filter__arrow"><svg width="12px" height="7px"><path d="M0.286,0.273 L0.286,0.273 C-0.070,0.629 -0.075,1.204 0.276,1.565 L5.516,6.993 L10.757,1.565 C11.108,1.204 11.103,0.629 10.747,0.273 L10.747,0.273 C10.385,-0.089 9.796,-0.086 9.437,0.279 L5.516,4.296 L1.596,0.279 C1.237,-0.086 0.648,-0.089 0.286,0.273 Z" /></svg></span>
                                                    </button>
                                                    <div class="filter__body" data-collapse-content>
                                                        <div class="filter__container">
                                                            <div class="filter-categories">
                                                                <ul class="filter-categories__list">
                                                                    <li class="filter-categories__item {{ !$category ? 'filter-categories__item--current' : '' }}">
                                                                        <a href="{{ route('shop.index') }}">همه محصولات</a>
                                                                    </li>
                                                                    @foreach($categories as $cat)
                                                                    <li class="filter-categories__item {{ $category?->id === $cat->id ? 'filter-categories__item--current' : '' }}">
                                                                        <a href="{{ \App\Support\Permalinks::productCategoryUrl($cat->slug) }}">{{ $cat->name }}</a>
                                                                        <div class="filter-categories__counter">{{ $cat->products_count }}</div>
                                                                    </li>
                                                                    @endforeach
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            {{-- از این‌جا به بعد یک فرم مشترک: تیک‌زدن هر چک‌باکس (موجودی یا هر
                                                 مقدار ویژگی) خودکار submit می‌شود و چون همه‌ی چک‌باکس‌های دیگر هم
                                                 داخل همین فرم‌اند، وضعیت فعلی‌شان هم خودکار همراه ارسال می‌شود —
                                                 نیازی به input مخفی جداگانه برای هر ویژگی نیست. --}}
                                            <form method="GET" action="{{ route('shop.index') }}" id="filter-form">
                                                @if($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
                                                @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
                                                @if(request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif

                                                {{-- فیلتر موجودی --}}
                                                <div class="widget-filters__item">
                                                    <div class="filter filter--opened" data-collapse-item>
                                                        <button type="button" class="filter__title" data-collapse-trigger>
                                                            موجودی
                                                            <span class="filter__arrow"><svg width="12px" height="7px"><path d="M0.286,0.273 L0.286,0.273 C-0.070,0.629 -0.075,1.204 0.276,1.565 L5.516,6.993 L10.757,1.565 C11.108,1.204 11.103,0.629 10.747,0.273 L10.747,0.273 C10.385,-0.089 9.796,-0.086 9.437,0.279 L5.516,4.296 L1.596,0.279 C1.237,-0.086 0.648,-0.089 0.286,0.273 Z" /></svg></span>
                                                        </button>
                                                        <div class="filter__body" data-collapse-content>
                                                            <div class="filter__container">
                                                                <label class="filter__item">
                                                                    <span class="input-check filter__input">
                                                                        <span class="input-check__body">
                                                                            <input class="input-check__input" type="checkbox" name="in_stock" value="1"
                                                                                {{ request('in_stock') ? 'checked' : '' }}
                                                                                onchange="document.getElementById('filter-form').submit()">
                                                                            <span class="input-check__box"></span>
                                                                            <span class="input-check__icon"><svg width="9px" height="7px"><path d="M9,1.395L3.46,7L0,3.5L1.383,2.095L3.46,4.2L7.617,0L9,1.395Z" /></svg></span>
                                                                        </span>
                                                                    </span>
                                                                    <span class="filter__title">فقط موجود</span>
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- فیلتر ویژگی‌ها (Layered Navigation) — فقط ویژگی‌های «قابل فیلتر» --}}
                                                @foreach($filterableAttributes as $attr)
                                                    @continue($attr->values->isEmpty())
                                                    <div class="widget-filters__item">
                                                        <div class="filter filter--opened" data-collapse-item>
                                                            <button type="button" class="filter__title" data-collapse-trigger>
                                                                {{ $attr->name }}
                                                                <span class="filter__arrow"><svg width="12px" height="7px"><path d="M0.286,0.273 L0.286,0.273 C-0.070,0.629 -0.075,1.204 0.276,1.565 L5.516,6.993 L10.757,1.565 C11.108,1.204 11.103,0.629 10.747,0.273 L10.747,0.273 C10.385,-0.089 9.796,-0.086 9.437,0.279 L5.516,4.296 L1.596,0.279 C1.237,-0.086 0.648,-0.089 0.286,0.273 Z" /></svg></span>
                                                            </button>
                                                            <div class="filter__body" data-collapse-content>
                                                                <div class="filter__container">
                                                                    @foreach($attr->values as $val)
                                                                    <label class="filter__item">
                                                                        <span class="input-check filter__input">
                                                                            <span class="input-check__body">
                                                                                <input class="input-check__input" type="checkbox"
                                                                                    name="attr[{{ $attr->id }}][]" value="{{ $val->id }}"
                                                                                    {{ in_array($val->id, $attrFilters[$attr->id] ?? []) ? 'checked' : '' }}
                                                                                    onchange="document.getElementById('filter-form').submit()">
                                                                                <span class="input-check__box"></span>
                                                                                <span class="input-check__icon"><svg width="9px" height="7px"><path d="M9,1.395L3.46,7L0,3.5L1.383,2.095L3.46,4.2L7.617,0L9,1.395Z" /></svg></span>
                                                                            </span>
                                                                        </span>
                                                                        <span class="filter__title">
                                                                            @if($val->color_code)
                                                                                <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $val->color_code }};margin-inline-end:4px;vertical-align:middle;"></span>
                                                                            @endif
                                                                            {{ $val->value }}
                                                                        </span>
                                                                    </label>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </form>
                                        </div>
                                        @if($category || request('q') || request('in_stock') || !empty($attrFilters))
                                        <div class="widget-filters__actions d-flex mt-4 mx-4">
                                            <a href="{{ route('shop.index') }}" class="btn btn-secondary btn-sm">پاک کردن فیلترها</a>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- /sidebar --}}

                        {{-- محتوای اصلی --}}
                        <div class="block-split__item block-split__item-content col-auto">
                            <div class="block">
                                <div class="products-view">
                                    {{-- نوار ابزار --}}
                                    <div class="products-view__options view-options view-options--offcanvas--always">
                                        <div class="view-options__body">
                                            <button type="button" class="view-options__filters-button filters-button">
                                                <span class="filters-button__icon"><svg width="16" height="16"><path d="M7,14v-2h9v2H7z M14,7h2v2h-2V7z M12.5,6C12.8,6,13,6.2,13,6.5v3c0,0.3-0.2,0.5-0.5,0.5h-2C10.2,10,10,9.8,10,9.5v-3C10,6.2,10.2,6,10.5,6H12.5z M7,2h9v2H7V2z M5.5,5h-2C3.2,5,3,4.8,3,4.5v-3C3,1.2,3.2,1,3.5,1h2C5.8,1,6,1.2,6,1.5v3C6,4.8,5.8,5,5.5,5z M0,2h2v2H0V2z M9,9H0V7h9V9z M2,14H0v-2h2V14z M3.5,11h2C5.8,11,6,11.2,6,11.5v3C6,14.8,5.8,15,5.5,15h-2C3.2,15,3,14.8,3,14.5v-3C3,11.2,3.2,11,3.5,11z" /></svg></span>
                                                <span class="filters-button__title">فیلترها</span>
                                            </button>
                                            <form method="GET" action="{{ route('shop.index') }}" class="d-flex align-items-center ms-3">
                                                @if($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
                                                @if(request('in_stock'))<input type="hidden" name="in_stock" value="1">@endif
                                                <input type="search" name="q" value="{{ request('q') }}"
                                                       placeholder="جستجو..."
                                                       class="form-control form-control-sm" style="width:180px">
                                            </form>
                                            <div class="view-options__legend">
                                                {{ $products->total() }} محصول
                                            </div>
                                            <div class="view-options__spring"></div>
                                            <div class="view-options__select">
                                                <label for="view-option-sort">مرتب‌سازی:</label>
                                                <select id="view-option-sort" class="form-control form-control-sm"
                                                        onchange="window.location=this.value">
                                                    @foreach(['newest' => 'جدیدترین', 'popular' => 'محبوب‌ترین', 'price_asc' => 'ارزان‌ترین', 'price_desc' => 'گران‌ترین'] as $val => $label)
                                                    <option value="{{ request()->fullUrlWithQuery(['sort' => $val, 'page' => null]) }}"
                                                            {{ request('sort', 'newest') === $val ? 'selected' : '' }}>
                                                        {{ $label }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- گرید محصولات --}}
                                    <div class="products-view__list products-list products-list--grid--4" data-layout="grid" data-with-features="false">
                                        <div class="products-list__head">
                                            <div class="products-list__column products-list__column--image">تصویر</div>
                                            <div class="products-list__column products-list__column--meta">کد</div>
                                            <div class="products-list__column products-list__column--product">محصول</div>
                                            <div class="products-list__column products-list__column--rating">قیمت</div>
                                        </div>
                                        <div class="products-list__content">
                                            @forelse($products as $product)
                                            <div class="products-list__item">
                                                <div class="product-card">
                                                    <div class="product-card__image">
                                                        <div class="image image--type--product">
                                                            <a href="{{ route('shop.show', $product->slug) }}" class="image__body">
                                                                @php
                                                                    $placeholders = ['product-1-245x245.jpg','product-2-245x245.jpg','product-3-245x245.jpg','product-4-245x245.jpg','product-5-245x245.jpg','product-6-245x245.jpg'];
                                                                    $fallback = theme_asset('images/products/' . $placeholders[$product->id % 6]);
                                                                    $src = $product->mainImage ? asset('storage/' . $product->mainImage->image_path) : $fallback;
                                                                @endphp
                                                                <img class="image__tag"
                                                                     src="{{ $src }}"
                                                                     alt="{{ $product->title }}"
                                                                     onerror="this.onerror=null;this.src='{{ $fallback }}'">
                                                            </a>
                                                        </div>
                                                        @if($product->compare_price && $product->compare_price > $product->price)
                                                        @php $discount = round((1 - $product->price / $product->compare_price) * 100) @endphp
                                                        <div class="product-card__badges-list">
                                                            <div class="tag-badge tag-badge--sale">{{ $discount }}٪</div>
                                                        </div>
                                                        @elseif($product->is_featured)
                                                        <div class="product-card__badges-list">
                                                            <div class="tag-badge tag-badge--hot">ویژه</div>
                                                        </div>
                                                        @endif
                                                    </div>
                                                    <div class="product-card__info">
                                                        @if($product->sku)
                                                        <div class="product-card__meta">
                                                            <span class="product-card__meta-title">کد:</span> {{ $product->sku }}
                                                        </div>
                                                        @endif
                                                        <div class="product-card__name">
                                                            <a href="{{ route('shop.show', $product->slug) }}">{{ $product->title }}</a>
                                                        </div>
                                                    </div>
                                                    <div class="product-card__footer">
                                                        <div class="product-card__prices">
                                                            @if($product->compare_price && $product->compare_price > $product->price)
                                                            <div class="product-card__price product-card__price--old">
                                                                {{ number_format($product->compare_price) }} تومان
                                                            </div>
                                                            @endif
                                                            <div class="product-card__price product-card__price--current">
                                                                {{ number_format($product->price) }} تومان
                                                            </div>
                                                        </div>
                                                        <button class="product-card__addtocart-icon" type="button" aria-label="افزودن به سبد">
                                                            <svg width="20" height="20"><circle cx="7" cy="17" r="2"/><circle cx="15" cy="17" r="2"/><path d="M20,4.4V5l-1.8,6.3c-0.1,0.4-0.5,0.7-1,0.7H6.7c-0.4,0-0.8-0.3-1-0.7L3.3,3.9C3.1,3.3,2.6,3,2.1,3H0.4C0.2,3,0,2.8,0,2.6V1.4C0,1.2,0.2,1,0.4,1h2.5c1,0,1.8,0.6,2.1,1.6L5.1,3l2.3,6.8c0,0.1,0.2,0.2,0.3,0.2h8.6c0.1,0,0.3-0.1,0.3-0.2l1.3-4.4C17.9,5.2,17.7,5,17.5,5H9.4C9.2,5,9,4.8,9,4.6V3.4C9,3.2,9.2,3,9.4,3h9.2C19.4,3,20,3.6,20,4.4z"/></svg>
                                                        </button>
                                                        <button class="product-card__addtocart-full" type="button">افزودن به سبد</button>
                                                    </div>
                                                </div>
                                            </div>
                                            @empty
                                            <div class="col-12 text-center py-5">
                                                <p class="text-muted">محصولی یافت نشد.</p>
                                                <a href="{{ route('shop.index') }}" class="btn btn-sm btn-secondary mt-2">حذف فیلترها</a>
                                            </div>
                                            @endforelse
                                        </div>
                                    </div>

                                    {{-- صفحه‌بندی --}}
                                    @if($products->hasPages())
                                    <div class="products-view__pagination mt-4">
                                        {{ $products->links() }}
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        {{-- /محتوای اصلی --}}
                    </div>
                    <div class="block-space block-space--layout--before-footer"></div>
                </div>
            </div>
        <!-- /content -->
@endsection
