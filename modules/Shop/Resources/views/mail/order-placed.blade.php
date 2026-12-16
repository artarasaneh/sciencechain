{{-- ایمیل «سفارش ثبت شد» — متن‌ها از `shop::mail` (lang/{locale}/mail.php). زبان از خودِ سفارش
     می‌آید (`orders.locale`)، نه از زبان ورکر صف. --}}
@include('shop::mail._head', ['dir' => $dir ?? 'rtl', 'locale' => app()->getLocale()])
<div class="container">
  <div class="header"><h1 style="margin:0;font-size:20px">{{ __('shop::mail.placed.heading') }}</h1></div>
  <div class="body">
    <p>{{ __('shop::mail.greeting', ['name' => $order->user?->name ?? __('shop::mail.customer')]) }}</p>
    <p>{{ __('shop::mail.placed.intro') }}</p>
    <div class="row"><span class="label">{{ __('shop::mail.placed.number') }}</span><span class="value" style="direction:ltr">{{ $order->order_number }}</span></div>
    <div class="row"><span class="label">{{ __('shop::mail.placed.items') }}</span><span class="value">{{ __('shop::mail.placed.items_unit', ['count' => $order->items->count()]) }}</span></div>
    <div class="row"><span class="label">{{ __('shop::mail.placed.total') }}</span><span class="value">{{ \App\Support\Price::number($order->total) }} {{ \Modules\Shop\Support\Currency::label() }}</span></div>
    <div class="row"><span class="label">{{ __('shop::mail.placed.date') }}</span><span class="value">{{ $order->created_at->format('Y/m/d H:i') }}</span></div>
    <p style="margin-top:20px;font-size:12px;color:#6b7280">{{ __('shop::mail.placed.note') }}</p>
  </div>
  <div class="footer">{{ __('shop::mail.auto_footer') }}</div>
</div>
@include('shop::mail._foot')
