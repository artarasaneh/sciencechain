@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — کد تخفیف')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">

    @include('shop::front.checkout._progress', ['step' => 3])

    <h1 class="text-xl font-bold text-gray-800 mb-6">کد تخفیف</h1>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-4">

        @if($cart->coupon)
            <div class="flex items-center justify-between p-3 bg-green-50 border border-green-200 rounded-lg mb-4">
                <div>
                    <span class="font-mono font-bold text-green-700">{{ $cart->coupon->code }}</span>
                    <p class="text-xs text-green-600 mt-0.5">
                        @if($cart->coupon->type === 'percent') {{ $cart->coupon->value }}٪ تخفیف
                        @elseif($cart->coupon->type === 'fixed') {{ number_format($cart->coupon->value) }} تومان تخفیف
                        @else ارسال رایگان @endif
                    </p>
                </div>
                <form method="POST" action="{{ route('shop.cart.coupon.remove') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-xs text-red-500 hover:underline">حذف</button>
                </form>
            </div>
        @endif

        <form method="POST" action="{{ route('shop.checkout.coupon.post') }}">
            @csrf
            <label class="block text-sm font-medium text-gray-700 mb-2">کد تخفیف دارید؟</label>
            <div class="flex gap-2">
                <input type="text" name="code" placeholder="کد تخفیف را وارد کنید"
                       value="{{ old('code') }}"
                       class="flex-1 border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 uppercase font-mono">
                <button type="submit" class="bg-gray-800 hover:bg-gray-700 text-white text-sm font-medium px-5 py-2.5 rounded-xl transition">
                    اعمال
                </button>
            </div>
        </form>

        {{-- خلاصه مالی --}}
        <div class="mt-5 pt-4 border-t border-gray-100 space-y-2 text-sm">
            <div class="flex justify-between text-gray-600">
                <span>جمع کالاها</span>
                <span>{{ number_format($summary['subtotal']) }} تومان</span>
            </div>
            @if($summary['discount'] > 0)
                <div class="flex justify-between text-green-600">
                    <span>تخفیف</span>
                    <span>− {{ number_format($summary['discount']) }} تومان</span>
                </div>
            @endif
            <div class="flex justify-between text-gray-600">
                <span>هزینه ارسال</span>
                <span>{{ number_format($summary['shipping']) }} تومان</span>
            </div>
            <div class="flex justify-between font-bold text-gray-800 pt-2 border-t border-gray-100">
                <span>جمع کل</span>
                <span>{{ number_format($summary['total']) }} تومان</span>
            </div>
        </div>
    </div>

    <div class="flex gap-3">
        <a href="{{ route('shop.checkout.shipping') }}"
           class="flex-1 border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium py-3 rounded-xl text-center transition text-sm">
            بازگشت
        </a>
        <a href="{{ route('shop.checkout.review') }}"
           class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-xl text-center transition">
            ادامه — مرور سفارش
        </a>
    </div>

</div>
@endsection
