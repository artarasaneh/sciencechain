@extends('frontend.layouts.theme')

@section('title', 'بازیابی رمز عبور')

@section('content')
    <div class="block-space block-space--layout--after-header"></div>

    <div class="block">
        <div class="container container--max--sm">
            <div class="card">
                <div class="card-body card-body--padding--2">
                    <h3 class="card-title">تعیین رمز عبور جدید</h3>

                    <form method="POST" action="{{ route('password.store') }}">
                        @csrf

                        <input type="hidden" name="token" value="{{ $request->route('token') }}">

                        <div class="form-group">
                            <label for="reset-email">ایمیل</label>
                            <input id="reset-email"
                                   type="email"
                                   name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   placeholder="example@email.com"
                                   value="{{ old('email', $request->email) }}"
                                   required
                                   autofocus
                                   autocomplete="username">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="reset-password">رمز عبور جدید</label>
                            <div class="password-field">
                                <input id="reset-password"
                                       type="password"
                                       name="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       placeholder="رمز عبور جدید"
                                       required
                                       autocomplete="new-password">
                                <button type="button" class="password-field__toggle" data-password-toggle="reset-password" aria-label="نمایش/عدم نمایش رمز عبور">
                                    <svg class="password-field__icon-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="password-field__icon-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 5c7 0 11 7 11 7a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="reset-confirm">تکرار رمز عبور جدید</label>
                            <div class="password-field">
                                <input id="reset-confirm"
                                       type="password"
                                       name="password_confirmation"
                                       class="form-control"
                                       placeholder="تکرار رمز عبور جدید"
                                       required
                                       autocomplete="new-password">
                                <button type="button" class="password-field__toggle" data-password-toggle="reset-confirm" aria-label="نمایش/عدم نمایش رمز عبور">
                                    <svg class="password-field__icon-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="password-field__icon-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 5c7 0 11 7 11 7a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                </button>
                            </div>
                            @error('password_confirmation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-0">
                            <button type="submit" class="btn btn-primary mt-3">تغییر رمز عبور</button>
                        </div>
                    </form>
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
