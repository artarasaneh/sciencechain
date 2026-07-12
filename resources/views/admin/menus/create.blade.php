@extends('admin.layouts.app')

@section('title', 'منوی جدید')
@section('page-title', 'منوی جدید')

@section('content')

<div class="max-w-lg">
    <form method="POST" action="{{ route('admin.menus.store') }}">
        @csrf

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">نام منو</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300 @error('name') border-red-400 @enderror">
                @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">موقعیت (location)</label>
                <input type="text" name="location" value="{{ old('location') }}" required
                       list="known-locations"
                       placeholder="مثلاً main_menu"
                       class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-300 @error('location') border-red-400 @enderror">
                <datalist id="known-locations">
                    @foreach($knownLocations as $location)
                        <option value="{{ $location }}">
                    @endforeach
                </datalist>
                <p class="mt-1 text-xs text-gray-400">
                    هدر سایت اصلی از موقعیت <code class="bg-gray-50 px-1 rounded">main_menu</code> می‌خواند.
                </p>
                @error('location') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex items-center gap-3 mt-4">
            <button type="submit"
                    class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition">
                ذخیره و افزودن آیتم‌ها
            </button>
            <a href="{{ route('admin.menus.index') }}" class="text-sm text-gray-500 hover:text-gray-700">انصراف</a>
        </div>
    </form>
</div>

@endsection
