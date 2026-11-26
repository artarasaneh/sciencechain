@extends('admin.layouts.app')

@section('title', 'ویرایش: ' . $category->name)
@section('page-title', 'ویرایش دسته‌بندی')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.categories.index') }}" class="hover:text-blue-600">دسته‌بندی‌ها</a>
    <span>/</span>
    <span class="text-gray-700">{{ $category->name }}</span>
</div>

<form method="POST" action="{{ route('admin.categories.update', $category) }}" id="edit-category-form">
    @csrf @method('PUT')

    <div class="flex gap-5 items-start">

        {{-- ستون اصلی --}}
        <div class="flex-1 space-y-4">

            {{-- نام --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    نام دسته‌بندی <span class="text-red-500">*</span>
                </label>
                <input type="text" name="name" value="{{ old('name', $category->name) }}"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                       required>
                @error('name')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 mt-2">slug: <span class="font-mono">{{ $category->slug }}</span></p>
            </div>

            {{-- slug --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">Slug</label>
                <input type="text" name="slug" value="{{ old('slug', $category->slug) }}"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                <p class="text-xs text-gray-400 mt-1">توجه: تغییر slug لینک‌های موجود را می‌شکند.</p>
                @error('slug')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- توضیحات --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">توضیحات</label>
                <textarea name="description" rows="3"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('description', $category->description) }}</textarea>
            </div>

            {{-- SEO --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">تنظیمات SEO</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">عنوان SEO <span class="text-gray-300">(حداکثر ۶۰ کاراکتر)</span></label>
                        <input type="text" name="meta_title"
                               value="{{ old('meta_title', $category->meta_title) }}"
                               maxlength="60"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">توضیحات SEO <span class="text-gray-300">(حداکثر ۱۶۰ کاراکتر)</span></label>
                        <textarea name="meta_description" rows="2" maxlength="160"
                                  class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('meta_description', $category->meta_description) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- اطلاعات --}}
            <div class="bg-gray-50 rounded-xl border border-gray-100 p-4 text-xs text-gray-500 flex flex-wrap gap-4">
                <span>ایجاد: {{ $category->created_at->format('Y/m/d H:i') }}</span>
                <span>آخرین ویرایش: {{ $category->updated_at->format('Y/m/d H:i') }}</span>
                <span>تعداد پست: {{ $category->posts()->count() }}</span>
            </div>

        </div>

        {{-- سایدبار --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- ذخیره --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit" form="edit-category-form"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره تغییرات
                </button>
                <a href="{{ route('admin.categories.index') }}"
                   class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">
                    انصراف
                </a>
                <button type="submit" form="delete-category-form"
                        class="w-full text-red-500 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                    حذف دسته‌بندی
                </button>
            </div>

            {{-- والد --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">دسته‌بندی والد</h3>
                <select name="parent_id"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">بدون والد (دسته ریشه)</option>
                    @foreach($parents as $parent)
                        <option value="{{ $parent->id }}"
                                {{ old('parent_id', $category->parent_id) == $parent->id ? 'selected' : '' }}>
                            {{ $parent->name }}
                        </option>
                    @endforeach
                </select>
                @error('parent_id')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- تنظیمات --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">تنظیمات</h3>

                <div>
                    <label class="block text-xs text-gray-500 mb-1">ترتیب نمایش</label>
                    <input type="number" name="order_column"
                           value="{{ old('order_column', $category->order_column) }}"
                           min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="is_active" value="1"
                           class="w-4 h-4 text-blue-600 rounded border-gray-300"
                           {{ old('is_active', $category->is_active) ? 'checked' : '' }}>
                    <span class="text-sm text-gray-700">دسته‌بندی فعال باشد</span>
                </label>
            </div>

        </div>
    </div>
</form>

{{-- زبان‌ها و ترجمه‌ها — ماژول چندزبانگی (translation)؛ بیرون از فرم ویرایش (nested form ممنوع) --}}
@if(module_active('translation') && view()->exists('translation::metabox'))
    <div class="mt-4 max-w-3xl">
        @include('translation::metabox', ['model' => $category, 'type' => 'category'])
    </div>
@endif

{{-- فرم حذف — خارج از فرم ویرایش تا nested form نشود --}}
<form id="delete-category-form" method="POST" action="{{ route('admin.categories.destroy', $category) }}"
      onsubmit="return confirm('دسته‌بندی «{{ $category->name }}» حذف شود؟')">
    @csrf @method('DELETE')
</form>

@endsection
