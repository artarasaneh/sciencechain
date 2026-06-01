@extends('admin.layouts.app')
@section('title', 'درخواست‌های تسویه')

@section('content')
<div class="p-6 space-y-5">
    <h1 class="text-2xl font-bold text-gray-900">مدیریت تسویه‌ها</h1>

    <div class="flex gap-2 text-sm">
        @foreach(['pending' => 'در انتظار', 'processing' => 'در پردازش', 'completed' => 'تکمیل', 'failed' => 'ناموفق'] as $s => $l)
        <a href="{{ request()->fullUrlWithQuery(['status' => $s]) }}"
           class="px-3 py-1.5 rounded-lg {{ request('status') === $s ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 border border-gray-200' }}">
            {{ $l }} ({{ $counts[$s] ?? 0 }})
        </a>
        @endforeach
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">فروشنده</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مبلغ</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مبلغ واریزی</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">روش</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تاریخ</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($payouts as $payout)
                <tr class="hover:bg-gray-50" x-data="{ showProcess: false }">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $payout->vendor?->shop_name }}</td>
                    <td class="px-4 py-3">{{ number_format($payout->amount) }}</td>
                    <td class="px-4 py-3 font-semibold text-emerald-600">{{ number_format($payout->net_amount) }}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs">{{ $payout->method === 'bank_transfer' ? 'انتقال بانکی' : 'کیف پول' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs bg-{{ $payout->statusColor() }}-100 text-{{ $payout->statusColor() }}-700">
                            {{ $payout->statusLabel() }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-400 text-xs">{{ $payout->requested_at->format('Y/m/d') }}</td>
                    <td class="px-4 py-3">
                        @if($payout->status === 'pending')
                        <button @click="showProcess = !showProcess"
                                class="text-xs text-indigo-600 hover:underline">پردازش</button>
                        @endif
                    </td>
                </tr>
                @if($payout->status === 'pending')
                <tr x-show="showProcess" class="bg-indigo-50">
                    <td colspan="7" class="px-4 py-3">
                        <div class="flex gap-3">
                            {{-- تایید --}}
                            <form method="POST" action="{{ route('admin.payouts.process', $payout) }}" class="flex gap-2">
                                @csrf
                                <input type="text" name="reference_number" placeholder="شماره پیگیری *" required
                                       class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm">
                                <button class="px-3 py-1.5 bg-emerald-600 text-white text-sm rounded-lg">تایید پرداخت</button>
                            </form>
                            {{-- رد --}}
                            <form method="POST" action="{{ route('admin.payouts.fail', $payout) }}" class="flex gap-2">
                                @csrf
                                <input type="text" name="reason" placeholder="دلیل رد *" required
                                       class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm">
                                <button class="px-3 py-1.5 bg-rose-600 text-white text-sm rounded-lg">رد</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endif
                @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">تسویه‌ای وجود ندارد</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $payouts->links() }}</div>
    </div>
</div>
@endsection
