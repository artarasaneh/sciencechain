@extends('frontend.layouts.theme')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('title', $channel === 'phone' ? 'تأیید شماره موبایل' : 'تأیید ایمیل')

@section('content')
    <div class="container py-5" dir="rtl">
        <div class="card mx-auto" style="max-width: 32rem">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">{{ $channel === 'phone' ? 'تأیید شماره موبایل' : 'تأیید ایمیل' }}</h1>
                @foreach($errors->all() as $message)
                    <p class="alert alert-danger" role="alert">{{ $message }}</p>
                @endforeach
                @if($pending)
                    <p>کد یک‌بارمصرف به <bdi>{{ $pending }}</bdi> ارسال شد.</p>
                    <form method="POST" action="{{ route('sms-login.verify') }}" class="mb-3">
                        @csrf
                        <label for="contact-code" class="form-label">کد تأیید</label>
                        <input id="contact-code" name="code" class="form-control mb-3" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus>
                        <button type="submit" class="btn btn-primary">تأیید و ادامه</button>
                    </form>
                    <form method="POST" action="{{ route('sms-login.send') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="address" value="{{ $pending }}">
                        <button type="submit" class="btn btn-outline-secondary btn-sm">ارسال دوبارهٔ کد</button>
                    </form>
                    @unless($email)
                        <form method="POST" action="{{ route('sms-login.restart') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-link btn-sm">تغییر {{ $channel === 'phone' ? 'شماره' : 'ایمیل' }}</button>
                        </form>
                    @endunless
                @else
                    <form method="POST" action="{{ route('sms-login.send') }}" class="mb-3">
                        @csrf
                        @if($email)
                            <p>کد تأیید به <bdi>{{ $email }}</bdi> فرستاده می‌شود.</p>
                        @else
                            <label for="contact-address" class="form-label">{{ $channel === 'phone' ? 'شماره موبایل' : 'ایمیل' }}</label>
                            <input id="contact-address" name="address" class="form-control mb-3" dir="ltr" type="{{ $channel === 'phone' ? 'tel' : 'email' }}" autocomplete="{{ $channel === 'phone' ? 'tel' : 'email' }}" required autofocus>
                        @endif
                        <button type="submit" class="btn btn-primary">ارسال کد تأیید</button>
                    </form>
                @endif
                @guest
                    <a class="d-block mt-3" href="{{ route('login') }}">ورود با ایمیل و رمز عبور</a>
                @else
                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">خروج از حساب</button>
                    </form>
                @endguest
            </div>
        </div>
    </div>
@endsection
