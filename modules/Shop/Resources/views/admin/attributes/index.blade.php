@extends('admin.layouts.app')

@section('title', 'ویژگی‌های محصول')
@section('page-title', 'ویژگی‌های محصول')

@section('content')

<div class="flex gap-5 items-start">

    {{-- فرم افزودن ویژگی جدید --}}
    <div class="w-80 flex-shrink-0">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">افزودن ویژگی جدید</h3>
            <form method="POST" action="{{ route('admin.shop.attributes.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">نام <span class="text-gray-300">(مثلاً: رنگ)</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">اسلاگ <span class="text-gray-300">(اختیاری)</span></label>
                    <input type="text" name="slug" value="{{ old('slug') }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">نوع</label>
                    <select name="type" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="select" {{ old('type') === 'select' ? 'selected' : '' }}>انتخابی (متن)</option>
                        <option value="color" {{ old('type') === 'color' ? 'selected' : '' }}>رنگ</option>
                        <option value="size" {{ old('type') === 'size' ? 'selected' : '' }}>سایز</option>
                        <option value="text" {{ old('type') === 'text' ? 'selected' : '' }}>متنی</option>
                    </select>
                </div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_filterable" value="1" {{ old('is_filterable') ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 rounded border-gray-300">
                    <span class="text-sm text-gray-700">قابل فیلتر در فروشگاه</span>
                </label>
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    افزودن ویژگی
                </button>
            </form>
        </div>
    </div>

    {{-- لیست ویژگی‌ها --}}
    <div class="flex-1">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            @if($attributes->isEmpty())
                <div class="p-12 text-center">
                    <p class="text-gray-400 text-sm">هیچ ویژگی‌ای تعریف نشده است.</p>
                </div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50 text-xs text-gray-500">
                            <th class="text-right px-4 py-3 font-medium">نام</th>
                            <th class="text-right px-4 py-3 font-medium">اسلاگ</th>
                            <th class="text-right px-4 py-3 font-medium">نوع</th>
                            <th class="text-right px-4 py-3 font-medium">قابل فیلتر</th>
                            <th class="text-right px-4 py-3 font-medium">مقادیر</th>
                            <th class="text-right px-4 py-3 font-medium w-28">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($attributes as $attr)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-3 font-medium text-gray-800">{{ $attr->name }}</td>
                                <td class="px-4 py-3 text-gray-400 font-mono text-xs">{{ $attr->slug }}</td>
                                <td class="px-4 py-3 text-gray-500">
                                    {{ ['text' => 'متنی', 'select' => 'انتخابی', 'color' => 'رنگ', 'size' => 'سایز'][$attr->type] ?? $attr->type }}
                                </td>
                                <td class="px-4 py-3">
                                    @if($attr->is_filterable)
                                        <span class="inline-block bg-green-50 text-green-700 text-xs font-medium px-2 py-0.5 rounded-full">بله</span>
                                    @else
                                        <span class="inline-block bg-gray-100 text-gray-500 text-xs font-medium px-2 py-0.5 rounded-full">خیر</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-500">{{ $attr->values_count }} مقدار</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.shop.attributes.edit', $attr) }}"
                                           class="text-blue-600 hover:text-blue-800 text-xs font-medium">ویرایش</a>
                                        <form method="POST" action="{{ route('admin.shop.attributes.destroy', $attr) }}"
                                              id="del-attr-{{ $attr->id }}"
                                              onsubmit="return confirm('ویژگی «{{ $attr->name }}» و تمام مقادیرش حذف شود؟')">
                                            @csrf @method('DELETE')
                                        </form>
                                        <button type="submit" form="del-attr-{{ $attr->id }}"
                                                class="text-red-500 hover:text-red-700 text-xs">حذف</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

</div>

@endsection
