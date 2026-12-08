{{-- ایمیل «سفارش ارسال شد» — متن‌ها از `shop::mail`. --}}
@include('shop::mail._head', ['dir' => $dir ?? 'rtl', 'locale' => app()->getLocale()])
<div class="container">
  <div class="header"><h1 style="margin:0;font-size:18px">{{ __('shop::mail.shipped.heading') }}</h1></div>
  <div class="body">
    <p>{{ __('shop::mail.greeting', ['name' => $order->user?->name ?? __('shop::mail.customer')]) }}</p>
    <p>{!! __('shop::mail.shipped.intro', ['number' => '<strong>' . e($order->order_number) . '</strong>']) !!}</p>

    @if($order->tracking_code)
    <div class="tracking">
      <p style="font-size:12px;color:#0891b2;margin-bottom:4px">{{ __('shop::mail.shipped.tracking') }}</p>
      <p style="font-size:22px;font-weight:bold;font-family:monospace;direction:ltr">{{ $order->tracking_code }}</p>
      @if($order->carrier)<p style="font-size:12px;color:#6b7280">{{ $order->carrier }}</p>@endif
    </div>
    @endif

    @if(($comment ?? '') !== '')
    <p style="background:#f9fafb;border-right:3px solid #6366f1;padding:10px;font-size:13px;color:#374151">{{ $comment }}</p>
    @endif

    <p style="font-size:12px;color:#6b7280">{{ __('shop::mail.shipped.eta') }}</p>
  </div>
  <div class="footer">{{ __('shop::mail.auto_footer') }}</div>
</div>
@include('shop::mail._foot')
