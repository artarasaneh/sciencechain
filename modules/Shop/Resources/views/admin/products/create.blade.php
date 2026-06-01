@extends('admin.layouts.app')

@section('title', 'محصول جدید')
@section('page-title', 'افزودن محصول')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.css">
<script src="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.js"></script>
@endpush

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.shop.products.index') }}" class="hover:text-blue-600">محصولات</a>
    <span>/</span>
    <span class="text-gray-700">محصول جدید</span>
</div>

<form method="POST" action="{{ route('admin.shop.products.store') }}"
      enctype="multipart/form-data" id="product-form">
    @csrf

    <div class="flex gap-5 items-start">

        {{-- ستون اصلی --}}
        <div class="flex-1 space-y-4">

            {{-- عنوان --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <input type="text" name="title" value="{{ old('title') }}"
                       placeholder="عنوان محصول..."
                       class="w-full text-xl font-semibold border-0 outline-none placeholder-gray-300 bg-transparent"
                       required autofocus>
                @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror

                <div class="mt-3 flex items-center gap-2">
                    <label class="text-xs text-gray-400 shrink-0">Slug:</label>
                    <input type="text" name="slug" value="{{ old('slug') }}"
                           class="flex-1 border-b border-gray-200 text-sm font-mono text-gray-500 focus:outline-none focus:border-blue-400 bg-transparent">
                </div>
            </div>

            {{-- توضیح کوتاه --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">توضیح کوتاه</label>
                <textarea name="short_description" rows="2"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"
                          placeholder="یک خط توضیح برای نمایش در لیست...">{{ old('short_description') }}</textarea>
            </div>

            {{-- توضیح کامل --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">توضیحات کامل</label>
                <textarea name="description" id="description">{{ old('description') }}</textarea>
            </div>

            {{-- تصاویر --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5" x-data="{ previews: [] }">
                <label class="block text-sm font-medium text-gray-700 mb-3">تصاویر محصول</label>
                <div class="flex flex-wrap gap-3 mb-3" id="image-previews"></div>

                <label class="flex items-center justify-center w-full h-24 border-2 border-dashed border-gray-200 rounded-lg cursor-pointer hover:border-blue-400 hover:bg-blue-50 transition">
                    <div class="text-center">
                        <svg class="w-6 h-6 text-gray-400 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="text-xs text-gray-400">انتخاب تصاویر (JPG, PNG, WebP — حداکثر ۵ مگابایت)</span>
                    </div>
                    <input type="file" name="images[]" id="imageInput" multiple accept="image/*" class="hidden"
                           onchange="previewImages(this)">
                </label>
                <p class="text-xs text-gray-400 mt-1">اولین تصویر به‌عنوان تصویر اصلی انتخاب می‌شود.</p>
            </div>

            {{-- تنوع‌ها --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5" x-data="variations()">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-semibold text-gray-700">تنوع‌های محصول</h3>
                    <button type="button" @click="addRow()"
                            class="text-xs text-blue-600 hover:text-blue-800">+ افزودن تنوع</button>
                </div>

                <template x-if="rows.length === 0">
                    <p class="text-xs text-gray-400">اگر محصول تنوع ندارد، این بخش را خالی بگذارید.</p>
                </template>

                <div class="space-y-3">
                    <template x-for="(row, index) in rows" :key="index">
                        <div class="flex flex-wrap gap-2 items-center p-3 bg-gray-50 rounded-lg">
                            <input type="text" :name="`variations[${index}][sku]`" x-model="row.sku"
                                   placeholder="SKU" class="border border-gray-200 rounded px-2 py-1.5 text-xs w-28 focus:outline-none">
                            <input type="text" :name="`variations[${index}][attributes]`" x-model="row.attrs"
                                   placeholder="مثلاً: رنگ:قرمز، سایز:L"
                                   class="border border-gray-200 rounded px-2 py-1.5 text-xs flex-1 min-w-32 focus:outline-none">
                            <input type="number" :name="`variations[${index}][price]`" x-model="row.price"
                                   placeholder="قیمت" class="border border-gray-200 rounded px-2 py-1.5 text-xs w-28 focus:outline-none">
                            <input type="number" :name="`variations[${index}][stock]`" x-model="row.stock"
                                   placeholder="موجودی" class="border border-gray-200 rounded px-2 py-1.5 text-xs w-20 focus:outline-none">
                            <button type="button" @click="removeRow(index)" class="text-red-400 hover:text-red-600 p-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            {{-- SEO --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تنظیمات SEO</h3>
                <div class="space-y-3">
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">عنوان SEO <span class="text-gray-300">(۶۰ کاراکتر)</span></label>
                        <input type="text" name="meta[meta_title]" value="{{ old('meta.meta_title') }}"
                               maxlength="60"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">توضیحات SEO <span class="text-gray-300">(۱۶۰ کاراکتر)</span></label>
                        <textarea name="meta[meta_description]" rows="2" maxlength="160"
                                  class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('meta.meta_description') }}</textarea>
                    </div>
                </div>
            </div>

        </div>

        {{-- سایدبار --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- دکمه‌ها --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit" form="product-form"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره محصول
                </button>
                <a href="{{ route('admin.shop.products.index') }}"
                   class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">
                    انصراف
                </a>
            </div>

            {{-- وضعیت --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">وضعیت</h3>
                <select name="status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>پیش‌نویس</option>
                    <option value="published" {{ old('status') === 'published' ? 'selected' : '' }}>منتشر کردن</option>
                    <option value="archived">آرشیو</option>
                </select>

                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 rounded border-gray-300">
                    <span class="text-sm text-gray-700">محصول ویژه</span>
                </label>
            </div>

            {{-- قیمت‌گذاری --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">قیمت‌گذاری</h3>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">قیمت فروش (تومان) <span class="text-red-500">*</span></label>
                    <input type="number" name="price" value="{{ old('price', 0) }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('price') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">قیمت قبل از تخفیف</label>
                    <input type="number" name="compare_price" value="{{ old('compare_price') }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">قیمت تمام‌شده (داخلی)</label>
                    <input type="number" name="cost_price" value="{{ old('cost_price') }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            {{-- موجودی --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">موجودی</h3>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">وضعیت موجودی</label>
                    <select name="stock_status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="in_stock">موجود</option>
                        <option value="out_of_stock">ناموجود</option>
                        <option value="on_backorder">پیش‌سفارش</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">تعداد موجودی</label>
                    <input type="number" name="stock" value="{{ old('stock', 0) }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">SKU</label>
                    <input type="text" name="sku" value="{{ old('sku') }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('sku') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="manage_stock" value="1" checked
                           class="w-4 h-4 text-blue-600 rounded border-gray-300">
                    <span class="text-sm text-gray-700">مدیریت موجودی</span>
                </label>
            </div>

            {{-- دسته‌بندی --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">دسته‌بندی</h3>
                <div class="space-y-1.5 max-h-48 overflow-y-auto">
                    @foreach($categories as $id => $name)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="category_ids[]" value="{{ $id }}"
                                   {{ in_array($id, old('category_ids', [])) ? 'checked' : '' }}
                                   class="w-4 h-4 text-blue-600 rounded border-gray-300">
                            <span class="text-sm text-gray-600">{{ $name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- برچسب‌ها --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-2">برچسب‌ها</h3>
                <input type="text" name="tags" value="{{ old('tags') }}"
                       placeholder="با کاما جدا کنید: کیف، چرم، دستی"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            {{-- حمل‌ونقل --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">حمل‌ونقل</h3>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">وزن (کیلوگرم)</label>
                    <input type="number" name="weight" value="{{ old('weight') }}" min="0" step="0.001"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

        </div>
    </div>
</form>

@endsection

@push('scripts')
<script>
// Jodit editor
Jodit.make('#description', {
    language: 'fa', direction: 'rtl', height: 400,
    toolbarButtonSize: 'small',
    buttons: ['bold','italic','underline','|','ul','ol','|','paragraph','|','image','link','table','|','align','|','undo','redo','|','fullsize','source'],
    uploader: { insertImageAsBase64URI: true },
    style: { font: 'Vazirmatn, sans-serif', fontSize: '14px' },
});

// پیش‌نمایش تصاویر
function previewImages(input) {
    const container = document.getElementById('image-previews');
    Array.from(input.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const div = document.createElement('div');
            div.className = 'relative w-20 h-20 rounded-lg overflow-hidden border border-gray-200';
            div.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
            container.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
}

// Alpine component برای تنوع‌ها
document.addEventListener('alpine:init', () => {
    Alpine.data('variations', () => ({
        rows: [],
        addRow() { this.rows.push({ sku: '', attrs: '', price: '', stock: 0, is_default: false }); },
        removeRow(i) { this.rows.splice(i, 1); }
    }));
});
</script>
@endpush
