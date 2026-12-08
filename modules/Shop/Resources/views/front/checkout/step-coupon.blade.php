@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — کد تخفیف')

@section('content')
<div class="block-header block-header--has-breadcrumb block-header--has-title">
    <div class="container">
        <div class="block-header__body">
            <nav class="breadcrumb block-header__breadcrumb" aria-label="breadcrumb">
                <ol class="breadcrumb__list">
                    <li class="breadcrumb__item breadcrumb__item--parent">
                        <a href="{{ route('home') }}" class="breadcrumb__item-link">خانه</a>
                    </li>
                    <li class="breadcrumb__item breadcrumb__item--parent">
                        <a href="{{ route('shop.cart.index') }}" class="breadcrumb__item-link">سبد خرید</a>
                    </li>
                    <li class="breadcrumb__item breadcrumb__item--active">
                        <a href="{{ route('shop.checkout.coupon') }}" class="breadcrumb__item-link">تسویه‌حساب</a>
                    </li>
                </ol>
            </nav>
            <h1 class="block-header__title">تسویه‌حساب</h1>
        </div>
    </div>
</div>

<div class="block">
    <div class="container container--max--xl">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8 col-xl-7">

                @include('shop::front.checkout._progress', ['step' => 3])

                @if(session('error'))
                    <div class="alert alert-danger mb-4">{{ session('error') }}</div>
                @endif

                <div class="card mb-4">
                    <div class="card-header"><h5>کد تخفیف</h5></div>
                    <div class="card-divider"></div>
                    <div class="card-body card-body--padding--2">

                        @if($cart->coupon)
                            <div class="d-flex align-items-center justify-content-between p-3 mb-3" style="background:#f0f9f1;border:1px solid #cdeccf;border-radius:6px">
                                <div>
                                    <span class="fw-bold text-success" style="font-family:monospace">{{ $cart->coupon->code }}</span>
                                    <div class="text-success" style="font-size:.8rem">
                                        @if($cart->coupon->type === 'percent') {{ $cart->coupon->value }}٪ تخفیف
                                        @elseif($cart->coupon->type === 'fixed') {{ number_format($cart->coupon->value) }} تومان تخفیف
                                        @else ارسال رایگان @endif
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('shop.cart.coupon.remove') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
                                </form>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('shop.checkout.coupon.post') }}" class="mb-4">
                            @csrf
                            <label class="d-block mb-2">کد تخفیف دارید؟</label>
                            <div class="d-flex" style="gap:.5rem">
                                <input type="text" name="code" placeholder="کد تخفیف را وارد کنید"
                                       value="{{ old('code') }}" class="form-control" style="text-transform:uppercase">
                                <button type="submit" class="btn btn-secondary">اعمال</button>
                            </div>
                        </form>

                        <table class="table table-sm mb-0">
                            <tbody>
                                <tr>
                                    <th>جمع کالاها</th>
                                    <td class="text-end">{{ number_format($summary['subtotal']) }} تومان</td>
                                </tr>
                                @if($summary['discount'] > 0)
                                <tr class="text-success">
                                    <th>تخفیف</th>
                                    <td class="text-end">− {{ number_format($summary['discount']) }} تومان</td>
                                </tr>
                                @endif
                                @if($needsShipping ?? true)
                                <tr>
                                    <th>هزینه ارسال</th>
                                    <td class="text-end">{{ number_format($summary['shipping']) }} تومان</td>
                                </tr>
                                @endif
                                <tr class="fw-bold border-top">
                                    <th>جمع کل</th>
                                    <td class="text-end">{{ number_format($summary['total']) }} تومان</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex" style="gap:.75rem">
                    {{-- سبد مجازی گام ارسال ندارد: بازگشت به سبد --}}
                    <a href="{{ ($needsShipping ?? true) ? route('shop.checkout.shipping') : route('shop.cart.index') }}" class="btn btn-secondary btn-xl flex-grow-1 text-center">
                        بازگشت
                    </a>
                    <a href="{{ route('shop.checkout.review') }}" class="btn btn-primary btn-xl flex-grow-1 text-center">
                        ادامه — مرور سفارش
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
