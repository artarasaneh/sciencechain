@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — کد تخفیف | ' . bs_site_title())

@section('page-content')
<div class="container py-4" style="max-width:700px;">
    @php($bsCurrentStep = 3)
    @include('shop::front.checkout._steps')

    <h1 class="h5 mb-4">کد تخفیف (اختیاری)</h1>

    @if(session('error'))
        <div class="alert alert-danger bs-msg"><i class="fa-solid fa-triangle-exclamation bs-msg-icon me-1"></i>{{ session('error') }}</div>
    @endif

    <form action="{{ route('shop.checkout.coupon.post') }}" method="POST" class="mb-4 bs-pay-coupon">
        @csrf
        <div class="input-group">
            <input type="text" name="code" class="form-control" placeholder="کد تخفیف خود را وارد کنید">
            <button type="submit" class="btn btn-outline-primary">اعمال و ادامه</button>
        </div>
    </form>

    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">جمع محصولات</span>
                <span>{{ \App\Support\Price::number($summary['subtotal']) }} تومان</span>
            </div>
            @if($summary['discount'] > 0)
                <div class="d-flex justify-content-between mb-2 text-danger">
                    <span>تخفیف</span>
                    <span>- {{ \App\Support\Price::number($summary['discount']) }} تومان</span>
                </div>
            @endif
            @if($needsShipping ?? true)
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">هزینه ارسال</span>
                <span>{{ \App\Support\Price::number($summary['shipping']) }} تومان</span>
            </div>
            @endif
            <hr>
            <div class="d-flex justify-content-between fw-bold fs-5">
                <span>مبلغ قابل پرداخت</span>
                <span class="text-primary">{{ \App\Support\Price::number($summary['total']) }} تومان</span>
            </div>
        </div>
    </div>

    <form action="{{ route('shop.checkout.coupon.post') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-primary w-100">رد شدن و ادامه بدون کد تخفیف</button>
    </form>
</div>
@include('frontend.partials._admin_edit_pencils_checkout')
@endsection
