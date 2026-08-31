@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — روش ارسال')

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
                        <a href="{{ route('shop.checkout.shipping') }}" class="breadcrumb__item-link">تسویه‌حساب</a>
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

                @include('shop::front.checkout._progress', ['step' => 2])

                <form method="POST" action="{{ route('shop.checkout.shipping.post') }}">
                    @csrf

                    <div class="card mb-4">
                        <div class="card-header"><h5>روش ارسال</h5></div>
                        <div class="card-divider"></div>
                        <div class="card-body card-body--padding--2">
                            @foreach($shippingMethods as $method)
                                <label class="d-flex align-items-center justify-content-between mb-3 pb-3" style="gap:.75rem;cursor:pointer;{{ ! $loop->last ? 'border-bottom:1px solid #f0f0f0' : '' }}">
                                    <span class="d-flex align-items-center" style="gap:.75rem">
                                        <span class="input-radio">
                                            <span class="input-radio__body">
                                                <input class="input-radio__input" type="radio" name="shipping_method"
                                                       value="{{ $method['id'] }}" {{ $loop->first ? 'checked' : '' }}>
                                                <span class="input-radio__circle"></span>
                                            </span>
                                        </span>
                                        <span class="fw-bold">{{ $method['name'] }}</span>
                                    </span>
                                    <span class="fw-bold">{{ number_format($method['cost']) }} تومان</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="d-flex" style="gap:.75rem">
                        <a href="{{ route('shop.checkout.address') }}" class="btn btn-secondary btn-xl flex-grow-1 text-center">
                            بازگشت
                        </a>
                        <button type="submit" class="btn btn-primary btn-xl flex-grow-1">
                            ادامه — کد تخفیف
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
