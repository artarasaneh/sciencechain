@extends('frontend.layouts.theme')

@push('styles')
    @include('academy::instructor.styles')
@endpush

@section('content')
@php
    $actingAsInstructor = session()->has(\Modules\Academy\Http\Controllers\Instructor\ImpersonationController::SESSION_KEY);
    $instructorName = $member->name ?? (auth()->user()->display_name ?: auth()->user()->name);
    $instructorPhoto = ($member ?? null)?->photoUrl() ?? auth()->user()->avatar_url;
    $instructorNav = [
        ['academy.instructor.index', 'پیشخوان مدرس', 'gauge-high'],
        ['academy.instructor.courses.create', 'افزودن دوره', 'circle-plus'],
        ['academy.instructor.orders.index', 'سفارش‌های دوره‌های من', 'receipt'],
        ['academy.instructor.students.index', 'دانشجویان دوره‌های من', 'user-graduate'],
    ];
@endphp
<div class="academy-instructor" dir="rtl">
    <div class="academy-instructor__grid">
        <aside class="academy-instructor__rail academy-instructor__panel">
            <div class="academy-instructor__profile">
                @if($instructorPhoto)
                    <img src="{{ $instructorPhoto }}" width="88" height="88" class="academy-instructor__avatar" alt="">
                @else
                    <span class="academy-instructor__avatar" aria-hidden="true">{{ mb_substr($instructorName, 0, 1) }}</span>
                @endif
                <strong>{{ $instructorName }}</strong>
                @isset($courses)
                    <a href="#instructor-courses">{{ \App\Support\JalaliDate::faDigits((string) $courses->total()) }} دوره</a>
                @endisset
            </div>
            <nav aria-label="پنل مدرس">
                @foreach($instructorNav as [$route, $label, $icon])
                    <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>
                        <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>{{ $label }}
                    </a>
                @endforeach
                @unless($actingAsInstructor)
                    <a href="{{ route('academy.account.courses') }}">
                        <i class="fa-solid fa-book-open" aria-hidden="true"></i>دوره‌هایی که در آن‌ها ثبت‌نام کرده‌ام
                    </a>
                @endunless
            </nav>
        </aside>

        <div class="academy-instructor__content">
            @if($actingAsInstructor)
                <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <span>در حال استفاده از پنل مدرس با حساب {{ auth()->user()->name }} هستید.</span>
                    <form method="POST" action="{{ route('academy.impersonation.stop') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-dark btn-sm">بازگشت به حساب مدیر</button>
                    </form>
                </div>
            @endif
            @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
            @yield('instructor-content')
        </div>
    </div>
</div>
@endsection
