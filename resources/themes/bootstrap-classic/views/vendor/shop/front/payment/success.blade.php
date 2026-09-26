@extends('frontend.layouts.theme')

@section('title', 'پرداخت موفق | ' . site_name())

@section('content')
<div class="container py-5 text-center" style="max-width:600px;">
    <div class="mb-4">
        <i class="fa-solid fa-circle-check text-success" style="font-size:5rem;"></i>
    </div>
    <h1 class="h4 mb-3">پرداخت شما با موفقیت انجام شد</h1>
    <p class="text-muted mb-4">
        کد پیگیری: <strong>{{ $payment->payment_ref }}</strong><br>
        مبلغ پرداخت‌شده: <strong>{{ number_format($payment->amount) }} تومان</strong>
    </p>
    <div class="d-flex justify-content-center gap-2">
        <a href="{{ route('shop.orders.index') }}" class="btn btn-primary">مشاهده سفارش‌های من</a>
        <a href="{{ url('/') }}" class="btn btn-outline-secondary">بازگشت به صفحه اصلی</a>
    </div>
</div>
@endsection
