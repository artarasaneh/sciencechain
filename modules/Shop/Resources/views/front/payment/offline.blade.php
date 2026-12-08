@extends('frontend.layouts.app')

@section('title', 'پرداخت از طریق انتقال بانکی')

@section('content')
<div class="block-space block-space--layout--spaceship-ledge-height"></div>
<div class="block">
    <div class="container container--max--sm">

        <div class="card mb-4">
            <div class="card-header"><h5 class="mb-0">پرداخت از طریق انتقال بانکی</h5></div>
            <div class="card-divider"></div>
            <div class="card-body card-body--padding--2">

                <div class="text-center mb-4" style="background:#f8f8f8;border-radius:8px;padding:1.25rem">
                    <div class="text-muted mb-1" style="font-size:.85rem">مبلغ قابل پرداخت</div>
                    <div class="h3 mb-0" style="color:#e52727">{{ number_format($payment->amount) }}</div>
                    <div class="text-muted" style="font-size:.85rem">{{ \Modules\Shop\Support\Currency::label() }}</div>
                </div>

                <h6 class="mb-3">اطلاعات حساب</h6>
                @foreach($bankAccounts as $account)
                    <div class="mb-3 pb-3" style="border:1px solid #eee;border-radius:8px;padding:1rem">
                        <div class="fw-bold mb-2">{{ $account['bank'] }}</div>
                        <div class="d-flex justify-content-between mb-1" style="font-size:.85rem">
                            <span dir="ltr" style="font-family:monospace">{{ $account['card'] }}</span>
                            <span class="text-muted">شماره کارت</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1" style="font-size:.8rem">
                            <span dir="ltr" style="font-family:monospace">{{ $account['sheba'] }}</span>
                            <span class="text-muted">شبا</span>
                        </div>
                        <div class="d-flex justify-content-between" style="font-size:.85rem">
                            <span>{{ $account['owner'] }}</span>
                            <span class="text-muted">صاحب حساب</span>
                        </div>
                    </div>
                @endforeach

                <form method="POST"
                      action="{{ route('shop.payment.offline.store') }}?payment_ref={{ $payment->payment_ref }}"
                      enctype="multipart/form-data" class="mt-4">
                    @csrf

                    @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                    @endif

                    <div class="form-group">
                        <label>شماره پیگیری / شناسه تراکنش</label>
                        <input type="text" name="account_number" placeholder="مثال: 123456789" class="form-control">
                    </div>

                    <div class="form-group">
                        <label>تاریخ واریز</label>
                        <input type="text" name="transfer_date" placeholder="مثال: ۱۴۰۳/۰۱/۰۱" class="form-control">
                    </div>

                    <div class="form-group">
                        <label>تصویر رسید <span class="text-danger">*</span></label>
                        <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf" required class="form-control">
                        <div class="text-muted mt-1" style="font-size:.75rem">فرمت‌های مجاز: JPG، PNG، PDF — حداکثر ۵ مگابایت</div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block mt-2">
                        ثبت رسید و تکمیل سفارش
                    </button>
                </form>

                <p class="text-muted text-center mt-3" style="font-size:.75rem">
                    پس از بررسی رسید توسط ادمین، سفارش شما تأیید خواهد شد.
                </p>
            </div>
        </div>

    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
