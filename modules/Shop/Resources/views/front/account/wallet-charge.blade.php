@extends('frontend.layouts.app')
@section('title', 'شارژ کیف پول')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0">
        <div class="max-w-md">
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <h1 class="font-bold text-gray-800 mb-5">شارژ کیف پول</h1>

                <form method="POST" action="{{ route('shop.account.wallet.charge.post') }}"
                      x-data="{ amount: 100000 }" class="space-y-4">
                    @csrf

                    {{-- پیش‌فرض‌های سریع --}}
                    <div class="grid grid-cols-3 gap-2">
                        @foreach([50000, 100000, 200000, 500000, 1000000, 2000000] as $preset)
                        <button type="button" @click="amount = {{ $preset }}"
                                :class="amount === {{ $preset }} ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                class="text-xs py-2 rounded-xl transition font-medium">
                            {{ number_format($preset) }}
                        </button>
                        @endforeach
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">مبلغ دلخواه (تومان)</label>
                        <input type="number" name="amount" x-model="amount" min="10000" required
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                        @error('amount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-xs text-amber-800">
                        حداقل مبلغ شارژ: ۱۰,۰۰۰ تومان
                    </div>

                    <button type="submit"
                            class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm py-3 rounded-xl transition font-medium">
                        پرداخت و شارژ کیف پول
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>
@endsection
