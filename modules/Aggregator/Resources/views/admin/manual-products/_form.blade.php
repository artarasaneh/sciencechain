@if ($errors->any())
    <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-lg px-4 py-3">
        <ul class="list-disc pr-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
            <label class="block text-sm text-gray-600 mb-1">عنوان</label>
            <input type="text" name="title" value="{{ old('title', $product->title ?? '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
        </div>

        <div>
            <label class="block text-sm text-gray-600 mb-1">قیمت (تومان)</label>
            <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price ?? '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
        </div>

        <div>
            <label class="block text-sm text-gray-600 mb-1">وضعیت موجودی</label>
            <select name="stock_status" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
                @php $currentStock = old('stock_status', $product->stock_status ?? 'instock'); @endphp
                <option value="instock" @selected($currentStock === 'instock')>موجود</option>
                <option value="outofstock" @selected($currentStock === 'outofstock')>ناموجود</option>
            </select>
        </div>

        <div>
            <label class="block text-sm text-gray-600 mb-1">تعداد موجودی (اختیاری)</label>
            <input type="number" min="0" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity ?? '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm text-gray-600 mb-1">کد محصول (SKU)</label>
            <input type="text" name="sku" value="{{ old('sku', $product->sku ?? '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm text-gray-600 mb-1">بارکد (GTIN)</label>
            <input type="text" name="barcode_gtin" value="{{ old('barcode_gtin', $product->barcode_gtin ?? '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-sm text-gray-600 mb-1">دسته‌بندی (متن آزاد)</label>
            <input type="text" name="category_raw" value="{{ old('category_raw', $product->category_raw ?? '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div class="md:col-span-2">
            <label class="block text-sm text-gray-600 mb-1">دسته‌بندی‌های ساختاریافته (اختیاری — چند انتخابی)</label>
            <div class="max-h-64 overflow-y-auto border border-gray-300 rounded-lg px-3 py-2">
                @include('aggregator::admin.manual-products._category-tree-checkboxes', [
                    'categories' => $categoryTree,
                    'selectedCategoryIds' => $selectedCategoryIds ?? [],
                    'depth' => 0,
                ])
            </div>
        </div>

        <div class="md:col-span-2">
            <label class="block text-sm text-gray-600 mb-1">آدرس تصویر</label>
            <input type="url" name="image_url" value="{{ old('image_url', $product->image_url ?? '') }}"
                   placeholder="https://..." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div class="md:col-span-2">
            <label class="block text-sm text-gray-600 mb-1">
                لینک صفحه محصول (اختیاری — اگر خالی بگذارید، خودِ لینک عمومی این محصول در سایت استفاده می‌شود)
            </label>
            <input type="url" name="product_url" value="{{ old('product_url', $product->product_url ?? '') }}"
                   placeholder="خالی = خودکار" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>

        <div class="md:col-span-2">
            <label class="block text-sm text-gray-600 mb-1">توضیحات</label>
            <textarea name="description" rows="5"
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">{{ old('description', $product->description ?? '') }}</textarea>
        </div>

        <div class="md:col-span-2">
            <label class="block text-sm text-gray-600 mb-1">ویژگی‌ها (JSON — اختیاری، مثلاً {"رنگ":"قرمز","سایز":"L"})</label>
            <textarea name="attributes_json" rows="3"
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono"
                      placeholder='{"رنگ": "قرمز"}'>{{ old('attributes_json', isset($product) && $product->attributes_json ? json_encode($product->attributes_json, JSON_UNESCAPED_UNICODE) : '') }}</textarea>
        </div>
    </div>

    <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm">
        {{ isset($product) ? 'ذخیره تغییرات' : 'ایجاد محصول' }}
    </button>
</div>
