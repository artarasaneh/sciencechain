@extends('academy::instructor.layout')

@section('title', 'دانشجویان دوره‌های من')
@section('instructor-content')
    <h1 class="h4 mb-4">دانشجویان دوره‌های من</h1>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    @foreach(['دانشجو', 'دوره', 'تاریخ ثبت‌نام', 'دسترسی', 'پیشرفت'] as $label)
                        <th scope="col">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($enrollments as $enrollment)
                    <tr>
                        <td>{{ $enrollment->user?->display_name ?: ($enrollment->user?->name ?? '—') }}</td>
                        <td>{{ $enrollment->course->title }}</td>
                        <td>{{ $enrollment->started_at ? \App\Support\JalaliDate::format($enrollment->started_at) : '—' }}</td>
                        <td>{{ $enrollment->isActive() ? 'فعال' : ($enrollment->revoked_at ? 'قطع‌شده' : 'منقضی') }}</td>
                        <td>{{ $enrollment->progress_percent }}٪</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary">دانشجویی در دوره‌های شما ثبت‌نام نکرده است.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $enrollments->links('pagination::bootstrap-5') }}
@endsection
