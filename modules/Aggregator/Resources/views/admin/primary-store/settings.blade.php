@extends('admin.layouts.app')
@section('title', 'تنظیمات فروشگاه اصلی')

@section('content')
<div class="p-6 space-y-5 max-w-2xl">
    <h1 class="text-xl font-bold text-gray-900">تنظیمات فروشگاه اصلی</h1>

    {{-- session('success') و خطاهای اعتبارسنجی قبلاً به‌صورت سراسری توسط
    admin.layouts.app نمایش داده می‌شوند --}}

    <form method="POST" action="{{ route('admin.aggregator.primary-store.settings.update') }}" class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm text-gray-600 mb-1">نام فروشگاه</label>
            <input type="text" name="site_name" value="{{ old('site_name', $site->site_name) }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
        </div>

        <div>
            <label class="block text-sm text-gray-600 mb-1">آدرس سایت</label>
            <input type="url" name="site_url" value="{{ old('site_url', $site->site_url) }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required>
        </div>

        <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm">ذخیره تغییرات</button>
    </form>
</div>
@endsection
