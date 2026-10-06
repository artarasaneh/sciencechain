@extends('aggregator::seller.layouts.app')

@section('seller-content')
<a href="{{ route('aggregator.sites.products.index', $site) }}" class="small d-inline-block mb-3">&larr; بازگشت به محصولات</a>

<h2 class="h5 mb-1">پیشنهادهای تطبیق — {{ $product->title }}</h2>
<p class="small text-muted mb-3">
    اگر محصول شما همان محصولی است که فروشنده دیگری قبلاً معرفی کرده، می‌توانید درخواست اتصال بدهید.
    اتصال نهایی نیاز به تایید فروشنده مقصد و سپس تایید ادمین دارد.
</p>

@if (session('success'))
<div class="alert alert-success mb-3">{{ session('success') }}</div>
@endif

@if ($product->canonical_product_id)
<div class="card">
    <div class="card-body small text-muted">این محصول قبلاً به یک canonical product متصل است.</div>
</div>
@else

@if ($suggestions->isNotEmpty())
<div class="card mb-3">
    <div class="card-body">
        <h3 class="small font-weight-bold mb-3">پیشنهادهای خودکار</h3>
        @foreach ($suggestions as $suggestion)
        <div class="d-flex align-items-center justify-content-between border rounded px-3 py-2 mb-2">
            <div>
                <div class="small">
                    این محصول شبیه «{{ $suggestion['canonical']->title }}» است — می‌خواهید متصل شوید؟
                </div>
                <div class="text-muted mt-1" style="font-size:.75rem">میزان تطابق: {{ $suggestion['confidence'] }}٪</div>
            </div>
            <form method="POST" action="{{ route('aggregator.sites.products.matching.request', [$site, $product]) }}">
                @csrf
                <input type="hidden" name="canonical_product_id" value="{{ $suggestion['canonical']->id }}">
                <input type="hidden" name="confidence_score" value="{{ $suggestion['confidence'] }}">
                <button type="submit" class="btn btn-primary btn-sm">درخواست اتصال</button>
            </form>
        </div>
        @endforeach
    </div>
</div>
@endif

<div class="card">
    <div class="card-body">
        <h3 class="small font-weight-bold mb-3">جستجوی دستی</h3>
        <form method="GET" action="{{ route('aggregator.sites.products.matching.show', [$site, $product]) }}" class="d-flex mb-3" style="gap:.5rem">
            <input type="text" name="q" value="{{ $searchQuery }}" placeholder="عنوان محصول را جستجو کنید..." class="form-control">
            <button type="submit" class="btn btn-secondary btn-sm text-nowrap">جستجو</button>
        </form>

        @if ($searchQuery !== '')
            @forelse ($searchResults as $canonical)
            <div class="d-flex align-items-center justify-content-between border rounded px-3 py-2 mb-2">
                <div class="small">{{ $canonical->title }}</div>
                <form method="POST" action="{{ route('aggregator.sites.products.matching.request', [$site, $product]) }}">
                    @csrf
                    <input type="hidden" name="canonical_product_id" value="{{ $canonical->id }}">
                    <button type="submit" class="btn btn-primary btn-sm">درخواست اتصال</button>
                </form>
            </div>
            @empty
            <p class="small text-muted mb-0">نتیجه‌ای یافت نشد.</p>
            @endforelse
        @endif
    </div>
</div>
@endif
@endsection
