@extends('admin.layouts.app')

@section('title', 'محصول جدید')
@section('page-title', 'افزودن محصول')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.css">
<script src="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.js"></script>
@include('admin.partials._editor-content-css')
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
                       class="w-full text-xl font-semibold border-0 border-b-2 border-gray-100 outline-none placeholder-gray-300 bg-transparent focus:border-blue-500 transition-colors"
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

            {{-- تصویر شاخص --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تصویر شاخص</h3>
                <div class="flex items-center gap-3">
                    <div class="w-20 h-20 rounded-lg border-2 border-gray-100 overflow-hidden bg-gray-50 flex items-center justify-center shrink-0">
                        <img id="featured-image-preview" src="" class="w-full h-full object-cover hidden">
                        <span id="featured-image-empty" class="text-xs text-gray-300">بدون تصویر</span>
                    </div>
                    <input type="hidden" name="featured_image_path" id="featured-image-path" value="">
                    <button type="button"
                            onclick="window.openMediaPicker({ folder: 'products', onSelect: setFeaturedImage })"
                            class="text-sm border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium px-3 py-1.5 rounded-lg transition">
                        انتخاب تصویر شاخص
                    </button>
                </div>
            </div>

            {{-- گالری تصاویر --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-3">گالری تصاویر</label>
                <div class="flex flex-wrap gap-3 mb-3" id="gallery-pending-previews"></div>
                <div id="gallery-pending-inputs"></div>
                <button type="button"
                        onclick="window.openMediaPicker({ folder: 'products', multiple: true, onSelect: addGalleryImages })"
                        class="flex items-center justify-center w-full h-24 border-2 border-dashed border-gray-200 rounded-lg cursor-pointer hover:border-blue-400 hover:bg-blue-50 transition">
                    <div class="text-center">
                        <svg class="w-6 h-6 text-gray-400 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="text-xs text-gray-400">انتخاب تصاویر</span>
                    </div>
                </button>
                <p class="text-xs text-gray-400 mt-1">اگر تصویر شاخصی انتخاب نشود، اولین تصویر گالری به‌عنوان تصویر اصلی در نظر گرفته می‌شود.</p>
            </div>

            {{-- ویژگی‌ها + متغیرها --}}
            @include('shop::admin.products.partials.attributes-variations')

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

            {{-- برند --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">برند</h3>
                <select name="brand_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                    <option value="">— بدون برند —</option>
                    @foreach($brands as $bsB)
                        <option value="{{ $bsB->id }}" {{ (string) old('brand_id', '') === (string) $bsB->id ? 'selected' : '' }}>{{ $bsB->name }}</option>
                    @endforeach
                </select>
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
    // اندازه/فونت از `admin.partials._editor-content-css` می‌آید (تایپوگرافی واقعی سایت)؛ inline نگذار.
    style: { font: 'Vazirmatn, sans-serif' },
});

/** انتخاب تصویر شاخص از پیکر رسانه — فقط پیش‌نمایش و مسیر رو ست می‌کنه، ذخیره‌ی واقعی موقع submit فرمه */
function setFeaturedImage(file) {
    document.getElementById('featured-image-path').value = file.path;
    const img = document.getElementById('featured-image-preview');
    img.src = file.url;
    img.classList.remove('hidden');
    document.getElementById('featured-image-empty').classList.add('hidden');
}

/** افزودن یک یا چند تصویر از پیکر رسانه به گالری — هر کدوم یک input مخفی (gallery_image_paths[]) + پیش‌نمایش با دکمه‌ی حذف می‌گیره */
function addGalleryImages(files) {
    const list = Array.isArray(files) ? files : [files];
    const previews = document.getElementById('gallery-pending-previews');
    const inputs   = document.getElementById('gallery-pending-inputs');

    list.forEach(file => {
        const input = document.createElement('input');
        input.type  = 'hidden';
        input.name  = 'gallery_image_paths[]';
        input.value = file.path;
        inputs.appendChild(input);

        const wrap = document.createElement('div');
        wrap.className = 'relative w-20 h-20 rounded-lg overflow-hidden border border-gray-200';
        wrap.innerHTML = `
            <img src="${file.url}" class="w-full h-full object-cover">
            <button type="button" class="absolute top-0 left-0 bg-black/60 text-white text-xs w-4 h-4 flex items-center justify-center rounded-bl">×</button>
        `;
        wrap.querySelector('button').addEventListener('click', () => {
            input.remove();
            wrap.remove();
        });
        previews.appendChild(wrap);
    });
}

</script>
@endpush
