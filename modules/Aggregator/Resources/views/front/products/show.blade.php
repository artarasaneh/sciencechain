@extends('frontend.layouts.theme')

@section('title', $displayTitle . ' | ' . config('app.name'))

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
                                    <span class="breadcrumb__item-link">{{ Str::limit($displayTitle, 40) }}</span>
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
                                $imgSrc   = $displayImage ?: $fallback;
                            @endphp
                            <div class="product-gallery product-gallery--layout--product-full product__gallery" data-layout="product-full">
                                <div class="product-gallery__featured">
                                    <div class="image image--type--product">
                                        <div class="image__body">
                                            <img class="image__tag" src="{{ $imgSrc }}"
                                                 alt="{{ $displayTitle }}"
                                                 onerror="this.onerror=null;this.src='{{ $fallback }}'">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- هدر محصول --}}
                            <div class="product__header">
                                <h1 class="product__title">{{ $displayTitle }}</h1>
                                {{-- تگ‌های دسته‌بندی (فاز ۰۷) — فقط اگر محصول دسته‌بندی ساختاریافته داشته باشد --}}
                                @if($product->categories->isNotEmpty())
                                <div class="product__categories tags tags--sm">
                                    <div class="tags__list">
                                        @foreach($product->categories as $cat)
                                            <a href="{{ route('aggregator.products.category', $cat->slug) }}">{{ $cat->name }}</a>
                                        @endforeach
                                    </div>
                                </div>
                                @endif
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

                                    {{-- CTA — فقط برای فروشگاه‌های متصل از طریق افزونه؛ برای فروشگاه اصلی
                                    (is_primary_store) نمایش داده نمی‌شود چون لینک بیرونی واقعی‌ای وجود
                                    ندارد (اغلب همین صفحه یا خالی است) --}}
                                    @unless($product->site->is_primary_store)
                                    <div class="product__actions">
                                        <div class="product__actions-item product__actions-item--addtocart">
                                            <a href="{{ $product->product_url }}" target="_blank" rel="noopener noreferrer nofollow"
                                               class="btn btn-primary btn-lg btn-block">
                                                مشاهده و خرید در فروشگاه {{ $product->site->site_name }}
                                            </a>
                                        </div>
                                    </div>
                                    @endunless
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- مقایسه فروشندگان — فقط وقتی محصول به یک canonical product با ۲+ عضو متصل است --}}
                    @if ($comparisonRows->isNotEmpty())
                    <div class="block-space block-space--layout--divider-nl"></div>
                    <div class="block">
                        <h3 class="block-header__title" style="margin-bottom: 1rem;">مقایسه فروشندگان ({{ $comparisonRows->count() }})</h3>
                        <div class="table-responsive">
                            <table class="w-full text-sm bg-white rounded-xl shadow-sm overflow-hidden">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-right font-medium text-gray-600">فروشنده</th>
                                        <th class="px-4 py-3 text-right font-medium text-gray-600">قیمت</th>
                                        <th class="px-4 py-3 text-right font-medium text-gray-600">موجودی</th>
                                        <th class="px-4 py-3"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($comparisonRows as $row)
                                    <tr class="{{ $row->id === $product->id ? 'bg-indigo-50' : '' }}">
                                        <td class="px-4 py-3">{{ $row->site->site_name }}</td>
                                        <td class="px-4 py-3">{{ number_format($row->price) }} تومان</td>
                                        <td class="px-4 py-3">{{ $row->stock_status === 'instock' ? 'موجود' : 'ناموجود' }}</td>
                                        <td class="px-4 py-3">
                                            @unless($row->site->is_primary_store)
                                            <a href="{{ $row->product_url }}" target="_blank" rel="noopener noreferrer nofollow"
                                               class="text-indigo-600 text-xs">مشاهده و خرید</a>
                                            @endunless
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @else
                    <div class="block-space block-space--layout--divider-nl"></div>
                    <div class="block">
                        <p class="text-sm text-gray-400">
                            اگر فروشنده دیگری همین محصول را دارد، هنگام sync محصول خودش می‌تواند از پنل فروشنده درخواست اتصال به این محصول را ثبت کند.
                        </p>
                    </div>
                    @endif

                    {{-- توضیحات — descriptionHtml از قبل توسط HtmlSanitizerService پاک‌سازی شده (نه raw) --}}
                    @if($descriptionHtml)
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
                                            {!! $descriptionHtml !!}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- long_description (فاز ۵) — longDescriptionHtml هم قبلاً sanitize شده (نه raw) --}}
                    @if($longDescriptionHtml)
                    <div class="block-space block-space--layout--divider-nl"></div>
                    <div class="block">
                        <div class="product-tabs product-tabs--layout--full">
                            <div class="product-tabs__pane product-tabs__pane--active">
                                <div class="product-tabs__head">
                                    <ul class="product-tabs__list">
                                        <li class="product-tabs__item product-tabs__item--active">
                                            <a href="#">توضیحات تکمیلی</a>
                                        </li>
                                    </ul>
                                </div>
                                <div class="product-tabs__content">
                                    <div class="product-tabs__pane product-tabs__pane--active">
                                        <div class="typography">
                                            {!! $longDescriptionHtml !!}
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
