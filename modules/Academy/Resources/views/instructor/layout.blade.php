@extends('frontend.layouts.theme')

@section('content')
@php($actingAsInstructor = session()->has(\Modules\Academy\Http\Controllers\Instructor\ImpersonationController::SESSION_KEY))
<div class="container py-4">
    @if($actingAsInstructor)
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span>در حال استفاده از پنل مدرس با حساب {{ auth()->user()->name }} هستید.</span>
            <form method="POST" action="{{ route('academy.impersonation.stop') }}">
                @csrf
                <button type="submit" class="btn btn-outline-dark btn-sm">بازگشت به حساب مدیر</button>
            </form>
        </div>
    @endif
    <div class="row g-4">
        <aside class="col-lg-3">
            <nav class="list-group" aria-label="پنل مدرس">
                <a class="list-group-item list-group-item-action" href="{{ route('academy.instructor.index') }}">پیشخوان مدرس</a>
                @unless($actingAsInstructor)
                    <a class="list-group-item list-group-item-action" href="{{ route('academy.account.courses') }}">دوره‌هایی که در آن‌ها ثبت‌نام کرده‌ام</a>
                @endunless
            </nav>
        </aside>
        <main class="col-lg-9">
            @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
            @yield('instructor-content')
        </main>
    </div>
</div>
@endsection
