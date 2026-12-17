@extends('frontend.layouts.theme')

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <aside class="col-lg-3">
            <nav class="list-group" aria-label="پنل مدرس">
                <a class="list-group-item list-group-item-action" href="{{ route('academy.instructor.index') }}">پیشخوان مدرس</a>
                <a class="list-group-item list-group-item-action" href="{{ route('academy.account.courses') }}">دوره‌هایی که در آن‌ها ثبت‌نام کرده‌ام</a>
            </nav>
        </aside>
        <main class="col-lg-9">
            @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
            @yield('instructor-content')
        </main>
    </div>
</div>
@endsection
