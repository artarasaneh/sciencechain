@extends('admin.layouts.app')

@section('title', 'جزئیات جابجایی')
@section('page-title', 'جزئیات جابجایی موجودی')

@section('content')

<div class="max-w-xl">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <span class="block text-gray-500 text-xs mb-1">محصول</span>
                <span class="font-medium text-gray-800">{{ $movement->product?->title ?? '—' }}</span>
            </div>
            <div>
                <span class="block text-gray-500 text-xs mb-1">تنوع</span>
                <span class="text-gray-700">{{ $movement->variation?->sku ?? '—' }}</span>
            </div>
            <div>
                <span class="block text-gray-500 text-xs mb-1">انبار</span>
                <span class="text-gray-700">{{ $movement->warehouse?->name ?? '—' }}</span>
            </div>
            <div>
                <span class="block text-gray-500 text-xs mb-1">نوع جابجایی</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-{{ $movement->typeColor() }}-100 text-{{ $movement->typeColor() }}-700">
                    {{ $movement->typeLabel() }}
                </span>
            </div>
            <div>
                <span class="block text-gray-500 text-xs mb-1">تغییر موجودی</span>
                <span class="font-mono font-bold text-lg {{ $movement->quantity >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    {{ $movement->quantity >= 0 ? '+' : '' }}{{ $movement->quantity }}
                </span>
            </div>
            <div>
                <span class="block text-gray-500 text-xs mb-1">قبل / بعد</span>
                <span class="font-mono text-gray-600">
                    {{ $movement->quantity_before }} &rarr; <strong>{{ $movement->quantity_after }}</strong>
                </span>
            </div>
            @if($movement->unit_cost)
            <div>
                <span class="block text-gray-500 text-xs mb-1">بهای واحد</span>
                <span class="text-gray-700">{{ number_format($movement->unit_cost) }} تومان</span>
            </div>
            @endif
            <div>
                <span class="block text-gray-500 text-xs mb-1">توسط</span>
                <span class="text-gray-700">{{ $movement->creator?->name ?? 'سیستم' }}</span>
            </div>
            <div>
                <span class="block text-gray-500 text-xs mb-1">تاریخ</span>
                <span class="text-gray-700 font-mono text-xs" dir="ltr">{{ $movement->created_at->format('Y-m-d H:i:s') }}</span>
            </div>
        </div>

        @if($movement->note)
        <div>
            <span class="block text-gray-500 text-xs mb-1">یادداشت</span>
            <p class="text-gray-700 text-sm bg-gray-50 p-3 rounded-lg">{{ $movement->note }}</p>
        </div>
        @endif
    </div>

    <div class="mt-4">
        <a href="{{ route('admin.shop.stock.movements') }}"
           class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-4 py-2 rounded-lg transition">
            بازگشت به لیست
        </a>
    </div>
</div>

@endsection
