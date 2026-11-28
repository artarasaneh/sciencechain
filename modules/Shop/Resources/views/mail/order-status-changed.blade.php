{{-- ایمیل «تغییر وضعیت سفارش» — متن‌ها از `shop::mail`. --}}
@include('shop::mail._head', ['dir' => $dir ?? 'rtl', 'locale' => app()->getLocale()])
<div class="container">
  <div class="header"><h1 style="margin:0;font-size:18px">{{ __('shop::mail.status.heading') }}</h1></div>
  <div class="body">
    <p>{{ __('shop::mail.greeting', ['name' => $order->user?->name ?? __('shop::mail.customer')]) }}</p>
    <p>{!! __('shop::mail.status.intro', ['number' => '<strong>' . e($order->order_number) . '</strong>']) !!}</p>
    <div class="badge">{{ $statusLabel ?? \Modules\Shop\Models\Order::statusLabel($toStatus) }}</div>
    @if($comment)
    <p style="background:#f9fafb;border-right:3px solid #6366f1;padding:10px;font-size:13px;color:#374151">{{ $comment }}</p>
    @endif
  </div>
  <div class="footer">{{ __('shop::mail.auto_footer') }}</div>
</div>
@include('shop::mail._foot')
