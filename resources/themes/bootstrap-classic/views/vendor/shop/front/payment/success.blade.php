@extends('frontend.layouts.theme')

@section('title', 'پرداخت موفق | ' . bs_site_title())

@section('content')
<div class="container py-5 text-center" style="max-width:600px;">
    <div class="mb-4">
        <i class="fa-solid fa-circle-check text-success" style="font-size:5rem;"></i>
    </div>
    <h1 class="h4 mb-3">پرداخت شما با موفقیت انجام شد</h1>
    @php
        // «نمایش شماره سفارش» (تنظیم پنل: فروشگاه ‹ تنظیمات بایگانی ‹ سبد خرید)
        $bsOrderNo = $payment->order_id ? \Modules\Shop\Models\Order::whereKey($payment->order_id)->value('order_number') : null;
        $bsOrderNoOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_archive_cart_order_number_enabled', true), FILTER_VALIDATE_BOOLEAN);
    @endphp
    <p class="text-muted mb-4">
        @if($bsOrderNo)<span data-bs-order-number-wrap @if(!$bsOrderNoOn) style="display:none" @endif>شماره سفارش: <strong data-bs-order-number>{{ $bsOrderNo }}</strong><br></span>@endif
        کد پیگیری: <strong>{{ $payment->payment_ref }}</strong><br>
        مبلغ پرداخت‌شده: <strong>{{ \App\Support\Price::number($payment->amount) }} تومان</strong>
    </p>
    <div class="d-flex justify-content-center gap-2">
        <a href="{{ route('shop.orders.index') }}" class="btn btn-primary">مشاهده سفارش‌های من</a>
        <a href="{{ url('/') }}" class="btn btn-outline-secondary">بازگشت به صفحه اصلی</a>
    </div>
</div>
@endsection
