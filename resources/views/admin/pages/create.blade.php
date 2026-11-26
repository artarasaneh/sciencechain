@extends('admin.layouts.app')

@section('title', 'صفحه جدید')
@section('page-title', 'صفحه جدید')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.css">
<script src="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.js"></script>
@include('admin.partials._editor-content-css', ['editorForPost' => false])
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

            {{-- SEO — ماژول سئو فعال ⇒ جعبه‌ی سئوی ماژول (تب‌دار، امتیاز، تحلیل)؛ وگرنه کارت پایه‌ی هسته (۲۰۲۶-۱۱-۰۹) --}}
            {{-- زبان‌ها و ترجمه‌ها — ماژول چندزبانگی (translation) --}}
            @if(module_active('translation') && view()->exists('translation::metabox'))
                @include('translation::metabox', ['model' => null, 'type' => 'page'])
            @endif

            @if(module_active('seo') && view()->exists('seo::metabox'))
                @include('seo::metabox', ['model' => null, 'type' => 'page'])
            @else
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
            @endif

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

            {{-- تصویر شاخص (سئو فاز ۲، ۲۰۲۶-۱۱-۰۹): og:image و JSON-LD برگه — همان باکس فرم نوشته --}}
            @php $pgFeatured = old('featured_image'); @endphp
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تصویر شاخص</h3>
                <div id="imagePreview"
                     class="w-full h-36 border-2 border-dashed border-gray-200 rounded-lg flex items-center justify-center mb-2 overflow-hidden cursor-pointer hover:border-blue-400 transition"
                     onclick="window.openMediaPicker({ folder: 'pages', onSelect: setFeaturedImage })">
                    @if($pgFeatured)
                        <img id="previewImg" src="{{ Storage::url($pgFeatured) }}"
                             alt="" class="w-full h-full object-cover">
                        <div id="imagePlaceholder" class="hidden text-center"></div>
                    @else
                        <div id="imagePlaceholder" class="text-center">
                            <svg class="w-8 h-8 text-gray-300 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <p class="text-xs text-gray-400">برای انتخاب از رسانه کلیک کنید</p>
                        </div>
                        <img id="previewImg" src="" alt="" class="hidden w-full h-full object-cover">
                    @endif
                </div>
                <input type="hidden" name="featured_image" id="featured_image" form="pageForm" value="{{ $pgFeatured }}">
                @error('featured_image')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>
</form>

@endsection

@push('scripts')
<script>

/** انتخاب تصویر شاخص از پیکر رسانه — فقط پیش‌نمایش و مسیر؛ ذخیره‌ی واقعی موقع submit فرم (همان تابع فرم نوشته) */
function setFeaturedImage(file) {
    document.getElementById('featured_image').value = file.path;
    document.getElementById('previewImg').src = file.url;
    document.getElementById('previewImg').classList.remove('hidden');
    document.getElementById('imagePlaceholder').classList.add('hidden');
}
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
    // اندازه/فونت از `admin.partials._editor-content-css` می‌آید (تایپوگرافی واقعی سایت)؛
    // inline نگذار وگرنه قواعد «قالب تک‌نوشته» را بازنویسی می‌کند.
    style: { font: 'Vazirmatn, sans-serif' },
});

const metaTitle = document.getElementById('metaTitle');
const metaDesc  = document.getElementById('metaDesc');
document.getElementById('metaTitleCount') && metaTitle.addEventListener('input', () => document.getElementById('metaTitleCount').textContent = metaTitle.value.length + '/60');
document.getElementById('metaDescCount') && metaDesc.addEventListener('input',  () => document.getElementById('metaDescCount').textContent  = metaDesc.value.length  + '/160');
</script>
@endpush
