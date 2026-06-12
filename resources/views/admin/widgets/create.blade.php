@extends('admin.layouts.app')

@section('title', 'ویجت جدید')
@section('page-title', 'ویجت جدید')

@section('content')

<div class="max-w-lg" x-data="{ type: '{{ old('type', 'links') }}' }">
    <form method="POST" action="{{ route('admin.widgets.store') }}">
        @csrf

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">

            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">عنوان ویجت</label>
                <input type="text" name="title" value="{{ old('title') }}" required
                       class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300 @error('title') border-red-400 @enderror">
                @error('title') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">نوع ویجت</label>
                <select name="type" x-model="type"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                    <option value="links">لیست لینک (links)</option>
                    <option value="menu">منو (menu)</option>
                    <option value="text">متن ساده (text)</option>
                    <option value="html">HTML آزاد (html)</option>
                    <option value="recent_posts">آخرین مقالات (recent_posts)</option>
                </select>
                @error('type') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- فیلد محتوا — فقط برای انواع text و html --}}
            <div x-show="type === 'text' || type === 'html'" x-cloak>
                <label class="block text-xs font-medium text-gray-600 mb-1">
                    <span x-show="type === 'text'">متن</span>
                    <span x-show="type === 'html'">کد HTML</span>
                </label>
                <textarea name="content" rows="5"
                          class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-300 @error('content') border-red-400 @enderror"
                          >{{ old('content') }}</textarea>
                @error('content') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">ترتیب</label>
                <input type="number" name="order" value="{{ old('order', 0) }}" min="0"
                       class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_active" id="is_active" value="1"
                       {{ old('is_active', '1') ? 'checked' : '' }}
                       class="w-4 h-4 rounded text-blue-600">
                <label for="is_active" class="text-sm text-gray-700">فعال باشد</label>
            </div>

        </div>

        <div class="flex items-center gap-3 mt-4">
            <button type="submit"
                    class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition">
                ذخیره ویجت
            </button>
            <a href="{{ route('admin.widgets.index') }}" class="text-sm text-gray-500 hover:text-gray-700">انصراف</a>
        </div>
    </form>
</div>

@endsection
