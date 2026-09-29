@extends('frontend.layouts.theme')

@section('title', $product->title . ' | ' . site_name())

@section('content')
<div class="container py-4">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">خانه</a></li>
            <li class="breadcrumb-item"><a href="{{ route('shop.index') }}" class="text-decoration-none">فروشگاه</a></li>
            @if($product->categories->isNotEmpty())
                <li class="breadcrumb-item">
                    <a href="{{ \App\Support\Permalinks::productCategoryUrl($product->categories->first()->slug) }}" class="text-decoration-none">
                        {{ $product->categories->first()->name }}
                    </a>
                </li>
            @endif
            <li class="breadcrumb-item active">{{ $product->title }}</li>
        </ol>
    </nav>

    <div class="row g-5">
        {{-- ═══ گالری تصاویر ═══ --}}
        <div class="col-lg-6">
            @php $bsGalleryImages = $product->images->isNotEmpty() ? $product->images : collect(); @endphp
            <div id="productGallery" class="carousel slide border rounded overflow-hidden mb-2" data-bs-ride="false">
                <div class="carousel-inner">
                    @forelse($bsGalleryImages as $i => $image)
                        <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                            <img src="{{ $image->url }}" class="d-block w-100" alt="{{ $product->title }}" style="aspect-ratio:1/1;object-fit:contain;">
                        </div>
                    @empty
                        <div class="carousel-item active">
                            <img src="{{ $product->main_image_url }}" class="d-block w-100" alt="{{ $product->title }}" style="aspect-ratio:1/1;object-fit:contain;">
                        </div>
                    @endforelse
                </div>
                @if($bsGalleryImages->count() > 1)
                    <button class="carousel-control-prev" type="button" data-bs-target="#productGallery" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon"></span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#productGallery" data-bs-slide="next">
                        <span class="carousel-control-next-icon"></span>
                    </button>
                @endif
            </div>
            @if($bsGalleryImages->count() > 1)
                <div class="d-flex gap-2">
                    @foreach($bsGalleryImages as $i => $image)
                        <button type="button" data-bs-target="#productGallery" data-bs-slide-to="{{ $i }}"
                                class="btn p-0 border rounded overflow-hidden {{ $i === 0 ? 'border-primary border-2' : '' }}" style="width:64px;height:64px;">
                            <img src="{{ $image->url }}" class="w-100 h-100" alt="" style="object-fit:cover;">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ═══ اطلاعات محصول ═══ --}}
        <div class="col-lg-6">
            <h1 class="h3 mb-2">{{ $product->title }}</h1>

            @if($product->sku)
                <div class="text-muted small mb-3">کد محصول: {{ $product->sku }}</div>
            @endif

            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="fs-3 fw-bold text-primary">{{ $product->formatted_price }}</span>
                @if($product->compare_price > $product->price)
                    <span class="fs-6 text-decoration-line-through text-muted">{{ number_format($product->compare_price) }} تومان</span>
                    <span class="badge bg-danger">{{ $product->discount_percent }}% تخفیف</span>
                @endif
            </div>

            <div class="mb-3">
                @if($product->isInStock())
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="fa-solid fa-check me-1"></i> موجود در انبار
                    </span>
                @else
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">ناموجود</span>
                @endif
            </div>

            @if($product->short_description)
                <p class="text-muted">{{ $product->short_description }}</p>
            @endif

            @if(module_active('shop'))
                <form action="{{ route('shop.cart.add') }}" method="POST" class="d-flex align-items-center gap-2 mb-4">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="number" name="quantity" value="1" min="1" max="100" class="form-control" style="width:90px;">
                    <button type="submit" class="btn btn-primary flex-grow-1" {{ $product->isInStock() ? '' : 'disabled' }}>
                        <i class="fa-solid fa-cart-plus me-1"></i> افزودن به سبد خرید
                    </button>
                </form>
            @endif

            @if($product->categories->isNotEmpty())
                <div class="small text-muted">
                    دسته‌بندی:
                    @foreach($product->categories as $cat)
                        <a href="{{ \App\Support\Permalinks::productCategoryUrl($cat->slug) }}" class="text-decoration-none">{{ $cat->name }}</a>@if(!$loop->last), @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ═══ توضیحات کامل ═══ --}}
    @if($product->description)
        <div class="row mt-5">
            <div class="col-lg-9">
                <h2 class="h5 border-bottom pb-2 mb-3">توضیحات محصول</h2>
                <div class="text-muted">{!! $product->description !!}</div>
            </div>
        </div>
    @endif

    {{-- ═══ محصولات مشابه ═══ --}}
    @if($related->isNotEmpty())
        <div class="mt-5">
            <h2 class="h5 border-bottom pb-2 mb-4">محصولات مشابه</h2>
            <div class="row g-4">
                @foreach($related as $relatedProduct)
                    <div class="col-6 col-md-3">
                        <div class="card h-100 border-0 shadow-sm">
                            <a href="{{ route('shop.show', $relatedProduct->slug) }}" class="text-decoration-none">
                                <img src="{{ $relatedProduct->main_image_url }}" class="card-img-top" alt="{{ $relatedProduct->title }}" style="aspect-ratio:1/1;object-fit:cover;">
                            </a>
                            <div class="card-body">
                                <a href="{{ route('shop.show', $relatedProduct->slug) }}" class="text-decoration-none text-dark">
                                    <h3 class="h6 mb-2 text-truncate">{{ $relatedProduct->title }}</h3>
                                </a>
                                <span class="fw-bold text-primary">{{ $relatedProduct->formatted_price }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
