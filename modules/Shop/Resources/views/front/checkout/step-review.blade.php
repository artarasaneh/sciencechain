@extends('frontend.layouts.app')

@section('title', 'تسویه‌حساب — مرور نهایی')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">

    @include('shop::front.checkout._progress', ['step' => 4])

    <h1 class="text-xl font-bold text-gray-800 mb-6">مرور و تأیید سفارش</h1>

    <div class="space-y-4">

        {{-- آدرس --}}
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-semibold text-gray-700">آدرس تحویل</h3>
                <a href="{{ route('shop.checkout.address') }}" class="text-xs text-blue-600 hover:underline">تغییر</a>
            </div>
            <p class="text-sm text-gray-600">{{ $address->receiver_name }} — {{ $address->phone }}</p>
            <p class="text-sm text-gray-500 mt-1">{{ $address->short_address }}</p>
            @if($address->postal_code)
                <p class="text-xs text-gray-400 mt-0.5">کد پستی: {{ $address->postal_code }}</p>
            @endif
        </div>

        {{-- آیتم‌های سفارش --}}
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">کالاها</h3>
            <div class="divide-y divide-gray-50">
                @foreach($cart->items as $item)
                    <div class="flex items-center gap-3 py-3">
                        <img src="{{ $item->product->main_image_url }}"
                             class="w-12 h-12 rounded-lg object-cover border border-gray-100 flex-shrink-0">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-800 truncate">{{ $item->product->title }}</p>
                            <p class="text-xs text-gray-400">{{ $item->quantity }} عدد × {{ number_format($item->price) }} تومان</p>
                        </div>
                        <span class="font-semibold text-sm text-gray-700">{{ number_format($item->line_total) }} تومان</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- خلاصه مالی --}}
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">خلاصه پرداخت</h3>
            <div class="space-y-2 text-sm">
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
                @if($summary['tax'] > 0)
                    <div class="flex justify-between text-gray-600">
                        <span>مالیات</span>
                        <span>{{ number_format($summary['tax']) }} تومان</span>
                    </div>
                @endif
                <div class="border-t border-gray-100 pt-3 flex justify-between text-base font-bold text-gray-800">
                    <span>مبلغ قابل پرداخت</span>
                    <span class="text-blue-600">{{ number_format($summary['total']) }} تومان</span>
                </div>
            </div>
        </div>

        {{-- دکمه ثبت سفارش --}}
        <form method="POST" action="{{ route('shop.checkout.place-order') }}">
            @csrf
            <button type="submit"
                    class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-4 rounded-xl transition text-base">
                ثبت سفارش و پرداخت
            </button>
            <p class="text-xs text-gray-400 text-center mt-2">با ثبت سفارش، قوانین و مقررات فروشگاه را می‌پذیرید.</p>
        </form>

    </div>
</div>
@endsection
