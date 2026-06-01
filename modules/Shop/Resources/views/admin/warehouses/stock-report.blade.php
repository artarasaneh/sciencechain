@extends('admin.layouts.app')

@section('title', 'گزارش موجودی')
@section('page-title', 'گزارش موجودی فعلی: ' . $warehouse->name)

@section('content')

<div class="flex items-center justify-between mb-5">
    <p class="text-sm text-gray-500">{{ count($stocks) }} ردیف</p>
    <div class="flex gap-2">
        <a href="{{ route('admin.shop.stock.adjust') }}"
           class="bg-yellow-500 hover:bg-yellow-600 text-white text-sm px-4 py-2 rounded-lg transition">
            تعدیل موجودی
        </a>
        <a href="{{ route('admin.shop.stock.restock') }}"
           class="bg-green-600 hover:bg-green-700 text-white text-sm px-4 py-2 rounded-lg transition">
            ورود موجودی
        </a>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">محصول</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">تنوع</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">موجودی فعلی</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($stocks as $row)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3 font-medium text-gray-800">{{ $row['product']?->title ?? '—' }}</td>
                <td class="px-4 py-3 text-gray-500 text-xs">{{ $row['variation']?->sku ?? '—' }}</td>
                <td class="px-4 py-3 font-mono font-bold
                    {{ $row['current_stock'] <= 0 ? 'text-red-600' : ($row['current_stock'] <= 5 ? 'text-yellow-600' : 'text-green-600') }}">
                    {{ $row['current_stock'] }}
                </td>
                <td class="px-4 py-3">
                    @if($row['current_stock'] <= 0)
                        <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">اتمام موجودی</span>
                    @elseif($row['current_stock'] <= 5)
                        <span class="text-xs bg-yellow-100 text-yellow-700 px-2 py-0.5 rounded-full">کم‌موجودی</span>
                    @else
                        <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full">موجود</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="px-4 py-10 text-center text-gray-400">هیچ موجودی ثبت نشده است.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@endsection
