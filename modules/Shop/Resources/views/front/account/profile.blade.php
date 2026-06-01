@extends('frontend.layouts.app')
@section('title', 'پروفایل من')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0 space-y-5">
        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif
        @foreach($errors->all() as $error)
            <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3 text-sm">{{ $error }}</div>
        @endforeach

        {{-- اطلاعات پروفایل --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="font-semibold text-gray-800 mb-4">اطلاعات شخصی</h2>
            <form method="POST" action="{{ route('shop.account.profile.update') }}" class="space-y-4">
                @csrf @method('PATCH')
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">نام و نام‌خانوادگی</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ایمیل</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                    </div>
                </div>
                <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-5 py-2 rounded-xl transition">
                    ذخیره تغییرات
                </button>
            </form>
        </div>

        {{-- تغییر رمز --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
            <h2 class="font-semibold text-gray-800 mb-4">تغییر رمز عبور</h2>
            <form method="POST" action="{{ route('shop.account.profile.password') }}" class="space-y-4">
                @csrf @method('PATCH')
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">رمز عبور فعلی</label>
                    <input type="password" name="current_password" required
                           class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">رمز عبور جدید</label>
                        <input type="password" name="password" required
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">تکرار رمز جدید</label>
                        <input type="password" name="password_confirmation" required
                               class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                    </div>
                </div>
                <button type="submit"
                        class="bg-gray-700 hover:bg-gray-800 text-white text-sm px-5 py-2 rounded-xl transition">
                    تغییر رمز عبور
                </button>
            </form>
        </div>

        {{-- اطلاعات حساب --}}
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5 text-sm text-gray-500">
            <p>تاریخ عضویت: <span class="text-gray-800">{{ $user->created_at->format('Y/m/d') }}</span></p>
        </div>
    </main>
</div>
@endsection
