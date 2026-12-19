@extends('frontend.layouts.theme')

@push('styles')
    <link rel="stylesheet" href="{{ theme_asset('css/sign-in.css') }}">
@endpush

@section('content')
    <div class="sc-signin" dir="rtl">
        <div class="sc-signin__card">
            <img class="sc-signin__photo" src="{{ theme_asset('img/sign-in.jpg') }}" alt="" width="540" height="648" fetchpriority="high">
            <section class="sc-signin__content" aria-labelledby="sc-signin-heading">
                @yield('signin')
            </section>
        </div>
    </div>
@endsection
