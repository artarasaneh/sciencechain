@extends('frontend.layouts.theme')

@section('title', 'تأیید ایمیل')

@section('content')
    <div class="block-space block-space--layout--after-header"></div>

    <div class="block">
        <div class="container container--max--sm">
            <div class="card">
                <div class="card-body card-body--padding--2">
                    <h3 class="card-title">تأیید آدرس ایمیل</h3>

                    <p class="text-muted">
                        از ثبت‌نام شما متشکریم! پیش از شروع، لطفاً با کلیک روی لینکی که برایتان ایمیل کردیم،
                        آدرس ایمیل خود را تأیید کنید. اگر ایمیلی دریافت نکردید، با خوشحالی یک ایمیل دیگر برایتان
                        ارسال می‌کنیم.
                    </p>

                    @if (session('status') == 'verification-link-sent')
                        <div class="alert alert-success mb-4">
                            یک لینک تأیید جدید به آدرس ایمیلی که هنگام ثبت‌نام وارد کرده‌اید ارسال شد.
                        </div>
                    @endif

                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: .75rem">
                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">ارسال دوباره ایمیل تأیید</button>
                        </form>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary">خروج از حساب</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="block-space block-space--layout--before-footer"></div>
@endsection
