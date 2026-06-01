@extends('admin.layouts.app')

@section('title', 'روش ارسال جدید')
@section('page-title', 'ایجاد روش ارسال')

@section('content')

<div class="max-w-2xl">
    <form method="POST" action="{{ route('admin.shop.shipping.methods.store') }}" class="space-y-5">
        @csrf

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">منطقه <span class="text-red-500">*</span></label>
                    <select name="zone_id" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        @foreach($zones as $zone)
                            <option value="{{ $zone->id }}" {{ old('zone_id') == $zone->id ? 'selected' : '' }}>
                                {{ $zone->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">نوع <span class="text-red-500">*</span></label>
                    <select name="type" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="flat" {{ old('type') === 'flat' ? 'selected' : '' }}>هزینه ثابت</option>
                        <option value="weight" {{ old('type') === 'weight' ? 'selected' : '' }}>بر اساس وزن</option>
                        <option value="cart_total" {{ old('type') === 'cart_total' ? 'selected' : '' }}>بر اساس مبلغ سبد</option>
                        <option value="free" {{ old('type') === 'free' ? 'selected' : '' }}>ارسال رایگان</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">نام روش ارسال <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                       placeholder="مثلاً: پست پیشتاز">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">توضیحات</label>
                <input type="text" name="description" value="{{ old('description') }}"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">شرکت حمل‌ونقل</label>
                    <input type="text" name="carrier" value="{{ old('carrier') }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                           placeholder="مثلاً: پست ایران">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">هزینه پایه (تومان) <span class="text-red-500">*</span></label>
                    <input type="number" name="cost" value="{{ old('cost', 0) }}" min="0" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">ارسال رایگان از مبلغ (تومان)</label>
                <input type="number" name="free_shipping_threshold" value="{{ old('free_shipping_threshold') }}" min="0"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                       placeholder="خالی = بدون ارسال رایگان">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">حداقل روز تحویل</label>
                    <input type="number" name="estimated_days_min" value="{{ old('estimated_days_min', 1) }}" min="1" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">حداکثر روز تحویل</label>
                    <input type="number" name="estimated_days_max" value="{{ old('estimated_days_max', 5) }}" min="1" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ترتیب نمایش</label>
                    <input type="number" name="order" value="{{ old('order', 0) }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer mb-2">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded text-blue-600">
                        فعال
                    </label>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-6 py-2 rounded-lg transition">ذخیره</button>
            <a href="{{ route('admin.shop.shipping.methods.index') }}"
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-6 py-2 rounded-lg transition">انصراف</a>
        </div>
    </form>
</div>

@endsection
