{{--
    چیدمان دوم صفحه‌ی اول («Home One» طبق مرجع استاتیک /template/index.html) —
    ترتیب بخش‌ها دقیقاً مطابق همان مرجع: نوار امکانات → کاروسل محصولات ویژه
    (تب‌دار) → حراج ویژه → ۳ زون دسته‌بندی+محصول → کاروسل محصولات افقی →
    کاروسل مقالات (چیدمان شبکه‌ای) → برندها (دسته‌بندی‌ها) → ستون‌های محصول.

    بخش‌های اسلایدشو/برندها/کاروسل ویژه/حراج/مقالات/ستون‌های محصول عیناً
    (کپی مستقیم) از frontend/home.blade.php آمده‌اند — همان دیتای واقعی،
    فقط برچسب "تب‌دار" کاروسل ویژه اینجا از JS مشترک استفاده نمی‌کند (تب‌ها
    فقط نمایشی‌اند، چون این چیدمان یک instance جدا از #featured-tabs-block
    است). بخش‌های واقعاً جدید (نوار امکانات + ۳ زون دسته‌بندی + کاروسل افقی)
    از HomeController::getZoneCategories() و دیتای موجود ساخته شده‌اند.
--}}
@extends('frontend.layouts.theme')

@section('title', config('app.name') . ' | صفحه اصلی')

@push('styles')
<style>
#news-tabs-block-2 .post-card__image a {
    display: block;
    position: relative;
    padding-bottom: 62%;
    overflow: hidden;
}
#news-tabs-block-2 .post-card__image img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}
</style>
@endpush

