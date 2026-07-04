@extends('shop::front.account.layout')
@section('title', 'پروفایل من')

@section('account-content')
<div class="card">
    <div class="card-header"><h5>اطلاعات شخصی</h5></div>
    <div class="card-divider"></div>
    <div class="card-body card-body--padding--2">
        <form method="POST" action="{{ route('shop.account.profile.update') }}">
            @csrf @method('PATCH')
            <div class="row no-gutters">
                <div class="col-12 col-lg-7 col-xl-6">
                    <div class="form-group">
                        <label for="profile-name">نام و نام‌خانوادگی</label>
                        <input type="text" name="name" id="profile-name" value="{{ old('name', $user->name) }}" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="profile-email">ایمیل</label>
                        <input type="email" name="email" id="profile-email" value="{{ old('email', $user->email) }}" required class="form-control">
                    </div>
                    <div class="form-group mb-0">
                        <button type="submit" class="btn btn-primary mt-3">ذخیره تغییرات</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header"><h5>تغییر رمز عبور</h5></div>
    <div class="card-divider"></div>
    <div class="card-body card-body--padding--2">
        <form method="POST" action="{{ route('shop.account.profile.password') }}">
            @csrf @method('PATCH')
            <div class="row no-gutters">
                <div class="col-12 col-lg-7 col-xl-6">
                    <div class="form-group">
                        <label for="profile-current-password">رمز عبور فعلی</label>
                        <input type="password" name="current_password" id="profile-current-password" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="profile-new-password">رمز عبور جدید</label>
                        <input type="password" name="password" id="profile-new-password" required class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="profile-new-password-confirm">تکرار رمز جدید</label>
                        <input type="password" name="password_confirmation" id="profile-new-password-confirm" required class="form-control">
                    </div>
                    <div class="form-group mb-0">
                        <button type="submit" class="btn btn-secondary mt-3">تغییر رمز عبور</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<p class="mt-4 text-muted small">تاریخ عضویت: {{ $user->created_at->format('Y/m/d') }}</p>
@endsection
