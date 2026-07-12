@extends('frontend.layouts.theme')

@section('title', $category->name . ' | ' . config('app.name'))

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
                                                <span class="filters-button__icon"><svg width="16" height="16"><path d="M7,14v-2h9v2H7z M14,7h2v2h-2V7z M12.5,6C12.8,6,13,6.2,13,6.5v3c0,0.3-0.2,0.5-0.5,0.5h-2C10.2,10,10,9.8,10,9.5v-3C10,6.2,10.2,6,10.5,6H12.5z M7,2h9v2H7V2z M5.5,5h-2C3.2,5,3,4.8,3,4.5v-3C3,1.2,3.2,1,3.5,1h2C5.8,1,6,1.2,6,1.5v3C6,4.8,5.8,5,5.5,5z M0,2h2v2H0V2z M9,9H0V7h9V9z M2,14H0v-2h2V14z M3.5,11h2C5.8,11,6,11.2,6,11.5v3C6,14.8,5.8,15,5.5,15h-2C3.2,15,3,14.8,3,14.5v-3C3,11.2,3.2,11,3.5,11z" /></svg></span>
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
