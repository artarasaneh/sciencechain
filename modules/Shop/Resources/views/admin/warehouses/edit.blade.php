@extends('admin.layouts.app')

@section('title', 'ویرایش انبار')
@section('page-title', 'ویرایش: ' . $warehouse->name)

@section('content')

<div class="max-w-2xl">
    <form method="POST" action="{{ route('admin.shop.warehouses.update', $warehouse) }}" class="space-y-5">
        @csrf @method('PATCH')

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">نام انبار <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $warehouse->name) }}" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">کد انبار <span class="text-red-500">*</span></label>
                    <input type="text" name="code" value="{{ old('code', $warehouse->code) }}" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">نام مسئول</label>
                    <input type="text" name="manager_name" value="{{ old('manager_name', $warehouse->manager_name) }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">تلفن</label>
                    <input type="text" name="phone" value="{{ old('phone', $warehouse->phone) }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">استان</label>
                    <input type="text" name="province" value="{{ old('province', $warehouse->province) }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">شهر</label>
                    <input type="text" name="city" value="{{ old('city', $warehouse->city) }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">کد پستی</label>
                    <input type="text" name="postal_code" value="{{ old('postal_code', $warehouse->postal_code) }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">آدرس کامل</label>
                <textarea name="address" rows="2"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('address', $warehouse->address) }}</textarea>
            </div>

            <div class="flex items-center gap-6 pt-2">
                <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="is_default" value="1" {{ $warehouse->is_default ? 'checked' : '' }}
                           class="rounded text-blue-600">
                    انبار پیش‌فرض
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ $warehouse->is_active ? 'checked' : '' }}
                           class="rounded text-blue-600">
                    فعال
                </label>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-6 py-2 rounded-lg transition">
                ذخیره تغییرات
            </button>
            <a href="{{ route('admin.shop.warehouses.index') }}"
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-6 py-2 rounded-lg transition">
                انصراف
            </a>
        </div>
    </form>
</div>

@endsection
