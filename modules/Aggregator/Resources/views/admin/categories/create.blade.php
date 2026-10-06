@extends('admin.layouts.app')

@section('title', 'دسته‌بندی جدید')
@section('page-title', 'دسته‌بندی جدید')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.aggregator.categories.index') }}" class="hover:text-blue-600">دسته‌بندی‌ها</a>
    <span>/</span>
    <span class="text-gray-700">جدید</span>
</div>

<form method="POST" action="{{ route('admin.aggregator.categories.store') }}">
    @csrf
    @include('aggregator::admin.categories._form')
</form>

@endsection
