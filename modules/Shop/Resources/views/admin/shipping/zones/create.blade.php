@extends('admin.layouts.app')

@section('title', 'منطقه ارسال جدید')
@section('page-title', 'ایجاد منطقه ارسال')

@section('content')

<div class="max-w-xl">
    <form method="POST" action="{{ route('admin.shop.shipping.zones.store') }}" class="space-y-5">
        @csrf

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">نام منطقه <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                       placeholder="مثلاً: تهران و البرز">
                @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">استان‌ها (هر استان در یک خط)</label>
                <textarea name="provinces_text" rows="4"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                          placeholder="تهران&#10;البرز">{{ old('provinces_text') }}</textarea>
                <p class="text-xs text-gray-400 mt-1">خالی بگذارید = همه استان‌ها</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">شهرها (هر شهر در یک خط)</label>
                <textarea name="cities_text" rows="3"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                          placeholder="تهران&#10;کرج">{{ old('cities_text') }}</textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="rounded text-blue-600">
                فعال
            </label>
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-6 py-2 rounded-lg transition">ذخیره</button>
            <a href="{{ route('admin.shop.shipping.zones.index') }}"
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-6 py-2 rounded-lg transition">انصراف</a>
        </div>
    </form>
</div>

@endsection
