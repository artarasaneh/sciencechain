@extends('auth._signin_card')

@section('title', 'ورود به حساب کاربری')

@section('signin')
    @php
        $hasSms = Route::has('sms-login.send');
        $intendedPath = parse_url((string) session('url.intended'), PHP_URL_PATH) ?? '';
        $adminRequest = $intendedPath === '/admin' || str_starts_with($intendedPath, '/admin/');
        $byEmail = ! $hasSms || request('with') === 'email'
            || (request('with') !== 'mobile' && ($adminRequest || old('email') || $errors->has('email') || $errors->has('password')));
    @endphp
    <h1 id="sc-signin-heading">ورود به حساب کاربری</h1>
    @if($hasSms)
        <nav class="sc-signin__methods" aria-label="روش ورود">
            <a href="{{ route('login', ['with' => 'email']) }}" @if($byEmail) aria-current="page" @endif>ایمیل</a>
            <a href="{{ route('login', ['with' => 'mobile']) }}" @unless($byEmail) aria-current="page" @endunless>تلفن همراه</a>
        </nav>
    @endif
    @if(session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif

    @if($byEmail)
        <form method="POST" action="{{ route('login') }}" class="sc-signin__form">
            @csrf
            <div>
                <label for="signin-email">ایمیل</label>
                <input id="signin-email" name="email" type="email" dir="ltr" autocomplete="username" value="{{ old('email') }}" required autofocus @error('email') aria-invalid="true" aria-describedby="signin-email-error" @enderror>
                @error('email') <p class="sc-signin__error" id="signin-email-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="signin-password">رمز عبور</label>
                <input id="signin-password" name="password" type="password" dir="ltr" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="signin-password-error" @enderror>
                @error('password') <p class="sc-signin__error" id="signin-password-error">{{ $message }}</p> @enderror
            </div>
            <div class="sc-signin__remember">
                <input id="signin-remember" name="remember" type="checkbox" @checked(old('remember'))>
                <label for="signin-remember">مرا به خاطر بسپار</label>
            </div>
            <button type="submit" class="btn sc-signin__submit">ورود</button>
            <a class="sc-signin__recover" href="{{ route('password.request') }}">رمز عبور را فراموش کرده‌اید؟</a>
        </form>
    @else
        <form method="POST" action="{{ route('sms-login.send') }}" class="sc-signin__form">
            @csrf
            <div>
                <label for="signin-mobile">شماره موبایل</label>
                <input id="signin-mobile" name="address" type="tel" dir="ltr" inputmode="tel" autocomplete="tel-national" placeholder="09123456789" maxlength="24" required autofocus aria-describedby="signin-mobile-help">
                <p id="signin-mobile-help" class="sc-signin__hint">کد یک‌بارمصرف به همین شماره پیامک می‌شود.</p>
            </div>
            <button type="submit" class="btn sc-signin__submit">ارسال کد ورود</button>
        </form>
    @endif

    @if(Route::has('register'))
        <p class="sc-signin__register">حساب کاربری ندارید؟ <a href="{{ route('register') }}">ثبت نام</a></p>
    @endif
@endsection
