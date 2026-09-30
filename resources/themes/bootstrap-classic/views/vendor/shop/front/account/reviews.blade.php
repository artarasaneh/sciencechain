@extends('frontend.layouts.app')

@section('title', 'نظرات من | ' . site_name())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <h1 class="h5 mb-4">نظرات من</h1>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if($pendingItems->isNotEmpty())
                <div class="card mb-4">
                    <div class="card-header fw-bold">محصولاتی که می‌توانید نظر بدهید</div>
                    <ul class="list-group list-group-flush">
                        @foreach($pendingItems as $item)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $item->product->main_image_url ?? '' }}" alt="" width="44" height="44" style="object-fit:cover;border-radius:4px;">
                                    <span>{{ $item->product->title ?? '' }}</span>
                                </div>
                                <a href="{{ route('shop.account.reviews.create', $item->product_id) }}" class="btn btn-sm btn-outline-primary">ثبت نظر</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card">
                <div class="card-header fw-bold">نظرات ثبت‌شده</div>
                @if($myReviews->isEmpty())
                    <div class="card-body text-center text-muted py-4">هنوز نظری ثبت نکرده‌اید.</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach($myReviews as $review)
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <strong>{{ $review->product->title ?? '' }}</strong>
                                    <span class="badge {{ $review->status === 'approved' ? 'bg-success' : ($review->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                        {{ match($review->status) { 'approved' => 'تأیید شده', 'rejected' => 'رد شده', default => 'در انتظار تأیید' } }}
                                    </span>
                                </div>
                                <div class="text-warning mb-1">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="{{ $i <= $review->rating ? 'fa-solid' : 'fa-regular' }} fa-star"></i>
                                    @endfor
                                </div>
                                @if($review->title)
                                    <div class="fw-bold small">{{ $review->title }}</div>
                                @endif
                                <p class="small text-muted mb-0">{{ $review->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <div class="card-footer">
                        {{ $myReviews->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
