@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — روش ارسال')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">

    @include('shop::front.checkout._progress', ['step' => 2])

    <h1 class="text-xl font-bold text-gray-800 mb-6">روش ارسال</h1>

    <form method="POST" action="{{ route('shop.checkout.shipping.post') }}">
        @csrf

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-4 space-y-3">
            @foreach($shippingMethods as $method)
                <label class="flex items-center justify-between p-4 border rounded-xl cursor-pointer hover:border-blue-400 transition has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="shipping_method" value="{{ $method['id'] }}"
                               {{ $loop->first ? 'checked' : '' }}
                               class="text-blue-600">
                        <div>
                            <p class="font-medium text-gray-800 text-sm">{{ $method['name'] }}</p>
                        </div>
                    </div>
                    <span class="font-semibold text-gray-800 text-sm">{{ number_format($method['cost']) }} تومان</span>
                </label>
            @endforeach
        </div>

        <div class="flex gap-3">
            <a href="{{ route('shop.checkout.address') }}"
               class="flex-1 border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium py-3 rounded-xl text-center transition text-sm">
                بازگشت
            </a>
            <button type="submit"
                    class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-xl transition">
                ادامه — کد تخفیف
            </button>
        </div>
    </form>

</div>
@endsection
