@extends('academy::front.account.layout')

@section('title', 'پرداخت دوره')
@section('student-content')
<div class="academy-student__panel p-4">
    <h1 class="h4">{{ $order->course->title }}</h1>
    <p>{{ \Modules\Academy\Support\CoursePrice::format($order->amount, $order->currency) }} · {{ __('academy::orders.' . $order->status) }}</p>
    @if($order->status === 'pending')
        @if(\Modules\Academy\Services\AcademyCheckout::configured())
            <dl>
                @if(config('academy-commerce.bank_owner')) <dt>صاحب حساب</dt><dd>{{ config('academy-commerce.bank_owner') }}</dd> @endif
                @if(config('academy-commerce.bank_card')) <dt>شماره کارت</dt><dd dir="ltr">{{ config('academy-commerce.bank_card') }}</dd> @endif
                @if(config('academy-commerce.bank_sheba')) <dt>شماره شبا</dt><dd dir="ltr">{{ config('academy-commerce.bank_sheba') }}</dd> @endif
            </dl>
            <form method="POST" enctype="multipart/form-data" action="{{ route('academy.orders.submit', $order) }}">
                @csrf
                <label class="form-label" for="receipt">رسید پرداخت</label>
                <input class="form-control mb-2" required type="file" id="receipt" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf">
                @error('receipt') <p class="text-danger">{{ $message }}</p> @enderror
                <button class="btn btn-primary">ارسال رسید</button>
            </form>
        @endif
    @elseif($order->status === 'paid' && $order->course->isPublished())
        <a class="btn btn-primary" href="{{ route('academy.learn', $order->course->slug) }}">شروع یادگیری</a>
    @endif
    <a class="d-block mt-3" href="{{ route('academy.orders.index') }}">سوابق خرید دوره</a>
</div>
@endsection
