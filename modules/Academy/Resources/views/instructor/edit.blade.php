@extends('academy::instructor.layout')

@section('title', $course->exists ? 'ویرایش ' . $course->title : 'افزودن دوره')
@section('instructor-content')
    <h1 class="h4">{{ $course->exists ? $course->title : 'افزودن دوره' }}</h1>
    @if(! $course->exists)
        <p class="text-secondary">دوره به‌صورت پیش‌نویس ذخیره می‌شود. بعد از ساخت می‌توانید فصل‌ها و جلسه‌ها را اضافه کنید.</p>
    @endif
    @include('academy::admin.editor', ['instructorMode' => true, 'editorRoutes' => 'academy.instructor.'])
    @include('admin.partials._media-picker-scoped-styles')
    <div class="scoped-media-picker">
        @include('admin.partials._media-picker', [
            'mediaPickerUrl' => ($course->exists ? route('academy.instructor.media.picker', $course) : route('academy.instructor.media.draft-picker')),
            'mediaUploadUrl' => ($course->exists ? route('academy.instructor.media.store', $course) : route('academy.instructor.media.draft-store')),
        ])
    </div>
@endsection
