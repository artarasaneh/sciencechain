@extends('admin.layouts.app')
@section('title', 'ثبت‌نام فروشنده')

@section('content')
<div class="min-h-screen bg-gray-50 flex items-center justify-center p-6">
    <div class="bg-white rounded-2xl shadow-sm p-8 w-full max-w-lg">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">ثبت‌نام فروشنده</h1>
        <p class="text-sm text-gray-500 mb-6">فرم زیر را تکمیل کنید. ادمین پس از بررسی فروشگاه شما را فعال می‌کند.</p>

        <form method="POST" action="{{ route('vendor.register.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div>
                <label class="text-sm font-medium text-gray-700">نام فروشگاه *</label>
                <input type="text" name="shop_name" value="{{ old('shop_name') }}" required
                       class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 @error('shop_name') border-rose-400 @enderror">
                @error('shop_name')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="text-sm font-medium text-gray-700">شماره تماس *</label>
                <input type="text" name="phone" value="{{ old('phone') }}" required
                       class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 @error('phone') border-rose-400 @enderror">
                @error('phone')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="text-sm font-medium text-gray-700">توضیحات فروشگاه</label>
                <textarea name="description" rows="3"
                          class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2">{{ old('description') }}</textarea>
            </div>

            <div>
                <label class="text-sm font-medium text-gray-700">آدرس</label>
                <textarea name="address" rows="2"
                          class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2">{{ old('address') }}</textarea>
            </div>

            <div>
                <label class="text-sm font-medium text-gray-700">مدارک (PDF یا تصویر — اختیاری)</label>
                <input type="file" name="documents[]" multiple
                       class="mt-1 block text-sm text-gray-600 file:px-3 file:py-1.5 file:rounded file:border-0 file:bg-indigo-50 file:text-indigo-700">
            </div>

            <button type="submit" class="w-full py-3 bg-indigo-600 text-white rounded-xl font-semibold hover:bg-indigo-700">
                ثبت درخواست
            </button>
        </form>
    </div>
</div>
@endsection