@section('content')
            {{-- نوار امکانات --}}
            <div class="block-space block-space--layout--divider-xs"></div>
            <div class="block-features block block-features--layout--top-strip">
                <div class="container">
                    <ul class="block-features__list">
                        <li class="block-features__item">
                            <div class="block-features__item-icon">
                                <svg width="32" height="32" viewBox="0 0 48 48"><path d="M44.6,26.9l-1.2-5c0.3-0.1,0.6-0.4,0.6-0.7v-0.8c0-1.7-1.4-3.2-3.2-3.2h-5.7v-1.7c0-0.9-0.7-1.6-1.6-1.6H4.8c-0.9,0-1.6,0.7-1.6,1.6v13.6c0,0.4,0.3,0.8,0.8,0.8c0.4,0,0.8-0.3,0.8-0.8V15.6h28.9v13.6c0,0.4,0.3,0.8,0.8,0.8c0.4,0,0.8-0.3,0.8-0.8v-0.9H44c1.1,0,2,0.7,2.3,1.7H44c-0.4,0-0.8,0.3-0.8,0.8v1.6c0,1.3,1.1,2.4,2.4,2.4h0.9v3.3h-2c-0.6-1.9-2.4-3.2-4.5-3.2c-2.1,0-3.9,1.3-4.5,3.2H18.1c-0.6-1.9-2.4-3.2-4.5-3.2c-2.1,0-3.9,1.3-4.5,3.2H4.8v-1.7H8c0.4,0,0.8-0.3,0.8-0.8S8.4,34.9,8,34.9H0.8c-0.4,0-0.8,0.3-0.8,0.8s0.3,0.8,0.8,0.8h2.5V38c0,0.9,0.7,1.6,1.6,1.6h4.1c0,2.6,2.1,4.8,4.8,4.8s4.8-2.1,4.8-4.8h16.9c0,2.6,2.1,4.8,4.8,4.8s4.8-2.1,4.8-4.8h2.5c0.4,0,0.8-0.3,0.8-0.8v-8C48,28.8,46.5,27.2,44.6,26.9z M13.6,42.9c-1.8,0-3.3-1.5-3.3-3.3s1.5-3.3,3.3-3.3s3.3,1.5,3.3,3.3S15.4,42.9,13.6,42.9z M40,42.9c-1.8,0-3.3-1.5-3.3-3.3s1.5-3.3,3.3-3.3s3.3,1.5,3.3,3.3S41.8,42.9,40,42.9z"/></svg>
                            </div>
                            <div class="block-features__item-info">
                                <div class="block-features__item-title">ارسال سریع</div>
                                <div class="block-features__item-subtitle">در سریع‌ترین زمان ممکن</div>
                            </div>
                        </li>
                        <li class="block-features__item">
                            <div class="block-features__item-icon">
                                <svg width="32" height="32" viewBox="0 0 48 48"><path d="M0.403,23.192c0.998,3.783,2.422,7.199,4.232,10.155c1.81,2.956,4.206,5.777,7.121,8.386c1.613,1.443,3.59,2.435,5.717,2.868c0.377,0.078,0.751-0.165,0.83-0.549c0.078-0.381-0.168-0.752-0.549-0.829c-1.883-0.383-3.632-1.261-5.06-2.538c-2.813-2.517-5.121-5.233-6.859-8.072c-1.739-2.839-3.108-6.13-4.071-9.78c-0.902-3.419-0.07-7.084,2.228-9.803c0.632-0.748,0.954-1.704,0.906-2.69C4.834,9.03,5.483,7.795,6.592,7.116l2.742-1.679l6.261,10.224l-2.742,1.679c-1.043,0.639-2.327,0.696-3.436,0.153c-0.93-0.455-2.048,0.053-2.319,1.052c-0.396,1.462-0.401,3.008-0.015,4.47c0.558,2.115,1.315,4.081,2.249,5.843c0.182,0.343,0.608,0.474,0.951,0.292c0.343-0.182,0.474-0.608,0.292-0.951c-0.884-1.667-1.601-3.532-2.132-5.543c-0.323-1.225-0.319-2.519,0.012-3.744c0.04-0.147,0.206-0.223,0.342-0.156c1.543,0.756,3.334,0.675,4.789-0.216l3.235-1.981c2.322-1.422,3.082-4.485,1.643-6.835l-2.538-4.145c-1.44-2.351-4.516-3.063-6.835-1.643L5.858,5.917C4.31,6.864,3.404,8.585,3.493,10.409c0.031,0.63-0.174,1.239-0.575,1.714C0.324,15.192-0.616,19.33,0.403,23.192z"/></svg>
                            </div>
                            <div class="block-features__item-info">
                                <div class="block-features__item-title">ضمانت اصالت کالا</div>
                                <div class="block-features__item-subtitle">محصولات اصل و تضمین‌شده</div>
                            </div>
                        </li>
                        <li class="block-features__item">
                            <div class="block-features__item-icon">
                                <svg width="32" height="32" viewBox="0 0 48 48"><path d="M46.3,30.2v-3.6c0-3.3-2.7-6-6-6c-3.3,0-6,2.7-6,6v3.6c-1,0.3-1.7,1.3-1.7,2.4v7.7c0,1.4,1.1,2.5,2.5,2.5h10.3c1.4,0,2.5-1.1,2.5-2.5v-7.7C48,31.5,47.3,30.5,46.3,30.2z M40.3,22.2c2.4,0,4.3,2,4.3,4.3v3.5H36v-3.5C36,24.2,37.9,22.2,40.3,22.2z M0,7.7c0-1.4,1.1-2.5,2.5-2.5H42c1.4,0,2.5,1.1,2.5,2.5v11.2c0,0.4-0.4,0.8-0.8,0.8c-0.4,0-0.8-0.4-0.8-0.8V7.7c0-0.5-0.4-0.9-0.9-0.9H2.5c-0.5,0-0.9,0.4-0.9,0.9v25.8c0,0.5,0.4,0.9,0.9,0.9H30c0.4,0,0.8,0.4,0.8,0.8c0,0.4-0.4,0.8-0.8,0.8H2.5C1.1,36,0,34.8,0,33.5V7.7z"/></svg>
                            </div>
                            <div class="block-features__item-info">
                                <div class="block-features__item-title">پرداخت امن</div>
                                <div class="block-features__item-subtitle">درگاه معتبر بانکی</div>
                            </div>
                        </li>
                        <li class="block-features__item">
                            <div class="block-features__item-icon">
                                <svg width="32" height="32" viewBox="0 0 48 48"><path d="M46.218,18.168h-0.262v-0.869c0-1.175-1.211-1.766-2.453-1.766c-0.521,0-0.985,0.094-1.366,0.263l2.303-4.62c0.968-2.263-3.041-4.024-4.372-1.449l-5.184,10.166c-0.35,0.648-0.364,1.449,0.033,2.081h-4.879c1.555-1.597,6.638-3.535,6.638-8.011c0-1.599-0.676-3.02-1.903-4.002c-1.088-0.87-2.52-1.35-4.033-1.35c-2.802,0-5.779,1.758-5.779,5.015c0,2.195,1.426,2.522,2.275,2.522c1.653,0,2.545-1.022,2.545-1.983c0-0.485,0.117-0.981,0.981-0.981c0.906,0,1.003,0.623,1.003,0.891c0,2.284-7.074,4.474-7.074,8.399v2.178c0,1.147,1.319,1.781,2.23,1.781h7.995c1.426,0,2.332-2.195,1.348-3.669c0.265,0.137,0.569,0.21,0.898,0.21h4.552v1.678c0,1.049,1.01,1.781,2.455,1.781s2.455-0.733,2.455-1.781v-1.678h0.262c1.02,0,1.781-1.225,1.781-2.32C48,19.144,47.251,18.168,46.218,18.168z"/></svg>
                            </div>
                            <div class="block-features__item-info">
                                <div class="block-features__item-title">پشتیبانی ۲۴/۷</div>
                                <div class="block-features__item-subtitle">همیشه پاسخگوی شما هستیم</div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- اسلایدشو — عیناً همان بخش frontend/home.blade.php --}}
            @php
                $slideshowInstalled = \Modules\Slideshow\Models\Slide::isModuleInstalled();
                $slides      = $slideshowInstalled
                    ? \Modules\Slideshow\Models\Slide::active()->ordered()->get()
                    : collect();
                $ssSettings  = $slideshowInstalled
                    ? \Illuminate\Support\Facades\DB::table('slideshow_settings')->pluck('value', 'key')
                    : collect();
            @endphp
            <div class="block-space block-space--layout--divider-nl"></div>
            @if($slideshowInstalled && $slides->isNotEmpty())
                @include('slideshow::front.slideshow', ['slides' => $slides, 'settings' => $ssSettings])
            @endif

            {{-- کاروسل محصولات ویژه (پرفروش‌ترین/پربازدیدترین/تخفیف‌دار) --}}
            <div class="block-space block-space--layout--divider-nl"></div>
            <div class="block block-products-carousel" data-layout="grid-5">
                <div class="container">
                    <div class="section-header">
                        <div class="section-header__body">
                            <h2 class="section-header__title">محصولات ویژه</h2>
                            <div class="section-header__spring"></div>
                            <div class="section-header__arrows">
                                <div class="arrow section-header__arrow section-header__arrow--prev arrow--prev">
                                    <button class="arrow__button" type="button"><svg width="7" height="11"><path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z"/></svg></button>
                                </div>
                                <div class="arrow section-header__arrow section-header__arrow--next arrow--next">
                                    <button class="arrow__button" type="button"><svg width="7" height="11"><path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9C-0.1,9.8-0.1,10.4,0.3,10.7z"/></svg></button>
                                </div>
                            </div>
                            <div class="section-header__divider"></div>
                        </div>
                    </div>
                    <div class="block-products-carousel__carousel">
                        <div class="block-products-carousel__carousel-loader"></div>
                        <div class="owl-carousel">
                            @forelse($bestSellingProducts as $product)
                                @include('components.theme.featured-product-card-carousel', compact('product'))
                            @empty
                                <p class="text-muted text-center py-3">محصولی یافت نشد.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- حراج ویژه --}}
            @if($activeFlashSale)
                <div class="block-space block-space--layout--divider-nl"></div>
                @include('flashsale::front.deal-zone', ['sale' => $activeFlashSale])
            @endif

            {{-- ۳ زون: دسته‌بندی برتر + محصولات همان دسته --}}
            @foreach(($zoneCategories ?? collect()) as $zoneCat)
            <div class="block-space block-space--layout--divider-nl"></div>
            <div class="block block-zone">
                <div class="container">
                    <div class="block-zone__body">
                        <div class="block-zone__card category-card category-card--layout--overlay">
                            <div class="category-card__body">
                                <div class="category-card__overlay-image">
                                    <img src="{{ $zoneCat->image ? asset('storage/' . $zoneCat->image) : theme_asset('images/categories/category-overlay-' . ((($loop->index % 3) + 1)) . '.jpg') }}" alt="{{ $zoneCat->name }}">
                                </div>
                                <div class="category-card__content">
                                    <div class="category-card__info">
                                        <div class="category-card__name">
                                            <a href="{{ route('shop.index', ['category' => $zoneCat->slug]) }}">{{ $zoneCat->name }}</a>
                                        </div>
                                        @if($zoneCat->children->isNotEmpty())
                                        <ul class="category-card__children">
                                            @foreach($zoneCat->children->take(6) as $child)
                                            <li><a href="{{ route('shop.index', ['category' => $child->slug]) }}">{{ $child->name }}</a></li>
                                            @endforeach
                                        </ul>
                                        @endif
                                        <div class="category-card__actions">
                                            <a href="{{ route('shop.index', ['category' => $zoneCat->slug]) }}" class="btn btn-primary btn-sm">مشاهده همه</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="block-zone__widget">
                            <div class="block-zone__widget-header">
                                <div class="block-zone__tabs">
                                    <button class="block-zone__tabs-button block-zone__tabs-button--active" type="button">{{ $zoneCat->name }}</button>
                                </div>
                            </div>
                            <div class="block-zone__widget-body">
                                <div class="block-zone__carousel">
                                    <div class="owl-carousel">
                                        @forelse($zoneCat->zoneProducts as $product)
                                            @include('components.theme.featured-product-card-carousel', compact('product'))
                                        @empty
                                            <p class="text-muted text-center py-3">محصولی در این دسته یافت نشد.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach

            {{-- کاروسل محصولات (چیدمان افقی) — محصولات پربازدید --}}
            <div class="block-space block-space--layout--divider-nl"></div>
            <div class="block block-products-carousel" data-layout="horizontal">
                <div class="container">
                    <div class="section-header">
                        <div class="section-header__body">
                            <h2 class="section-header__title">تازه‌ترین محصولات</h2>
                            <div class="section-header__spring"></div>
                            <div class="section-header__arrows">
                                <div class="arrow section-header__arrow section-header__arrow--prev arrow--prev">
                                    <button class="arrow__button" type="button"><svg width="7" height="11"><path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z"/></svg></button>
                                </div>
                                <div class="arrow section-header__arrow section-header__arrow--next arrow--next">
                                    <button class="arrow__button" type="button"><svg width="7" height="11"><path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9C-0.1,9.8-0.1,10.4,0.3,10.7z"/></svg></button>
                                </div>
                            </div>
                            <div class="section-header__divider"></div>
                        </div>
                    </div>
                    <div class="block-products-carousel__carousel">
                        <div class="owl-carousel">
                            @forelse($mostViewedProducts as $product)
                                @include('components.theme.featured-product-card-carousel', compact('product'))
                            @empty
                                <p class="text-muted text-center py-3">محصولی یافت نشد.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- کاروسل مقالات (چیدمان شبکه‌ای) --}}
            @if($newsCategories->isNotEmpty())
            <div class="block-space block-space--layout--divider-nl"></div>
            <div class="block block-posts-carousel block-posts-carousel--layout--grid" data-layout="grid" id="news-tabs-block-2">
                <div class="container">
                    <div class="section-header">
                        <div class="section-header__body">
                            <h2 class="section-header__title">آخرین اخبار</h2>
                            <div class="section-header__spring"></div>
                            <div class="section-header__divider"></div>
                        </div>
                    </div>
                    <div class="block-posts-carousel__carousel">
                        <div class="owl-carousel">
                            @foreach($newsCategories->first()->latestPosts as $post)
                            <div class="block-posts-carousel__item">
                                <div class="post-card">
                                    <div class="post-card__image">
                                        <a href="{{ route('blog.show', $post->slug) }}">
                                            @if($post->featured_image)
                                                <img src="{{ asset('storage/' . $post->featured_image) }}" alt="{{ $post->title }}" loading="lazy">
                                            @else
                                                <img src="{{ theme_asset('images/posts/post-1-730x485.jpg') }}" alt="{{ $post->title }}" loading="lazy">
                                            @endif
                                        </a>
                                    </div>
                                    <div class="post-card__content">
                                        @if($post->category)
                                        <div class="post-card__category">
                                            <a href="{{ route('category.show', $post->category->slug) }}">{{ $post->category->name }}</a>
                                        </div>
                                        @endif
                                        <div class="post-card__title">
                                            <h2><a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a></h2>
                                        </div>
                                        <div class="post-card__date">
                                            توسط <a href="#">{{ $post->user->name ?? 'نویسنده' }}</a> در {{ $post->created_at->translatedFormat('d F Y') }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- برندها (دسته‌بندی‌ها) — عیناً همان بخش frontend/home.blade.php --}}
            @if($shopCategories->isNotEmpty())
            <div class="block-space block-space--layout--divider-nl"></div>
            <div class="block block-brands block-brands--layout--columns-8-full">
                <div class="container">
                    <ul class="block-brands__list">
                        @php $brandFallbacks = range(1, 16); @endphp
                        @foreach($shopCategories as $index => $category)
                        <li class="block-brands__item">
                            <a href="{{ route('shop.index', ['category' => $category->slug]) }}" class="block-brands__item-link">
                                @if($category->image)
                                    <img src="{{ asset('storage/' . $category->image) }}" alt="{{ $category->name }}">
                                @else
                                    <img src="{{ theme_asset('images/brands/brand-' . ($brandFallbacks[$index % 16] ?? 1) . '.png') }}" alt="{{ $category->name }}">
                                @endif
                                <span class="block-brands__item-name">{{ $category->name }}</span>
                            </a>
                        </li>
                        @if(!$loop->last)
                        <li class="block-brands__divider" role="presentation"></li>
                        @endif
                        @endforeach
                    </ul>
                </div>
            </div>
            @endif

            {{-- ستون‌های محصول (محبوب‌ترین/پیشنهاد ویژه/پرفروش‌ترین) — عیناً از frontend/home.blade.php --}}
            <div class="block-space block-space--layout--divider-nl"></div>
            <div class="block block-products-columns">
                <div class="container">
                    <div class="row">
                        <div class="col-4">
                            <div class="block-products-columns__title">محبوب‌ترین</div>
                            <div class="block-products-columns__list">
                                @forelse($topRatedProducts as $product)
                                @php
                                    $imgUrl = $product->mainImage
                                        ? asset('storage/' . $product->mainImage->image_path)
                                        : ($product->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) : theme_asset('images/products/product-1-245x245.jpg'));
                                    $productUrl = route('shop.show', $product->slug);
                                    $hasDiscount = $product->compare_price && $product->compare_price > $product->price;
                                @endphp
                                <div class="block-products-columns__list-item">
                                    <div class="product-card">
                                        <div class="product-card__image">
                                            <div class="image image--type--product">
                                                <a href="{{ $productUrl }}" class="image__body">
                                                    <img class="image__tag" src="{{ $imgUrl }}" alt="{{ $product->title }}">
                                                </a>
                                            </div>
                                        </div>
                                        <div class="product-card__info">
                                            <div class="product-card__name">
                                                <div>
                                                    @if($hasDiscount)
                                                    <div class="product-card__badges"><div class="tag-badge tag-badge--sale">{{ $product->discount_percent }}%</div></div>
                                                    @endif
                                                    <a href="{{ $productUrl }}">{{ $product->title }}</a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="product-card__footer">
                                            <div class="product-card__prices">
                                                @if($hasDiscount)
                                                <div class="product-card__price product-card__price--new">{{ number_format($product->price) }} تومان</div>
                                                <div class="product-card__price product-card__price--old">{{ number_format($product->compare_price) }} تومان</div>
                                                @else
                                                <div class="product-card__price product-card__price--current">{{ number_format($product->price) }} تومان</div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @empty
                                <p class="text-muted text-center py-3">محصولی یافت نشد.</p>
                                @endforelse
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="block-products-columns__title">پیشنهاد ویژه</div>
                            <div class="block-products-columns__list">
                                @forelse($onSaleProducts->take(3) as $product)
                                @php
                                    $imgUrl = $product->mainImage
                                        ? asset('storage/' . $product->mainImage->image_path)
                                        : ($product->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) : theme_asset('images/products/product-1-245x245.jpg'));
                                    $productUrl = route('shop.show', $product->slug);
                                @endphp
                                <div class="block-products-columns__list-item">
                                    <div class="product-card">
                                        <div class="product-card__image">
                                            <div class="image image--type--product">
                                                <a href="{{ $productUrl }}" class="image__body">
                                                    <img class="image__tag" src="{{ $imgUrl }}" alt="{{ $product->title }}">
                                                </a>
                                            </div>
                                        </div>
                                        <div class="product-card__info">
                                            <div class="product-card__name">
                                                <div>
                                                    <div class="product-card__badges"><div class="tag-badge tag-badge--sale">{{ $product->discount_percent }}%</div></div>
                                                    <a href="{{ $productUrl }}">{{ $product->title }}</a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="product-card__footer">
                                            <div class="product-card__prices">
                                                <div class="product-card__price product-card__price--new">{{ number_format($product->price) }} تومان</div>
                                                <div class="product-card__price product-card__price--old">{{ number_format($product->compare_price) }} تومان</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @empty
                                <p class="text-muted text-center py-3">محصول تخفیف‌داری موجود نیست.</p>
                                @endforelse
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="block-products-columns__title">پرفروش‌ترین</div>
                            <div class="block-products-columns__list">
                                @forelse($bestSellingProducts->take(3) as $product)
                                @php
                                    $imgUrl = $product->mainImage
                                        ? asset('storage/' . $product->mainImage->image_path)
                                        : ($product->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) : theme_asset('images/products/product-1-245x245.jpg'));
                                    $productUrl = route('shop.show', $product->slug);
                                    $hasDiscount = $product->compare_price && $product->compare_price > $product->price;
                                @endphp
                                <div class="block-products-columns__list-item">
                                    <div class="product-card">
                                        <div class="product-card__image">
                                            <div class="image image--type--product">
                                                <a href="{{ $productUrl }}" class="image__body">
                                                    <img class="image__tag" src="{{ $imgUrl }}" alt="{{ $product->title }}">
                                                </a>
                                            </div>
                                        </div>
                                        <div class="product-card__info">
                                            <div class="product-card__name">
                                                <div>
                                                    <a href="{{ $productUrl }}">{{ $product->title }}</a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="product-card__footer">
                                            <div class="product-card__prices">
                                                @if($hasDiscount)
                                                <div class="product-card__price product-card__price--new">{{ number_format($product->price) }} تومان</div>
                                                <div class="product-card__price product-card__price--old">{{ number_format($product->compare_price) }} تومان</div>
                                                @else
                                                <div class="product-card__price product-card__price--current">{{ number_format($product->price) }} تومان</div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @empty
                                <p class="text-muted text-center py-3">محصولی یافت نشد.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
@endsection
