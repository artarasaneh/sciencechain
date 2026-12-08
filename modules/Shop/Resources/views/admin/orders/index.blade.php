@extends('admin.layouts.app')

@section('title', 'مدیریت سفارشات')

@section('content')
<div class="p-6">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-gray-900">سفارشات</h1>
        <span class="text-sm text-gray-500">{{ $orders->total() }} سفارش</span>
    </div>

    {{-- Filters --}}
    <form method="GET" class="bg-white rounded-xl shadow-sm p-4 mb-6 flex flex-wrap gap-3">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="جستجو در شماره سفارش / نام مشتری..."
               class="flex-1 min-w-48 border border-gray-300 rounded-lg px-3 py-2 text-sm">

        <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <option value="">همه وضعیت‌ها</option>
            @foreach($statuses as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>
                {{ \Modules\Shop\Models\Order::statusLabel($s) }}
            </option>
            @endforeach
        </select>

        <select name="payment_status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <option value="">وضعیت پرداخت</option>
            <option value="unpaid"  @selected(request('payment_status') === 'unpaid')>پرداخت‌نشده</option>
            <option value="paid"    @selected(request('payment_status') === 'paid')>پرداخت‌شده</option>
            <option value="refunded"@selected(request('payment_status') === 'refunded')>مرجوع</option>
            <option value="awaiting_review" @selected(request('payment_status') === 'awaiting_review')>منتظر بررسی فیش</option>
        </select>

        <input type="date" name="from" value="{{ request('from') }}"
               class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        <input type="date" name="to"   value="{{ request('to') }}"
               class="border border-gray-300 rounded-lg px-3 py-2 text-sm">

        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">فیلتر</button>
        <a href="{{ route('admin.shop.orders.index') }}"
           class="px-4 py-2 border border-gray-300 text-gray-600 rounded-lg text-sm hover:bg-gray-50">پاک‌سازی</a>
    </form>

    {{-- Bulk Form --}}
    <form id="bulk-form" method="POST" action="{{ route('admin.shop.orders.bulk') }}">
        @csrf
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            {{-- Bulk action bar --}}
            <div class="flex items-center gap-3 px-4 py-3 border-b border-gray-100">
                <input type="checkbox" id="select-all" class="rounded border-gray-300">
                <select name="action" class="border border-gray-200 rounded-lg px-3 py-1.5 text-sm">
                    <option value="">عملیات گروهی</option>
                    <option value="ship">ارسال شده</option>
                    <option value="deliver">تحویل داده شده</option>
                    <option value="complete">تکمیل‌شده</option>
                    <option value="cancel">لغو</option>
                </select>
                <button type="submit" class="px-3 py-1.5 bg-gray-700 text-white rounded-lg text-sm hover:bg-gray-800">
                    اجرا
                </button>
            </div>

            <table class="w-full text-sm text-right">
                <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 w-8"></th>
                        <th class="px-4 py-3">شماره سفارش</th>
                        <th class="px-4 py-3">مشتری</th>
                        <th class="px-4 py-3">مبلغ</th>
                        <th class="px-4 py-3">وضعیت</th>
                        <th class="px-4 py-3">پرداخت</th>
                        <th class="px-4 py-3">تاریخ</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($orders as $order)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <input type="checkbox" name="ids[]" value="{{ $order->id }}" class="row-check rounded border-gray-300">
                        </td>
                        <td class="px-4 py-3 font-mono font-semibold text-gray-900">
                            {{ $order->order_number }}
                        </td>
                        <td class="px-4 py-3 text-gray-700">
                            {{ $order->user?->name ?? '—' }}
                        </td>
                        <td class="px-4 py-3 font-semibold">
                            {{ number_format($order->total) }} {{ \Modules\Shop\Support\Currency::label() }}
                        </td>
                        <td class="px-4 py-3">
                            @php $color = \Modules\Shop\Models\Order::statusColor($order->status) @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $color }}-100 text-{{ $color }}-800">
                                {{ \Modules\Shop\Models\Order::statusLabel($order->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs {{ $order->payment_status === 'paid' ? 'text-green-600' : 'text-red-500' }}">
                                {{ \Modules\Shop\Models\Order::paymentStatusLabel($order->payment_status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs">
                            {{ $order->created_at->format('Y/m/d H:i') }}
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.shop.orders.show', $order) }}"
                               class="text-indigo-600 hover:text-indigo-800 text-xs font-medium">مشاهده</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">سفارشی یافت نشد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    <div class="mt-4">{{ $orders->links() }}</div>
</div>

<script>
document.getElementById('select-all').addEventListener('change', function() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked);
});
</script>
@endsection
