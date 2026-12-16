@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — مرور و پرداخت | ' . bs_site_title())

@section('page-content')
<div class="container py-4" style="max-width:800px;">
    @php $bsCurrentStep = 4; @endphp
    @include('shop::front.checkout._steps')

    <h1 class="h5 mb-4">مرور نهایی سفارش</h1>

    {{-- سبد مجازی (دوره، فایل) آدرس و روش ارسال ندارد (۲۰۲۶-۱۲-۰۸) --}}
    @if($address)
    <div class="card mb-3">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center">
            آدرس تحویل
            <a href="{{ route('shop.checkout.address') }}" class="small">ویرایش</a>
        </div>
        <div class="card-body small">
            <div class="fw-bold">{{ $address->title }} — {{ $address->receiver_name }}</div>
            @if($address->company)<div>{{ $address->company }}</div>@endif
            <div>{{ $address->province }}، {{ $address->city }}، {{ $address->address }}@if($address->address2)، {{ $address->address2 }}@endif</div>
            <div>{{ $address->phone }}</div>
        </div>
    </div>
    @endif

    @if($needsShipping ?? true)
    <div class="card mb-3">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center">
            روش ارسال
            <a href="{{ route('shop.checkout.shipping') }}" class="small">ویرایش</a>
        </div>
        <div class="card-body small">{{ session('checkout.shipping_method', 'ارسال معمولی') }}</div>
    </div>
    @endif

    <div class="card mb-3">
        <div class="card-header fw-bold">اقلام سفارش</div>
        <ul class="list-group list-group-flush">
            @foreach($cart->items as $item)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ $item->product->main_image_url ?? '' }}" alt="" width="44" height="44" style="object-fit:cover;border-radius:4px;">
                        <span>{{ $item->product->title ?? '' }} × {{ $item->quantity }}</span>
                    </div>
                    <span>{{ \App\Support\Price::number($item->line_total) }} تومان</span>
                </li>
            @endforeach
        </ul>
    </div>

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
            @if($summary['tax'] > 0)
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">مالیات</span>
                    <span>{{ \App\Support\Price::number($summary['tax']) }} تومان</span>
                </div>
            @endif
            <hr>
            <div class="d-flex justify-content-between fw-bold fs-5">
                <span>مبلغ قابل پرداخت</span>
                <span class="text-primary">{{ \App\Support\Price::number($summary['total']) }} تومان</span>
            </div>
        </div>
    </div>

    @php
        // «قوانین و حریم خصوصی»: متن‌ها از پنل؛ [terms] با لینک برگه‌ی قوانین (page:ID) جایگزین می‌شود
        $bsTermsText = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_checkout_terms_text', 'من [terms] سایت را خوانده‌ام و آن را می‌پذیرم.'));
        $bsPrivacyText = trim((string) \App\Models\Setting::get('bootstrap_theme_shop_checkout_privacy_text', ''));
        $bsPageUrl = function (string $ref) {
            if (preg_match('/^page:(\d+)$/', $ref, $m) && ($pg = \App\Models\Page::find((int) $m[1]))) { return url($pg->slug); }
            return null;
        };
        $bsTermsUrl = $bsPageUrl((string) \App\Models\Setting::get('bootstrap_theme_shop_checkout_terms_page', 'default'));
        $bsTermsHtml = str_replace('[terms]', '<a href="' . e($bsTermsUrl ?? '#') . '" target="_blank" rel="noopener" data-bs-terms-link>قوانین و مقررات</a>', e($bsTermsText));
        // «سیاست حفظ حریم خصوصی صفحه»: عیناً همون الگوی بالا برای [terms] —
        // قبلاً این مقدار هیچ‌جا مصرف نمی‌شد و [privacy_policy] به‌صورت
        // متن خام (بدون جایگزینی) به مشتری نشان داده می‌شد.
        $bsPrivacyUrl = $bsPageUrl((string) \App\Models\Setting::get('bootstrap_theme_shop_checkout_privacy_page', 'default'));
        $bsPrivacyHtml = str_replace('[privacy_policy]', '<a href="' . e($bsPrivacyUrl ?? '#') . '" target="_blank" rel="noopener" data-bs-privacy-link>سیاست حفظ حریم خصوصی</a>', e($bsPrivacyText));
    @endphp
    <form action="{{ route('shop.checkout.place-order') }}" method="POST">
        @csrf
        <div id="bsPrivacyBlock" class="small text-muted mb-3" data-privacy-url="{{ $bsPrivacyUrl }}" @if($bsPrivacyText === '') style="display:none" @endif>{!! $bsPrivacyHtml !!}</div>
        <div id="bsTermsBlock" class="form-check mb-3" data-terms-url="{{ $bsTermsUrl }}" @if($bsTermsText === '') style="display:none" @endif>
            <input class="form-check-input" type="checkbox" name="accept_terms" value="1" id="bsAcceptTerms" @if($bsTermsText !== '') required @endif>
            <label class="form-check-label small" for="bsAcceptTerms" data-bs-terms-label>{!! $bsTermsHtml !!}</label>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">
            <i class="fa-solid fa-lock me-1"></i> ثبت نهایی و پرداخت
        </button>
    </form>
</div>
@include('frontend.partials._admin_edit_pencils_checkout')
@endsection
