@extends('academy::instructor.layout')

@section('title', 'سرفصل‌های ' . $course->title)
@section('instructor-content')
    <h1 class="h4">{{ $course->title }}</h1>
    @include('academy::admin.editor', ['instructorMode' => true, 'editorRoutes' => 'academy.instructor.'])
@endsection
