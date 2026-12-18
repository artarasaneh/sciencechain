@extends('admin.layouts.app')

@php($label = $channel === 'email' ? 'ارسال پیام' : 'ارسال اعلان')
@section('title', $label.' · '.$course->title)
@section('page-title', $label.' · '.$course->title)

@section('content')
    <a class="text-sm text-blue-700 hover:underline" href="{{ route('admin.academy.courses.index') }}">همهٔ دوره‌ها</a>
    <form action="{{ route('admin.academy.courses.send', [$course, $channel]) }}" method="POST" class="mt-4 space-y-4 rounded-xl border border-gray-200 bg-white p-5">
        @csrf
        <p class="text-sm text-gray-700">
            @if($channel === 'email')
                پیام به ایمیل {{ $recipients }} دانشجوی دارای دسترسی فعال فرستاده می‌شود.
            @else
                اعلان در بخش «دوره‌های من» دانشجویان دارای دسترسی فعال نمایش داده می‌شود. تعداد فعلی {{ $recipients }} نفر است.
            @endif
        </p>
        <div class="grid grid-cols-3 items-center gap-3">
            <label for="course-communication-title" class="text-sm text-gray-700">عنوان</label>
            <input id="course-communication-title" name="title" value="{{ old('title') }}" maxlength="160" required class="col-span-2 w-full max-w-2xl rounded-lg border-gray-300 text-sm">
        </div>
        <div class="grid grid-cols-3 items-center gap-3">
            <label for="course-communication-body" class="text-sm text-gray-700">متن</label>
            <textarea id="course-communication-body" name="body" rows="6" maxlength="5000" required class="col-span-2 w-full max-w-2xl rounded-lg border-gray-300 text-sm">{{ old('body') }}</textarea>
        </div>
        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700" @disabled($channel === 'email' && $recipients === 0)>{{ $label }}</button>
    </form>
@endsection
