@extends('multi-vendor::vendor.layouts.app')
@section('title', 'محصول جدید')

@section('content')
<div class="p-6 max-w-3xl">
    <h1 class="text-xl font-bold text-gray-900 mb-6">افزودن محصول جدید</h1>

    <form method="POST" action="{{ route('vendor.products.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <div class="bg-white rounded-xl shadow-sm p-5 space-y-4">
            <div>
                <label class="text-sm font-medium text-gray-700">نام محصول *</label>
                <input type="text" name="title" value="{{ old('title') }}" required
                       class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm @error('title') border-rose-400 @enderror">
                @error('title')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-sm font-medium text-gray-700">قیمت (تومان) *</label>
                    <input type="number" name="price" value="{{ old('price') }}" min="0" required
                           class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-700">قیمت قبل از تخفیف</label>
                    <input type="number" name="compare_price" value="{{ old('compare_price') }}" min="0"
                           class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-sm font-medium text-gray-700">SKU</label>
                    <input type="text" name="sku" value="{{ old('sku') }}"
                           class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-700">موجودی *</label>
                    <input type="number" name="stock" value="{{ old('stock', 0) }}" min="0" required
                           class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="text-sm font-medium text-gray-700">توضیح کوتاه</label>
                <input type="text" name="short_description" value="{{ old('short_description') }}"
                       class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>

            <div>
                <label class="text-sm font-medium text-gray-700">توضیحات کامل</label>
                <textarea name="description" rows="5"
                          class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">{{ old('description') }}</textarea>
            </div>
        </div>

        {{-- دسته‌بندی --}}
        <div class="bg-white rounded-xl shadow-sm p-5">
            <label class="text-sm font-semibold text-gray-700 block mb-3">دسته‌بندی‌ها</label>
            <div class="grid grid-cols-2 gap-2">
                @foreach($categories as $cat)
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="categories[]" value="{{ $cat->id }}"
                           class="rounded border-gray-300"
                           {{ in_array($cat->id, old('categories', [])) ? 'checked' : '' }}>
                    {{ $cat->name }}
                </label>
                @endforeach
            </div>
        </div>

        {{-- تصاویر --}}
        <div class="bg-white rounded-xl shadow-sm p-5">
            <label class="text-sm font-semibold text-gray-700 block mb-3">تصاویر محصول</label>
            <input type="file" name="images[]" multiple accept="image/*"
                   class="block w-full text-sm text-gray-600 file:ml-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700">
            <p class="text-xs text-gray-400 mt-1">اولین تصویر به‌عنوان تصویر اصلی استفاده می‌شود</p>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">
                ذخیره محصول
            </button>
            <a href="{{ route('vendor.products.index') }}"
               class="px-6 py-2 border border-gray-300 text-gray-600 rounded-lg text-sm hover:bg-gray-50">
                انصراف
            </a>
        </div>
    </form>
</div>
@endsection
