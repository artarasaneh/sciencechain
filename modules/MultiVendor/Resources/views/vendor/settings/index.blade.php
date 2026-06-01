@extends('multi-vendor::vendor.layouts.app')
@section('title', 'تنظیمات فروشگاه')

@section('content')
<div class="p-6 max-w-2xl space-y-5">
    <h1 class="text-xl font-bold text-gray-900">تنظیمات فروشگاه</h1>

    <form method="POST" action="{{ route('vendor.settings.update') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf

        {{-- اطلاعات اصلی --}}
        <div class="bg-white rounded-xl shadow-sm p-5 space-y-4">
            <h2 class="font-semibold text-gray-700 text-sm">اطلاعات فروشگاه</h2>

            <div>
                <label class="text-sm font-medium text-gray-700">نام فروشگاه *</label>
                <input type="text" name="shop_name" value="{{ old('shop_name', $vendor->shop_name) }}" required
                       class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium text-gray-700">توضیح کوتاه</label>
                <input type="text" name="short_description" value="{{ old('short_description', $vendor->short_description) }}"
                       maxlength="300" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium text-gray-700">توضیحات کامل</label>
                <textarea name="description" rows="4" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">{{ old('description', $vendor->description) }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-sm font-medium text-gray-700">تلفن</label>
                    <input type="text" name="phone" value="{{ old('phone', $vendor->phone) }}"
                           class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium text-gray-700">ایمیل تماس</label>
                    <input type="email" name="email" value="{{ old('email', $vendor->email) }}"
                           class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="text-sm font-medium text-gray-700">آدرس</label>
                <textarea name="address" rows="2" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">{{ old('address', $vendor->address) }}</textarea>
            </div>
        </div>

        {{-- تصاویر --}}
        <div class="bg-white rounded-xl shadow-sm p-5 space-y-4">
            <h2 class="font-semibold text-gray-700 text-sm">تصاویر فروشگاه</h2>
            <div>
                <label class="text-sm font-medium text-gray-700">لوگو</label>
                @if($vendor->logo)
                <img src="{{ Storage::url($vendor->logo) }}" class="w-20 h-20 rounded-lg object-cover mb-2">
                @endif
                <input type="file" name="logo" accept="image/*" class="mt-1 block text-sm text-gray-600 file:px-3 file:py-1.5 file:rounded file:border-0 file:bg-indigo-50 file:text-indigo-700">
            </div>
            <div>
                <label class="text-sm font-medium text-gray-700">بنر</label>
                @if($vendor->banner)
                <img src="{{ Storage::url($vendor->banner) }}" class="w-full h-24 rounded-lg object-cover mb-2">
                @endif
                <input type="file" name="banner" accept="image/*" class="mt-1 block text-sm text-gray-600 file:px-3 file:py-1.5 file:rounded file:border-0 file:bg-indigo-50 file:text-indigo-700">
            </div>
        </div>

        {{-- تسویه --}}
        <div class="bg-white rounded-xl shadow-sm p-5 space-y-4">
            <h2 class="font-semibold text-gray-700 text-sm">اطلاعات حساب بانکی</h2>
            <div>
                <label class="text-sm font-medium text-gray-700">روش تسویه</label>
                <select name="payout_method" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="bank_transfer" @selected(old('payout_method', $vendor->payout_method) === 'bank_transfer')>انتقال بانکی</option>
                    <option value="wallet"         @selected(old('payout_method', $vendor->payout_method) === 'wallet')>کیف پول</option>
                </select>
            </div>
            <div>
                <label class="text-sm font-medium text-gray-700">شماره شبا (IBAN)</label>
                <input type="text" name="payout_details[iban]"
                       value="{{ old('payout_details.iban', $vendor->payout_details['iban'] ?? '') }}"
                       placeholder="IR" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono" dir="ltr">
            </div>
            <div>
                <label class="text-sm font-medium text-gray-700">نام صاحب حساب</label>
                <input type="text" name="payout_details[owner_name]"
                       value="{{ old('payout_details.owner_name', $vendor->payout_details['owner_name'] ?? '') }}"
                       class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>

        <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">
            ذخیره تنظیمات
        </button>
    </form>
</div>
@endsection
