@extends('admin.layouts.app')

@section('title', 'ویرایش: ' . $tag->name)
@section('page-title', 'ویرایش برچسب')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.tags.index') }}" class="hover:text-blue-600">برچسب‌ها</a>
    <span>/</span>
    <span class="text-gray-700">{{ $tag->name }}</span>
</div>

<form method="POST" action="{{ route('admin.tags.update', $tag) }}" id="edit-tag-form">
    @csrf @method('PUT')

    <div class="flex gap-5 items-start">

        {{-- ستون اصلی --}}
        <div class="flex-1 space-y-4">

            {{-- نام --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    نام برچسب <span class="text-red-500">*</span>
                </label>
                <input type="text" name="name" value="{{ old('name', $tag->name) }}"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                       required>
                @error('name')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 mt-2">slug: <span class="font-mono">{{ $tag->slug }}</span></p>
            </div>

            {{-- slug --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">Slug</label>
                <input type="text" name="slug" value="{{ old('slug', $tag->slug) }}"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                @error('slug')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- توضیحات --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">توضیحات</label>
                <textarea name="description" rows="3"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('description', $tag->description) }}</textarea>
            </div>

            {{-- SEO (۲۰۲۶-۱۱-۱۳) — مثل دسته‌بندی‌ها؛ خالی = «برچسب: نام» و «مطالب با برچسب نام» --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">تنظیمات SEO</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">عنوان SEO <span class="text-gray-300">(پیشنهاد: حداکثر ۶۰ کاراکتر)</span></label>
                        <input type="text" name="meta_title" value="{{ old('meta_title', $tag->meta_title) }}" maxlength="255"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @error('meta_title')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">توضیحات SEO <span class="text-gray-300">(پیشنهاد: حداکثر ۱۶۰ کاراکتر)</span></label>
                        <textarea name="meta_description" rows="2" maxlength="255"
                                  class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('meta_description', $tag->meta_description) }}</textarea>
                        @error('meta_description')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- اطلاعات --}}
            <div class="bg-gray-50 rounded-xl border border-gray-100 p-4 text-xs text-gray-500 flex flex-wrap gap-4">
                <span>ایجاد: {{ $tag->created_at->format('Y/m/d H:i') }}</span>
                <span>تعداد پست: {{ $tag->posts()->count() }}</span>
            </div>

        </div>

        {{-- سایدبار --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- ذخیره --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit" form="edit-tag-form"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره تغییرات
                </button>
                <a href="{{ route('admin.tags.index') }}"
                   class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">
                    انصراف
                </a>
                <button type="submit" form="delete-tag-form"
                        class="w-full text-red-500 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                    حذف برچسب
                </button>
            </div>

            {{-- رنگ --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">رنگ برچسب</h3>
                <div class="flex items-center gap-3">
                    <input type="color" id="colorPicker"
                           value="{{ old('color', $tag->color ?? '#3b82f6') }}"
                           class="w-10 h-10 rounded-lg border border-gray-200 cursor-pointer p-0.5 bg-white">
                    <input type="text" name="color" id="colorHex"
                           value="{{ old('color', $tag->color ?? '#3b82f6') }}"
                           pattern="^#[0-9A-Fa-f]{6}$"
                           class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                </div>
                @error('color')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror

                <div class="flex flex-wrap gap-2 mt-3">
                    @foreach(['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899','#06b6d4','#84cc16','#f97316','#6b7280'] as $color)
                        <button type="button"
                                onclick="document.getElementById('colorPicker').value='{{ $color }}'; document.getElementById('colorHex').value='{{ $color }}';"
                                class="w-6 h-6 rounded-full border-2 border-white shadow hover:scale-110 transition"
                                style="background-color: {{ $color }}"
                                title="{{ $color }}"></button>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</form>

{{-- زبان‌ها و ترجمه‌ها — ماژول چندزبانگی (translation)؛ بیرون از فرم ویرایش (nested form ممنوع) --}}
@if(module_active('translation') && view()->exists('translation::metabox'))
    <div class="mt-4 max-w-3xl">
        @include('translation::metabox', ['model' => $tag, 'type' => 'tag'])
    </div>
@endif

{{-- فرم حذف — خارج از فرم ویرایش تا nested form نشود --}}
<form id="delete-tag-form" method="POST" action="{{ route('admin.tags.destroy', $tag) }}"
      onsubmit="return confirm('برچسب «{{ $tag->name }}» حذف شود؟')">
    @csrf @method('DELETE')
</form>

@endsection

@push('scripts')
<script>
    const colorPicker = document.getElementById('colorPicker');
    const colorHex    = document.getElementById('colorHex');

    colorPicker.addEventListener('input', () => colorHex.value = colorPicker.value);
    colorHex.addEventListener('input', function () {
        if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) {
            colorPicker.value = this.value;
        }
    });
</script>
@endpush
