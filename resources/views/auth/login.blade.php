@extends('frontend.layouts.theme')

@section('title', 'ورود به حساب کاربری')

@section('content')
    <div class="block-space block-space--layout--after-header"></div>

    <div class="block">
        <div class="container container--max--lg">

            {{-- Session status (e.g. password reset link sent) --}}
            @if (session('status'))
                <div class="alert alert-success mb-4">{{ session('status') }}</div>
            @endif

            <div class="row">

                {{-- ستون ورود --}}
                <div class="col-md-6 d-flex">
                    <div class="card flex-grow-1 mb-md-0 mr-0 mr-lg-3 ml-0 ml-lg-4">
                        <div class="card-body card-body--padding--2">
                            <h3 class="card-title">ورود به حساب</h3>

                            <form method="POST" action="{{ route('login') }}">
                                @csrf

                                <div class="form-group">
                                    <label for="signin-email">ایمیل</label>
                                    <input id="signin-email"
                                           type="email"
                                           name="email"
                                           class="form-control @error('email') is-invalid @enderror"
                                           placeholder="example@email.com"
                                           value="{{ old('email') }}"
                                           required
                                           autofocus
                                           autocomplete="username">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="signin-password">رمز عبور</label>
                                    <input id="signin-password"
                                           type="password"
                                           name="password"
                                           class="form-control @error('password') is-invalid @enderror"
                                           placeholder="رمز عبور"
                                           required
                                           autocomplete="current-password">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">
                                        <a href="{{ route('password.request') }}">رمز عبور را فراموش کرده‌اید؟</a>
                                    </small>
                                </div>

                                <div class="form-group">
                                    <div class="form-check">
                                        <span class="input-check form-check-input">
                                            <span class="input-check__body">
                                                <input class="input-check__input" type="checkbox" id="signin-remember" name="remember">
                                                <span class="input-check__box"></span>
                                                <span class="input-check__icon">
                                                    <svg width="9px" height="7px">
                                                        <path d="M9,1.395L3.46,7L0,3.5L1.383,2.095L3.46,4.2L7.617,0L9,1.395Z" />
                                                    </svg>
                                                </span>
                                            </span>
                                        </span>
                                        <label class="form-check-label" for="signin-remember">مرا به خاطر بسپار</label>
                                    </div>
                                </div>

                                <div class="form-group mb-0">
                                    <button type="submit" class="btn btn-primary mt-3">ورود</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- ستون ثبت‌نام --}}
                <div class="col-md-6 d-flex mt-4 mt-md-0">
                    <div class="card flex-grow-1 mb-0 ml-0 ml-lg-3 mr-0 mr-lg-4">
                        <div class="card-body card-body--padding--2">
                            <h3 class="card-title">ثبت‌نام</h3>

                            <form method="POST" action="{{ route('register') }}">
                                @csrf

                                <div class="form-group">
                                    <label for="signup-name">نام</label>
                                    <input id="signup-name"
                                           type="text"
                                           name="name"
                                           class="form-control @error('name', 'register') is-invalid @enderror"
                                           placeholder="نام و نام خانوادگی"
                                           value="{{ old('name') }}"
                                           required
                                           autocomplete="name">
                                    @error('name', 'register')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="signup-email">ایمیل</label>
                                    <input id="signup-email"
                                           type="email"
                                           name="email"
                                           class="form-control @error('email', 'register') is-invalid @enderror"
                                           placeholder="example@email.com"
                                           value="{{ old('email') }}"
                                           required
                                           autocomplete="username">
                                    @error('email', 'register')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="signup-password">رمز عبور</label>
                                    <input id="signup-password"
                                           type="password"
                                           name="password"
                                           class="form-control @error('password', 'register') is-invalid @enderror"
                                           placeholder="رمز عبور"
                                           required
                                           autocomplete="new-password">
                                    @error('password', 'register')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="signup-confirm">تکرار رمز عبور</label>
                                    <input id="signup-confirm"
                                           type="password"
                                           name="password_confirmation"
                                           class="form-control"
                                           placeholder="تکرار رمز عبور"
                                           required
                                           autocomplete="new-password">
                                </div>

                                <div class="form-group mb-0">
                                    <button type="submit" class="btn btn-primary mt-3">ثبت‌نام</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="block-space block-space--layout--before-footer"></div>
@endsection
