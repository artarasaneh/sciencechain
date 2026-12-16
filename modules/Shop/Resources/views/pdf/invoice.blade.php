<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
<meta charset="UTF-8">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'DejaVu Sans', Tahoma, Arial, sans-serif;
    font-size: 11px;
    color: #1a1a1a;
    direction: rtl;
    background: #fff;
    padding: 30px;
  }
  .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #4f46e5; padding-bottom: 16px; margin-bottom: 20px; }
  .shop-name { font-size: 20px; font-weight: bold; color: #4f46e5; }
  .invoice-title { font-size: 18px; font-weight: bold; text-align: left; }
  .invoice-meta { font-size: 10px; color: #6b7280; text-align: left; margin-top: 4px; }
  .section { margin-bottom: 18px; }
  .section-title { font-size: 11px; font-weight: bold; color: #374151; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; margin-bottom: 8px; }
  .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .info-label { color: #6b7280; font-size: 10px; }
  .info-value { font-weight: 600; margin-top: 1px; }
  table { width: 100%; border-collapse: collapse; }
  th { background: #f3f4f6; padding: 7px 10px; text-align: right; font-size: 10px; color: #374151; border: 1px solid #e5e7eb; }
  td { padding: 7px 10px; border: 1px solid #e5e7eb; font-size: 10px; }
  tr:nth-child(even) td { background: #f9fafb; }
  .totals { width: 250px; margin-top: 12px; margin-right: auto; }
  .totals td { padding: 5px 10px; border: none; }
  .totals .total-row td { font-weight: bold; font-size: 12px; border-top: 2px solid #4f46e5; }
  .footer { margin-top: 30px; border-top: 1px solid #e5e7eb; padding-top: 12px; font-size: 9px; color: #9ca3af; text-align: center; }
  .paid-stamp { display: inline-block; border: 3px solid #16a34a; color: #16a34a; font-size: 16px; font-weight: bold; padding: 4px 12px; border-radius: 4px; transform: rotate(-10deg); opacity: .7; }
</style>
</head>
<body>

{{-- Header --}}
<div class="header">
  <div>
    @if($shopLogo)
    <img src="{{ $shopLogo }}" style="height:48px; margin-bottom:6px">
    @endif
    <div class="shop-name">{{ $shopName }}</div>
    @if($shopAddress)<div style="font-size:9px;color:#6b7280;margin-top:3px">{{ $shopAddress }}</div>@endif
    @if($shopPhone)<div style="font-size:9px;color:#6b7280">{{ $shopPhone }}</div>@endif
  </div>
  <div style="text-align:left">
    <div class="invoice-title">فاکتور فروش</div>
    <div class="invoice-meta">شماره: {{ $order->order_number }}</div>
    <div class="invoice-meta">تاریخ: {{ $order->created_at->format('Y/m/d') }}</div>
    @if($order->isPaid())
    <div style="margin-top:8px"><span class="paid-stamp">پرداخت‌شده</span></div>
    @endif
  </div>
</div>

{{-- اطلاعات خریدار و ارسال --}}
<div class="section info-grid">
  <div>
    <div class="section-title">خریدار</div>
    <div class="info-value">{{ $order->user?->name }}</div>
    <div class="info-label">{{ $order->user?->email }}</div>
  </div>
  @if($order->shipping_address)
  <div>
    <div class="section-title">آدرس ارسال</div>
    <div>{{ $order->shipping_address['receiver_name'] ?? '' }}</div>
    <div class="info-label">{{ $order->shipping_address['phone'] ?? '' }}</div>
    <div>{{ ($order->shipping_address['province'] ?? '') . '، ' . ($order->shipping_address['city'] ?? '') }}</div>
    <div>{{ $order->shipping_address['address'] ?? '' }}</div>
    @if($order->shipping_address['postal_code'] ?? null)
    <div class="info-label">کد پستی: {{ $order->shipping_address['postal_code'] }}</div>
    @endif
  </div>
  @endif
</div>

{{-- آیتم‌های سفارش --}}
<div class="section">
  <div class="section-title">اقلام سفارش</div>
  <table>
    <thead>
      <tr>
        <th style="width:40px">#</th>
        <th>نام کالا</th>
        <th style="width:60px">SKU</th>
        <th style="width:60px">تعداد</th>
        <th style="width:90px">قیمت واحد ({{ \Modules\Shop\Support\Currency::label() }})</th>
        <th style="width:90px">جمع ({{ \Modules\Shop\Support\Currency::label() }})</th>
      </tr>
    </thead>
    <tbody>
      @foreach($order->items as $i => $item)
      <tr>
        <td>{{ $i + 1 }}</td>
        <td>{{ $item->product_title }}
          @if($item->product_snapshot['variation'] ?? null)
          <div style="font-size:9px;color:#6b7280">{{ json_encode($item->product_snapshot['variation'], JSON_UNESCAPED_UNICODE) }}</div>
          @endif
        </td>
        <td>{{ $item->product_snapshot['sku'] ?? '—' }}</td>
        <td style="text-align:center">{{ $item->quantity }}</td>
        <td style="text-align:left">{{ \App\Support\Price::number($item->unit_price) }}</td>
        <td style="text-align:left;font-weight:600">{{ \App\Support\Price::number($item->total) }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>
</div>

{{-- جمع‌بندی مالی --}}
<table class="totals">
  <tr><td class="info-label">جمع کالاها</td><td style="text-align:left">{{ \App\Support\Price::number($order->subtotal) }}</td></tr>
  @if($order->coupon_discount > 0)
  <tr><td style="color:#16a34a">تخفیف ({{ $order->coupon_code }})</td><td style="text-align:left;color:#16a34a">−{{ \App\Support\Price::number($order->coupon_discount) }}</td></tr>
  @endif
  <tr><td class="info-label">هزینه ارسال</td><td style="text-align:left">{{ \App\Support\Price::number($order->shipping_cost) }}</td></tr>
  @if($order->tax_amount > 0)
  <tr><td class="info-label">مالیات</td><td style="text-align:left">{{ \App\Support\Price::number($order->tax_amount) }}</td></tr>
  @endif
  <tr class="total-row"><td>جمع نهایی</td><td style="text-align:left">{{ \App\Support\Price::number($order->total) }} {{ \Modules\Shop\Support\Currency::label() }}</td></tr>
</table>

{{-- اطلاعات پرداخت --}}
@if($order->payment)
<div class="section" style="margin-top:20px">
  <div class="section-title">اطلاعات پرداخت</div>
  <div class="info-grid">
    <div><span class="info-label">درگاه: </span>{{ ucfirst($order->payment->gateway) }}</div>
    <div><span class="info-label">شناسه تراکنش: </span><span style="font-family:monospace">{{ $order->payment->ref_id ?: $order->payment->transaction_id }}</span></div>
    @if($order->payment->card_number)<div><span class="info-label">شماره کارت: </span>{{ $order->payment->card_number }}</div>@endif
    @if($order->payment->paid_at)<div><span class="info-label">تاریخ پرداخت: </span>{{ $order->payment->paid_at->format('Y/m/d H:i') }}</div>@endif
  </div>
</div>
@endif

{{-- Footer --}}
<div class="footer">
  این فاکتور به صورت خودکار توسط سیستم {{ $shopName }} تولید شده است. &bull; {{ now()->format('Y/m/d H:i') }}
</div>

</body>
</html>
