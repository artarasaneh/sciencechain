@extends('frontend.layouts.theme')

@section('title', 'فراموشی رمز عبور')

@section('content')
    <div class="block-space block-space--layout--after-header"></div>

    <div class="block">
        <div class="container container--max--sm">
            <div class="card">
                <div class="card-body card-body--padding--2">
                    <h3 class="card-title">فراموشی رمز عبور</h3>

                    <p class="text-muted">
                        ایمیل حساب کاربری خود را وارد کنید تا لینک بازیابی رمز عبور برایتان ارسال شود.
                    </p>

                    @if (session('status'))
                        <div class="alert alert-success mb-4">{{ session('status') }}</div>
                    @endif

                    <form method="POST" action="{{ route('password.email') }}">
                        @csrf

                        <div class="form-group">
                            <label for="forgot-email">ایمیل</label>
                            <input id="forgot-email"
                                   type="email"
                                   name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   placeholder="example@email.com"
                                   value="{{ old('email') }}"
                                   required
                                   autofocus>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-0">
                            <button type="submit" class="btn btn-primary mt-3">ارسال لینک بازیابی</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="block-space block-space--layout--before-footer"></div>
@endsection
