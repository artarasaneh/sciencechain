@extends('admin.layouts.app')

@section('title', 'ویرایش دوره')
@section('page-title', 'ویرایش دوره')
@section('content')
    <a href="{{ route('admin.academy.courses.index') }}" class="text-sm text-blue-700">همهٔ دوره‌ها</a>
    @include('academy::admin.editor')
@endsection
