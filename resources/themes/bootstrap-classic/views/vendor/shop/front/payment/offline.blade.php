@extends('frontend.layouts.theme')

@section('title', 'پرداخت آفلاین | ' . bs_site_title())

@section('content')
<div class="container py-4" style="max-width:650px;">
    <h1 class="h5 mb-4">پرداخت با انتقال بانکی</h1>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="alert alert-info">
        @php
            $bsOrderNo = $payment->order_id ? \Modules\Shop\Models\Order::whereKey($payment->order_id)->value('order_number') : null;
            $bsOrderNoOn = filter_var(\App\Models\Setting::get('bootstrap_theme_shop_archive_cart_order_number_enabled', true), FILTER_VALIDATE_BOOLEAN);
        @endphp
        @if($bsOrderNo)<span data-bs-order-number-wrap @if(!$bsOrderNoOn) style="display:none" @endif>شماره سفارش: <strong data-bs-order-number>{{ $bsOrderNo }}</strong> — </span>@endif
        مبلغ قابل پرداخت: <strong>{{ \App\Support\Price::number($payment->amount) }} تومان</strong> — کد پیگیری: {{ $payment->payment_ref }}
    </div>

    @if(!empty($bankAccounts))
        <div class="card mb-4">
            <div class="card-header fw-bold">اطلاعات حساب مقصد</div>
            <ul class="list-group list-group-flush">
                @foreach($bankAccounts as $account)
                    <li class="list-group-item small">
                        <div>{{ $account['bank'] ?? '' }} — {{ $account['owner'] ?? '' }}</div>
                        <div class="text-muted">شماره کارت: {{ $account['card'] ?? '' }}</div>
                        @if(!empty($account['sheba']))
                            <div class="text-muted">شبا: {{ $account['sheba'] }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form action="{{ route('shop.payment.offline.store', ['payment_ref' => $payment->payment_ref]) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small">شماره حساب/کارت مبدأ</label>
                        <input type="text" name="account_number" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">تاریخ واریز</label>
                        <input type="text" name="transfer_date" class="form-control" placeholder="مثلاً ۱۴۰۵/۰۶/۱۵">
                    </div>
                    <div class="col-12">
                        <label class="form-label small">تصویر رسید انتقال (jpg, png, pdf — حداکثر ۵ مگابایت)</label>
                        <input type="file" name="receipt" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-4">ثبت رسید پرداخت</button>
            </form>
        </div>
    </div>
</div>
@endsection
