@if ($errors->any())
    <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-lg px-4 py-3 mb-4">
        <ul class="list-disc pr-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4 max-w-xl">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">نام <span class="text-red-500">*</span></label>
        <input type="text" name="name" value="{{ old('name', $category->name ?? '') }}" required
               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">دسته والد</label>
        <select name="parent_id" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">بدون والد (ریشه)</option>
            @foreach ($parents as $id => $name)
                @continue(isset($category) && $id === $category->id)
                <option value="{{ $id }}" @selected((int) old('parent_id', $category->parent_id ?? '') === $id)>{{ $name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">تصویر (لینک کامل — اختیاری)</label>
        <input type="url" name="image" value="{{ old('image', $category->image ?? '') }}" placeholder="https://..."
               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">ترتیب نمایش</label>
        <input type="number" name="order" value="{{ old('order', $category->order ?? 0) }}" min="0"
               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>

    <label class="flex items-center gap-2 cursor-pointer">
        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $category->is_featured ?? false))
               class="w-4 h-4 text-blue-600 rounded border-gray-300">
        <span class="text-sm text-gray-700">دسته ویژه</span>
    </label>

    <div class="flex items-center gap-2 pt-2">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg transition">
            {{ isset($category) ? 'ذخیره تغییرات' : 'ایجاد دسته‌بندی' }}
        </button>
        <a href="{{ route('admin.aggregator.categories.index') }}"
           class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm px-4 py-2 rounded-lg transition">انصراف</a>
    </div>
</div>
