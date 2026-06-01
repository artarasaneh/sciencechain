@extends('admin.layouts.app')
@section('title', 'گزارش محصولات')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@endpush

@section('content')
<div class="p-6 space-y-6">

    <h1 class="text-2xl font-bold text-gray-900">گزارش محصولات</h1>

    {{-- Filter --}}
    <form method="GET" class="bg-white rounded-xl shadow-sm p-4 flex flex-wrap gap-3 items-end">
        <div class="flex flex-col gap-1">
            <label class="text-xs text-gray-500">از تاریخ</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs text-gray-500">تا تاریخ</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs text-gray-500">مرتب بر اساس</label>
            <select name="by" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="revenue"  @selected($by === 'revenue')>درآمد</option>
                <option value="quantity" @selected($by === 'quantity')>تعداد فروش</option>
                <option value="views"    @selected($by === 'views')>بازدید</option>
            </select>
        </div>
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">اعمال</button>
    </form>

    {{-- نمودار محصولات برتر --}}
    <div class="bg-white rounded-xl shadow-sm p-5">
        <h2 class="font-semibold text-gray-800 mb-4">۱۰ محصول برتر</h2>
        <div id="top-products-chart" class="h-72"></div>
    </div>

    {{-- جدول محصولات برتر --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 font-semibold text-gray-700">محصولات برتر</div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">#</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">محصول</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">SKU</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">درآمد</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تعداد فروش</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">سفارشات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($top as $i => $product)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 text-gray-400">{{ $i + 1 }}</td>
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $product->title }}</td>
                    <td class="px-4 py-3 font-mono text-gray-500 text-xs">{{ $product->sku ?? '—' }}</td>
                    <td class="px-4 py-3 text-indigo-600">{{ number_format($product->revenue) }}</td>
                    <td class="px-4 py-3">{{ number_format($product->quantity_sold) }}</td>
                    <td class="px-4 py-3">{{ number_format($product->order_count) }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">داده‌ای یافت نشد</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- جدول ضعیف‌ترین محصولات --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 font-semibold text-gray-700 text-rose-600">محصولات با کمترین فروش</div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">محصول</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">SKU</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">موجودی</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">درآمد</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تعداد فروش</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($worst as $product)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $product->title }}</td>
                    <td class="px-4 py-3 font-mono text-gray-500 text-xs">{{ $product->sku ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded text-xs {{ $product->stock <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-gray-100 text-gray-700' }}">
                            {{ $product->stock }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ number_format($product->revenue) }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ number_format($product->quantity_sold) }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">داده‌ای یافت نشد</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>

<script>
(function () {
    const top10 = @json($top->take(10));
    if (!top10.length) return;

    new ApexCharts(document.querySelector('#top-products-chart'), {
        series: [{ name: 'درآمد', data: top10.map(p => p.revenue) }],
        chart: { type: 'bar', height: 288, toolbar: { show: false }, fontFamily: 'inherit' },
        colors: ['#6366f1'],
        xaxis: { categories: top10.map(p => p.title.substring(0, 20)), labels: { style: { fontSize: '11px' } } },
        yaxis: { labels: { formatter: v => new Intl.NumberFormat('fa-IR').format(v) } },
        dataLabels: { enabled: false },
        plotOptions: { bar: { borderRadius: 4, horizontal: false } },
        grid: { borderColor: '#f3f4f6' },
    }).render();
})();
</script>
@endsection
