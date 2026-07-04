@extends('frontend.layouts.theme')

@section('title', 'محصولات فروشندگان | ' . config('app.name'))

@section('content')
            <div class="block-header block-header--has-breadcrumb block-header--has-title">
                <div class="container">
                    <div class="block-header__body">
                        <nav class="breadcrumb block-header__breadcrumb" aria-label="breadcrumb">
                            <ol class="breadcrumb__list">
                                <li class="breadcrumb__spaceship-safe-area" role="presentation"></li>
                                <li class="breadcrumb__item breadcrumb__item--parent breadcrumb__item--first">
                                    <a href="{{ route('home') }}" class="breadcrumb__item-link">خانه</a>
                                </li>
                                <li class="breadcrumb__item breadcrumb__item--current breadcrumb__item--last" aria-current="page">
                                    <span class="breadcrumb__item-link">محصولات فروشندگان</span>
                                </li>
                                <li class="breadcrumb__title-safe-area" role="presentation"></li>
                            </ol>
                        </nav>
                        <h1 class="block-header__title">محصولات فروشندگان</h1>
                    </div>
                </div>
            </div>

            <div class="block">
                <div class="container">
                    @if ($products->count() > 0)
                    <div class="products-view__list products-list products-list--grid--4" data-layout="grid" data-with-features="false">
                        <div class="products-list__content">
                            @foreach ($products as $group)
                            @php
                                $product = $group->representative;
                                $title   = $product->canonicalProduct->title ?? $product->title;
                                $image   = $product->canonicalProduct->representative_image_url ?? $product->image_url;
                                $placeholders = ['product-1-245x245.jpg','product-2-245x245.jpg','product-3-245x245.jpg','product-4-245x245.jpg','product-5-245x245.jpg','product-6-245x245.jpg'];
                                $fallback = theme_asset('images/products/' . $placeholders[$product->id % 6]);
                                $imgSrc   = $image ?: $fallback;
                            @endphp
                            <div class="products-list__item">
                                <div class="product-card">
                                    <div class="product-card__image">
                                        <div class="image image--type--product">
                                            <a href="{{ route('aggregator.products.show', $product->slug) }}" class="image__body">
                                                <img class="image__tag" src="{{ $imgSrc }}" alt="{{ $title }}"
                                                     onerror="this.onerror=null;this.src='{{ $fallback }}'">
                                            </a>
                                        </div>
                                    </div>
                                    <div class="product-card__info">
                                        <div class="product-card__name">
                                            <a href="{{ route('aggregator.products.show', $product->slug) }}">{{ $title }}</a>
                                        </div>
                                        @if ($group->member_count >= 2)
                                        <div class="product-card__vendor text-xs text-indigo-600">
                                            {{ $group->member_count }} فروشنده — مقایسه قیمت
                                        </div>
                                        @else
                                        <div class="product-card__vendor text-xs text-gray-500">
                                            فروشنده: {{ $product->site->site_name }}
                                        </div>
                                        @endif
                                    </div>
                                    <div class="product-card__footer">
                                        <div class="product-card__prices">
                                            <div class="product-card__price product-card__price--current">
                                                {{ number_format($product->price) }} تومان
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-4">
                        {{ $products->links() }}
                    </div>
                    @else
                    <p class="text-center text-gray-500 py-10">هنوز محصولی برای نمایش وجود ندارد.</p>
                    @endif
                </div>
            </div>
@endsection
