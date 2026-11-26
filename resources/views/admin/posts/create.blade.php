@extends('admin.layouts.app')

@section('title', 'پست جدید')
@section('page-title', 'پست جدید')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.css">
<script src="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.js"></script>
@include('admin.partials._editor-content-css', ['editorForPost' => true])
@endpush

@section('content')

<form method="POST" action="{{ route('admin.posts.store') }}" enctype="multipart/form-data" id="postForm">
    @csrf

    <div class="flex gap-5 items-start">

        {{-- ============ ستون اصلی ============ --}}
        <div class="flex-1 space-y-4">

            {{-- عنوان --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <input type="text" name="title" value="{{ old('title') }}"
                       placeholder="عنوان پست را بنویسید..."
                       class="w-full text-xl font-semibold border-0 outline-none placeholder-gray-300 text-gray-800 bg-transparent"
                       required>
                @error('title')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- اسلاگ --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">اسلاگ (آدرس)</label>
                <input type="text" name="slug" value="{{ old('slug') }}" dir="ltr"
                       placeholder="خالی بگذارید تا خودکار از عنوان ساخته شود..."
                       oninput="this.value = this.value.replace(/\s+/g, '-')"
                       class="w-full text-sm font-mono border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 text-left">
                <p class="text-xs text-gray-400 mt-1">می‌تواند فارسی یا انگلیسی باشد؛ فاصله‌ها خودکار به خط تیره تبدیل می‌شوند.</p>
                @error('slug')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- خلاصه --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">چکیده</label>
                <textarea name="excerpt" rows="2"
                          placeholder="خلاصه‌ای کوتاه از پست (اختیاری)..."
                          class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('excerpt') }}</textarea>
            </div>

            {{-- ویرایشگر محتوا — 🐛 ۲۰۲۶-۱۱-۱۹: سوییچ ماژول سئو (52d55c18) به‌اشتباه دور همین کارت بود ⇒ با ماژول سئوی فعال
                 فرم «پست جدید» اصلاً جعبه‌ی محتوا نداشت (و کارت پایه‌ی SEO هم کنار جعبه‌ی ماژول تکراری می‌آمد). --}}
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
                @include('translation::metabox', ['model' => null, 'type' => 'post'])
            @endif

            @if(module_active('seo') && view()->exists('seo::metabox'))
                @include('seo::metabox', ['model' => null, 'type' => 'post'])
            @else
            {{-- تنظیمات SEO --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    تنظیمات SEO
                </h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">عنوان SEO
                            <span id="metaTitleCount" class="text-gray-400 mr-1">0/60</span>
                        </label>
                        <input type="text" name="meta_title" value="{{ old('meta_title') }}"
                               maxlength="60" id="metaTitle"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">توضیحات SEO
                            <span id="metaDescCount" class="text-gray-400 mr-1">0/160</span>
                        </label>
                        <textarea name="meta_description" rows="2" maxlength="160" id="metaDesc"
                                  class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('meta_description') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">کلمات کلیدی</label>
                        <input type="text" name="meta_keywords" value="{{ old('meta_keywords') }}"
                               placeholder="جدا شده با ویرگول"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>
            @endif

        </div>

        {{-- ============ سایدبار راست ============ --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- دکمه‌های انتشار --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <div class="flex gap-2">
                    <button type="submit" name="_save" value="draft"
                            class="flex-1 border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">
                        ذخیره پیش‌نویس
                    </button>
                    <button type="submit" name="_save" value="published"
                            onclick="document.querySelector('[name=status]').value='published'"
                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2 rounded-lg transition">
                        انتشار
                    </button>
                </div>
            </div>

            {{-- وضعیت انتشار --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">وضعیت انتشار</h3>

                <div>
                    <label class="block text-xs text-gray-500 mb-1">وضعیت</label>
                    <select name="status" id="statusSelect"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>پیش‌نویس</option>
                        <option value="published" {{ old('status') === 'published' ? 'selected' : '' }}>منتشرشده</option>
                        <option value="scheduled" {{ old('status') === 'scheduled' ? 'selected' : '' }}>زمان‌بندی</option>
                        <option value="archived" {{ old('status') === 'archived' ? 'selected' : '' }}>آرشیو</option>
                    </select>
                </div>

                <div id="scheduledAtRow" class="{{ old('status') === 'scheduled' ? '' : 'hidden' }}">
                    <label class="block text-xs text-gray-500 mb-1">تاریخ انتشار</label>
                    <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="is_featured" value="1"
                           class="w-4 h-4 text-blue-600 rounded border-gray-300"
                           {{ old('is_featured') ? 'checked' : '' }}>
                    <span class="text-sm text-gray-700">پست ویژه</span>
                </label>

                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="is_commentable" value="1"
                           class="w-4 h-4 text-blue-600 rounded border-gray-300"
                           {{ old('is_commentable', true) ? 'checked' : '' }}>
                    <span class="text-sm text-gray-700">اجازه کامنت</span>
                </label>
            </div>

            {{-- تصویر شاخص --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تصویر شاخص</h3>
                <div id="imagePreview"
                     class="w-full h-36 border-2 border-dashed border-gray-200 rounded-lg flex items-center justify-center mb-2 overflow-hidden cursor-pointer hover:border-blue-400 transition"
                     onclick="window.openMediaPicker({ folder: 'posts', onSelect: setFeaturedImage })">
                    <div id="imagePlaceholder" class="text-center">
                        <svg class="w-8 h-8 text-gray-300 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <p class="text-xs text-gray-400">برای انتخاب از رسانه کلیک کنید</p>
                    </div>
                    <img id="previewImg" src="" alt="" class="hidden w-full h-full object-cover">
                </div>
                <input type="hidden" name="featured_image" id="featured_image" value="{{ old('featured_image') }}">
                @error('featured_image')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            @include('admin.posts._author_select', ['selectedAuthor' => auth()->id()])

            {{-- دسته‌بندی --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">دسته‌بندی</h3>
                <select name="category_id"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">انتخاب دسته‌بندی</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- برچسب‌ها --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">برچسب‌ها</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($tags as $tag)
                        <label class="flex items-center gap-1.5 cursor-pointer select-none">
                            <input type="checkbox" name="tags[]" value="{{ $tag->id }}"
                                   class="w-3.5 h-3.5 text-blue-600 rounded border-gray-300"
                                   {{ in_array($tag->id, old('tags', [])) ? 'checked' : '' }}>
                            <span class="text-xs text-gray-700">{{ $tag->name }}</span>
                            @if($tag->color)
                                <span class="w-2 h-2 rounded-full flex-shrink-0"
                                      style="background-color: {{ $tag->color }}"></span>
                            @endif
                        </label>
                    @endforeach
                </div>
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
    height: 450,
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

/** انتخاب تصویر شاخص از پیکر رسانه — فقط پیش‌نمایش و مسیر رو ست می‌کنه، ذخیره‌ی واقعی موقع submit فرمه */
function setFeaturedImage(file) {
    document.getElementById('featured_image').value = file.path;
    document.getElementById('previewImg').src = file.url;
    document.getElementById('previewImg').classList.remove('hidden');
    document.getElementById('imagePlaceholder').classList.add('hidden');
}

// وضعیت scheduled
document.getElementById('statusSelect').addEventListener('change', function () {
    document.getElementById('scheduledAtRow').classList.toggle('hidden', this.value !== 'scheduled');
});

// شمارنده SEO
const metaTitle = document.getElementById('metaTitle');
const metaDesc = document.getElementById('metaDesc');
document.getElementById('metaTitleCount') && metaTitle.addEventListener('input', () => document.getElementById('metaTitleCount').textContent = metaTitle.value.length + '/60');
document.getElementById('metaDescCount') && metaDesc.addEventListener('input', () => document.getElementById('metaDescCount').textContent = metaDesc.value.length + '/160');
</script>
@endpush
