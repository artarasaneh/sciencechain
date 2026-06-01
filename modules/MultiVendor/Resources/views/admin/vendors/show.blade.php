@extends('admin.layouts.app')
@section('title', $vendor->shop_name)

@section('content')
<div class="p-6 space-y-5">

    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">{{ $vendor->shop_name }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('admin.vendors.edit', $vendor) }}"
               class="px-4 py-2 border border-gray-300 text-gray-600 rounded-lg text-sm hover:bg-gray-50">ویرایش</a>

            @if($vendor->status === 'pending')
            <form method="POST" action="{{ route('admin.vendors.approve', $vendor) }}" class="inline">
                @csrf
                <button class="px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm hover:bg-emerald-700">تایید فروشنده</button>
            </form>
            @endif

            @if($vendor->status === 'active')
            <form method="POST" action="{{ route('admin.vendors.suspend', $vendor) }}" class="inline"
                  x-data="{ reason: '' }">
                @csrf
                <input type="hidden" name="reason" x-model="reason">
                <button type="button"
                        @click="reason = prompt('دلیل معلق کردن:') ?? ''; if(reason) $el.closest('form').submit()"
                        class="px-4 py-2 bg-amber-600 text-white rounded-lg text-sm hover:bg-amber-700">
                    معلق کردن
                </button>
            </form>
            @endif

            @if(in_array($vendor->status, ['pending', 'active']))
            <button onclick="document.getElementById('reject-form').classList.toggle('hidden')"
                    class="px-4 py-2 bg-rose-600 text-white rounded-lg text-sm hover:bg-rose-700">رد کردن</button>
            @endif
        </div>
    </div>

    {{-- رد فروشنده --}}
    <form id="reject-form" method="POST" action="{{ route('admin.vendors.reject', $vendor) }}" class="hidden bg-rose-50 rounded-xl p-4">
        @csrf
        <div class="flex gap-3">
            <input type="text" name="reason" placeholder="دلیل رد را وارد کنید..." required
                   class="flex-1 border border-rose-200 rounded-lg px-3 py-2 text-sm">
            <button type="submit" class="px-4 py-2 bg-rose-600 text-white rounded-lg text-sm">ثبت رد</button>
        </div>
    </form>

    {{-- KPIs --}}
    <div class="grid grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">موجودی قابل تسویه</p>
            <p class="text-2xl font-bold text-indigo-600">{{ number_format($stats['available_balance']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">در انتظار آزادسازی</p>
            <p class="text-2xl font-bold text-amber-600">{{ number_format($stats['pending_balance']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">مجموع پرداخت شده</p>
            <p class="text-2xl font-bold text-emerald-600">{{ number_format($stats['paid_balance']) }}</p>
        </div>
    </div>

    {{-- کمیسیون‌های اخیر --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 font-semibold text-gray-700">۱۰ کمیسیون اخیر</div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">سفارش</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">ناخالص</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">نرخ</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">سهم فروشنده</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($recentCommissions as $c)
                <tr>
                    <td class="px-4 py-3 font-mono text-xs">{{ $c->order?->order_number ?? "#{$c->order_id}" }}</td>
                    <td class="px-4 py-3">{{ number_format($c->gross_amount) }}</td>
                    <td class="px-4 py-3">{{ $c->commission_rate }}%</td>
                    <td class="px-4 py-3 font-semibold text-emerald-600">{{ number_format($c->net_amount) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-700">{{ $c->statusLabel() }}</span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-4 text-center text-gray-400">کمیسیونی ثبت نشده</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@endsection
