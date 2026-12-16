@extends('frontend.layouts.app')
@section('title', 'پرداخت با کیف پول بله')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-7 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    <h1 class="h5 mb-3">پرداخت با کیف پول بله</h1>

                    <p class="mb-1">مبلغ قابل پرداخت</p>
                    <p class="h4 mb-4">{{ \App\Support\Price::number($payment->amount) }} {{ $unit }}</p>

                    @if($deepLink !== '')
                        <a href="{{ $deepLink }}" target="_blank" rel="noopener"
                           class="btn btn-primary w-100 mb-3">باز کردن بازوی بله و پرداخت</a>
                    @endif

                    {{-- بله‌ی وب روی چتِ از قبل شروع‌شده گاهی پارامتر start را
                         می‌اندازد؛ این کد همان مسیر جایگزین است. --}}
                    <div class="border-top pt-3">
                        <p class="small text-muted mb-1">اگر دکمه کار نکرد، این کد را در گفت‌وگو با بازو بفرستید:</p>
                        <p class="h4 font-monospace mb-0" dir="ltr">{{ $code }}</p>
                        <p class="small text-muted mt-2 mb-0">این کد تا دو ساعت معتبر است.</p>
                    </div>

                    <p class="small text-muted mt-4 mb-0">
                        پس از پرداخت، سفارش شما خودکار تأیید می‌شود و نیازی به بازگشت به این صفحه نیست.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
