@extends('academy::instructor.layout')

@section('title', 'سرفصل‌های ' . $course->title)
@section('instructor-content')
    <h1 class="h4">{{ $course->title }}</h1>
    @include('academy::admin.editor', ['instructorMode' => true, 'editorRoutes' => 'academy.instructor.'])
    @include('admin.partials._media-picker-scoped-styles')
    <div class="scoped-media-picker">
        @include('admin.partials._media-picker', [
            'mediaPickerUrl' => route('academy.instructor.media.picker', $course),
            'mediaUploadUrl' => route('academy.instructor.media.store', $course),
        ])
    </div>
@endsection
