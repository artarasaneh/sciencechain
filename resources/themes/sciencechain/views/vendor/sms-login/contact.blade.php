@extends('auth._signin_card')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('title', $channel === 'phone' ? 'تأیید شماره موبایل' : 'تأیید ایمیل')

@section('signin')
    <h1 id="sc-signin-heading">{{ $channel === 'phone' ? 'تأیید شماره موبایل' : 'تأیید ایمیل' }}</h1>
    <div class="sc-signin__verification">
        @include('sms-login::contact-form')
    </div>
    @guest
        @if(Route::has('register'))
            <p class="sc-signin__register">حساب کاربری ندارید؟ <a href="{{ route('register') }}">ثبت نام</a></p>
        @endif
    @endguest
@endsection
