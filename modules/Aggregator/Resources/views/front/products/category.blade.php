@extends('frontend.layouts.theme')

@section('title', $category->name . ' | ' . site_name())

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
                                <li class="breadcrumb__item breadcrumb__item--parent">
                                    <a href="{{ route('aggregator.products.index') }}" class="breadcrumb__item-link">محصولات فروشندگان</a>
                                </li>
                                @foreach($ancestors as $ancestor)
                                @if($loop->last)
                                <li class="breadcrumb__item breadcrumb__item--current breadcrumb__item--last" aria-current="page">
                                    <span class="breadcrumb__item-link">{{ $ancestor->name }}</span>
                                </li>
                                @else
                                <li class="breadcrumb__item breadcrumb__item--parent">
                                    <a href="{{ route('aggregator.products.category', $ancestor->slug) }}" class="breadcrumb__item-link">{{ $ancestor->name }}</a>
                                </li>
                                @endif
                                @endforeach
                                <li class="breadcrumb__title-safe-area" role="presentation"></li>
                            </ol>
                        </nav>
                        <h1 class="block-header__title">{{ $category->name }}</h1>
                    </div>
                </div>
            </div>

            <div class="block">
                <div class="container">
                    <div class="block-split">
                        {{-- فاز ۰۷b — همان partial سایدبار /products، با دسته‌ی جاری --}}
                        @include('aggregator::front.products._sidebar', [
                            'category' => $category,
                            'children' => $children,
                            'topCategories' => collect(),
                            'priceMin' => $priceMin,
                            'priceMax' => $priceMax,
                            'sort' => $sort,
                            'filterActionUrl' => route('aggregator.products.category', $category->slug),
                        ])

                        {{-- محتوای اصلی --}}
                        <div class="block-split__item block-split__item-content col-auto">
                            <div class="block">
                                <div class="products-view">
                                    {{-- نوار ابزار --}}
                                    <div class="products-view__options view-options view-options--offcanvas--always">
                                        <div class="view-options__body">
                                            <button type="button" class="view-options__filters-button filters-button">
                                                <span class="filters-button__icon"><svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M0 2h9v2H0zm13 0h3v2h-3zM10 .5h2v5h-2zM0 7h3v2H0zm7 0h9v2H7zM4 5.5h2v5H4zM0 12h9v2H0zm13 0h3v2h-3zm-3-1.5h2v5h-2z"/></svg></span>
                                                <span class="filters-button__title">فیلترها</span>
                                            </button>
                                            <div class="view-options__legend">
                                                {{ $products->total() }} محصول
                                            </div>
                                            <div class="view-options__spring"></div>
                                            <div class="view-options__select">
                                                <label for="view-option-sort">مرتب‌سازی:</label>
                                                <select id="view-option-sort" class="form-control form-control-sm"
                                                        onchange="window.location=this.value">
                                                    @foreach(['' => 'پیش‌فرض', 'price_asc' => 'ارزان‌ترین', 'price_desc' => 'گران‌ترین'] as $val => $label)
                                                    <option value="{{ request()->fullUrlWithQuery(['sort' => $val ?: null, 'page' => null]) }}"
                                                            {{ ($sort ?? '') === $val ? 'selected' : '' }}>
                                                        {{ $label }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- گرید محصولات — از همان کارت مشترک /products استفاده می‌کند --}}
                                    <div class="products-view__list products-list products-list--grid--4" data-layout="grid" data-with-features="false">
                                        <div class="products-list__content">
                                            @forelse($products as $group)
                                                @include('aggregator::front.products._card', ['group' => $group])
                                            @empty
                                            <div class="col-12 text-center py-5">
                                                <p class="text-muted">محصولی در این دسته‌بندی یافت نشد.</p>
                                            </div>
                                            @endforelse
                                        </div>
                                    </div>

                                    @include('aggregator::front.products._pagination', ['products' => $products])
                                </div>
                            </div>
                        </div>
                        {{-- /محتوای اصلی --}}
                    </div>
                    <div class="block-space block-space--layout--before-footer"></div>
                </div>
            </div>
@endsection
