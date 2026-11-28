{{-- ایمیل «پرداخت ناموفق» — متن‌ها از `shop::mail`. --}}
@include('shop::mail._head', ['dir' => $dir ?? 'rtl', 'locale' => app()->getLocale()])
<div class="container">
    <div class="header"><h1 style="margin:0;font-size:22px">{{ __('shop::mail.payment_failed.heading') }}</h1></div>
    <div class="body">
        <p>{{ __('shop::mail.greeting', ['name' => $payment->user?->name ?? __('shop::mail.customer')]) }}</p>
        <p>{{ __('shop::mail.payment_failed.intro') }}</p>

        @if($reason)
        <p style="color:#dc2626; background:#fef2f2; padding:12px; border-radius:8px; font-size:14px;">{{ $reason }}</p>
        @endif

        <p style="color:#6b7280; font-size:14px;">{{ __('shop::mail.payment_failed.note') }}</p>

        <a href="{{ url('/') }}" class="btn">{{ __('shop::mail.payment_failed.retry') }}</a>
    </div>
    <div class="footer">{{ __('shop::mail.auto_footer') }}</div>
</div>
@include('shop::mail._foot')
