{{-- ایمیل «پرداخت موفق» — متن‌ها از `shop::mail`. --}}
@include('shop::mail._head', ['dir' => $dir ?? 'rtl', 'locale' => app()->getLocale()])
<div class="container">
    <div class="header">
        <h1 style="margin:0;font-size:22px">{{ __('shop::mail.payment_ok.heading') }}</h1>
        <p style="margin:8px 0 0; opacity:.8">{{ __('shop::mail.payment_ok.subtitle') }}</p>
    </div>
    <div class="body">
        <p>{{ __('shop::mail.greeting', ['name' => $payment->user?->name ?? __('shop::mail.customer')]) }}</p>
        <p>{{ __('shop::mail.payment_ok.intro') }}</p>

        <div class="row"><span class="label">{{ __('shop::mail.payment_ok.ref') }}</span><span class="value" style="direction:ltr">{{ $payment->ref_id ?: $payment->transaction_id }}</span></div>
        <div class="row"><span class="label">{{ __('shop::mail.payment_ok.amount') }}</span><span class="value">{{ \App\Support\Price::number($payment->amount) }} {{ \Modules\Shop\Support\Currency::label() }}</span></div>
        <div class="row"><span class="label">{{ __('shop::mail.payment_ok.gateway') }}</span><span class="value">{{ ucfirst($payment->gateway) }}</span></div>
        <div class="row"><span class="label">{{ __('shop::mail.payment_ok.time') }}</span><span class="value">{{ $payment->paid_at?->format('Y/m/d H:i') }}</span></div>
    </div>
    <div class="footer">{{ __('shop::mail.auto_footer') }}</div>
</div>
@include('shop::mail._foot')
