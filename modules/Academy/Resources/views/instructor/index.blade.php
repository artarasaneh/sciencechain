@extends('academy::instructor.layout')

@section('title', 'پیشخوان مدرس')
@section('instructor-content')
    <h1 class="h4 mb-4">{{ $member->name }}، پیشخوان مدرس</h1>
    <div class="list-group">
        @forelse($courses as $course)
            <a class="list-group-item list-group-item-action" href="{{ route('academy.instructor.courses.edit', $course) }}">
                <span class="fw-semibold">{{ $course->title }}</span>
                <span class="d-block text-secondary small">{{ $course->lessons_count }} جلسه · {{ $course->enrollments_count }} ثبت‌نام</span>
            </a>
        @empty
            <p class="list-group-item mb-0">دوره‌ای به این حساب اختصاص داده نشده است.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $courses->links() }}</div>
@endsection
