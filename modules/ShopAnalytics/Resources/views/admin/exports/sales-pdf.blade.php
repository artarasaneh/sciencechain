<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
<meta charset="UTF-8">
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'DejaVu Sans', 'Tahoma', sans-serif; font-size: 11px; color: #1f2937; direction: rtl; }
    .header { background: #4f46e5; color: #fff; padding: 16px 20px; margin-bottom: 20px; }
    .header h1 { font-size: 16px; font-weight: bold; }
    .header p  { font-size: 10px; opacity: 0.85; margin-top: 4px; }
    .kpis { display: flex; gap: 12px; margin-bottom: 20px; padding: 0 20px; }
    .kpi  { flex: 1; border: 1px solid #e5e7eb; border-radius: 6px; padding: 10px 14px; }
    .kpi label { font-size: 9px; color: #6b7280; display: block; margin-bottom: 4px; }
    .kpi .value { font-size: 14px; font-weight: bold; color: #4f46e5; }
    table { width: 100%; border-collapse: collapse; margin: 0 20px; width: calc(100% - 40px); }
    th { background: #f3f4f6; padding: 8px 10px; text-align: right; font-size: 10px; color: #374151; border-bottom: 1px solid #e5e7eb; }
    td { padding: 7px 10px; border-bottom: 1px solid #f3f4f6; font-size: 10px; }
    tr:nth-child(even) td { background: #fafafa; }
    tfoot td { background: #ede9fe; font-weight: bold; color: #4f46e5; }
    .footer { margin-top: 30px; padding: 12px 20px; border-top: 1px solid #e5e7eb; text-align: center; font-size: 9px; color: #9ca3af; }
</style>
</head>
<body>

<div class="header">
    <h1>گزارش فروش</h1>
    <p>از {{ $from->format('Y/m/d') }} تا {{ $to->format('Y/m/d') }} — تولید شده در {{ now()->format('Y/m/d H:i') }}</p>
</div>

<div class="kpis">
    <div class="kpi">
        <label>درآمد کل</label>
        <span class="value">{{ number_format($data['totals']['revenue']) }} تومان</span>
    </div>
    <div class="kpi">
        <label>تعداد سفارشات</label>
        <span class="value">{{ number_format($data['totals']['orders']) }}</span>
    </div>
    <div class="kpi">
        <label>میانگین سبد خرید</label>
        <span class="value">{{ number_format($data['totals']['avg_value']) }} تومان</span>
    </div>
    @if($data['comparison']['change_pct'] !== null)
    <div class="kpi">
        <label>تغییر نسبت به قبل</label>
        <span class="value" style="color: {{ $data['comparison']['change_pct'] >= 0 ? '#059669' : '#dc2626' }}">
            {{ $data['comparison']['change_pct'] >= 0 ? '+' : '' }}{{ $data['comparison']['change_pct'] }}%
        </span>
    </div>
    @endif
</div>

<table>
    <thead>
        <tr>
            <th>دوره</th>
            <th>درآمد (تومان)</th>
            <th>تعداد سفارش</th>
            <th>میانگین سبد</th>
        </tr>
    </thead>
    <tbody>
        @foreach($data['data'] as $row)
        <tr>
            <td>{{ $row->period }}</td>
            <td>{{ number_format($row->revenue) }}</td>
            <td>{{ number_format($row->orders_count) }}</td>
            <td>{{ number_format($row->avg_value) }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td>جمع کل</td>
            <td>{{ number_format($data['totals']['revenue']) }}</td>
            <td>{{ number_format($data['totals']['orders']) }}</td>
            <td>{{ number_format($data['totals']['avg_value']) }}</td>
        </tr>
    </tfoot>
</table>

<div class="footer">این گزارش توسط {{ \App\Support\WhiteLabel::coreName() }} تولید شده است</div>

</body>
</html>
