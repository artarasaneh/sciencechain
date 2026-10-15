<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: 'Tahoma', sans-serif; background: #f9fafb; margin: 0; padding: 20px; direction: rtl; }
    .container { max-width: 600px; margin: 0 auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 6px rgba(0,0,0,.08); }
    .header { background: #4f46e5; padding: 24px; }
    .header h1 { color: #fff; font-size: 18px; margin: 0; }
    .header p  { color: rgba(255,255,255,0.8); font-size: 12px; margin: 6px 0 0; }
    .body { padding: 24px; }
    .kpis { display: flex; gap: 10px; margin-bottom: 24px; }
    .kpi  { flex: 1; background: #f3f4f6; border-radius: 8px; padding: 12px; text-align: center; }
    .kpi .label { font-size: 10px; color: #6b7280; }
    .kpi .value { font-size: 16px; font-weight: bold; color: #4f46e5; margin-top: 4px; }
    h2 { font-size: 14px; font-weight: bold; color: #374151; margin: 20px 0 10px; border-bottom: 1px solid #e5e7eb; padding-bottom: 6px; }
    table { width: 100%; border-collapse: collapse; font-size: 12px; }
    th { background: #f3f4f6; padding: 8px; text-align: right; color: #374151; }
    td { padding: 7px 8px; border-bottom: 1px solid #f3f4f6; color: #4b5563; }
    .footer { text-align: center; padding: 16px; font-size: 10px; color: #9ca3af; border-top: 1px solid #e5e7eb; }
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>گزارش هفتگی فروشگاه</h1>
        <p>{{ $from->format('Y/m/d') }} تا {{ $to->format('Y/m/d') }}</p>
    </div>

    <div class="body">
        <div class="kpis">
            <div class="kpi">
                <div class="label">درآمد هفته</div>
                <div class="value">{{ number_format($sales['totals']['revenue']) }}</div>
                <div class="label">تومان</div>
            </div>
            <div class="kpi">
                <div class="label">تعداد سفارش</div>
                <div class="value">{{ number_format($sales['totals']['orders']) }}</div>
            </div>
            <div class="kpi">
                <div class="label">میانگین سبد</div>
                <div class="value">{{ number_format($sales['totals']['avg_value']) }}</div>
                <div class="label">تومان</div>
            </div>
            @if($sales['comparison']['change_pct'] !== null)
            <div class="kpi">
                <div class="label">تغییر هفته قبل</div>
                <div class="value" style="color: {{ $sales['comparison']['change_pct'] >= 0 ? '#059669' : '#dc2626' }}">
                    {{ $sales['comparison']['change_pct'] >= 0 ? '▲' : '▼' }}{{ abs($sales['comparison']['change_pct']) }}%
                </div>
            </div>
            @endif
        </div>

        @if($top->count())
        <h2>محصولات برتر هفته</h2>
        <table>
            <thead>
                <tr>
                    <th>محصول</th>
                    <th>درآمد</th>
                    <th>تعداد فروش</th>
                </tr>
            </thead>
            <tbody>
                @foreach($top as $product)
                <tr>
                    <td>{{ $product->title }}</td>
                    <td>{{ number_format($product->revenue) }} تومان</td>
                    <td>{{ number_format($product->quantity_sold) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        <p style="margin-top: 20px; font-size: 12px; color: #6b7280;">
            برای مشاهده گزارش کامل به
            <a href="{{ config('app.url') }}/admin/analytics" style="color: #4f46e5;">داشبورد آنالیتیک</a>
            مراجعه کنید.
        </p>
    </div>

    <div class="footer">
        این گزارش به صورت خودکار توسط {{ \App\Support\WhiteLabel::coreName() }} ارسال شده است.
    </div>
</div>
</body>
</html>
