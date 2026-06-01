@extends('frontend.layouts.app')

@section('title', 'پرداخت ناموفق')

@section('content')
<div class="min-h-screen bg-gray-50 flex items-center justify-center py-12 px-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-lg p-8 text-center">

        {{-- آیکون خطا --}}
        <div class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-red-100 mb-6">
            <svg class="h-10 w-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </div>

        <h1 class="text-2xl font-bold text-gray-900 mb-2">پرداخت ناموفق</h1>
        <p class="text-gray-500 mb-4">متأسفانه پرداخت شما انجام نشد.</p>

        @if($error)
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-8 text-sm text-right">
            {{ $error }}
        </div>
        @endif

        <p class="text-gray-400 text-sm mb-8">
            مبلغی از حساب شما کسر نشده است. می‌توانید دوباره تلاش کنید.
        </p>

        <div class="flex flex-col sm:flex-row gap-3">
            <a href="{{ route('shop.checkout.review') }}"
               class="flex-1 py-3 px-4 bg-indigo-600 text-white rounded-lg font-medium hover:bg-indigo-700 transition">
                تلاش مجدد
            </a>
            <a href="{{ route('shop.cart.index') }}"
               class="flex-1 py-3 px-4 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition">
                بازگشت به سبد خرید
            </a>
        </div>
    </div>
</div>
@endsection
