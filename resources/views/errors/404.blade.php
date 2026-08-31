@extends('frontend.layouts.app')

@section('title', 'صفحه پیدا نشد | ' . config('app.name'))

@section('content')
<div class="block-space block-space--layout--spaceship-ledge-height"></div>
<div class="block">
    <div class="container">
        <div class="not-found">
            <div class="not-found__404">
                اوه! خطای ۴۰۴
            </div>
            <div class="not-found__content">
                <h1 class="not-found__title">صفحه پیدا نشد</h1>
                <p class="not-found__text">
                    متأسفانه صفحه‌ای که دنبالش بودید پیدا نشد.<br>
                    می‌توانید از جستجو استفاده کنید.
                </p>
                <form class="not-found__search" action="{{ route('search') }}" method="GET">
                    <input type="text" name="q" class="not-found__search-input form-control" placeholder="جستجو کنید...">
                    <button type="submit" class="not-found__search-button btn btn-primary">جستجو</button>
                </form>
                <p class="not-found__text">
                    یا به صفحه اصلی بازگردید.
                </p>
                <a class="btn btn-secondary btn-sm" href="{{ route('home') }}">بازگشت به صفحه اصلی</a>
            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
