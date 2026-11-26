@extends('admin.layouts.app')

@section('title', 'ویرایش: ' . $page->title)
@section('page-title', 'ویرایش صفحه')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.css">
<script src="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.js"></script>
@include('admin.partials._editor-content-css', ['editorForPost' => false])
@endpush

@section('content')

<div class="flex items-center justify-between mb-5">
    <div class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('admin.pages.index') }}" class="hover:text-blue-600">صفحات</a>
        <span>/</span>
        <span class="text-gray-700 truncate max-w-xs">{{ $page->title }}</span>
        <span>/</span>
        <span class="text-gray-500">ویرایش</span>
    </div>
    <div class="flex items-center gap-3">
        {{-- دکمه ویرایش با آرت‌منتور --}}
        {{-- محافظ Route::has: ماژول می‌تواند فعال باشد ولی روت‌هایش ثبت نشده باشند ⇒ route() پرت می‌کند (۲۰۲۶-۱۱-۱۶) --}}
        @if(module_active('art-mentor') && \Illuminate\Support\Facades\Route::has('builder.edit'))
        <a href="{{ route('builder.edit', $page) }}" target="_blank"
           class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/>
            </svg>
            ویرایش با آرت‌منتور
        </a>
        @endif
        @if($page->status === 'published')
            <a href="{{ route('page.show', $page->slug) }}" target="_blank"
               class="text-sm text-gray-500 hover:text-blue-600 flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
                مشاهده صفحه
            </a>
        @endif
    </div>
</div>

<form method="POST" action="{{ route('admin.pages.update', $page) }}" id="pageForm">
    @csrf @method('PUT')

    <div class="flex gap-5 items-start">

        {{-- ستون اصلی --}}
        <div class="flex-1 space-y-4">

            {{-- عنوان --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <input type="text" name="title" value="{{ old('title', $page->title) }}"
                       placeholder="عنوان صفحه را بنویسید..."
                       class="w-full text-xl font-semibold border-0 outline-none placeholder-gray-300 text-gray-800 bg-transparent"
                       required autofocus>
                @error('title')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 mt-2">slug: <span class="font-mono">{{ $page->slug }}</span></p>
            </div>

            {{-- slug --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">Slug</label>
                <input type="text" name="slug" value="{{ old('slug', $page->slug) }}"
                       placeholder="اگر خالی بماند، slug تغییر نمی‌کند"
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                @error('slug')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- محتوا --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">محتوا</label>
                <textarea name="content" id="content" class="w-full">{{ old('content', $page->content) }}</textarea>
                @error('content')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- SEO — ماژول سئو فعال ⇒ جعبه‌ی سئوی ماژول (تب‌دار، امتیاز، تحلیل)؛ وگرنه کارت پایه‌ی هسته (۲۰۲۶-۱۱-۰۹) --}}
            {{-- زبان‌ها و ترجمه‌ها — ماژول چندزبانگی (translation) --}}
            @if(module_active('translation') && view()->exists('translation::metabox'))
                @include('translation::metabox', ['model' => $page, 'type' => 'page'])
            @endif

            @if(module_active('seo') && view()->exists('seo::metabox'))
                @include('seo::metabox', ['model' => $page, 'type' => 'page'])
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
                            <span id="metaTitleCount" class="text-gray-400 mr-1">{{ strlen(old('meta_title', $page->meta_title ?? '')) }}/60</span>
                        </label>
                        <input type="text" name="meta_title"
                               value="{{ old('meta_title', $page->meta_title) }}"
                               maxlength="60" id="metaTitle"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">
                            توضیحات SEO
                            <span id="metaDescCount" class="text-gray-400 mr-1">{{ strlen(old('meta_description', $page->meta_description ?? '')) }}/160</span>
                        </label>
                        <textarea name="meta_description" rows="2" maxlength="160" id="metaDesc"
                                  class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('meta_description', $page->meta_description) }}</textarea>
                    </div>
                </div>
            </div>
            @endif

            {{-- اطلاعات صفحه --}}
            <div class="bg-gray-50 rounded-xl border border-gray-100 p-4 text-xs text-gray-500 flex flex-wrap gap-4">
{{-- ۲۰۲۶-۱۱-۱۶ — شمسی، هم‌خوان با نمایش سایت. برگه ستون `published_at` ندارد
                     (تصمیم کاربر) پس «ایجاد» همان تاریخ انتشاری است که روی سایت نشان داده می‌شود. --}}
                <span>تاریخ انتشار (ایجاد): {{ \App\Support\JalaliDate::format($page->created_at) }} {{ \App\Support\JalaliDate::faDigits($page->created_at->format('H:i')) }}</span>
                <span>آخرین به‌روزرسانی: {{ \App\Support\JalaliDate::format($page->updated_at) }} {{ \App\Support\JalaliDate::faDigits($page->updated_at->format('H:i')) }}</span>
            </div>

        </div>

        {{-- سایدبار --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- دکمه‌های ذخیره --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit" form="pageForm"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره تغییرات
                </button>
                <a href="{{ route('admin.pages.index') }}"
                   class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">
                    انصراف
                </a>
                <button type="submit" form="delete-page-form"
                        class="w-full text-red-500 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                    حذف صفحه
                </button>
            </div>

            {{-- وضعیت و تنظیمات --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">تنظیمات</h3>

                <div>
                    <label class="block text-xs text-gray-500 mb-1">وضعیت</label>
                    <select name="status"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="draft"     {{ old('status', $page->status) === 'draft'     ? 'selected' : '' }}>پیش‌نویس</option>
                        <option value="published" {{ old('status', $page->status) === 'published' ? 'selected' : '' }}>منتشرشده</option>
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
                            <option value="{{ $tpl }}" {{ old('template', $page->template ?? 'default') === $tpl ? 'selected' : '' }}>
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
                    <input type="number" name="order_column" value="{{ old('order_column', $page->order_column ?? 0) }}"
                           min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            {{-- تصویر شاخص (سئو فاز ۲، ۲۰۲۶-۱۱-۰۹): og:image و JSON-LD برگه — همان باکس فرم نوشته --}}
            @php $pgFeatured = old('featured_image', $page->featured_image); @endphp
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

{{-- فرم حذف — خارج از فرم ویرایش تا nested form نشود --}}
<form id="delete-page-form" method="POST" action="{{ route('admin.pages.destroy', $page) }}"
      onsubmit="return confirm('صفحه «{{ $page->title }}» حذف شود؟')">
    @csrf @method('DELETE')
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
