@extends('admin.layouts.app')
@section('title', 'گزارش ROI و کوپن‌ها')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@endpush

@section('content')
<div class="p-6 space-y-6">

    <h1 class="text-2xl font-bold text-gray-900">گزارش ROI و عملکرد تخفیف‌ها</h1>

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
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">اعمال</button>
    </form>

    {{-- ROI Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-indigo-500">
            <p class="text-xs text-gray-500">درآمد کل</p>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($roiData['revenue']) }}</p>
            <p class="text-xs text-gray-400">تومان</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-rose-400">
            <p class="text-xs text-gray-500">هزینه تخفیف</p>
            <p class="text-2xl font-bold text-rose-500 mt-1">{{ number_format($roiData['discount']) }}</p>
            <p class="text-xs text-gray-400">تومان</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-emerald-500">
            <p class="text-xs text-gray-500">درآمد خالص</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($roiData['net']) }}</p>
            <p class="text-xs text-gray-400">تومان</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-amber-500">
            <p class="text-xs text-gray-500">درصد تخفیف</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ $roiData['discount_pct'] }}%</p>
            <p class="text-xs text-gray-400">از کل فروش</p>
        </div>
    </div>

    {{-- نمودار مقایسه --}}
    <div class="bg-white rounded-xl shadow-sm p-5">
        <h2 class="font-semibold text-gray-800 mb-4">مقایسه درآمد و تخفیف</h2>
        <div id="roi-chart" class="h-56"></div>
    </div>

    {{-- جدول کوپن‌ها --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 font-semibold text-gray-700">عملکرد کدهای تخفیف</div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">کد تخفیف</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تعداد استفاده</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تخفیف داده شده</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">درآمد حاصل</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($coupons as $c)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono font-semibold text-indigo-700">{{ $c->coupon_code }}</td>
                    <td class="px-4 py-3 text-gray-700">{{ number_format($c->usage_count) }} بار</td>
                    <td class="px-4 py-3 text-rose-600">{{ number_format($c->discount_given) }}</td>
                    <td class="px-4 py-3 text-emerald-600">{{ number_format($c->revenue) }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">هیچ کوپنی استفاده نشده</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>

<script>
(function () {
    new ApexCharts(document.querySelector('#roi-chart'), {
        series: [{
            name: 'مقدار',
            data: [
                {{ $roiData['revenue'] }},
                {{ $roiData['discount'] }},
                {{ $roiData['net'] }},
            ]
        }],
        chart:  { type: 'bar', height: 224, toolbar: { show: false }, fontFamily: 'inherit' },
        colors: ['#6366f1','#ef4444','#10b981'],
        xaxis:  { categories: ['درآمد کل', 'هزینه تخفیف', 'درآمد خالص'] },
        yaxis:  { labels: { formatter: v => new Intl.NumberFormat('fa-IR').format(v) } },
        plotOptions: { bar: { distributed: true, borderRadius: 6, columnWidth: '50%' } },
        dataLabels: { enabled: false },
        legend: { show: false },
        grid: { borderColor: '#f3f4f6' },
    }).render();
})();
</script>
@endsection
