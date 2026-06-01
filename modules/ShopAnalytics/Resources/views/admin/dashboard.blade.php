@extends('admin.layouts.app')

@section('title', 'داشبورد آنالیتیک')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@endpush

@section('content')
<div class="p-6 space-y-6" x-data="analyticsDashboard()" x-init="init()">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">داشبورد آنالیتیک</h1>
        <div class="flex gap-2 text-sm text-gray-500">
            <span x-text="'آخرین بروزرسانی: ' + lastUpdated"></span>
            <button @click="refresh()" class="text-indigo-600 hover:underline">بروزرسانی</button>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <template x-if="kpis">
            {{-- امروز --}}
            <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-indigo-500">
                <p class="text-xs text-gray-500 mb-1">درآمد امروز</p>
                <p class="text-2xl font-bold text-gray-900" x-text="formatPrice(kpis.today.revenue)"></p>
                <p class="text-xs text-gray-400 mt-1" x-text="kpis.today.orders + ' سفارش'"></p>
            </div>
        </template>

        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-indigo-500" :class="{'animate-pulse': loading}">
            <p class="text-xs text-gray-500 mb-1">درآمد امروز</p>
            <p class="text-2xl font-bold text-gray-900"
               x-text="kpis ? formatPrice(kpis.today.revenue) : '...'"></p>
            <p class="text-xs text-gray-400 mt-1"
               x-text="kpis ? kpis.today.orders + ' سفارش' : '...'"></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-emerald-500">
            <p class="text-xs text-gray-500 mb-1">درآمد این هفته</p>
            <p class="text-2xl font-bold text-gray-900"
               x-text="kpis ? formatPrice(kpis.week.revenue) : '...'"></p>
            <p class="text-xs text-gray-400 mt-1"
               x-text="kpis ? kpis.week.orders + ' سفارش' : '...'"></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-amber-500">
            <p class="text-xs text-gray-500 mb-1">درآمد این ماه</p>
            <p class="text-2xl font-bold text-gray-900"
               x-text="kpis ? formatPrice(kpis.month.revenue) : '...'"></p>
            <p class="text-xs text-gray-400 mt-1"
               x-text="kpis ? kpis.month.orders + ' سفارش' : '...'"></p>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-5 border-r-4 border-rose-500">
            <p class="text-xs text-gray-500 mb-1">نرخ تبدیل امروز</p>
            <p class="text-2xl font-bold text-gray-900"
               x-text="kpis ? kpis.conversion_rate + '%' : '...'"></p>
            <p class="text-xs text-gray-400 mt-1">بازدید → خرید</p>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        {{-- نمودار فروش روزانه --}}
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-gray-800">فروش ۳۰ روز اخیر</h2>
                <select x-model="chartDays" @change="loadSalesChart()"
                        class="text-sm border border-gray-200 rounded-lg px-2 py-1">
                    <option value="7">۷ روز</option>
                    <option value="30" selected>۳۰ روز</option>
                    <option value="90">۳ ماه</option>
                </select>
            </div>
            <div id="sales-chart" class="h-64"></div>
        </div>

        {{-- نمودار وضعیت سفارشات --}}
        <div class="bg-white rounded-xl shadow-sm p-5">
            <h2 class="font-semibold text-gray-800 mb-4">وضعیت سفارشات</h2>
            <div id="status-chart" class="h-64"></div>
        </div>
    </div>

    {{-- Quick Links --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach([
            ['route' => 'admin.analytics.sales',          'icon' => 'presentation-chart-line', 'label' => 'گزارش فروش', 'color' => 'indigo'],
            ['route' => 'admin.analytics.products',        'icon' => 'cube',         'label' => 'محصولات',         'color' => 'emerald'],
            ['route' => 'admin.analytics.inventory',       'icon' => 'archive-box',  'label' => 'موجودی',          'color' => 'amber'],
            ['route' => 'admin.analytics.customers',       'icon' => 'users',        'label' => 'مشتریان',         'color' => 'sky'],
            ['route' => 'admin.analytics.abandoned-carts', 'icon' => 'shopping-cart','label' => 'سبدهای رها شده', 'color' => 'rose'],
            ['route' => 'admin.analytics.roi',             'icon' => 'banknotes',    'label' => 'ROI و کوپن',      'color' => 'violet'],
        ] as $link)
        <a href="{{ route($link['route']) }}"
           class="bg-white rounded-xl shadow-sm p-4 flex flex-col items-center gap-2 hover:shadow-md transition-shadow text-center">
            <span class="text-2xl text-{{ $link['color'] }}-500">
                <x-dynamic-component :component="'heroicon-o-' . $link['icon']" class="w-7 h-7"/>
            </span>
            <span class="text-sm font-medium text-gray-700">{{ $link['label'] }}</span>
        </a>
        @endforeach
    </div>

</div>

<script>
function analyticsDashboard() {
    return {
        kpis: null,
        loading: true,
        chartDays: 30,
        lastUpdated: '',
        salesChartInstance: null,
        statusChartInstance: null,

        async init() {
            await Promise.all([
                this.loadKpis(),
                this.loadSalesChart(),
                this.loadStatusChart(),
            ]);
            this.lastUpdated = new Date().toLocaleTimeString('fa-IR');
        },

        async refresh() {
            this.loading = true;
            await this.init();
        },

        async loadKpis() {
            const res  = await fetch('{{ route("admin.analytics.api.kpis") }}');
            this.kpis  = await res.json();
            this.loading = false;
        },

        async loadSalesChart() {
            const res  = await fetch(`{{ route("admin.analytics.api.sales-chart") }}?days=${this.chartDays}`);
            const data = await res.json();

            const options = {
                series: [
                    { name: 'درآمد (تومان)', type: 'area', data: data.revenue },
                    { name: 'سفارشات',       type: 'bar',  data: data.orders  },
                ],
                chart: { height: 256, toolbar: { show: false }, fontFamily: 'inherit' },
                colors: ['#6366f1', '#10b981'],
                fill:   { type: ['gradient', 'solid'], gradient: { shadeIntensity: 0.3, opacityFrom: 0.5, opacityTo: 0.05 } },
                xaxis:  { categories: data.labels, labels: { rotate: -45, style: { fontSize: '10px' } } },
                yaxis:  [
                    { title: { text: 'درآمد' }, labels: { formatter: v => this.formatPrice(v) } },
                    { opposite: true, title: { text: 'سفارشات' } },
                ],
                tooltip: { shared: true, y: { formatter: (v, { seriesIndex }) => seriesIndex === 0 ? this.formatPrice(v) : v + ' سفارش' } },
                stroke:  { curve: 'smooth', width: [2, 0] },
                legend:  { position: 'top' },
                grid:    { borderColor: '#f3f4f6' },
                dataLabels: { enabled: false },
            };

            if (this.salesChartInstance) {
                this.salesChartInstance.updateOptions(options);
            } else {
                this.salesChartInstance = new ApexCharts(document.querySelector('#sales-chart'), options);
                this.salesChartInstance.render();
            }
        },

        async loadStatusChart() {
            const res  = await fetch('{{ route("admin.analytics.api.orders-by-status") }}');
            const data = await res.json();

            const labels = {
                pending: 'در انتظار', processing: 'پردازش', shipped: 'ارسال شده',
                delivered: 'تحویل داده شده', completed: 'تکمیل شده',
                cancelled: 'لغو شده', refunded: 'مرجوع شده',
            };

            const options = {
                series: Object.values(data),
                labels: Object.keys(data).map(k => labels[k] || k),
                chart:  { type: 'donut', height: 256, fontFamily: 'inherit' },
                colors: ['#f59e0b','#6366f1','#3b82f6','#10b981','#22c55e','#ef4444','#8b5cf6'],
                legend: { position: 'bottom', fontSize: '12px' },
                dataLabels: { enabled: false },
                plotOptions: { pie: { donut: { size: '65%' } } },
            };

            if (this.statusChartInstance) {
                this.statusChartInstance.updateOptions(options);
            } else {
                this.statusChartInstance = new ApexCharts(document.querySelector('#status-chart'), options);
                this.statusChartInstance.render();
            }
        },

        formatPrice(n) {
            return new Intl.NumberFormat('fa-IR').format(n) + ' تومان';
        },
    };
}
</script>
@endsection
