@extends('frontend.layouts.app')

@push('styles')
    @include('academy::front.account.styles')
@endpush

@section('page-content')
    @php
        $student = auth()->user();
        $name = $student->display_name ?: $student->name;
        $preview = session(\Modules\Academy\Http\Controllers\Instructor\ImpersonationController::SESSION_KEY.'.member', false) === null;
    @endphp
    <div class="academy-student" dir="rtl">
        <div class="academy-student__grid">
            <aside class="academy-student__panel academy-student__profile">
                @if($student->avatar)
                    <img class="academy-student__avatar" src="{{ $student->avatar_url }}" width="84" height="84" alt="">
                @else
                    <span class="academy-student__avatar" aria-hidden="true">{{ mb_substr($name, 0, 1) }}</span>
                @endif
                <strong>{{ $name }}</strong>
                <nav aria-label="حساب آرتاآکادمی">
                    <a href="{{ route('academy.account.courses') }}" @if(request()->routeIs('academy.account.courses')) aria-current="page" @endif>
                        <i class="fa-solid fa-book-open" aria-hidden="true"></i>دوره‌های من
                    </a>
                    <a href="{{ route('academy.orders.index') }}" @if(request()->routeIs('academy.orders.index')) aria-current="page" @endif>
                        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>خریدهای آموزشی من
                    </a>
                    @if(! $preview && \Modules\Academy\Support\InstructorAccess::memberId($student) !== null)
                        <a href="{{ route('academy.instructor.index') }}"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i>پنل مدرس</a>
                    @endif
                </nav>
            </aside>

            <div class="academy-student__body">
                @includeIf('academy::front.account._student-preview')
                @yield('student-content')
            </div>
        </div>
    </div>
@endsection
