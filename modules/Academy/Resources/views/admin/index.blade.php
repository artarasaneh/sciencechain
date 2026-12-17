@extends('admin.layouts.app')

@section('title', 'دوره‌های آموزشی')
@section('page-title', 'دوره‌های آموزشی')
@section('content')
    @if(Route::has('admin.shop.products.create'))
        <a href="{{ route('admin.shop.products.create') }}" class="inline-block rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">افزودن محصول برای دورهٔ جدید</a>
    @endif
    <ul class="mt-4 divide-y rounded-xl border border-gray-200 bg-white">
        @forelse($courses as $course)
            <li class="p-4">
                <a href="{{ route('admin.academy.courses.edit', $course) }}" class="text-sm font-medium text-blue-700">{{ $course->title }}</a>
            </li>
        @empty
            <li class="p-4 text-sm text-gray-600">هنوز دوره‌ای ثبت نشده است.</li>
        @endforelse
    </ul>
    <div class="mt-4">{{ $courses->links() }}</div>
@endsection
