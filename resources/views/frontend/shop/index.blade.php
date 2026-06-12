@extends('frontend.layouts.app')

@section('title', 'فروشگاه | ' . config('app.name'))

@push('head')
    {!! SEOMeta::generate() !!}
    {!! OpenGraph::generate() !!}
@endpush

@push('styles')
    <style>
        .products-view__pagination .pagination { justify-content: center; }
        .product-card .image--type--product .image__body { padding-bottom: 100%; }
        .product-card .image--type--product .image__tag  { object-fit: cover; }
        .product-card__price--old { text-decoration: line-through; color: #999; font-size: .875rem; }
    </style>
@endpush

@section('page-content')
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
                        @if($currentCategory)
                        <li class="breadcrumb__item breadcrumb__item--parent">
                            <a href="{{ route('shop.index') }}" class="breadcrumb__item-link">فروشگاه</a>
                        </li>
                        <li class="breadcrumb__item breadcrumb__item--current breadcrumb__item--last" aria-current="page">
                            <span class="breadcrumb__item-link">{{ $currentCategory->name }}</span>
                        </li>
                        @else
                        <li class="breadcrumb__item breadcrumb__item--current breadcrumb__item--last" aria-current="page">
                            <span class="breadcrumb__item-link">فروشگاه</span>
                        </li>
                        @endif
                        <li class="breadcrumb__title-safe-area" role="presentation"></li>
                    </ol>
                </nav>
                <h1 class="block-header__title">{{ $currentCategory ? $currentCategory->name : 'فروشگاه' }}</h1>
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
                                                            <li class="filter-categories__item {{ !$currentCategory ? 'filter-categories__item--current' : '' }}">
                                                                <a href="{{ route('shop.index') }}">همه محصولات</a>
                                                                <div class="filter-categories__counter">{{ $totalCount }}</div>
                                                            </li>
                                                            @foreach($categories as $cat)
                                                            <li class="filter-categories__item {{ $currentCategory && $currentCategory->id === $cat->id ? 'filter-categories__item--current' : '' }}">
                                                                <a href="{{ route('shop.index', ['category' => $cat->slug]) }}">{{ $cat->name }}</a>
                                                                <div class="filter-categories__counter">{{ $cat->products->count() }}</div>
                                                            </li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="widget-filters__actions d-flex">
                                    @if($currentCategory || $searchQuery)
                                    <a href="{{ route('shop.index') }}" class="btn btn-secondary btn-sm">پاک کردن فیلترها</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- /sidebar --}}

                {{-- محتوای اصلی --}}
                <div class="block-split__item block-split__item-content col-auto">
                    <div class="block">
                        <div class="products-view">
                            {{-- نوار مرتب‌سازی --}}
                            <div class="products-view__options view-options view-options--offcanvas--always">
                                <div class="view-options__body">
                                    <button type="button" class="view-options__filters-button filters-button">
                                        <span class="filters-button__icon"><svg width="16" height="16"><path d="M7,14v-2h9v2H7z M14,7h2v2h-2V7z M12.5,6C12.8,6,13,6.2,13,6.5v3c0,0.3-0.2,0.5-0.5,0.5h-2C10.2,10,10,9.8,10,9.5v-3C10,6.2,10.2,6,10.5,6H12.5z M7,2h9v2H7V2z M5.5,5h-2C3.2,5,3,4.8,3,4.5v-3C3,1.2,3.2,1,3.5,1h2C5.8,1,6,1.2,6,1.5v3C6,4.8,5.8,5,5.5,5z M0,2h2v2H0V2z M9,9H0V7h9V9z M2,14H0v-2h2V14z M3.5,11h2C5.8,11,6,11.2,6,11.5v3C6,14.8,5.8,15,5.5,15h-2C3.2,15,3,14.8,3,14.5v-3C3,11.2,3.2,11,3.5,11z" /></svg></span>
                                        <span class="filters-button__title">فیلترها</span>
                                    </button>
                                    <div class="view-options__legend">
                                        نمایش {{ $products->firstItem() ?? 0 }} تا {{ $products->lastItem() ?? 0 }} از {{ $products->total() }} محصول
                                    </div>
                                    <div class="view-options__spring"></div>
                                    <div class="view-options__select">
                                        <label for="view-option-sort">مرتب‌سازی:</label>
                                        <select id="view-option-sort" class="form-control form-control-sm"
                                            onchange="window.location=this.value">
                                            <option value="{{ route('shop.index', array_merge(request()->except('sort','page'), ['sort'=>'newest'])) }}" {{ $sort==='newest' ? 'selected' : '' }}>جدیدترین</option>
                                            <option value="{{ route('shop.index', array_merge(request()->except('sort','page'), ['sort'=>'popular'])) }}" {{ $sort==='popular' ? 'selected' : '' }}>محبوب‌ترین</option>
                                            <option value="{{ route('shop.index', array_merge(request()->except('sort','page'), ['sort'=>'price_asc'])) }}" {{ $sort==='price_asc' ? 'selected' : '' }}>ارزان‌ترین</option>
                                            <option value="{{ route('shop.index', array_merge(request()->except('sort','page'), ['sort'=>'price_desc'])) }}" {{ $sort==='price_desc' ? 'selected' : '' }}>گران‌ترین</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            {{-- /نوار مرتب‌سازی --}}

                            {{-- گرید محصولات --}}
                            <div class="products-view__list products-list products-list--grid--4" data-layout="grid" data-with-features="false">
                                <div class="products-list__head">
                                    <div class="products-list__column products-list__column--image">تصویر</div>
                                    <div class="products-list__column products-list__column--meta">کد</div>
                                    <div class="products-list__column products-list__column--product">محصول</div>
                                    <div class="products-list__column products-list__column--rating">امتیاز</div>
                                    <div class="products-list__column products-list__column--price">قیمت</div>
                                </div>
                                <div class="products-list__content">
                                    @forelse($products as $product)
                                    <div class="products-list__item">
                                        <div class="product-card">
                                            <div class="product-card__image">
                                                <div class="image image--type--product">
                                                    <a href="#" class="image__body">
                                                        <img class="image__tag"
                                                            src="{{ $product->image ? Storage::disk('public')->url($product->image) : theme_asset('images/products/product-1-245x245.jpg') }}"
                                                            alt="{{ $product->title }}">
                                                    </a>
                                                </div>
                                                @if($product->compare_price && $product->compare_price > $product->price)
                                                <div class="product-card__badges-list">
                                                    <div class="tag-badge tag-badge--sale">تخفیف</div>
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
                                                    <a href="#">{{ $product->title }}</a>
                                                </div>
                                            </div>
                                            <div class="product-card__footer">
                                                <div class="product-card__prices">
                                                    @if($product->compare_price && $product->compare_price > $product->price)
                                                    <div class="product-card__price product-card__price--old">
                                                        {{ number_format($product->compare_price) }} تومان
                                                    </div>
                                                    <div class="product-card__price product-card__price--current">
                                                        {{ number_format($product->price) }} تومان
                                                    </div>
                                                    @else
                                                    <div class="product-card__price product-card__price--current">
                                                        {{ number_format($product->price) }} تومان
                                                    </div>
                                                    @endif
                                                </div>
                                                <button class="product-card__addtocart-icon js-add-to-cart" type="button"
                                                        data-product-id="{{ $product->id }}" aria-label="افزودن به سبد">
                                                    <svg width="20" height="20"><circle cx="7" cy="17" r="2"/><circle cx="15" cy="17" r="2"/><path d="M20,4.4V5l-1.8,6.3c-0.1,0.4-0.5,0.7-1,0.7H6.7c-0.4,0-0.8-0.3-1-0.7L3.3,3.9C3.1,3.3,2.6,3,2.1,3H0.4C0.2,3,0,2.8,0,2.6V1.4C0,1.2,0.2,1,0.4,1h2.5c1,0,1.8,0.6,2.1,1.6L5.1,3l2.3,6.8c0,0.1,0.2,0.2,0.3,0.2h8.6c0.1,0,0.3-0.1,0.3-0.2l1.3-4.4C17.9,5.2,17.7,5,17.5,5H9.4C9.2,5,9,4.8,9,4.6V3.4C9,3.2,9.2,3,9.4,3h9.2C19.4,3,20,3.6,20,4.4z"/></svg>
                                                </button>
                                                <button class="product-card__addtocart-full js-add-to-cart" type="button"
                                                        data-product-id="{{ $product->id }}">افزودن به سبد</button>
                                            </div>
                                        </div>
                                    </div>
                                    @empty
                                    <div class="col-12 text-center py-5">
                                        <p>محصولی یافت نشد.</p>
                                    </div>
                                    @endforelse
                                </div>
                            </div>
                            {{-- /گرید محصولات --}}

                            {{-- صفحه‌بندی --}}
                            @if($products->hasPages())
                            <div class="products-view__pagination">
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
@endsection
