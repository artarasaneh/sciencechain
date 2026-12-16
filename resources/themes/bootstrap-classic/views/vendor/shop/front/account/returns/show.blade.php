@extends('frontend.layouts.app')

@section('title', 'مرجوعی ' . $returnRequest->return_number . ' | ' . bs_site_title())

@section('page-content')
<div class="container py-4 bs-account-container">
    <div class="row g-4">
        <div class="col-lg-3">
            @include('shop::front.account._sidebar')
        </div>
        <div class="col-lg-9 bs-account-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h5 mb-0">مرجوعی {{ $returnRequest->return_number }}</h1>
                <span class="badge bg-secondary fs-6">{{ \Modules\Shop\Models\ReturnRequest::statusLabel($returnRequest->status) }}</span>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        @if($returnRequest->orderItem->product_snapshot['image'] ?? null)
                            <img src="{{ asset('storage/' . $returnRequest->orderItem->product_snapshot['image']) }}" alt="" width="56" height="56" style="object-fit:cover;border-radius:4px;">
                        @endif
                        <div>
                            <div class="fw-bold">{{ $returnRequest->orderItem->product_snapshot['title'] ?? '' }}</div>
                            <div class="small bs-muted">سفارش {{ $returnRequest->order->order_number ?? '' }}</div>
                        </div>
                    </div>
                    <dl class="row small mb-0">
                        <dt class="col-3">دلیل</dt>
                        <dd class="col-9">{{ \Modules\Shop\Models\ReturnRequest::reasonLabel($returnRequest->reason) }}</dd>
                        @if($returnRequest->description)
                            <dt class="col-3">توضیحات</dt>
                            <dd class="col-9">{{ $returnRequest->description }}</dd>
                        @endif
                        @if($returnRequest->admin_note)
                            <dt class="col-3">یادداشت پشتیبانی</dt>
                            <dd class="col-9">{{ $returnRequest->admin_note }}</dd>
                        @endif
                        @if($returnRequest->refund_amount)
                            <dt class="col-3">مبلغ بازگشتی</dt>
                            <dd class="col-9">{{ \App\Support\Price::number($returnRequest->refund_amount) }} تومان</dd>
                        @endif
                        <dt class="col-3">تاریخ ثبت</dt>
                        <dd class="col-9">{{ $returnRequest->created_at->format('Y/m/d H:i') }}</dd>
                    </dl>
                </div>
            </div>

            <a href="{{ route('shop.account.returns') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-arrow-right me-1"></i> بازگشت به لیست
            </a>
        </div>
    </div>
</div>
@endsection
