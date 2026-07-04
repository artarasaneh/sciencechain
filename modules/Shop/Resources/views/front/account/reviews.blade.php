@extends('shop::front.account.layout')
@section('title', 'نظرات من')

@section('account-content')
@if($pendingItems->isNotEmpty())
<div class="card mb-4">
    <div class="card-header"><h5>می‌توانید برای این محصولات نظر بدهید</h5></div>
    <div class="card-divider"></div>
    <div class="card-body card-body--padding--2">
        @foreach($pendingItems as $item)
        <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
            <div class="d-flex align-items-center" style="gap:.75rem">
                <img src="{{ $item->product?->main_image_url }}" style="width:48px;height:48px;object-fit:cover;border-radius:.25rem">
                <span class="small">{{ $item->product_title }}</span>
            </div>
            <a href="{{ route('shop.account.reviews.create', $item->product_id) }}" class="btn btn-secondary btn-sm">ثبت نظر</a>
        </div>
        @endforeach
    </div>
</div>
@endif

<div class="card">
    <div class="card-header"><h5>نظرات ثبت‌شده</h5></div>
    <div class="card-divider"></div>
    <div class="card-body card-body--padding--2">
        @forelse($myReviews as $review)
        <div class="d-flex align-items-start py-3 border-bottom" style="gap:.75rem">
            <img src="{{ $review->product?->main_image_url }}" style="width:48px;height:48px;object-fit:cover;border-radius:.5rem;flex-shrink:0">
            <div class="flex-grow-1">
                <div class="d-flex align-items-center justify-content-between flex-wrap">
                    <p class="mb-0 font-weight-bold small">{{ $review->product?->title }}</p>
                    <span class="badge badge-light">
                        {{ $review->status === 'approved' ? 'تأیید شده' : ($review->status === 'pending' ? 'در انتظار تأیید' : 'رد شده') }}
                    </span>
                </div>
                <div class="small" style="color:#e8a53f">{{ $review->starDisplay() }}</div>
                @if($review->title)
                    <p class="mb-0 small font-weight-bold mt-1">{{ $review->title }}</p>
                @endif
                <p class="mb-0 small text-muted mt-1">{{ $review->body }}</p>
                <p class="mb-0 text-muted mt-1" style="font-size:.75rem">{{ $review->created_at->diffForHumans() }}</p>
            </div>
        </div>
        @empty
        <p class="text-center text-muted py-5 mb-0">هنوز نظری ثبت نکرده‌اید.</p>
        @endforelse
    </div>
</div>

<div class="mt-3">{{ $myReviews->links() }}</div>
@endsection
