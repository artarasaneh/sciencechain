@extends('admin.layouts.app')

@section('title', 'ویرایش دسته‌بندی — ' . $category->name)
@section('page-title', 'ویرایش دسته‌بندی')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.aggregator.categories.index') }}" class="hover:text-blue-600">دسته‌بندی‌ها</a>
    <span>/</span>
    <span class="text-gray-700">{{ $category->name }}</span>
</div>

<form method="POST" action="{{ route('admin.aggregator.categories.update', $category) }}">
    @csrf
    @method('PUT')
    @include('aggregator::admin.categories._form')
</form>

@endsection
