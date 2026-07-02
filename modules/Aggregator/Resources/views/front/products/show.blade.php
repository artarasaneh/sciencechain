@extends('frontend.layouts.theme')

@section('title', $product->title . ' | ' . config('app.name'))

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
                                <li class="breadcrumb__item breadcrumb__item--current breadcrumb__item--last" aria-current="page">
                                    <span class="breadcrumb__item-link">{{ Str::limit($product->title, 40) }}</span>
                                </li>
                                <li class="breadcrumb__title-safe-area" role="presentation"></li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>

            <div class="block">
                <div class="container">
                    <div class="product product--layout--full">
                        <div class="product__body">
                            <div class="product__card product__card--one"></div>
                            <div class="product__card product__card--two"></div>

                            {{-- تصویر --}}
                            @php
                                $placeholders = ['product-1-500x500.jpg','product-2-500x500.jpg','product-3-500x500.jpg','product-4-500x500.jpg','product-5-500x500.jpg','product-6-500x500.jpg'];
                                $fallback = theme_asset('images/products/' . $placeholders[$product->id % 6]);
                                $imgSrc   = $product->image_url ?: $fallback;
                            @endphp
                            <div class="product-gallery product-gallery--layout--product-full product__gallery" data-layout="product-full">
                                <div class="product-gallery__featured">
                                    <div class="image image--type--product">
                                        <div class="image__body">
                                            <img class="image__tag" src="{{ $imgSrc }}"
                                                 alt="{{ $product->title }}"
                                                 onerror="this.onerror=null;this.src='{{ $fallback }}'">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- هدر محصول --}}
                            <div class="product__header">
                                <h1 class="product__title">{{ $product->title }}</h1>
                            </div>

                            {{-- فروشنده --}}
                            <div class="product__main">
                                <div class="product__excerpt">
                                    فروشنده: <strong>{{ $product->site->site_name }}</strong>
                                </div>
                            </div>

                            {{-- اطلاعات قیمت و خرید --}}
                            <div class="product__info">
                                <div class="product__info-card">
                                    <div class="product__info-body">

                                        {{-- قیمت --}}
                                        <div class="product__prices-stock">
                                            <div class="product__prices">
                                                <div class="product__price product__price--current">
                                                    {{ number_format($product->price) }} تومان
                                                </div>
                                            </div>
                                            @php $inStock = $product->stock_status === 'instock'; @endphp
                                            <div class="status-badge status-badge--style--{{ $inStock ? 'success' : 'failure' }} product__stock status-badge--has-text">
                                                <div class="status-badge__body">
                                                    <div class="status-badge__text">
                                                        {{ $inStock ? 'موجود' : 'ناموجود' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- متا --}}
                                        <div class="product__meta">
                                            <table>
                                                @if($product->sku)
                                                <tr><th>کد محصول</th><td>{{ $product->sku }}</td></tr>
                                                @endif
                                                @if($product->category_raw)
                                                <tr><th>دسته‌بندی</th><td>{{ $product->category_raw }}</td></tr>
                                                @endif
                                                <tr><th>فروشنده</th><td>{{ $product->site->site_name }}</td></tr>
                                            </table>
                                        </div>
                                    </div>

                                    {{-- CTA — این محصول توسط TouchVitrine فروخته نمی‌شود؛ به سایت اصلی فروشنده لینک می‌شود --}}
                                    <div class="product__actions">
                                        <div class="product__actions-item product__actions-item--addtocart">
                                            <a href="{{ $product->product_url }}" target="_blank" rel="noopener noreferrer nofollow"
                                               class="btn btn-primary btn-lg btn-block">
                                                مشاهده و خرید در فروشگاه {{ $product->site->site_name }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- توضیحات --}}
                    @if($product->description)
                    <div class="block-space block-space--layout--divider-nl"></div>
                    <div class="block">
                        <div class="product-tabs product-tabs--layout--full">
                            <div class="product-tabs__pane product-tabs__pane--active">
                                <div class="product-tabs__head">
                                    <ul class="product-tabs__list">
                                        <li class="product-tabs__item product-tabs__item--active">
                                            <a href="#">توضیحات محصول</a>
                                        </li>
                                    </ul>
                                </div>
                                <div class="product-tabs__content">
                                    <div class="product-tabs__pane product-tabs__pane--active">
                                        <div class="typography">
                                            {{ $product->description }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="block-space block-space--layout--before-footer"></div>
                </div>
            </div>
@endsection
