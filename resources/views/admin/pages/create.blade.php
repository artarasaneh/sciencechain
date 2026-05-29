@extends('admin.layouts.app')

@section('title', 'صفحه جدید')
@section('page-title', 'صفحه جدید')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.css">
<script src="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.js"></script>
@endpush

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.pages.index') }}" class="hover:text-blue-600">صفحات</a>
    <span>/</span>
    <span class="text-gray-700">جدید</span>
</div>

<form method="POST" action="{{ route('admin.pages.store') }}" id="pageForm">
    @csrf

    <div class="flex gap-5 items-start">

        {{-- ستون اصلی --}}
        <div class="flex-1 space-y-4">

            {{-- عنوان --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <input type="text" name="title" value="{{ old('title') }}"
                       placeholder="عنوان صفحه را بنویسید..."
                       class="w-full text-xl font-semibold border-0 outline-none placeholder-gray-300 text-gray-800 bg-transparent"
                       required autofocus>
                @error('title')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- slug --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">Slug</label>
                <input type="text" name="slug" value="{{ old('slug') }}"
                       placeholder="اگر خالی بماند، به صورت خودکار از عنوان ساخته می‌شود"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                @error('slug')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- محتوا --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">محتوا</label>
                <textarea name="content" id="content" class="w-full">{{ old('content') }}</textarea>
                @error('content')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- SEO --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    تنظیمات SEO
                </h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">
                            عنوان SEO
                            <span id="metaTitleCount" class="text-gray-400 mr-1">0/60</span>
                        </label>
                        <input type="text" name="meta_title" value="{{ old('meta_title') }}"
                               maxlength="60" id="metaTitle"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">
                            توضیحات SEO
                            <span id="metaDescCount" class="text-gray-400 mr-1">0/160</span>
                        </label>
                        <textarea name="meta_description" rows="2" maxlength="160" id="metaDesc"
                                  class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('meta_description') }}</textarea>
                    </div>
                </div>
            </div>

        </div>

        {{-- سایدبار --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- دکمه‌های انتشار --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <div class="flex gap-2">
                    <button type="submit"
                            onclick="document.querySelector('[name=status]').value='draft'"
                            class="flex-1 border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">
                        پیش‌نویس
                    </button>
                    <button type="submit"
                            onclick="document.querySelector('[name=status]').value='published'"
                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2 rounded-lg transition">
                        انتشار
                    </button>
                </div>
            </div>

            {{-- وضعیت و تنظیمات --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">تنظیمات</h3>

                <div>
                    <label class="block text-xs text-gray-500 mb-1">وضعیت</label>
                    <select name="status"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="draft"     {{ old('status', 'draft') === 'draft'     ? 'selected' : '' }}>پیش‌نویس</option>
                        <option value="published" {{ old('status') === 'published' ? 'selected' : '' }}>منتشرشده</option>
                    </select>
                    @error('status')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs text-gray-500 mb-1">قالب</label>
                    <select name="template"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl }}" {{ old('template', 'default') === $tpl ? 'selected' : '' }}>
                                {{ match($tpl) {
                                    'default'    => 'پیش‌فرض',
                                    'full-width' => 'تمام عرض',
                                    'sidebar'    => 'با سایدبار',
                                    'landing'    => 'لندینگ',
                                    default      => $tpl,
                                } }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs text-gray-500 mb-1">ترتیب نمایش</label>
                    <input type="number" name="order_column" value="{{ old('order_column', 0) }}"
                           min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            {{-- راهنما --}}
            <div class="bg-blue-50 rounded-xl border border-blue-100 p-4">
                <p class="text-xs text-blue-700 leading-relaxed">
                    صفحات استاتیک مثل «درباره ما»، «تماس با ما» یا «حریم خصوصی» را اینجا بسازید.
                    slug صفحه در آدرس <span class="font-mono">/page/{slug}</span> نمایش داده می‌شود.
                </p>
            </div>

        </div>
    </div>
</form>

@endsection

@push('scripts')
<script>
Jodit.make('#content', {
    language: 'fa',
    direction: 'rtl',
    height: 500,
    toolbarButtonSize: 'small',
    buttons: [
        'bold','italic','underline','strikethrough','|',
        'ul','ol','|',
        'paragraph','fontsize','|',
        'image','link','table','|',
        'align','|',
        'undo','redo','|',
        'hr','eraser','|',
        'fullsize','source'
    ],
    uploader: { insertImageAsBase64URI: true },
    style: { font: 'Vazirmatn, sans-serif', fontSize: '14px' },
});

const metaTitle = document.getElementById('metaTitle');
const metaDesc  = document.getElementById('metaDesc');
metaTitle.addEventListener('input', () => document.getElementById('metaTitleCount').textContent = metaTitle.value.length + '/60');
metaDesc.addEventListener('input',  () => document.getElementById('metaDescCount').textContent  = metaDesc.value.length  + '/160');
</script>
@endpush
