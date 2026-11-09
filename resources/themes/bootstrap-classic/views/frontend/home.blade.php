@extends('frontend.layouts.theme')

@section('title', bs_site_title() . (bs_site_tagline() !== '' ? ' | ' . bs_site_tagline() : ' | صفحه اصلی'))
@php \App\Support\SeoContext::set('home'); @endphp

@section('content')

{{-- ═══ هیرو ═══ --}}
<section class="bg-light py-5 border-bottom">
    <div class="container py-4 text-center">
        <h1 class="display-5 fw-bold mb-3">{{ bs_site_title() }}</h1>
        <p class="lead text-muted mb-4 bs-tagline">{{ bs_site_tagline() !== '' ? bs_site_tagline() : 'خرید آنلاین با بهترین قیمت و ارسال سریع' }}</p>
        @if(module_active('shop'))
            <a href="{{ route('shop.index') }}" class="btn btn-primary btn-lg px-4">مشاهده فروشگاه</a>
        @endif
    </div>
</section>

{{-- ═══ حراج ویژه ═══ --}}
@if($activeFlashSale)
    <section class="bg-danger-subtle border-bottom">
        <div class="container py-3 text-center">
            <span class="fw-bold text-danger">
                <i class="fa-solid fa-bolt me-1"></i> حراج ویژه فعال است — تا اتمام موجودی!
            </span>
        </div>
    </section>
@endif

{{-- ═══ دسته‌بندی‌های فروشگاه ═══ --}}
@if($shopCategories->isNotEmpty())
<section class="py-5">
    <div class="container">
        <h2 class="h4 fw-bold mb-4 text-center">دسته‌بندی‌ها</h2>
        <div class="row g-3 justify-content-center">
            @foreach($shopCategories->take(6) as $category)
                <div class="col-6 col-md-4 col-lg-2 text-center">
                    <a href="{{ \App\Support\Permalinks::productCategoryUrl($category->slug) }}" class="text-decoration-none text-dark">
                        <div class="rounded-circle overflow-hidden mx-auto mb-2 border" style="width:80px;height:80px;">
                            <img src="{{ $category->image_url }}" alt="{{ $category->name }}" class="w-100 h-100" style="object-fit:cover;">
                        </div>
                        <div class="small fw-semibold">{{ $category->name }}</div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@php
    $bsProductSections = [
        'پرفروش‌ترین‌ها'  => $bestSellingProducts,
        'پیشنهاد ویژه'    => $onSaleProducts,
        'پربازدیدترین‌ها' => $mostViewedProducts,
    ];
@endphp

@foreach($bsProductSections as $bsSectionTitle => $bsProducts)
    @if($bsProducts->isNotEmpty())
    <section class="py-5 {{ !$loop->first ? 'bg-light' : '' }}">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="h4 fw-bold mb-0">{{ $bsSectionTitle }}</h2>
                @if(module_active('shop'))
                    <a href="{{ route('shop.index') }}" class="small text-decoration-none">مشاهده همه <i class="fa-solid fa-arrow-left ms-1"></i></a>
                @endif
            </div>
            <div class="row g-4">
                @foreach($bsProducts->take(4) as $product)
                    <div class="col-6 col-md-3">
                        <div class="card h-100 border-0 shadow-sm">
                            <a href="{{ route('shop.show', $product->slug) }}" class="text-decoration-none">
                                <div class="position-relative">
                                    <img src="{{ $product->main_image_url }}" class="bs-thumb card-img-top" alt="{{ $product->title }}">
                                    @if($product->discount_percent > 0)
                                        <span class="badge bg-danger position-absolute top-0 end-0 m-2">{{ $product->discount_percent }}%-</span>
                                    @endif
                                </div>
                            </a>
                            <div class="card-body">
                                <a href="{{ route('shop.show', $product->slug) }}" class="text-decoration-none text-dark">
                                    <h3 class="h6 mb-2 text-truncate">{{ $product->title }}</h3>
                                </a>
                                <div class="fw-bold text-primary">{{ $product->formatted_price }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif
@endforeach

{{-- ═══ محصولات با بالاترین امتیاز ═══ --}}
@if($topRatedProducts->isNotEmpty())
<section class="py-5">
    <div class="container">
        <h2 class="h4 fw-bold mb-4 text-center">پیشنهاد بر اساس امتیاز مشتریان</h2>
        <div class="row g-4 justify-content-center">
            @foreach($topRatedProducts as $product)
                <div class="col-10 col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <a href="{{ route('shop.show', $product->slug) }}" class="text-decoration-none">
                            <img src="{{ $product->main_image_url }}" class="card-img-top" alt="{{ $product->title }}" style="aspect-ratio:4/3;object-fit:cover;">
                        </a>
                        <div class="card-body">
                            <a href="{{ route('shop.show', $product->slug) }}" class="text-decoration-none text-dark">
                                <h3 class="h6 mb-2">{{ $product->title }}</h3>
                            </a>
                            <div class="fw-bold text-primary">{{ $product->formatted_price }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══ آخرین مطالب وبلاگ ═══ --}}
@if($latestPosts->isNotEmpty())
<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h4 fw-bold mb-0">آخرین مطالب</h2>
            <a href="{{ route('blog.index') }}" class="small text-decoration-none">مشاهده همه <i class="fa-solid fa-arrow-left ms-1"></i></a>
        </div>
        <div class="row g-4">
            @foreach($latestPosts->take(3) as $post)
                <div class="col-12 col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        @if($post->featured_image)
                            <a href="{{ route('blog.show', $post->slug) }}">
                                <img src="{{ asset('storage/' . $post->featured_image) }}" class="card-img-top" alt="{{ $post->title }}" style="aspect-ratio:16/9;object-fit:cover;">
                            </a>
                        @endif
                        <div class="card-body">
                            <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-dark">
                                <h3 class="h6">{{ $post->title }}</h3>
                            </a>
                            @if($post->excerpt)
                                <p class="small text-muted mb-0">{{ \Illuminate\Support\Str::limit($post->excerpt, 90) }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection
