@extends('admin.layouts.app')
@php $isEdit = $brand->exists; @endphp
@section('title', $isEdit ? 'ویرایش برند' : 'برند جدید')
@section('page-title', $isEdit ? 'ویرایش برند' : 'برند جدید')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.shop.brands.index') }}" class="hover:text-blue-600">برندها</a>
    <span>/</span>
    <span class="text-gray-700">{{ $isEdit ? $brand->name : 'جدید' }}</span>
</div>

@if($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ $errors->first() }}</div>
@endif

<form method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('admin.shop.brands.update', $brand) : route('admin.shop.brands.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4 max-w-2xl">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">نام <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="{{ old('name', $brand->name) }}" required maxlength="100"
                   class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Slug</label>
            <input type="text" name="slug" value="{{ old('slug', $brand->slug) }}" maxlength="120"
                   class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
            <p class="text-xs text-gray-400 mt-1">خالی = از نام ساخته می‌شود؛ در آدرس فیلتر برند (?brand=…) استفاده می‌شود.</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">توضیح برند</label>
            <textarea name="description" rows="4" maxlength="3000"
                      class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('description', $brand->description) }}</textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">لوگو</label>
            @if($brand->logo_url)
                <div class="flex items-center gap-3 mb-2">
                    <img src="{{ $brand->logo_url }}" alt="" class="h-12 w-auto rounded border border-gray-200">
                    <label class="text-xs text-gray-500"><input type="checkbox" name="remove_logo" value="1"> حذف لوگو</label>
                </div>
            @endif
            <input type="file" name="logo" accept="image/jpg,image/jpeg,image/png,image/webp,image/svg+xml"
                   class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
            <p class="text-xs text-gray-400 mt-1">JPG، PNG، WebP، SVG — حداکثر ۲ مگابایت</p>
        </div>
        <div class="flex items-center gap-6">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $brand->is_active) ? 'checked' : '' }}> فعال
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700">ترتیب
                <input type="number" name="order_column" min="0" value="{{ old('order_column', $brand->order_column ?? 0) }}"
                       class="w-20 border border-gray-200 rounded-lg px-2 py-1 text-sm">
            </label>
        </div>
        <div class="flex gap-2 pt-2">
            <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-5 py-2 rounded-lg">ذخیره</button>
            <a href="{{ route('admin.shop.brands.index') }}" class="text-sm text-gray-500 px-3 py-2">انصراف</a>
        </div>
    </div>
</form>
@endsection
