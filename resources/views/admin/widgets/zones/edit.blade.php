@extends('admin.layouts.app')

@section('title', 'ویرایش Zone')
@section('page-title', 'ویرایش Zone: ' . $widgetZone->name)

@section('content')
<div class="max-w-lg">
    <form method="POST" action="{{ route('admin.widget-zones.update', $widgetZone) }}">
        @csrf @method('PUT')
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">کلید (name) — قابل ویرایش نیست</label>
                <input type="text" value="{{ $widgetZone->name }}" disabled
                       class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm font-mono bg-gray-50 text-gray-400">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">نام نمایشی</label>
                <input type="text" name="label" value="{{ old('label', $widgetZone->label) }}" required
                       class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300 @error('label') border-red-400 @enderror">
                @error('label') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">توضیح (اختیاری)</label>
                <input type="text" name="description" value="{{ old('description', $widgetZone->description) }}"
                       class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
            </div>
        </div>
        <div class="flex items-center gap-3 mt-4">
            <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition">
                ذخیره
            </button>
            <a href="{{ route('admin.widget-zones.index') }}" class="text-sm text-gray-500 hover:text-gray-700">انصراف</a>
        </div>
    </form>
</div>
@endsection
