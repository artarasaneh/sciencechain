@extends('admin.layouts.app')

@section('title', 'کاربر جدید')
@section('page-title', 'کاربر جدید')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.users.index') }}" class="hover:text-blue-600">کاربران</a>
    <span>/</span>
    <span class="text-gray-700">جدید</span>
</div>

<form method="POST" action="{{ route('admin.users.store') }}">
    @csrf

    <div class="flex gap-5 items-start">

        {{-- ستون اصلی --}}
        <div class="flex-1 space-y-4">

            {{-- اطلاعات اصلی --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">اطلاعات اصلی</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">نام <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                               required autofocus>
                        @error('name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">نام نمایشی</label>
                        <input type="text" name="display_name" value="{{ old('display_name') }}"
                               placeholder="اگر خالی بماند، نام اصلی نمایش داده می‌شود"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">ایمیل <span class="text-red-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr"
                               required>
                        @error('email')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">شماره تلفن</label>
                        <input type="text" name="phone" value="{{ old('phone') }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                    </div>
                </div>
            </div>

            {{-- رمز عبور --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">رمز عبور</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">رمز عبور <span class="text-red-500">*</span></label>
                        <input type="password" name="password"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr"
                               required>
                        @error('password')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-400 mt-1">حداقل ۸ کاراکتر، شامل حرف و عدد</p>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">تکرار رمز عبور <span class="text-red-500">*</span></label>
                        <input type="password" name="password_confirmation"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr"
                               required>
                    </div>
                </div>
            </div>

            {{-- بیوگرافی --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">بیوگرافی</label>
                <textarea name="bio" rows="4"
                          placeholder="توضیح کوتاهی درباره این کاربر (اختیاری)..."
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('bio') }}</textarea>
                @error('bio')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

        </div>

        {{-- سایدبار --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- ذخیره --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ایجاد کاربر
                </button>
                <a href="{{ route('admin.users.index') }}"
                   class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">
                    انصراف
                </a>
            </div>

            {{-- نقش --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">نقش کاربر <span class="text-red-500">*</span></h3>
                <select name="role"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}" {{ old('role') === $role->name ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
                @error('role')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- تنظیمات --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تنظیمات</h3>
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    {{-- چک‌باکس تیک‌نخورده چیزی نمی‌فرستد؛ بدون این فیلد «غیرفعال» هرگز به کنترلر نمی‌رسید --}}
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1"
                           class="w-4 h-4 text-blue-600 rounded border-gray-300"
                           {{ old('is_active', true) ? 'checked' : '' }}>
                    <span class="text-sm text-gray-700">حساب کاربری فعال باشد</span>
                </label>
            </div>

        </div>
    </div>
</form>

@endsection
