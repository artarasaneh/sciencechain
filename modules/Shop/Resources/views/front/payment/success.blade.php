@extends('frontend.layouts.app')

@section('title', 'پرداخت موفق')

@section('content')
<div class="min-h-screen bg-gray-50 flex items-center justify-center py-12 px-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-lg p-8 text-center">

        {{-- آیکون موفقیت --}}
        <div class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-green-100 mb-6">
            <svg class="h-10 w-10 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <h1 class="text-2xl font-bold text-gray-900 mb-2">پرداخت موفق!</h1>
        <p class="text-gray-500 mb-8">پرداخت شما با موفقیت انجام شد و سفارش در حال پردازش است.</p>

        {{-- جزئیات تراکنش --}}
        <div class="bg-gray-50 rounded-xl p-4 mb-8 text-right space-y-3">
            <div class="flex justify-between text-sm">
                <span class="text-gray-500">شماره پیگیری</span>
                <span class="font-mono font-semibold text-gray-900 ltr">{{ $payment->ref_id ?: $payment->transaction_id }}</span>
            </div>
            <div class="flex justify-between text-sm">
                <span class="text-gray-500">مبلغ پرداختی</span>
                <span class="font-semibold text-gray-900">{{ number_format($payment->amount) }} ریال</span>
            </div>
            <div class="flex justify-between text-sm">
                <span class="text-gray-500">درگاه</span>
                <span class="text-gray-700">{{ ucfirst($payment->gateway) }}</span>
            </div>
            @if($payment->card_number)
            <div class="flex justify-between text-sm">
                <span class="text-gray-500">شماره کارت</span>
                <span class="font-mono text-gray-700 ltr">{{ $payment->card_number }}</span>
            </div>
            @endif
            <div class="flex justify-between text-sm">
                <span class="text-gray-500">زمان</span>
                <span class="text-gray-700">{{ $payment->paid_at?->format('Y/m/d H:i') }}</span>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3">
            <a href="{{ route('home') }}"
               class="flex-1 py-3 px-4 bg-indigo-600 text-white rounded-lg font-medium hover:bg-indigo-700 transition">
                بازگشت به صفحه اصلی
            </a>
            {{-- فاز ۷: لینک به سفارشات --}}
            @auth
            <a href="{{ url('/account/orders') }}"
               class="flex-1 py-3 px-4 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition">
                مشاهده سفارشات
            </a>
            @endauth
        </div>
    </div>
</div>
@endsection
