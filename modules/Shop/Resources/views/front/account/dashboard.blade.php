@extends('frontend.layouts.app')
@section('title', 'حساب کاربری')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0 space-y-5">
        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        {{-- کارت‌های خلاصه --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 text-center">
                <p class="text-2xl font-bold text-indigo-600">{{ $stats['orders_count'] }}</p>
                <p class="text-xs text-gray-500 mt-1">سفارش</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 text-center">
                <p class="text-2xl font-bold text-pink-500">{{ $stats['wishlist_count'] }}</p>
                <p class="text-xs text-gray-500 mt-1">علاقه‌مندی</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 text-center">
                <p class="text-lg font-bold text-emerald-600">{{ number_format($stats['wallet_balance']) }}</p>
                <p class="text-xs text-gray-500 mt-1">کیف پول (تومان)</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 text-center">
                <p class="text-2xl font-bold text-amber-500">{{ number_format($stats['loyalty_points']) }}</p>
                <p class="text-xs text-gray-500 mt-1">امتیاز</p>
            </div>
        </div>

        {{-- سفارشات اخیر --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-50">
                <h2 class="font-semibold text-gray-800">سفارشات اخیر</h2>
                <a href="{{ route('shop.orders.index') }}" class="text-xs text-indigo-600 hover:underline">مشاهده همه</a>
            </div>

            @forelse($recentOrders as $order)
            @php $color = \Modules\Shop\Models\Order::statusColor($order->status) @endphp
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-50 last:border-0">
                <div>
                    <p class="text-sm font-mono font-semibold text-gray-800">{{ $order->order_number }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">{{ $order->created_at->diffForHumans() }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-sm font-semibold text-gray-700">{{ number_format($order->total) }} تومان</span>
                    <span class="text-xs px-2.5 py-1 rounded-full bg-{{ $color }}-100 text-{{ $color }}-700">
                        {{ \Modules\Shop\Models\Order::statusLabel($order->status) }}
                    </span>
                    <a href="{{ route('shop.orders.show', $order) }}" class="text-xs text-indigo-600 hover:underline">جزئیات</a>
                </div>
            </div>
            @empty
            <div class="px-5 py-10 text-center text-gray-400 text-sm">هنوز سفارشی ثبت نشده است.</div>
            @endforelse
        </div>

        {{-- کیف پول + امتیاز --}}
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-gradient-to-br from-indigo-600 to-indigo-700 rounded-2xl p-5 text-white">
                <p class="text-xs opacity-75 mb-1">موجودی کیف پول</p>
                <p class="text-2xl font-bold">{{ number_format($stats['wallet_balance']) }} <span class="text-sm font-normal opacity-75">تومان</span></p>
                <a href="{{ route('shop.account.wallet.charge') }}" class="inline-block mt-3 text-xs bg-white/20 hover:bg-white/30 px-3 py-1.5 rounded-lg transition">
                    + شارژ کیف پول
                </a>
            </div>
            <div class="bg-gradient-to-br from-amber-500 to-amber-600 rounded-2xl p-5 text-white">
                <p class="text-xs opacity-75 mb-1">امتیاز شما</p>
                <p class="text-2xl font-bold">{{ number_format($stats['loyalty_points']) }} <span class="text-sm font-normal opacity-75">امتیاز</span></p>
                <a href="{{ route('shop.account.points') }}" class="inline-block mt-3 text-xs bg-white/20 hover:bg-white/30 px-3 py-1.5 rounded-lg transition">
                    مشاهده تاریخچه
                </a>
            </div>
        </div>
    </main>
</div>
@endsection
