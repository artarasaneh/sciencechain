@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — مرور و پرداخت | ' . site_name())

@section('page-content')
<div class="container py-4" style="max-width:800px;">
    @php($bsCurrentStep = 4)
    @include('shop::front.checkout._steps')

    <h1 class="h5 mb-4">مرور نهایی سفارش</h1>

    <div class="card mb-3">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center">
            آدرس تحویل
            <a href="{{ route('shop.checkout.address') }}" class="small">ویرایش</a>
        </div>
        <div class="card-body small">
            <div class="fw-bold">{{ $address->title }} — {{ $address->receiver_name }}</div>
            <div>{{ $address->province }}، {{ $address->city }}، {{ $address->address }}</div>
            <div>{{ $address->phone }}</div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center">
            روش ارسال
            <a href="{{ route('shop.checkout.shipping') }}" class="small">ویرایش</a>
        </div>
        <div class="card-body small">{{ session('checkout.shipping_method', 'ارسال معمولی') }}</div>
    </div>

    <div class="card mb-3">
        <div class="card-header fw-bold">اقلام سفارش</div>
        <ul class="list-group list-group-flush">
            @foreach($cart->items as $item)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ $item->product->main_image_url ?? '' }}" alt="" width="44" height="44" style="object-fit:cover;border-radius:4px;">
                        <span>{{ $item->product->title ?? '' }} × {{ $item->quantity }}</span>
                    </div>
                    <span>{{ number_format($item->line_total) }} تومان</span>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">جمع محصولات</span>
                <span>{{ number_format($summary['subtotal']) }} تومان</span>
            </div>
            @if($summary['discount'] > 0)
                <div class="d-flex justify-content-between mb-2 text-danger">
                    <span>تخفیف</span>
                    <span>- {{ number_format($summary['discount']) }} تومان</span>
                </div>
            @endif
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">هزینه ارسال</span>
                <span>{{ number_format($summary['shipping']) }} تومان</span>
            </div>
            @if($summary['tax'] > 0)
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">مالیات</span>
                    <span>{{ number_format($summary['tax']) }} تومان</span>
                </div>
            @endif
            <hr>
            <div class="d-flex justify-content-between fw-bold fs-5">
                <span>مبلغ قابل پرداخت</span>
                <span class="text-primary">{{ number_format($summary['total']) }} تومان</span>
            </div>
        </div>
    </div>

    <form action="{{ route('shop.checkout.place-order') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-primary btn-lg w-100">
            <i class="fa-solid fa-lock me-1"></i> ثبت نهایی و پرداخت
        </button>
    </form>
</div>
@endsection
