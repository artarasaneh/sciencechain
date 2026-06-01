@extends('admin.layouts.app')

@section('title', 'گزارش فروش')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@endpush

@section('content')
<div class="p-6 space-y-6" x-data="salesReport()" x-init="renderChart()">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">گزارش فروش</h1>
        <div class="flex gap-2">
            <a href="{{ route('admin.analytics.export.sales.csv', request()->query()) }}"
               class="flex items-center gap-1.5 px-3 py-2 bg-emerald-600 text-white text-sm rounded-lg hover:bg-emerald-700">
                خروجی CSV
            </a>
            <a href="{{ route('admin.analytics.export.sales.pdf', request()->query()) }}"
               class="flex items-center gap-1.5 px-3 py-2 bg-rose-600 text-white text-sm rounded-lg hover:bg-rose-700">
                خروجی PDF
            </a>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" class="bg-white rounded-xl shadow-sm p-4 flex flex-wrap gap-3 items-end">
        <div class="flex flex-col gap-1">
            <label class="text-xs text-gray-500">از تاریخ</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}"
                   class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs text-gray-500">تا تاریخ</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}"
                   class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs text-gray-500">گروه‌بندی</label>
            <select name="group_by" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                @foreach(['day' => 'روزانه', 'week' => 'هفتگی', 'month' => 'ماهانه', 'year' => 'سالانه'] as $v => $l)
                <option value="{{ $v }}" @selected($groupBy === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs text-gray-500">دسته‌بندی</label>
            <select name="category_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">همه دسته‌بندی‌ها</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">اعمال فیلتر</button>
    </form>

    {{-- KPI Summary --}}
    <div class="grid grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">درآمد کل</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($data['totals']['revenue']) }} تومان</p>
            @if($data['comparison']['change_pct'] !== null)
            <p class="text-xs mt-1 {{ $data['comparison']['change_pct'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ $data['comparison']['change_pct'] >= 0 ? '▲' : '▼' }}
                {{ abs($data['comparison']['change_pct']) }}% نسبت به دوره قبل
            </p>
            @endif
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">تعداد سفارشات</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($data['totals']['orders']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">میانگین سبد خرید</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($data['totals']['avg_value']) }} تومان</p>
        </div>
    </div>

    {{-- Chart --}}
    <div class="bg-white rounded-xl shadow-sm p-5">
        <h2 class="font-semibold text-gray-800 mb-4">نمودار درآمد</h2>
        <div id="sales-report-chart" class="h-72"></div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">دوره</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">درآمد (تومان)</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تعداد سفارش</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">میانگین سبد</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($data['data'] as $row)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-gray-700">{{ $row->period }}</td>
                    <td class="px-4 py-3 text-gray-900">{{ number_format($row->revenue) }}</td>
                    <td class="px-4 py-3 text-gray-700">{{ number_format($row->orders_count) }}</td>
                    <td class="px-4 py-3 text-gray-700">{{ number_format($row->avg_value) }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">داده‌ای یافت نشد</td></tr>
                @endforelse
            </tbody>
            <tfoot class="bg-gray-50 font-semibold">
                <tr>
                    <td class="px-4 py-3 text-gray-700">جمع کل</td>
                    <td class="px-4 py-3 text-indigo-600">{{ number_format($data['totals']['revenue']) }}</td>
                    <td class="px-4 py-3">{{ number_format($data['totals']['orders']) }}</td>
                    <td class="px-4 py-3">{{ number_format($data['totals']['avg_value']) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

</div>

<script>
function salesReport() {
    return {
        renderChart() {
            const labels  = @json($data['data']->pluck('period'));
            const revenue = @json($data['data']->pluck('revenue'));
            const orders  = @json($data['data']->pluck('orders_count'));

            new ApexCharts(document.querySelector('#sales-report-chart'), {
                series: [
                    { name: 'درآمد (تومان)', type: 'area', data: revenue },
                    { name: 'سفارشات',       type: 'bar',  data: orders  },
                ],
                chart:  { height: 288, toolbar: { show: true }, fontFamily: 'inherit' },
                colors: ['#6366f1','#10b981'],
                fill:   { type: ['gradient','solid'], gradient: { opacityFrom: 0.4, opacityTo: 0.05 } },
                xaxis:  { categories: labels, labels: { rotate: -30, style: { fontSize: '11px' } } },
                yaxis:  [
                    { labels: { formatter: v => new Intl.NumberFormat('fa-IR').format(v) } },
                    { opposite: true, title: { text: 'سفارشات' } },
                ],
                stroke: { curve: 'smooth', width: [2,0] },
                dataLabels: { enabled: false },
                grid:   { borderColor: '#f3f4f6' },
                legend: { position: 'top' },
            }).render();
        }
    };
}
</script>
@endsection
