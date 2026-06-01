@extends('multi-vendor::vendor.layouts.app')
@section('title', 'درآمدها و کمیسیون')

@section('content')
<div class="p-6 space-y-5">
    <h1 class="text-xl font-bold text-gray-900">درآمدها و کمیسیون</h1>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-indigo-500">
            <p class="text-xs text-gray-500">موجودی قابل تسویه</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($summary['available']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-amber-500">
            <p class="text-xs text-gray-500">در انتظار آزادسازی</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($summary['pending']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-emerald-500">
            <p class="text-xs text-gray-500">کمیسیون‌های cleared</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($summary['paid']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-sky-500">
            <p class="text-xs text-gray-500">مجموع دریافتی</p>
            <p class="text-2xl font-bold text-sky-600 mt-1">{{ number_format($summary['total_paid']) }}</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 font-semibold text-gray-700">تاریخچه کمیسیون‌ها</div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">سفارش</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">فروش ناخالص</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">نرخ کمیسیون</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">کمیسیون</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">سهم شما</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($commissions as $c)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-indigo-700 text-xs">{{ $c->order?->order_number ?? "#{$c->order_id}" }}</td>
                    <td class="px-4 py-3">{{ number_format($c->gross_amount) }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $c->commission_rate }}%</td>
                    <td class="px-4 py-3 text-rose-500">-{{ number_format($c->commission_amount) }}</td>
                    <td class="px-4 py-3 font-semibold text-emerald-600">{{ number_format($c->net_amount) }}</td>
                    <td class="px-4 py-3">
                        @php $colors = ['pending'=>'amber','cleared'=>'indigo','paid'=>'emerald','refunded'=>'rose']; @endphp
                        <span class="px-2 py-0.5 rounded-full text-xs bg-{{ $colors[$c->status] ?? 'gray' }}-100 text-{{ $colors[$c->status] ?? 'gray' }}-700">
                            {{ $c->statusLabel() }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">کمیسیونی ثبت نشده</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $commissions->links() }}</div>
    </div>
</div>
@endsection
