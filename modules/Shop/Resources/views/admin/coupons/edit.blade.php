@extends('admin.layouts.app')

@section('title', 'ویرایش کد تخفیف: ' . $coupon->code)
@section('page-title', 'ویرایش کد تخفیف')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.shop.coupons.index') }}" class="hover:text-blue-600">کدهای تخفیف</a>
    <span>/</span>
    <span class="text-gray-700 font-mono">{{ $coupon->code }}</span>
</div>

<form method="POST" action="{{ route('admin.shop.coupons.update', $coupon) }}" id="coupon-form"
      x-data="{ type: '{{ old('type', $coupon->type) }}' }">
    @csrf @method('PUT')

    <div class="flex gap-5 items-start">
        <div class="flex-1 space-y-4">

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">کد تخفیف</label>
                        <input type="text" name="code" value="{{ old('code', $coupon->code) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @error('code') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">عنوان</label>
                        <input type="text" name="title" value="{{ old('title', $coupon->title) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">نوع تخفیف</label>
                        <select name="type" x-model="type"
                                class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="percent" {{ old('type', $coupon->type) === 'percent' ? 'selected' : '' }}>درصدی</option>
                            <option value="fixed" {{ old('type', $coupon->type) === 'fixed' ? 'selected' : '' }}>مبلغ ثابت</option>
                            <option value="free_shipping" {{ old('type', $coupon->type) === 'free_shipping' ? 'selected' : '' }}>ارسال رایگان</option>
                        </select>
                    </div>
                    <div x-show="type !== 'free_shipping'">
                        <label class="block text-xs text-gray-500 mb-1">مقدار تخفیف</label>
                        <input type="number" name="value" value="{{ old('value', $coupon->value) }}" min="0"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">حداقل مبلغ سفارش</label>
                        <input type="number" name="min_order_amount" value="{{ old('min_order_amount', $coupon->min_order_amount) }}" min="0"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div x-show="type === 'percent'">
                        <label class="block text-xs text-gray-500 mb-1">سقف تخفیف</label>
                        <input type="number" name="max_discount_amount" value="{{ old('max_discount_amount', $coupon->max_discount_amount) }}" min="0"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">حداکثر دفعات کل</label>
                        <input type="number" name="max_uses" value="{{ old('max_uses', $coupon->max_uses) }}" min="1"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">حداکثر دفعات هر کاربر</label>
                        <input type="number" name="max_uses_per_user" value="{{ old('max_uses_per_user', $coupon->max_uses_per_user) }}" min="1"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">تاریخ شروع</label>
                        <input type="datetime-local" name="starts_at"
                               value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">تاریخ انقضا</label>
                        <input type="datetime-local" name="expires_at"
                               value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                    </div>
                </div>
            </div>

            <div class="bg-gray-50 rounded-xl border border-gray-100 p-4 text-xs text-gray-500">
                استفاده‌شده: <strong>{{ $coupon->uses_count }}</strong> بار
            </div>

        </div>

        <div class="w-60 flex-shrink-0 space-y-4">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit" form="coupon-form"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره تغییرات
                </button>
                <a href="{{ route('admin.shop.coupons.index') }}"
                   class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm py-2 rounded-lg transition">
                    انصراف
                </a>
                <button type="submit" form="delete-coupon-form"
                        class="w-full text-red-500 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                    حذف کوپن
                </button>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1"
                           {{ old('is_active', $coupon->is_active) ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 rounded border-gray-300">
                    <span class="text-sm text-gray-700">کد تخفیف فعال</span>
                </label>
            </div>
        </div>
    </div>
</form>

<form id="delete-coupon-form" method="POST" action="{{ route('admin.shop.coupons.destroy', $coupon) }}"
      onsubmit="return confirm('کد «{{ $coupon->code }}» حذف شود؟')">
    @csrf @method('DELETE')
</form>

@endsection
