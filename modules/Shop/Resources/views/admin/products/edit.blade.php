@extends('admin.layouts.app')

@section('title', 'ویرایش: ' . $product->title)
@section('page-title', 'ویرایش محصول')

@push('styles')
@include('admin.partials._jodit-assets')
@include('admin.partials._editor-content-css')
@endpush

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.shop.products.index') }}" class="hover:text-blue-600">محصولات</a>
    <span>/</span>
    <span class="text-gray-700">{{ $product->title }}</span>
</div>

@if(Route::has('admin.academy.products.course.store'))
    <a href="#academy-course" class="mb-4 inline-block text-sm text-blue-700">دورهٔ آموزشی</a>
@endif

<form method="POST" action="{{ route('admin.shop.products.update', $product) }}"
      enctype="multipart/form-data" id="product-form">
    @csrf @method('PUT')

    <div class="flex gap-5 items-start">

        {{-- ستون اصلی --}}
        <div class="flex-1 space-y-4">

            {{-- عنوان --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <input type="text" name="title" value="{{ old('title', $product->title) }}"
                       class="w-full text-xl font-semibold border-0 border-b-2 border-gray-100 outline-none bg-transparent focus:border-blue-500 transition-colors" required>
                @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                <div class="mt-3 flex items-center gap-2">
                    <label class="text-xs text-gray-400 shrink-0">Slug:</label>
                    <input type="text" name="slug" value="{{ old('slug', $product->slug) }}"
                           class="flex-1 border-b border-gray-200 text-sm font-mono text-gray-500 focus:outline-none focus:border-blue-400 bg-transparent">
                </div>
            </div>

            {{-- توضیح کوتاه --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">توضیح کوتاه</label>
                <textarea name="short_description" rows="2"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('short_description', $product->short_description) }}</textarea>
            </div>

            {{-- توضیح کامل --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">توضیحات کامل</label>
                <textarea name="description" id="description">{{ old('description', $product->description) }}</textarea>
            </div>

            {{-- تصویر شاخص --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تصویر شاخص</h3>
                <div class="flex items-center gap-3">
                    <div class="w-20 h-20 rounded-lg border-2 border-gray-100 overflow-hidden bg-gray-50 flex items-center justify-center shrink-0">
                        <img id="featured-image-preview"
                             src="{{ $product->mainImage?->url }}"
                             class="w-full h-full object-cover {{ $product->mainImage ? '' : 'hidden' }}">
                        <span id="featured-image-empty" class="text-xs text-gray-300 {{ $product->mainImage ? 'hidden' : '' }}">بدون تصویر</span>
                    </div>
                    <input type="hidden" name="featured_image_path" id="featured-image-path" value="">
                    <button type="button"
                            onclick="window.openMediaPicker({ folder: 'products', onSelect: setFeaturedImage })"
                            class="text-sm border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium px-3 py-1.5 rounded-lg transition">
                        {{ $product->mainImage ? 'تغییر تصویر شاخص' : 'انتخاب تصویر شاخص' }}
                    </button>
                </div>
            </div>

            {{-- گالری تصاویر موجود --}}
            @if($product->images->isNotEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3">تصاویر فعلی</h3>
                    <div class="flex flex-wrap gap-3">
                        @foreach($product->images as $image)
                            <div class="relative group">
                                <img src="{{ $image->url }}" alt="{{ $image->alt }}"
                                     class="w-20 h-20 rounded-lg object-cover border-2 {{ $image->is_main ? 'border-blue-500' : 'border-gray-100' }}">
                                @if($image->is_main)
                                    <span class="absolute -top-1 -right-1 bg-blue-500 text-white text-xs px-1 rounded">اصلی</span>
                                @endif
                                <div class="absolute inset-0 bg-black/50 rounded-lg opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-1">
                                    @if(!$image->is_main)
                                        <button type="submit" form="set-main-image-form-{{ $image->id }}"
                                                title="تصویر اصلی" class="text-white text-xs bg-blue-500 rounded p-1">اصلی</button>
                                    @endif
                                    <button type="submit" form="delete-image-form-{{ $image->id }}"
                                            class="text-white text-xs bg-red-500 rounded p-1">حذف</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- آپلود تصاویر جدید --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">افزودن تصاویر جدید</label>
                <div class="flex flex-wrap gap-3 mb-3" id="gallery-pending-previews"></div>
                <div id="gallery-pending-inputs"></div>
                <button type="button"
                        onclick="window.openMediaPicker({ folder: 'products', multiple: true, onSelect: addGalleryImages })"
                        class="flex items-center justify-center w-full h-20 border-2 border-dashed border-gray-200 rounded-lg cursor-pointer hover:border-blue-400 transition">
                    <span class="text-xs text-gray-400">انتخاب تصاویر</span>
                </button>
            </div>

            {{-- ویژگی‌ها + متغیرها --}}
            @include('shop::admin.products.partials.attributes-variations')

            {{-- زبان‌ها و ترجمه‌ها — ماژول چندزبانگی (translation) --}}
            @if(module_active('translation') && view()->exists('translation::metabox'))
                @include('translation::metabox', ['model' => $product, 'type' => 'product'])
            @endif

            {{-- SEO --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تنظیمات SEO</h3>
                <div class="space-y-3">
                    <input type="text" name="meta[meta_title]"
                           value="{{ old('meta.meta_title', $product->meta?->meta_title) }}"
                           maxlength="60" placeholder="عنوان SEO"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <textarea name="meta[meta_description]" rows="2" maxlength="160" placeholder="توضیحات SEO"
                              class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('meta.meta_description', $product->meta?->meta_description) }}</textarea>
                </div>
            </div>

            {{-- اطلاعات --}}
            <div class="bg-gray-50 rounded-xl border border-gray-100 p-4 text-xs text-gray-500 flex flex-wrap gap-4">
                <span>ایجاد: {{ $product->created_at->format('Y/m/d H:i') }}</span>
                <span>آخرین ویرایش: {{ $product->updated_at->format('Y/m/d H:i') }}</span>
                <span>بازدید: —</span>
            </div>

        </div>

        {{-- سایدبار --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- دکمه‌ها --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit" form="product-form"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره تغییرات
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
                    <option value="draft" {{ old('status', $product->status) === 'draft' ? 'selected' : '' }}>پیش‌نویس</option>
                    <option value="published" {{ old('status', $product->status) === 'published' ? 'selected' : '' }}>منتشرشده</option>
                    <option value="archived" {{ old('status', $product->status) === 'archived' ? 'selected' : '' }}>آرشیو</option>
                </select>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1"
                           {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 rounded border-gray-300">
                    <span class="text-sm text-gray-700">محصول ویژه</span>
                </label>
            </div>

            {{-- قیمت‌گذاری --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">قیمت‌گذاری</h3>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">قیمت فروش (تومان)</label>
                    <input type="number" name="price" value="{{ old('price', $product->price) }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">قیمت قبل از تخفیف</label>
                    <input type="number" name="compare_price" value="{{ old('compare_price', $product->compare_price) }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">قیمت تمام‌شده</label>
                    <input type="number" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            {{-- موجودی --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">موجودی</h3>
                <select name="stock_status" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="in_stock" {{ old('stock_status', $product->stock_status) === 'in_stock' ? 'selected' : '' }}>موجود</option>
                    <option value="out_of_stock" {{ old('stock_status', $product->stock_status) === 'out_of_stock' ? 'selected' : '' }}>ناموجود</option>
                    <option value="on_backorder" {{ old('stock_status', $product->stock_status) === 'on_backorder' ? 'selected' : '' }}>پیش‌سفارش</option>
                </select>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">تعداد موجودی</label>
                    <input type="number" name="stock" value="{{ old('stock', $product->stock) }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">SKU</label>
                    <input type="text" name="sku" value="{{ old('sku', $product->sku) }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="manage_stock" value="1"
                           {{ old('manage_stock', $product->manage_stock) ? 'checked' : '' }}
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
                        <option value="{{ $bsB->id }}" {{ (string) old('brand_id', $product->brand_id) === (string) $bsB->id ? 'selected' : '' }}>{{ $bsB->name }}</option>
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
                                   {{ in_array($id, old('category_ids', $selectedCatIds)) ? 'checked' : '' }}
                                   class="w-4 h-4 text-blue-600 rounded border-gray-300">
                            <span class="text-sm text-gray-600">{{ $name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- برچسب‌ها --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-2">برچسب‌ها</h3>
                <input type="text" name="tags" value="{{ old('tags', $tagNames) }}"
                       placeholder="با کاما جدا کنید"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            {{-- منطقه‌ی خطرناک — عمداً دور از دکمه‌ی «ذخیره تغییرات» و
                 سلکت «وضعیت»، تا با یک کلیک اشتباه به‌جای تغییر وضعیت، محصول
                 حذف نشه --}}
            <div class="bg-white rounded-xl shadow-sm border border-red-100 p-4">
                <h3 class="text-sm font-semibold text-red-600 mb-2">منطقه خطر</h3>
                <button type="submit" form="delete-product-form"
                        class="w-full border border-red-200 text-red-600 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                    حذف محصول
                </button>
            </div>

        </div>
    </div>
</form>

@if(Route::has('admin.academy.products.course.store'))
    @include('academy::admin.editor', ['course' => $academyCourse ?? null])
@endif

{{-- فرم حذف جداگانه --}}
<form id="delete-product-form" method="POST" action="{{ route('admin.shop.products.destroy', $product) }}"
      onsubmit="return confirm('محصول «{{ $product->title }}» حذف شود؟')">
    @csrf @method('DELETE')
</form>

{{-- فرم‌های مستقلِ هر تصویر — عمداً بیرون از product-form: تودرتو کردن
     <form> داخل <form> باعث می‌شد مرورگر ورودی‌های این فرم‌ها (از جمله
     _method=DELETE) رو هم داخل payload فرم اصلی بفرسته و کل محصول به‌جای
     ذخیره، حذف بشه — چون بین دو مقدار تکراری _method (PUT از فرم اصلی و
     DELETE از این فرم‌ها) لاراول آخری رو برنده می‌دونه. --}}
@foreach($product->images as $image)
    @if(!$image->is_main)
        <form id="set-main-image-form-{{ $image->id }}" method="POST"
              action="{{ route('admin.shop.products.set-main-image', $product) }}">
            @csrf
            <input type="hidden" name="image_id" value="{{ $image->id }}">
        </form>
    @endif
    <form id="delete-image-form-{{ $image->id }}" method="POST"
          action="{{ route('admin.shop.products.delete-image', [$product, $image->id]) }}"
          onsubmit="return confirm('تصویر حذف شود؟')">
        @csrf @method('DELETE')
    </form>
@endforeach

@endsection

@push('scripts')
<script>
Jodit.make('#description', {
    language: 'fa', direction: 'rtl', height: 400,
    toolbarButtonSize: 'small',
    buttons: ['bold','italic','underline','|','ul','ol','|','paragraph','|','artaImage','link','table','|','align','|','undo','redo','|','fullsize','source'],
    uploader: window.ArtaJodit.uploader,
    // اندازه/فونت از `admin.partials._editor-content-css` می‌آید (تایپوگرافی واقعی سایت)؛ inline نگذار.
    style: { font: 'Vazirmatn, sans-serif' },
});

/** انتخاب/تغییر تصویر شاخص از پیکر رسانه — فقط پیش‌نمایش و مسیر رو ست می‌کنه، ذخیره‌ی واقعی موقع submit فرمه */
function setFeaturedImage(file) {
    document.getElementById('featured-image-path').value = file.path;
    const img = document.getElementById('featured-image-preview');
    img.src = file.url;
    img.classList.remove('hidden');
    document.getElementById('featured-image-empty').classList.add('hidden');
}

/** افزودن یک یا چند تصویر از پیکر رسانه به گالری — هر کدوم یک input مخفی گالری تصاویر (image_paths[]) + پیش‌نمایش با دکمه‌ی حذف می‌گیره */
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
        wrap.className = 'relative w-16 h-16 rounded-lg overflow-hidden border border-gray-200';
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
