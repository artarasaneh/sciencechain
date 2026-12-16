@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — روش ارسال | ' . bs_site_title())

@section('page-content')
<div class="container py-4" style="max-width:700px;">
    @php($bsCurrentStep = 2)
    @include('shop::front.checkout._steps')

    <h1 class="h5 mb-4">روش ارسال</h1>

    <form action="{{ route('shop.checkout.shipping.post') }}" method="POST">
        @csrf
        @foreach($shippingMethods as $method)
            <label class="card mb-2" style="cursor:pointer;">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div class="d-flex gap-3 align-items-center">
                        <input type="radio" name="shipping_method" value="{{ $method['id'] }}" class="form-check-input" {{ $loop->first ? 'checked' : '' }} required>
                        <span>{{ $method['name'] }}</span>
                    </div>
                    <span class="fw-bold">{{ $method['cost'] > 0 ? \App\Support\Price::number($method['cost']) . ' تومان' : 'رایگان' }}</span>
                </div>
            </label>
        @endforeach
        <button type="submit" class="btn btn-primary mt-3">ادامه</button>
    </form>
</div>
@include('frontend.partials._admin_edit_pencils_checkout')
@endsection
