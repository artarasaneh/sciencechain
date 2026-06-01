@extends('admin.layouts.app')
@section('title', 'گزارش مشتریان')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@endpush

@section('content')
<div class="p-6 space-y-6">

    <h1 class="text-2xl font-bold text-gray-900">گزارش مشتریان</h1>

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

    {{-- مشتریان جدید --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-5">
            <p class="text-xs text-gray-500">مشتریان جدید در دوره</p>
            <p class="text-3xl font-bold text-indigo-600 mt-1">{{ number_format($newCustomers['count']) }}</p>
        </div>
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-5">
            <h2 class="font-semibold text-gray-700 mb-3 text-sm">نمودار ثبت‌نام روزانه</h2>
            <div id="new-customers-chart" class="h-40"></div>
        </div>
    </div>

    {{-- مشتریان برتر --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 font-semibold text-gray-700">مشتریان با بیشترین خرید</div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">#</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مشتری</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">ایمیل</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تعداد سفارش</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مجموع خرید</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">آخرین سفارش</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($topCustomers as $i => $c)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 text-gray-400">{{ $i + 1 }}</td>
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $c->name }}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs">{{ $c->email }}</td>
                    <td class="px-4 py-3">{{ $c->orders_count }}</td>
                    <td class="px-4 py-3 text-indigo-600 font-semibold">{{ number_format($c->total_spent) }}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs">{{ \Carbon\Carbon::parse($c->last_order_at)->diffForHumans() }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">داده‌ای یافت نشد</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- RFM Analysis --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 font-semibold text-gray-700">
            تحلیل RFM مشتریان
            <span class="text-xs font-normal text-gray-500 mr-2">(Recency · Frequency · Monetary)</span>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مشتری</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">روز اخیر</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">تعداد خرید</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مجموع خرید</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">امتیاز R/F/M</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">دسته</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($rfm as $row)
                @php
                    $segmentMap = [
                        'champion'    => ['label' => 'قهرمان',       'class' => 'bg-emerald-100 text-emerald-800'],
                        'loyal'       => ['label' => 'وفادار',        'class' => 'bg-indigo-100 text-indigo-800'],
                        'new_customer'=> ['label' => 'جدید',          'class' => 'bg-sky-100 text-sky-800'],
                        'potential'   => ['label' => 'بالقوه',        'class' => 'bg-violet-100 text-violet-800'],
                        'at_risk'     => ['label' => 'در معرض خطر',   'class' => 'bg-amber-100 text-amber-800'],
                        'hibernating' => ['label' => 'کم‌فعال',       'class' => 'bg-gray-100 text-gray-700'],
                        'lost'        => ['label' => 'از دست رفته',   'class' => 'bg-rose-100 text-rose-800'],
                    ];
                    $seg = $segmentMap[$row->segment] ?? ['label' => $row->segment, 'class' => 'bg-gray-100 text-gray-700'];
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $row->name }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $row->recency_days }} روز پیش</td>
                    <td class="px-4 py-3">{{ $row->frequency }}</td>
                    <td class="px-4 py-3">{{ number_format($row->monetary) }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $row->r_score }}/{{ $row->f_score }}/{{ $row->m_score }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $seg['class'] }}">{{ $seg['label'] }}</span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">داده‌ای یافت نشد</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>

<script>
(function () {
    const chartData = @json($newCustomers['chart']);
    if (!chartData.length) return;

    new ApexCharts(document.querySelector('#new-customers-chart'), {
        series: [{ name: 'مشتریان جدید', data: chartData.map(d => d.cnt) }],
        chart:  { type: 'bar', height: 160, toolbar: { show: false }, fontFamily: 'inherit' },
        colors: ['#6366f1'],
        xaxis:  { categories: chartData.map(d => d.date), labels: { style: { fontSize: '10px' } } },
        dataLabels: { enabled: false },
        plotOptions: { bar: { borderRadius: 3 } },
        grid: { borderColor: '#f3f4f6' },
    }).render();
})();
</script>
@endsection
