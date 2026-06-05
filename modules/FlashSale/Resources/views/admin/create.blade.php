@extends('admin.layouts.app')
@section('title', 'حراج ویژه جدید')

@section('content')
<div class="p-6 max-w-2xl mx-auto space-y-5">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.flash-sale.index') }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h1 class="text-xl font-bold text-gray-900">ایجاد حراج ویژه جدید</h1>
    </div>

    @if($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm space-y-1">
        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
    @endif

    <form method="POST" action="{{ route('admin.flash-sale.store') }}" enctype="multipart/form-data"
          class="bg-white rounded-xl shadow-sm p-6 space-y-5">
        @csrf

        <div class="grid grid-cols-1 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">عنوان حراج <span class="text-red-500">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    placeholder="مثال: تابستانه داغ">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">زیرعنوان</label>
                <input type="text" name="subtitle" value="{{ old('subtitle') }}"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    placeholder="مثال: تا ۷۰٪ تخفیف ویژه">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">زمان شروع <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">زمان پایان <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">تصویر پس‌زمینه</label>
                <input type="file" name="background_image" accept="image/*"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <p class="text-xs text-gray-400 mt-1">اختیاری — JPG، PNG یا WebP. اندازه پیشنهادی: 1903×640</p>
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" id="is_active" value="1"
                    {{ old('is_active', '1') === '1' ? 'checked' : '' }}
                    class="rounded border-gray-300 text-indigo-600">
                <label for="is_active" class="text-sm text-gray-700">فعال باشد</label>
            </div>
        </div>

        <div class="flex gap-3 pt-2">
            <button type="submit"
                class="px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700 transition">
                ذخیره و افزودن محصولات
            </button>
            <a href="{{ route('admin.flash-sale.index') }}"
               class="px-5 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm hover:bg-gray-200 transition">
                انصراف
            </a>
        </div>
    </form>
</div>
@endsection
