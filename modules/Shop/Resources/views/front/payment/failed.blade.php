@extends('frontend.layouts.app')

@section('title', 'پرداخت ناموفق')

@section('content')
<div class="block-space block-space--layout--spaceship-ledge-height"></div>
<div class="block">
    <div class="container container--max--sm">
        <div class="card text-center" style="padding:3rem 2rem">
            <div class="mx-auto mb-4 d-flex align-items-center justify-content-center rounded-circle"
                 style="width:80px;height:80px;background:#fdecea">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#e52727" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </div>

            <h1 class="h3 mb-2">پرداخت ناموفق</h1>
            <p class="text-muted mb-3">متأسفانه پرداخت شما انجام نشد.</p>

            @if($error)
                <div class="alert alert-danger text-start mb-4">{{ $error }}</div>
            @endif

            <p class="text-muted mb-4" style="font-size:.85rem">
                مبلغی از حساب شما کسر نشده است. می‌توانید دوباره تلاش کنید.
            </p>

            <div class="d-flex flex-wrap justify-content-center" style="gap:.75rem">
                <a href="{{ route('shop.checkout.review') }}" class="btn btn-primary">تلاش مجدد</a>
                <a href="{{ route('shop.cart.index') }}" class="btn btn-secondary">بازگشت به سبد خرید</a>
            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
