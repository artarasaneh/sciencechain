{{--
    کارت محصول مشترک — فاز ۰۷: از /products (index) و صفحه‌ی بروز دسته‌بندی
    (category) هر دو استفاده می‌شود تا مارک‌آپ تکرار نشود. ورودی: $group
    (representative + member_count)، دقیقاً همان شکلی که PublicCatalogController
    و PublicCategoryController تولید می‌کنند.
--}}
@php
    $product = $group->representative;
    $title   = $product->canonicalProduct->title ?? $product->title;
    $image   = $product->canonicalProduct->representative_image_url ?? $product->image_url;
    // جای‌نگهدار خنثی و طراحی خودمان (تصاویر نمونه‌ی قالب RedParts از هسته حذف شدند — ۲۰۲۶-۱۲-۰۸)
    $fallback = asset('images/placeholders/product.svg');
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
