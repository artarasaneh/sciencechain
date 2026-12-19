@extends('academy::front.account.layout')

@section('title', 'پرداخت دوره')
@section('student-content')
<div class="academy-student__panel p-4">
    <h1 class="h4">{{ $order->course->title }}</h1>
    <p class="mb-1">{{ $order->legacyStatusLabel() ?? __('academy::orders.' . $order->status) }}</p>
    <p class="academy-student__amount">{{ \Modules\Academy\Support\CoursePrice::format($order->amount, $order->currency) }}</p>

    @if(session('payment_status') || session('warning'))
        <p class="alert {{ session('warning') ? 'alert-warning' : 'alert-info' }}">{{ session('warning') ?? session('payment_status') }}</p>
    @endif
    @if($order->awaitingBale())
        <p class="alert alert-info">پرداخت در بله در حال بررسی است. پس از تأیید، دسترسی دوره فعال می‌شود.</p>
        <form method="POST" action="{{ route('academy.orders.bale.status', $order) }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary">استعلام وضعیت پرداخت از بله</button>
        </form>
    @elseif($order->status === 'pending')
        @if($bankAvailable || $baleAvailable)
            <h2 class="h6 mt-4 mb-3">روش پرداخت</h2>
            <div class="d-grid gap-2">
                @if($bankAvailable)
                    <details class="border rounded-3 p-3" @if(! $baleAvailable || $errors->has('receipt')) open @endif>
                        <summary class="fw-semibold">کارت‌به‌کارت</summary>
                        <p class="text-secondary small mt-3">مبلغ را واریز کنید و رسید را بفرستید. دسترسی دوره بعد از بررسی رسید فعال می‌شود.</p>
                        <dl>
                            @if(config('academy-commerce.bank_owner')) <dt>صاحب حساب</dt><dd>{{ config('academy-commerce.bank_owner') }}</dd> @endif
                            @if(config('academy-commerce.bank_card')) <dt>شماره کارت</dt><dd><bdi>{{ config('academy-commerce.bank_card') }}</bdi></dd> @endif
                            @if(config('academy-commerce.bank_sheba')) <dt>شماره شبا</dt><dd><bdi>{{ config('academy-commerce.bank_sheba') }}</bdi></dd> @endif
                        </dl>
                        <form method="POST" enctype="multipart/form-data" action="{{ route('academy.orders.submit', $order) }}">
                            @csrf
                            <label class="form-label" for="receipt">رسید پرداخت</label>
                            <input class="form-control mb-2" required type="file" id="receipt" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf">
                            @error('receipt') <p class="text-danger">{{ $message }}</p> @enderror
                            <button class="btn btn-primary">ارسال رسید</button>
                        </form>
                    </details>
                @endif
                @if($baleAvailable)
                    <details class="border rounded-3 p-3" @if(! $bankAvailable || $baleDetails) open @endif>
                        <summary class="fw-semibold">پرداخت با کیف پول بله</summary>
                        <p class="text-secondary small mt-3">صورتحساب را در بازوی بله پرداخت کنید تا دسترسی دوره خودکار فعال شود.</p>
                        @if($baleDetails)
                            <a class="btn btn-primary" href="{{ $baleDetails['url'] }}" target="_blank" rel="noopener noreferrer">باز کردن بازوی بله و پرداخت</a>
                            <p class="mt-3 mb-1">اگر لینک باز نشد، این کد شش‌رقمی را در گفت‌وگوی خصوصی با بازو بفرستید. کد دو ساعت اعتبار دارد.</p>
                            <bdi class="font-monospace fw-bold">{{ $baleDetails['code'] }}</bdi>
                            <a class="d-block mt-3" href="{{ route('academy.orders.show', $order) }}">بررسی وضعیت پرداخت</a>
                        @else
                            <form method="POST" action="{{ route('academy.orders.bale', $order) }}">
                                @csrf
                                <button class="btn btn-primary">دریافت لینک پرداخت بله</button>
                            </form>
                        @endif
                    </details>
                @endif
            </div>
        @else
            <p class="alert alert-light border">در حال حاضر روش پرداختی برای این سفارش در دسترس نیست.</p>
        @endif
    @elseif($order->status === 'review')
        <p class="alert alert-info">رسید دریافت شد و در انتظار بررسی مدیر است.</p>
    @elseif($order->status === 'paid' && $order->course->isPublished())
        @if($order->bale_charge_id)
            <p>کد پیگیری بله <bdi>{{ $order->bale_tracking ?: $order->bale_charge_id }}</bdi></p>
        @endif
        <a class="btn btn-primary" href="{{ route('academy.learn', $order->course->slug) }}">شروع یادگیری</a>
    @endif
    <a class="d-block mt-4" href="{{ route('academy.orders.index') }}">سوابق خرید دوره</a>
</div>
@endsection
