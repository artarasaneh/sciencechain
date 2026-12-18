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
                                    <div class="password-field">
                                        <input id="signin-password"
                                               type="password"
                                               name="password"
                                               class="form-control @error('password') is-invalid @enderror"
                                               placeholder="رمز عبور"
                                               required
                                               autocomplete="current-password">
                                        <button type="button" class="password-field__toggle" data-password-toggle="signin-password" aria-label="نمایش/عدم نمایش رمز عبور">
                                            <svg class="password-field__icon-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg class="password-field__icon-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 5c7 0 11 7 11 7a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                        </button>
                                    </div>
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
                                                    <svg width="9" height="7" viewBox="0 0 9 7" aria-hidden="true"><path d="M0 3.6 1.3 2.3l2.1 2.1L7.7 0 9 1.3 3.4 7z"/></svg>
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
                            @if(Route::has('sms-login.show'))
                                <a class="btn btn-outline-primary mt-3" href="{{ route('sms-login.show') }}">ورود با شماره موبایل</a>
                            @endif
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
                                    <div class="password-field">
                                        <input id="signup-password"
                                               type="password"
                                               name="password"
                                               class="form-control @error('password', 'register') is-invalid @enderror"
                                               placeholder="رمز عبور"
                                               required
                                               autocomplete="new-password">
                                        <button type="button" class="password-field__toggle" data-password-toggle="signup-password" aria-label="نمایش/عدم نمایش رمز عبور">
                                            <svg class="password-field__icon-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg class="password-field__icon-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 5c7 0 11 7 11 7a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                        </button>
                                    </div>
                                    @error('password', 'register')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="signup-confirm">تکرار رمز عبور</label>
                                    <div class="password-field">
                                        <input id="signup-confirm"
                                               type="password"
                                               name="password_confirmation"
                                               class="form-control"
                                               placeholder="تکرار رمز عبور"
                                               required
                                               autocomplete="new-password">
                                        <button type="button" class="password-field__toggle" data-password-toggle="signup-confirm" aria-label="نمایش/عدم نمایش رمز عبور">
                                            <svg class="password-field__icon-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <svg class="password-field__icon-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 5c7 0 11 7 11 7a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                        </button>
                                    </div>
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

    @push('styles')
        <style>
            .password-field { position: relative; }
            .password-field .form-control { padding-left: 42px; }
            .password-field__toggle {
                position: absolute;
                top: 50%;
                left: 12px;
                transform: translateY(-50%);
                background: none;
                border: none;
                padding: 4px;
                line-height: 0;
                color: #999;
                cursor: pointer;
            }
            .password-field__toggle:hover { color: #333; }
        </style>
    @endpush

    @push('scripts')
        <script>
            if (!window.__passwordToggleInit) {
                window.__passwordToggleInit = true;
                document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var input = document.getElementById(btn.getAttribute('data-password-toggle'));
                        var showIcon = btn.querySelector('.password-field__icon-show');
                        var hideIcon = btn.querySelector('.password-field__icon-hide');
                        var isHidden = input.type === 'password';

                        input.type = isHidden ? 'text' : 'password';
                        showIcon.style.display = isHidden ? 'none' : '';
                        hideIcon.style.display = isHidden ? '' : 'none';
                    });
                });
            }
        </script>
    @endpush
@endsection
