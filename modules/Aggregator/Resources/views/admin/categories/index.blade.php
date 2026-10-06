@extends('admin.layouts.app')

@section('title', 'دسته‌بندی‌های تجمیع‌کننده')
@section('page-title', 'دسته‌بندی‌های تجمیع‌کننده')

@section('content')

<div class="flex items-center justify-between mb-5">
    <p class="text-sm text-gray-500">{{ $tree->count() }} دسته ریشه</p>
    <a href="{{ route('admin.aggregator.categories.create') }}"
       class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        دسته‌بندی جدید
    </a>
</div>

@if (session('success'))
    <div class="bg-green-50 border border-green-200 text-green-700 text-sm rounded-lg px-4 py-3 mb-4">{{ session('success') }}</div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
    @if ($tree->isEmpty())
        <div class="p-12 text-center">
            <p class="text-gray-400 text-sm">هیچ دسته‌بندی ثبت نشده است.</p>
        </div>
    @else
        @include('aggregator::admin.categories._tree-node', ['nodes' => $tree, 'depth' => 0])
    @endif
</div>

@endsection
