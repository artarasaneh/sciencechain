@extends('admin.layouts.app')
@section('title', 'ویرایش اسلاید')

@section('content')
<div class="p-6 max-w-3xl">

    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('admin.slideshow.index') }}" class="text-gray-400 hover:text-gray-600 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h1 class="text-2xl font-bold text-gray-900">ویرایش اسلاید</h1>
    </div>

    @if($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 mb-5 text-sm">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('admin.slideshow.update', $slide) }}" method="POST" enctype="multipart/form-data"
          class="bg-white rounded-xl shadow-sm p-6 space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            {{-- عنوان --}}
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">عنوان <span class="text-red-500">*</span></label>
                <input type="text" name="title" value="{{ old('title', $slide->title) }}" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>

            {{-- ریزتیتر --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ریزتیتر / بج تخفیف</label>
                <input type="text" name="subtitle" value="{{ old('subtitle', $slide->subtitle) }}"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>

            {{-- ترتیب --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ترتیب نمایش</label>
                <input type="number" name="sort_order" value="{{ old('sort_order', $slide->sort_order) }}" min="0"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>

            {{-- توضیحات --}}
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">توضیحات</label>
                <textarea name="description" rows="3"
                          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">{{ old('description', $slide->description) }}</textarea>
            </div>

            {{-- متن دکمه --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">متن دکمه</label>
                <input type="text" name="button_text" value="{{ old('button_text', $slide->button_text) }}"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>

            {{-- لینک دکمه --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">لینک دکمه</label>
                <input type="url" name="button_url" value="{{ old('button_url', $slide->button_url) }}"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                       placeholder="https://...">
            </div>

            {{-- تصویر بک‌گراند --}}
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">تصویر بک‌گراند</label>
                @if($slide->background_image)
                <div class="mb-3">
                    <img src="{{ $slide->getImageUrl() }}" alt="{{ $slide->title }}"
                         class="max-h-40 rounded-lg object-cover border border-gray-200">
                    <p class="text-xs text-gray-400 mt-1">تصویر فعلی — آپلود جدید جایگزین می‌شود</p>
                </div>
                @endif
                <input type="file" name="background_image" accept="image/jpg,image/jpeg,image/png,image/webp"
                       onchange="previewImage(this)"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <p class="text-xs text-gray-400 mt-1">فرمت‌های مجاز: JPG، PNG، WebP — حداکثر ۵ مگابایت</p>
                <img id="image-preview" src="" alt="پیش‌نمایش" class="hidden mt-3 max-h-48 rounded-lg object-cover border border-gray-200">
            </div>

            {{-- وضعیت --}}
            <div class="md:col-span-2">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1"
                           {{ old('is_active', $slide->is_active) ? 'checked' : '' }}
                           class="w-4 h-4 text-indigo-600 rounded border-gray-300">
                    <span class="text-sm font-medium text-gray-700">فعال (نمایش در صفحه اصلی)</span>
                </label>
            </div>
        </div>

        <div class="flex gap-3 pt-3 border-t border-gray-100">
            <button type="submit"
                    class="px-6 py-2.5 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 transition">
                به‌روزرسانی اسلاید
            </button>
            <a href="{{ route('admin.slideshow.index') }}"
               class="px-6 py-2.5 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200 transition">
                انصراف
            </a>
        </div>
    </form>
</div>

<script>
function previewImage(input) {
    var preview = document.getElementById('image-preview');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection
