@extends('frontend.layouts.app')
@section('title', 'امتیازات من')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0 space-y-5">
        {{-- کارت امتیاز --}}
        <div class="bg-gradient-to-br from-amber-500 to-orange-500 rounded-2xl p-6 text-white">
            <p class="text-sm opacity-75 mb-1">امتیاز فعلی</p>
            <p class="text-4xl font-bold">{{ number_format($loyalty->points) }}</p>
            <p class="text-sm opacity-75 mt-1">امتیاز</p>
            <div class="flex gap-4 mt-3 text-xs">
                <span class="opacity-75">کل کسب‌شده: {{ number_format($loyalty->total_earned) }}</span>
                <span class="opacity-75">استفاده‌شده: {{ number_format($loyalty->total_redeemed) }}</span>
            </div>
            <div class="mt-4 bg-white/20 rounded-xl p-3">
                <p class="text-xs">ارزش امتیاز شما:</p>
                <p class="font-bold">{{ number_format($pointsValue) }} تومان</p>
            </div>
        </div>

        {{-- راهنما --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
            <h2 class="font-semibold text-gray-800 mb-3 text-sm">نحوه کسب امتیاز</h2>
            <div class="grid grid-cols-2 gap-3 text-xs text-gray-600">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center font-bold">۱</span>
                    به ازای هر ۱,۰۰۰ تومان خرید، ۱ امتیاز کسب کنید
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center font-bold">۲</span>
                    هر ۱۰ امتیاز = ۱,۰۰۰ تومان تخفیف
                </div>
            </div>
        </div>

        {{-- تاریخچه --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm">
            <div class="px-5 py-4 border-b border-gray-50">
                <h2 class="font-semibold text-gray-800">تاریخچه امتیازات</h2>
            </div>

            @forelse($transactions as $tx)
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-50 last:border-0">
                <div>
                    <p class="text-sm text-gray-800">{{ $tx->typeLabel() }}</p>
                    @if($tx->note)
                        <p class="text-xs text-gray-400 mt-0.5">{{ $tx->note }}</p>
                    @endif
                    <p class="text-xs text-gray-400" dir="ltr">{{ $tx->created_at->format('Y-m-d') }}</p>
                </div>
                <p class="font-bold {{ $tx->points >= 0 ? 'text-amber-600' : 'text-red-500' }}">
                    {{ $tx->points >= 0 ? '+' : '' }}{{ number_format($tx->points) }} امتیاز
                </p>
            </div>
            @empty
            <div class="px-5 py-12 text-center text-gray-400 text-sm">هیچ تراکنش امتیازی ثبت نشده است.</div>
            @endforelse
        </div>

        <div>{{ $transactions->links() }}</div>
    </main>
</div>
@endsection
