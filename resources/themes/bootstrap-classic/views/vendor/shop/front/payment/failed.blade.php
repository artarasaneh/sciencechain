@extends('frontend.layouts.theme')

@section('title', 'پرداخت ناموفق | ' . bs_site_title())

@section('content')
<div class="container py-5 text-center" style="max-width:600px;">
    <div class="mb-4">
        <i class="fa-solid fa-circle-xmark text-danger" style="font-size:5rem;"></i>
    </div>
    <h1 class="h4 mb-3">پرداخت انجام نشد</h1>
    <p class="text-muted mb-4">{{ $error }}</p>
    <div class="d-flex justify-content-center gap-2">
        <a href="{{ route('shop.checkout.review') }}" class="btn btn-primary">تلاش دوباره</a>
        <a href="{{ route('shop.cart.index') }}" class="btn btn-outline-secondary">بازگشت به سبد خرید</a>
    </div>
</div>
@endsection
