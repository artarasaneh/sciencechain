@extends('admin.layouts.app')
@section('title', 'گزارش موجودی')

@section('content')
<div class="p-6 space-y-6">

    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">گزارش موجودی</h1>
        <form method="GET" class="flex items-center gap-2">
            <label class="text-sm text-gray-600">آستانه کم‌موجودی:</label>
            <input type="number" name="threshold" value="{{ request('threshold', config('shop-analytics.low_stock_threshold')) }}"
                   min="1" class="w-20 border border-gray-300 rounded-lg px-3 py-1.5 text-sm">
            <button class="px-3 py-1.5 bg-indigo-600 text-white text-sm rounded-lg">اعمال</button>
        </form>
    </div>

    {{-- ارزش انبار --}}
    <div class="grid grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-indigo-500">
            <p class="text-xs text-gray-500">ارزش کل انبار</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($value['total_value']) }} تومان</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-amber-500">
            <p class="text-xs text-gray-500">تعداد محصولات موجود</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($value['products_count']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-emerald-500">
            <p class="text-xs text-gray-500">میانگین ارزش هر محصول</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($value['avg_value']) }} تومان</p>
        </div>
    </div>

    {{-- کم‌موجود --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <span class="font-semibold text-amber-600">محصولات کم‌موجود ({{ $lowStock->total() }})</span>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">محصول</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">SKU</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">موجودی</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($lowStock as $p)
                <tr class="hover:bg-amber-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $p->title }}</td>
                    <td class="px-4 py-3 font-mono text-gray-500 text-xs">{{ $p->sku ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs bg-amber-100 text-amber-700 font-semibold">
                            {{ $p->stock }} عدد
                        </span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="px-4 py-6 text-center text-gray-400">محصول کم‌موجودی یافت نشد</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $lowStock->links() }}</div>
    </div>

    {{-- ناموجود --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <span class="font-semibold text-rose-600">محصولات ناموجود ({{ $outStock->total() }})</span>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">محصول</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">SKU</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($outStock as $p)
                <tr class="hover:bg-rose-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $p->title }}</td>
                    <td class="px-4 py-3 font-mono text-gray-500 text-xs">{{ $p->sku ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs bg-rose-100 text-rose-700 font-semibold">ناموجود</span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="3" class="px-4 py-6 text-center text-gray-400">همه محصولات موجودند</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $outStock->links() }}</div>
    </div>

</div>
@endsection
