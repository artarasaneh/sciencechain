@extends('frontend.layouts.app')

@section('title', 'پرداخت موفق')

@section('content')
<div class="block-space block-space--layout--spaceship-ledge-height"></div>
<div class="block order-success">
    <div class="container container--max--md">
        <div class="order-success__body">
            <div class="order-success__header">
                <div class="order-success__icon">
                    <svg width="100" height="100">
                        <path d="M50,100C22.4,100,0,77.6,0,50S22.4,0,50,0s50,22.4,50,50S77.6,100,50,100z M50,2C23.5,2,2,23.5,2,50
        s21.5,48,48,48s48-21.5,48-48S76.5,2,50,2z M44.2,71L22.3,49.1l1.4-1.4l21.2,21.2l34.4-34.4l1.4,1.4L45.6,71
        C45.2,71.4,44.6,71.4,44.2,71z" />
                    </svg>
                </div>
                <h1 class="order-success__title">پرداخت موفق</h1>
                <div class="order-success__subtitle">سفارش شما با موفقیت ثبت و در حال پردازش است</div>
                <div class="order-success__actions">
                    <a href="{{ route('home') }}" class="btn btn-sm btn-secondary">بازگشت به صفحه اصلی</a>
                    @auth
                        <a href="{{ route('shop.orders.index') }}" class="btn btn-sm btn-primary">مشاهده سفارشات</a>
                    @endauth
                </div>
            </div>
            <div class="card order-success__meta">
                <ul class="order-success__meta-list">
                    <li class="order-success__meta-item">
                        <span class="order-success__meta-title">شماره پیگیری:</span>
                        <span class="order-success__meta-value" dir="ltr">{{ $payment->ref_id ?: $payment->transaction_id }}</span>
                    </li>
                    <li class="order-success__meta-item">
                        <span class="order-success__meta-title">مبلغ پرداختی:</span>
                        <span class="order-success__meta-value">{{ number_format($payment->amount) }} {{ \Modules\Shop\Support\Currency::label() }}</span>
                    </li>
                    <li class="order-success__meta-item">
                        <span class="order-success__meta-title">درگاه پرداخت:</span>
                        <span class="order-success__meta-value">{{ ucfirst($payment->gateway) }}</span>
                    </li>
                    @if($payment->card_number)
                    <li class="order-success__meta-item">
                        <span class="order-success__meta-title">شماره کارت:</span>
                        <span class="order-success__meta-value" dir="ltr">{{ $payment->card_number }}</span>
                    </li>
                    @endif
                    <li class="order-success__meta-item">
                        <span class="order-success__meta-title">زمان پرداخت:</span>
                        <span class="order-success__meta-value">{{ $payment->paid_at?->format('Y/m/d H:i') }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
