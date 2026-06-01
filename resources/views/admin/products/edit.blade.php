@extends('admin.layouts.app')

@section('title', 'ویرایش: ' . $product->title)
@section('page-title', 'ویرایش محصول')

@section('content')

<div class="max-w-4xl">

    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 text-sm rounded-lg px-4 py-3 mb-4">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-800 text-sm rounded-lg px-4 py-3 mb-4">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <div class="lg:col-span-2 space-y-5">

                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
                    <h3 class="font-semibold text-gray-800 border-b border-gray-100 pb-3">اطلاعات پایه</h3>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">نام محصول <span class="text-red-500">*</span></label>
                        <input type="text" name="title" value="{{ old('title', $product->title) }}" required
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">کد محصول (SKU)</label>
                        <input type="text" name="sku" value="{{ old('sku', $product->sku) }}"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">توضیح کوتاه</label>
                        <input type="text" name="short_description" value="{{ old('short_description', $product->short_description) }}" maxlength="500"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">توضیحات کامل</label>
                        <textarea name="description" rows="5"
                                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>

                {{-- عکس شاخص --}}
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
                    <h3 class="font-semibold text-gray-800 border-b border-gray-100 pb-3">عکس شاخص</h3>

                    @if($product->image)
                        <div class="flex items-start gap-4 p-3 bg-gray-50 rounded-lg">
                            <img src="{{ Storage::disk('public')->url($product->image) }}"
                                 alt="{{ $product->title }}"
                                 class="w-32 h-32 object-cover rounded-lg border border-gray-200">
                            <div>
                                <p class="text-sm font-medium text-gray-700 mb-1">تصویر فعلی</p>
                                <p class="text-xs text-gray-400">برای تغییر، یک فایل جدید انتخاب کنید</p>
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            {{ $product->image ? 'جایگزینی عکس شاخص' : 'آپلود عکس شاخص' }}
                        </label>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" id="imageInput"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <p class="text-xs text-gray-400 mt-1">JPG, PNG یا WebP — حداکثر ۵ مگابایت</p>
                        <div id="imagePreview" class="mt-3 hidden">
                            <img id="imagePreviewImg" src="" alt="" class="w-40 h-40 object-cover rounded-lg border border-gray-200">
                        </div>
                    </div>
                </div>

                {{-- گالری --}}
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
                    <h3 class="font-semibold text-gray-800 border-b border-gray-100 pb-3">گالری تصاویر</h3>

                    @if($product->gallery && count($product->gallery) > 0)
                        <div>
                            <p class="text-sm font-medium text-gray-700 mb-3">تصاویر فعلی (روی × کلیک کنید تا حذف شود)</p>
                            <div class="flex flex-wrap gap-3">
                                @foreach($product->gallery as $index => $galleryPath)
                                    <div class="relative group">
                                        <img src="{{ Storage::disk('public')->url($galleryPath) }}"
                                             alt="گالری {{ $index + 1 }}"
                                             class="w-24 h-24 object-cover rounded-lg border border-gray-200">
                                        <form method="POST"
                                              action="{{ route('admin.products.gallery.remove', [$product, $index]) }}"
                                              onsubmit="return confirm('این تصویر حذف شود؟')">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                    class="absolute top-1 left-1 bg-red-500 hover:bg-red-600 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition text-xs leading-none">
                                                ✕
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-gray-400">هنوز تصویری در گالری نیست.</p>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">افزودن تصاویر جدید به گالری</label>
                        <input type="file" name="gallery_images[]" accept="image/jpeg,image/png,image/webp"
                               id="galleryInput" multiple
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <p class="text-xs text-gray-400 mt-1">حداکثر ۱۰ تصویر — تصاویر به گالری فعلی اضافه می‌شوند</p>
                        <div id="galleryPreview" class="mt-3 flex flex-wrap gap-2"></div>
                    </div>
                </div>

            </div>

            <div class="space-y-5">

                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
                    <h3 class="font-semibold text-gray-800 border-b border-gray-100 pb-3">قیمت و موجودی</h3>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">قیمت (تومان) <span class="text-red-500">*</span></label>
                        <input type="number" name="price" value="{{ old('price', $product->price) }}" min="0" step="1000" required
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">قیمت قبل از تخفیف (تومان)</label>
                        <input type="number" name="compare_price" value="{{ old('compare_price', $product->compare_price) }}" min="0" step="1000"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">موجودی <span class="text-red-500">*</span></label>
                        <input type="number" name="stock" value="{{ old('stock', $product->stock) }}" min="0" required
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
                    <h3 class="font-semibold text-gray-800 border-b border-gray-100 pb-3">وضعیت انتشار</h3>

                    <select name="status"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="published" {{ old('status', $product->status) === 'published' ? 'selected' : '' }}>منتشرشده</option>
                        <option value="draft" {{ old('status', $product->status) === 'draft' ? 'selected' : '' }}>پیش‌نویس</option>
                        <option value="archived" {{ old('status', $product->status) === 'archived' ? 'selected' : '' }}>آرشیو</option>
                    </select>
                </div>

                <div class="flex flex-col gap-2">
                    <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition text-center">
                        ذخیره تغییرات
                    </button>
                    <a href="{{ route('admin.products.index') }}"
                       class="text-center bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        بازگشت به لیست
                    </a>
                    {{-- دکمه حذف به فرم جداگانه خارج از فرم اصلی متصل است --}}
                    <button type="submit" form="delete-product-form"
                            onclick="return confirm('محصول «{{ $product->title }}» برای همیشه حذف شود؟')"
                            class="w-full bg-red-50 hover:bg-red-100 text-red-600 text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        حذف محصول
                    </button>
                </div>

            </div>
        </div>
    </form>
</div>

{{-- فرم حذف محصول — بیرون از فرم اصلی تا nested form نباشد --}}
<form id="delete-product-form" method="POST" action="{{ route('admin.products.destroy', $product) }}" class="hidden">
    @csrf
    @method('DELETE')
</form>

@push('scripts')
<script>
document.getElementById('imageInput').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('imagePreviewImg').src = e.target.result;
        document.getElementById('imagePreview').classList.remove('hidden');
    };
    reader.readAsDataURL(file);
});
document.getElementById('galleryInput').addEventListener('change', function () {
    const container = document.getElementById('galleryPreview');
    container.innerHTML = '';
    Array.from(this.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'w-20 h-20 object-cover rounded-lg border border-gray-200';
            container.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
});
</script>
@endpush

@endsection
