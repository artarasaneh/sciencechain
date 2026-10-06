@extends('frontend.layouts.app')

@section('title', 'پنل تجمیع‌کننده فروشنده')

@section('content')
<div class="block-space block-space--layout--after-header"></div>
<div class="block">
    <div class="container container--max--xl" dir="rtl">
        <div class="row">
            <div class="col-12 col-lg-3 d-flex">
                <div class="account-nav flex-grow-1">
                    <h4 class="account-nav__title">پنل تجمیع‌کننده — {{ auth()->user()->name }}</h4>
                    <ul class="account-nav__list">
                        <li class="account-nav__item {{ request()->routeIs('aggregator.sites.index') ? 'account-nav__item--active' : '' }}">
                            <a href="{{ route('aggregator.sites.index') }}">سایت‌های من</a>
                        </li>
                        <li class="account-nav__item {{ request()->routeIs('aggregator.sites.create') ? 'account-nav__item--active' : '' }}">
                            <a href="{{ route('aggregator.sites.create') }}">معرفی سایت جدید</a>
                        </li>
                        @if (isset($site))
                        <li class="account-nav__item {{ request()->routeIs('aggregator.sites.products.index') ? 'account-nav__item--active' : '' }}">
                            <a href="{{ route('aggregator.sites.products.index', $site) }}">محصولات «{{ $site->site_name }}»</a>
                        </li>
                        @endif
                        <li class="account-nav__item {{ request()->routeIs('aggregator.merge-requests.index') ? 'account-nav__item--active' : '' }}">
                            <a href="{{ route('aggregator.merge-requests.index') }}">درخواست‌های اتصال</a>
                        </li>
                        <li class="account-nav__item">
                            <a href="{{ route('aggregator.products.index') }}" target="_blank">فروشگاه عمومی (/products)</a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="col-12 col-lg-9 mt-4 mt-lg-0">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @if (session('secret_key'))
                    <div class="alert alert-warning">
                        <p class="font-weight-bold mb-1">کلید مخفی — همین حالا کپی کنید، دیگر نمایش داده نخواهد شد:</p>
                        <code class="d-block bg-white border rounded px-3 py-2" style="user-select:all;word-break:break-all">{{ session('secret_key') }}</code>
                    </div>
                @endif

                @yield('seller-content')
            </div>
        </div>
    </div>
</div>
<div class="block-space block-space--layout--before-footer"></div>
@endsection
