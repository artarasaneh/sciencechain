@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — آدرس تحویل | ' . bs_site_title())

@section('page-content')
<div class="container py-4" style="max-width:700px;">
    @php
        $bsCurrentStep = 1;
        // «فیلد تلفن»: hidden / optional / required + «برجسته‌کردن فیلدهای اجباری»
        $bsPhoneMode = \App\Models\Setting::get('bootstrap_theme_shop_checkout_field_phone', 'required');
        $bsPhoneMode = in_array($bsPhoneMode, ['hidden', 'optional', 'required'], true) ? $bsPhoneMode : 'required';
        // «نام شرکت» و «ادامه‌ی آدرس»: hidden / optional / required
        $bsCompanyMode = \App\Models\Setting::get('bootstrap_theme_shop_checkout_field_company', 'optional');
        $bsCompanyMode = in_array($bsCompanyMode, ['hidden', 'optional', 'required'], true) ? $bsCompanyMode : 'optional';
        $bsAddr2Mode = \App\Models\Setting::get('bootstrap_theme_shop_checkout_field_address2', 'optional');
        $bsAddr2Mode = in_array($bsAddr2Mode, ['hidden', 'optional', 'required'], true) ? $bsAddr2Mode : 'optional';
        $bsHighlightReq = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_checkout_highlight_required', true), FILTER_VALIDATE_BOOLEAN);
        $bsStar = fn (bool $show = true) => '<span class="bs-req-star text-danger" ' . (($show && $bsHighlightReq) ? '' : 'style="display:none"') . '>*</span>';
    @endphp
    @include('shop::front.checkout._steps')

    <h1 class="h5 mb-4">آدرس تحویل سفارش</h1>

    @if($addresses->isNotEmpty())
        <form action="{{ route('shop.checkout.address.post') }}" method="POST" class="mb-4">
            @csrf
            <input type="hidden" name="address_action" value="existing">
            @foreach($addresses as $address)
                <label class="card mb-2" style="cursor:pointer;">
                    <div class="card-body d-flex gap-3">
                        <input type="radio" name="address_id" value="{{ $address->id }}" class="form-check-input mt-1" {{ $loop->first ? 'checked' : '' }} required>
                        <div>
                            <div class="fw-bold">{{ $address->title }} — {{ $address->receiver_name }}</div>
                            @if($address->company)<div class="small text-muted">{{ $address->company }}</div>@endif
                            <div class="small text-muted">{{ $address->province }}، {{ $address->city }}، {{ $address->address }}@if($address->address2)، {{ $address->address2 }}@endif</div>
                            <div class="small text-muted">{{ $address->phone }}</div>
                        </div>
                    </div>
                </label>
            @endforeach
            <button type="submit" class="btn btn-primary mt-2">ادامه با این آدرس</button>
        </form>
        <hr class="my-4">
        <p class="text-muted small">یا یک آدرس جدید ثبت کنید:</p>
    @endif

    <form action="{{ route('shop.checkout.address.post') }}" method="POST">
        @csrf
        <input type="hidden" name="address_action" value="new">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small">عنوان آدرس (مثلاً خانه) {!! $bsStar() !!}</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small">نام تحویل‌گیرنده {!! $bsStar() !!}</label>
                <input type="text" name="receiver_name" class="form-control" required>
            </div>
            <div id="bsFieldCompany" class="col-md-6" @if($bsCompanyMode === 'hidden') style="display:none" @endif>
                <label class="form-label small">نام شرکت {!! $bsStar($bsCompanyMode === 'required') !!}</label>
                <input type="text" name="company" class="form-control" @if($bsCompanyMode === 'required') required @endif @if($bsCompanyMode === 'hidden') disabled @endif>
            </div>
            <div id="bsFieldPhone" class="col-md-6" @if($bsPhoneMode === 'hidden') style="display:none" @endif>
                <label class="form-label small">شماره تماس {!! $bsStar($bsPhoneMode === 'required') !!}</label>
                <input type="text" name="phone" class="form-control" @if($bsPhoneMode === 'required') required @endif>
            </div>
            <div class="col-md-6">
                <label class="form-label small">استان {!! $bsStar() !!}</label>
                <input type="text" name="province" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small">شهر {!! $bsStar() !!}</label>
                <input type="text" name="city" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small">کد پستی</label>
                <input type="text" name="postal_code" class="form-control">
            </div>
            <div class="col-12">
                <label class="form-label small">آدرس کامل {!! $bsStar() !!}</label>
                <textarea name="address" class="form-control" rows="3" required></textarea>
            </div>
            <div id="bsFieldAddress2" class="col-12" @if($bsAddr2Mode === 'hidden') style="display:none" @endif>
                <label class="form-label small">ادامه‌ی آدرس (پلاک، واحد، طبقه) {!! $bsStar($bsAddr2Mode === 'required') !!}</label>
                <input type="text" name="address2" class="form-control" @if($bsAddr2Mode === 'required') required @endif @if($bsAddr2Mode === 'hidden') disabled @endif>
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-3">ثبت آدرس و ادامه</button>
    </form>
</div>
@include('frontend.partials._admin_edit_pencils_checkout')
@endsection
