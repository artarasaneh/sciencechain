@extends('multi-vendor::vendor.layouts.app')
@section('title', 'تسویه حساب')

@section('content')
<div class="p-6 space-y-5">
    <h1 class="text-xl font-bold text-gray-900">تسویه حساب</h1>

    {{-- خلاصه --}}
    <div class="bg-white rounded-xl shadow-sm p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500">موجودی قابل برداشت</p>
                <p class="text-3xl font-bold text-indigo-600">{{ number_format($available) }} تومان</p>
                @if($available < $minAmount)
                <p class="text-xs text-amber-600 mt-1">حداقل مبلغ درخواست تسویه: {{ number_format($minAmount) }} تومان</p>
                @endif
            </div>
            @if($available >= $minAmount)
            <form method="POST" action="{{ route('vendor.payouts.store') }}"
                  onsubmit="return confirm('درخواست تسویه ثبت شود؟')">
                @csrf
                <button type="submit"
                        class="px-6 py-3 bg-indigo-600 text-white rounded-xl font-semibold hover:bg-indigo-700">
                    درخواست تسویه
                </button>
            </form>
            @endif
        </div>
    </div>

    {{-- تاریخچه --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 font-semibold text-gray-700">تاریخچه تسویه‌ها</div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تاریخ درخواست</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مبلغ</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">کارمزد</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مبلغ واریزی</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">شماره پیگیری</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($payouts as $payout)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 text-gray-600 text-xs">{{ $payout->requested_at->format('Y/m/d') }}</td>
                    <td class="px-4 py-3">{{ number_format($payout->amount) }}</td>
                    <td class="px-4 py-3 text-rose-500">{{ number_format($payout->fee) }}</td>
                    <td class="px-4 py-3 font-semibold text-emerald-600">{{ number_format($payout->net_amount) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs bg-{{ $payout->statusColor() }}-100 text-{{ $payout->statusColor() }}-700">
                            {{ $payout->statusLabel() }}
                        </span>
                    </td>
                    <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $payout->reference_number ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">تسویه‌ای انجام نشده</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
