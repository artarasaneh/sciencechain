@extends('admin.layouts.app')

@section('title', 'ویرایش: ' . $category->name)
@section('page-title', 'ویرایش دسته‌بندی')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.shop.categories.index') }}" class="hover:text-blue-600">دسته‌بندی‌ها</a>
    <span>/</span>
    <span class="text-gray-700">{{ $category->name }}</span>
</div>

<form method="POST" action="{{ route('admin.shop.categories.update', $category) }}" id="cat-form" enctype="multipart/form-data">
    @csrf @method('PUT')

    <div class="flex gap-5 items-start">
        <div class="flex-1 space-y-4">

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">نام <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $category->name) }}" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Slug</label>
                    <input type="text" name="slug" value="{{ old('slug', $category->slug) }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">توضیحات</label>
                    <textarea name="description" rows="3"
                              class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('description', $category->description) }}</textarea>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">تصویر دسته‌بندی</h3>
                <div>
                    @if($category->image)
                    <div class="mb-3">
                        <img src="{{ asset('storage/' . $category->image) }}" alt="{{ $category->name }}"
                             class="w-full h-32 object-cover rounded-lg border border-gray-200">
                        <p class="text-xs text-gray-400 mt-1">تصویر فعلی — آپلود جدید جایگزین می‌شود</p>
                    </div>
                    @endif
                    <input type="file" name="image" accept="image/jpg,image/jpeg,image/png,image/webp"
                           onchange="previewCatImage(this)"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    <p class="text-xs text-gray-400 mt-1">JPG، PNG، WebP — حداکثر ۲ مگابایت</p>
                    <img id="cat-image-preview" src="" alt="پیش‌نمایش"
                         class="hidden mt-3 w-full h-32 object-cover rounded-lg border border-gray-200">
                    @error('image') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">تنظیمات SEO</h3>
                <input type="text" name="meta_title" value="{{ old('meta_title', $category->meta_title) }}"
                       maxlength="60" placeholder="عنوان SEO"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <textarea name="meta_description" rows="2" maxlength="160" placeholder="توضیحات SEO"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('meta_description', $category->meta_description) }}</textarea>
            </div>

        </div>

        <div class="w-64 flex-shrink-0 space-y-4">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit" form="cat-form"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره تغییرات
                </button>
                <a href="{{ route('admin.shop.categories.index') }}"
                   class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm py-2 rounded-lg transition">
                    انصراف
                </a>
                <button type="submit" form="delete-cat-form"
                        class="w-full text-red-500 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                    حذف دسته‌بندی
                </button>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">دسته والد</label>
                    <select name="parent_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">بدون والد (ریشه)</option>
                        @foreach($parents as $id => $name)
                            <option value="{{ $id }}" {{ old('parent_id', $category->parent_id) == $id ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ترتیب نمایش</label>
                    <input type="number" name="order_column" value="{{ old('order_column', $category->order_column) }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1"
                           {{ old('is_active', $category->is_active) ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 rounded border-gray-300">
                    <span class="text-sm text-gray-700">دسته‌بندی فعال</span>
                </label>
            </div>
        </div>
    </div>
</form>

{{-- زبان‌ها و ترجمه‌ها — ماژول چندزبانگی (translation)؛ بیرون از فرم ویرایش (nested form ممنوع) --}}
@if(module_active('translation') && view()->exists('translation::metabox'))
    <div class="mt-4 max-w-3xl">
        @include('translation::metabox', ['model' => $category, 'type' => 'product_category'])
    </div>
@endif

@push('scripts')
<script>
function previewCatImage(input) {
    const preview = document.getElementById('cat-image-preview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { preview.src = e.target.result; preview.classList.remove('hidden'); };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endpush

<form id="delete-cat-form" method="POST" action="{{ route('admin.shop.categories.destroy', $category) }}"
      onsubmit="return confirm('دسته‌بندی «{{ $category->name }}» حذف شود؟')">
    @csrf @method('DELETE')
</form>

@endsection
