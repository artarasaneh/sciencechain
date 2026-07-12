@extends('admin.layouts.app')

@section('title', 'تنظیمات فوتر')
@section('page-title', 'تنظیمات فوتر')

@section('content')

{{-- پیام موفقیت --}}
@if(session('success'))
    <div class="mb-5 flex items-center gap-3 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('success') }}
    </div>
@endif

<form method="POST"
      action="{{ route('admin.settings.footer.update') }}"
      enctype="multipart/form-data">
    @csrf

    <div class="space-y-5">

        {{-- ===================== لوگوی هدر ===================== --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-800 mb-4">لوگوی هدر</h3>

            @if($settings['header_logo'])
                <div class="mb-3">
                    <img src="{{ asset('uploads/branding/' . $settings['header_logo']) }}"
                         alt="لوگوی فعلی هدر"
                         class="h-16 object-contain rounded border border-gray-200 p-1">
                    <p class="text-xs text-gray-400 mt-1">لوگوی فعلی — آپلود فایل جدید، آن را جایگزین می‌کند</p>
                    <label class="flex items-center gap-2 mt-2 text-xs text-gray-600 cursor-pointer">
                        <input type="checkbox" name="remove_header_logo" value="1" class="rounded text-red-600">
                        حذف لوگو و بازگشت به پیش‌فرض تم
                    </label>
                </div>
            @endif

            <input type="file"
                   name="header_logo"
                   id="header_logo"
                   accept="image/jpeg,image/png,image/webp,image/svg+xml"
                   class="block w-full text-sm text-gray-600
                          file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0
                          file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700
                          hover:file:bg-blue-100 cursor-pointer">
            <p class="text-xs text-gray-400 mt-1">فرمت‌های مجاز: jpg، png، webp، svg — حداکثر ۲ مگابایت</p>

            @error('header_logo')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- ===================== لوگوی فوتر ===================== --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-800 mb-4">لوگوی فوتر</h3>

            @if($settings['logo'])
                <div class="mb-3">
                    <img src="{{ asset('uploads/branding/' . $settings['logo']) }}"
                         alt="لوگوی فعلی فوتر"
                         class="h-16 object-contain rounded border border-gray-200 p-1">
                    <p class="text-xs text-gray-400 mt-1">لوگوی فعلی — آپلود فایل جدید، آن را جایگزین می‌کند</p>
                    <label class="flex items-center gap-2 mt-2 text-xs text-gray-600 cursor-pointer">
                        <input type="checkbox" name="remove_footer_logo" value="1" class="rounded text-red-600">
                        حذف لوگو و بازگشت به پیش‌فرض تم
                    </label>
                </div>
            @endif

            <input type="file"
                   name="footer_logo"
                   id="footer_logo"
                   accept="image/jpeg,image/png,image/webp,image/svg+xml"
                   class="block w-full text-sm text-gray-600
                          file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0
                          file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700
                          hover:file:bg-blue-100 cursor-pointer">
            <p class="text-xs text-gray-400 mt-1">فرمت‌های مجاز: jpg، png، webp، svg — حداکثر ۲ مگابایت</p>

            @error('footer_logo')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- ===================== متن معرفی ===================== --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-800 mb-4">متن معرفی سایت</h3>

            <textarea name="footer_description"
                      id="footer_description"
                      rows="4"
                      maxlength="1000"
                      placeholder="یک پاراگراف کوتاه درباره سایت یا کسب‌وکار شما..."
                      class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700
                             focus:outline-none focus:ring-2 focus:ring-blue-300 focus:border-transparent
                             resize-none @error('footer_description') border-red-400 @enderror">{{ old('footer_description', $settings['description']) }}</textarea>

            @error('footer_description')
                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- ===================== اطلاعات تماس ===================== --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-800 mb-4">اطلاعات تماس</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                {{-- ایمیل --}}
                <div>
                    <label for="footer_email" class="block text-xs font-medium text-gray-600 mb-1">آدرس ایمیل</label>
                    <input type="email"
                           name="footer_email"
                           id="footer_email"
                           value="{{ old('footer_email', $settings['email']) }}"
                           placeholder="info@example.com"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700
                                  focus:outline-none focus:ring-2 focus:ring-blue-300 focus:border-transparent
                                  @error('footer_email') border-red-400 @enderror">
                    @error('footer_email')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- شماره تماس --}}
                <div>
                    <label for="footer_phone" class="block text-xs font-medium text-gray-600 mb-1">شماره تماس</label>
                    <input type="text"
                           name="footer_phone"
                           id="footer_phone"
                           value="{{ old('footer_phone', $settings['phone']) }}"
                           placeholder="۰۲۱-۱۲۳۴۵۶۷۸"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700
                                  focus:outline-none focus:ring-2 focus:ring-blue-300 focus:border-transparent
                                  @error('footer_phone') border-red-400 @enderror">
                    @error('footer_phone')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- آدرس --}}
                <div class="md:col-span-2">
                    <label for="footer_address" class="block text-xs font-medium text-gray-600 mb-1">آدرس</label>
                    <input type="text"
                           name="footer_address"
                           id="footer_address"
                           value="{{ old('footer_address', $settings['address']) }}"
                           placeholder="تهران، خیابان ولیعصر، پلاک ۱۲۳"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700
                                  focus:outline-none focus:ring-2 focus:ring-blue-300 focus:border-transparent
                                  @error('footer_address') border-red-400 @enderror">
                    @error('footer_address')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- ساعت کاری --}}
                <div class="md:col-span-2">
                    <label for="footer_working_hours" class="block text-xs font-medium text-gray-600 mb-1">ساعت کاری</label>
                    <input type="text"
                           name="footer_working_hours"
                           id="footer_working_hours"
                           value="{{ old('footer_working_hours', $settings['working_hours']) }}"
                           placeholder="شنبه تا چهارشنبه ۹ تا ۱۷"
                           class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700
                                  focus:outline-none focus:ring-2 focus:ring-blue-300 focus:border-transparent
                                  @error('footer_working_hours') border-red-400 @enderror">
                    @error('footer_working_hours')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        {{-- ===================== دکمه ذخیره ===================== --}}
        <div class="flex justify-end">
            <button type="submit"
                    class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white
                           text-sm font-medium px-6 py-2.5 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M5 13l4 4L19 7"/>
                </svg>
                ذخیره تنظیمات
            </button>
        </div>

    </div>
</form>

@endsection
