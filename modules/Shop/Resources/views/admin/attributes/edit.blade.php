@extends('admin.layouts.app')

@section('title', 'ویرایش ویژگی: ' . $attribute->name)
@section('page-title', 'ویرایش ویژگی')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.shop.attributes.index') }}" class="hover:text-blue-600">ویژگی‌ها</a>
    <span>/</span>
    <span class="text-gray-700">{{ $attribute->name }}</span>
</div>

<div class="flex gap-5 items-start">

    {{-- تنظیمات ویژگی --}}
    <div class="w-80 flex-shrink-0">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">تنظیمات ویژگی</h3>
            <form method="POST" action="{{ route('admin.shop.attributes.update', $attribute) }}" class="space-y-3">
                @csrf @method('PATCH')
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">نام</label>
                    <input type="text" name="name" value="{{ old('name', $attribute->name) }}" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">اسلاگ</label>
                    <input type="text" name="slug" value="{{ old('slug', $attribute->slug) }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">نوع</label>
                    <select name="type" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="select" {{ old('type', $attribute->type) === 'select' ? 'selected' : '' }}>انتخابی (متن)</option>
                        <option value="color" {{ old('type', $attribute->type) === 'color' ? 'selected' : '' }}>رنگ</option>
                        <option value="size" {{ old('type', $attribute->type) === 'size' ? 'selected' : '' }}>سایز</option>
                        <option value="text" {{ old('type', $attribute->type) === 'text' ? 'selected' : '' }}>متنی</option>
                    </select>
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_filterable" value="1" {{ old('is_filterable', $attribute->is_filterable) ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 rounded border-gray-300">
                    <span class="text-sm text-gray-700">قابل فیلتر در فروشگاه</span>
                </label>
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره تغییرات
                </button>
            </form>
        </div>
    </div>

    {{-- مقادیر ویژگی --}}
    <div class="flex-1 space-y-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">
                مقادیر ویژگی «{{ $attribute->name }}»
                <span class="text-gray-400 font-normal">— مثلاً برای «رنگ»: قرمز، آبی، سبز</span>
            </h3>

            @if($attribute->values->isEmpty())
                <p class="text-xs text-gray-400 mb-3">هنوز هیچ مقداری اضافه نشده.</p>
            @else
                <div class="space-y-2 mb-4">
                    @foreach($attribute->values as $value)
                        <form method="POST" action="{{ route('admin.shop.attributes.values.update', [$attribute, $value]) }}"
                              class="flex items-center gap-2 p-2.5 bg-gray-50 rounded-lg">
                            @csrf @method('PATCH')
                            <input type="text" name="value" value="{{ $value->value }}" required
                                   class="flex-1 border border-gray-200 rounded px-2 py-1.5 text-sm focus:outline-none">
                            @if($attribute->type === 'color')
                                <input type="color" name="color_code" value="{{ $value->color_code ?: '#000000' }}"
                                       class="w-9 h-9 border border-gray-200 rounded cursor-pointer p-0.5">
                            @endif
                            <button type="submit" class="text-blue-600 hover:text-blue-800 text-xs font-medium px-2">ذخیره</button>
                            <button type="submit" form="del-value-{{ $value->id }}" class="text-red-500 hover:text-red-700 text-xs px-2">حذف</button>
                        </form>
                        <form method="POST" action="{{ route('admin.shop.attributes.values.destroy', [$attribute, $value]) }}"
                              id="del-value-{{ $value->id }}"
                              onsubmit="return confirm('مقدار «{{ $value->value }}» حذف شود؟')" class="hidden">
                            @csrf @method('DELETE')
                        </form>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.shop.attributes.values.store', $attribute) }}"
                  class="flex items-center gap-2 pt-3 border-t border-gray-100">
                @csrf
                <input type="text" name="value" placeholder="مقدار جدید..." required
                       class="flex-1 border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @if($attribute->type === 'color')
                    <input type="color" name="color_code" value="#000000"
                           class="w-10 h-10 border border-gray-200 rounded-lg cursor-pointer p-0.5">
                @endif
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                    افزودن
                </button>
            </form>
        </div>
    </div>

</div>

@endsection
