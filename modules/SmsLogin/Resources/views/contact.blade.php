@extends('frontend.layouts.theme')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('title', $channel === 'phone' ? 'تأیید شماره موبایل' : 'تأیید ایمیل')

@section('content')
    <div class="container py-5" dir="rtl">
        <div class="card mx-auto" style="max-width: 32rem">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">{{ $channel === 'phone' ? 'تأیید شماره موبایل' : 'تأیید ایمیل' }}</h1>
                @include('sms-login::contact-form')
            </div>
        </div>
    </div>
@endsection
