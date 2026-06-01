@extends('admin.layouts.app')

@section('title', 'جابجایی موجودی')
@section('page-title', 'تاریخچه جابجایی موجودی')

@section('content')

{{-- نوار ابزار --}}
<div class="flex items-center justify-between mb-4">
    <form method="GET" class="flex flex-wrap gap-2">
        <select name="warehouse_id" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">همه انبارها</option>
            @foreach($warehouses as $wh)
                <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>
                    {{ $wh->name }}
                </option>
            @endforeach
        </select>

        <select name="type" class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">همه انواع</option>
            <option value="purchase" {{ request('type') === 'purchase' ? 'selected' : '' }}>خرید/ورود</option>
            <option value="sale" {{ request('type') === 'sale' ? 'selected' : '' }}>فروش/خروج</option>
            <option value="return" {{ request('type') === 'return' ? 'selected' : '' }}>مرجوعی</option>
            <option value="adjustment" {{ request('type') === 'adjustment' ? 'selected' : '' }}>تعدیل</option>
            <option value="transfer_in" {{ request('type') === 'transfer_in' ? 'selected' : '' }}>انتقال ورودی</option>
            <option value="transfer_out" {{ request('type') === 'transfer_out' ? 'selected' : '' }}>انتقال خروجی</option>
        </select>

        <input type="date" name="from" value="{{ request('from') }}"
               class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        <input type="date" name="to" value="{{ request('to') }}"
               class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">

        <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-4 py-2 rounded-lg transition">
            فیلتر
        </button>
        <a href="{{ route('admin.shop.stock.movements') }}" class="text-sm text-gray-500 hover:text-gray-700 self-center">پاک کردن</a>
    </form>

    <div class="flex gap-2">
        <a href="{{ route('admin.shop.stock.restock') }}"
           class="bg-green-600 hover:bg-green-700 text-white text-sm px-4 py-2 rounded-lg transition">ورود موجودی</a>
        <a href="{{ route('admin.shop.stock.adjust') }}"
           class="bg-yellow-500 hover:bg-yellow-600 text-white text-sm px-4 py-2 rounded-lg transition">تعدیل</a>
        <a href="{{ route('admin.shop.stock.transfer') }}"
           class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-4 py-2 rounded-lg transition">انتقال</a>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">محصول</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">انبار</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">نوع</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">تغییر</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">قبل/بعد</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">کاربر</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">تاریخ</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($movements as $mov)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 font-medium text-gray-800">
                    {{ $mov->product?->title ?? '—' }}
                    @if($mov->variation)
                        <span class="text-xs text-gray-400 block">{{ $mov->variation->sku }}</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-gray-600 text-xs">{{ $mov->warehouse?->name ?? '—' }}</td>
                <td class="px-4 py-3">
                    <span class="text-xs px-2 py-0.5 rounded-full bg-{{ $mov->typeColor() }}-100 text-{{ $mov->typeColor() }}-700">
                        {{ $mov->typeLabel() }}
                    </span>
                </td>
                <td class="px-4 py-3 font-mono font-bold {{ $mov->quantity >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    {{ $mov->quantity >= 0 ? '+' : '' }}{{ $mov->quantity }}
                </td>
                <td class="px-4 py-3 text-xs font-mono text-gray-500">
                    {{ $mov->quantity_before }} &rarr; <strong class="text-gray-800">{{ $mov->quantity_after }}</strong>
                </td>
                <td class="px-4 py-3 text-gray-500 text-xs">{{ $mov->creator?->name ?? 'سیستم' }}</td>
                <td class="px-4 py-3 text-gray-400 text-xs" dir="ltr">{{ $mov->created_at->format('Y-m-d H:i') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-gray-400">هیچ جابجایی یافت نشد.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $movements->links() }}</div>

@endsection
