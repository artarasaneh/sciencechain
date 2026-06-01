@extends('admin.layouts.app')

@section('title', 'جابجایی‌های انبار')
@section('page-title', 'تاریخچه موجودی: ' . $warehouse->name)

@section('content')

<div class="flex items-center justify-between mb-5">
    <div class="flex gap-3">
        <a href="{{ route('admin.shop.stock.restock') }}"
           class="bg-green-600 hover:bg-green-700 text-white text-sm px-4 py-2 rounded-lg transition">
            + ورود موجودی
        </a>
        <a href="{{ route('admin.shop.stock.transfer') }}"
           class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-4 py-2 rounded-lg transition">
            انتقال بین انبارها
        </a>
    </div>
    <a href="{{ route('admin.shop.warehouses.stock-report', $warehouse) }}"
       class="text-sm text-purple-600 hover:underline">گزارش موجودی فعلی</a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">محصول</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">نوع</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">تغییر</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">قبل</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">بعد</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">کاربر</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">تاریخ</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">یادداشت</th>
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
                <td class="px-4 py-3">
                    <span class="text-xs px-2 py-0.5 rounded-full bg-{{ $mov->typeColor() }}-100 text-{{ $mov->typeColor() }}-700">
                        {{ $mov->typeLabel() }}
                    </span>
                </td>
                <td class="px-4 py-3 font-mono font-bold {{ $mov->quantity >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    {{ $mov->quantity >= 0 ? '+' : '' }}{{ $mov->quantity }}
                </td>
                <td class="px-4 py-3 text-gray-500 font-mono">{{ $mov->quantity_before }}</td>
                <td class="px-4 py-3 text-gray-800 font-mono font-semibold">{{ $mov->quantity_after }}</td>
                <td class="px-4 py-3 text-gray-500 text-xs">{{ $mov->creator?->name ?? 'سیستم' }}</td>
                <td class="px-4 py-3 text-gray-400 text-xs" dir="ltr">{{ $mov->created_at->format('Y-m-d H:i') }}</td>
                <td class="px-4 py-3 text-gray-500 text-xs max-w-[150px] truncate">{{ $mov->note ?? '—' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="px-4 py-10 text-center text-gray-400">هیچ جابجایی ثبت نشده است.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $movements->links() }}</div>

@endsection
