@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — مرور نهایی')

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
                        <a href="{{ route('shop.checkout.review') }}" class="breadcrumb__item-link">تسویه‌حساب</a>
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

                @include('shop::front.checkout._progress', ['step' => 4])

                {{-- آدرس (سبد مجازی آدرس ندارد، ۲۰۲۶-۱۲-۰۸) --}}
                @if($address)
                <div class="card mb-4">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">آدرس تحویل</h5>
                        <a href="{{ route('shop.checkout.address') }}" style="font-size:.85rem">تغییر</a>
                    </div>
                    <div class="card-divider"></div>
                    <div class="card-body card-body--padding--2">
                        <div class="fw-bold">{{ $address->receiver_name }} — {{ $address->phone }}</div>
                        <div class="text-muted mt-1">{{ $address->short_address }}</div>
                        @if($address->postal_code)
                            <div class="text-muted" style="font-size:.8rem">کد پستی: {{ $address->postal_code }}</div>
                        @endif
                    </div>
                </div>
                @endif

                {{-- کالاها + جمع مالی --}}
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0">مرور سفارش</h5></div>
                    <div class="card-divider"></div>
                    <div class="card-body card-body--padding--2">
                        <table class="checkout__totals">
                            <thead class="checkout__totals-header">
                                <tr>
                                    <th>کالا</th>
                                    <th>جمع</th>
                                </tr>
                            </thead>
                            <tbody class="checkout__totals-products">
                                @foreach($cart->items as $item)
                                    <tr>
                                        <td>{{ $item->product->title }} × {{ $item->quantity }}</td>
                                        <td>{{ number_format($item->line_total) }} تومان</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tbody class="checkout__totals-subtotals">
                                <tr>
                                    <th>جمع کالاها</th>
                                    <td>{{ number_format($summary['subtotal']) }} تومان</td>
                                </tr>
                                @if($summary['discount'] > 0)
                                    <tr>
                                        <th>تخفیف</th>
                                        <td>− {{ number_format($summary['discount']) }} تومان</td>
                                    </tr>
                                @endif
                                @if($needsShipping ?? true)
                                <tr>
                                    <th>هزینه ارسال</th>
                                    <td>{{ number_format($summary['shipping']) }} تومان</td>
                                </tr>
                                @endif
                                @if($summary['tax'] > 0)
                                    <tr>
                                        <th>مالیات</th>
                                        <td>{{ number_format($summary['tax']) }} تومان</td>
                                    </tr>
                                @endif
                            </tbody>
                            <tfoot class="checkout__totals-footer">
                                <tr>
                                    <th>مبلغ قابل پرداخت</th>
                                    <td>{{ number_format($summary['total']) }} تومان</td>
                                </tr>
                            </tfoot>
                        </table>

                        <form method="POST" action="{{ route('shop.checkout.place-order') }}" class="mt-4" x-data="{ agreed: false }">
                            @csrf
                            <div class="checkout__agree form-group">
                                <div class="form-check">
                                    <span class="input-check form-check-input">
                                        <span class="input-check__body">
                                            <input class="input-check__input" type="checkbox" id="checkout-terms" x-model="agreed">
                                            <span class="input-check__box"></span>
                                            <span class="input-check__icon">
                                                <svg width="9px" height="7px">
                                                    <path d="M9,1.395L3.46,7L0,3.5L1.383,2.095L3.46,4.2L7.617,0L9,1.395Z" />
                                                </svg>
                                            </span>
                                        </span>
                                    </span>
                                    <label class="form-check-label" for="checkout-terms">
                                        قوانین و مقررات فروشگاه را مطالعه کرده و می‌پذیرم
                                        <a href="{{ route('page.show', 'terms-of-service') }}" target="_blank">(مشاهده قوانین)</a>
                                    </label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-xl btn-block" :disabled="! agreed">
                                ثبت سفارش و پرداخت
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
