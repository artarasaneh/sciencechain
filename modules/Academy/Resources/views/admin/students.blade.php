@extends('admin.layouts.app')

@section('title', 'دانش‌آموزان '.$course->title)
@section('page-title', 'دانش‌آموزان '.$course->title)

@section('content')
    <a class="text-sm text-blue-700 hover:underline" href="{{ route('admin.academy.courses.index') }}">همهٔ دوره‌ها</a>
    <div class="mt-4 overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="w-full min-w-[36rem] text-start text-sm">
            <thead class="bg-gray-100 text-gray-700">
                <tr>
                    <th scope="col" class="p-3 text-start">دانش‌آموز</th>
                    <th scope="col" class="p-3 text-start">ایمیل</th>
                    <th scope="col" class="p-3 text-start">شروع دسترسی</th>
                    <th scope="col" class="p-3 text-start">وضعیت دسترسی</th>
                    <th scope="col" class="p-3 text-start">پیشرفت</th>
                </tr>
            </thead>
            <tbody>
                @forelse($enrollments as $enrollment)
                    <tr class="odd:bg-white even:bg-gray-50">
                        <td class="p-3">{{ $enrollment->user?->name ?? '—' }}</td>
                        <td class="p-3"><bdi>{{ $enrollment->user?->email ?? '—' }}</bdi></td>
                        <td class="p-3">{{ $enrollment->started_at ? \App\Support\JalaliDate::format($enrollment->started_at) : '—' }}</td>
                        <td class="p-3">{{ $enrollment->isActive() ? 'فعال' : ($enrollment->revoked_at ? 'لغوشده' : 'منقضی') }}</td>
                        <td class="p-3">{{ $enrollment->progress_percent }}٪</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-gray-600">برای این دوره ثبت‌نامی وجود ندارد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $enrollments->links() }}</div>
@endsection
