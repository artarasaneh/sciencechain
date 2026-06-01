@extends('frontend.layouts.app')
@section('title', 'کیف پول')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0 space-y-5">
        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        {{-- کارت موجودی --}}
        <div class="bg-gradient-to-br from-indigo-600 to-violet-600 rounded-2xl p-6 text-white">
            <p class="text-sm opacity-75 mb-1">موجودی کیف پول</p>
            <p class="text-4xl font-bold">{{ number_format($wallet->balance) }}</p>
            <p class="text-sm opacity-75 mt-1">تومان</p>
            <div class="flex gap-4 mt-4 text-xs opacity-75">
                <span>واریز کل: {{ number_format($wallet->total_earned) }}</span>
                <span>برداشت کل: {{ number_format($wallet->total_spent) }}</span>
            </div>
            <a href="{{ route('shop.account.wallet.charge') }}"
               class="inline-block mt-4 bg-white/20 hover:bg-white/30 text-white text-sm px-5 py-2 rounded-xl transition">
                + شارژ کیف پول
            </a>
        </div>

        {{-- تاریخچه تراکنش‌ها --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm">
            <div class="px-5 py-4 border-b border-gray-50">
                <h2 class="font-semibold text-gray-800">تاریخچه تراکنش‌ها</h2>
            </div>

            @forelse($transactions as $tx)
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-50 last:border-0">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center
                        {{ $tx->type === 'credit' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-500' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            @if($tx->type === 'credit')
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            @else
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                            @endif
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm text-gray-800">{{ $tx->description }}</p>
                        <p class="text-xs text-gray-400" dir="ltr">{{ $tx->created_at->format('Y-m-d H:i') }}</p>
                    </div>
                </div>
                <div class="text-left">
                    <p class="font-bold {{ $tx->type === 'credit' ? 'text-green-600' : 'text-red-500' }}">
                        {{ $tx->type === 'credit' ? '+' : '-' }}{{ number_format($tx->amount) }}
                    </p>
                    <p class="text-xs text-gray-400">مانده: {{ number_format($tx->balance_after) }}</p>
                </div>
            </div>
            @empty
            <div class="px-5 py-12 text-center text-gray-400 text-sm">هیچ تراکنشی انجام نشده است.</div>
            @endforelse
        </div>

        <div>{{ $transactions->links() }}</div>
    </main>
</div>
@endsection
