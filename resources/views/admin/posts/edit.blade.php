@extends('admin.layouts.app')

@section('title', 'ویرایش: ' . $post->title)
@section('page-title', 'ویرایش پست')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.css">
<script src="https://cdn.jsdelivr.net/npm/jodit@3.24.6/build/jodit.min.js"></script>
@include('admin.partials._editor-content-css', ['editorForPost' => true])
@endpush

@section('content')

<div class="flex items-center justify-between mb-4">
    <div class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('admin.posts.index') }}" class="hover:text-blue-600">پست‌ها</a>
        <span>/</span>
        <span class="text-gray-700 truncate max-w-xs">{{ $post->title }}</span>
    </div>
    <div class="flex items-center gap-2">
        {{-- دکمه ویرایش با آرت‌منتور --}}
        {{-- محافظ Route::has: ماژول می‌تواند فعال باشد ولی روت‌هایش ثبت نشده باشند ⇒ route() پرت می‌کند (۲۰۲۶-۱۱-۱۶) --}}
        @if(module_active('art-mentor') && \Illuminate\Support\Facades\Route::has('post-builder.edit'))
        <a href="{{ route('post-builder.edit', $post) }}" target="_blank"
           class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/>
            </svg>
            ویرایش با آرت‌منتور
        </a>
        @endif
        @if($post->status === 'published')
            <a href="{{ route('blog.show', $post->slug) }}" target="_blank"
               class="text-sm text-gray-500 hover:text-blue-600 flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
                مشاهده
            </a>
        @endif
        @if($post->status !== 'published')
            <form method="POST" action="{{ route('admin.posts.publish', $post) }}">
                @csrf
                <button type="submit"
                        class="text-sm bg-green-600 hover:bg-green-700 text-white px-3 py-1.5 rounded-lg transition">
                    انتشار سریع
                </button>
            </form>
        @endif
    </div>
</div>

{{-- فرم مستقل حذف پست — عمداً بیرون از postForm است چون HTML اجازه‌ی
     تودرتو کردن <form> را نمی‌دهد؛ دکمه‌ی «حذف پست» پایین‌تر این فرم را با
     document.getElementById('deletePostForm').submit() صدا می‌زند. --}}
<form id="deletePostForm" method="POST" action="{{ route('admin.posts.destroy', $post) }}" class="hidden">
    @csrf
    @method('DELETE')
</form>

<form method="POST" action="{{ route('admin.posts.update', $post) }}" enctype="multipart/form-data" id="postForm">
    @csrf @method('PUT')

    <div class="flex gap-5 items-start">

        {{-- ============ ستون اصلی ============ --}}
        <div class="flex-1 space-y-4">

            {{-- عنوان --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <input type="text" name="title" value="{{ old('title', $post->title) }}"
                       placeholder="عنوان پست..."
                       class="w-full text-xl font-semibold border-0 outline-none placeholder-gray-300 text-gray-800 bg-transparent"
                       required>
                @error('title')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- اسلاگ --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">اسلاگ (آدرس)</label>
                <input type="text" name="slug" value="{{ old('slug', $post->slug) }}" dir="ltr"
                       oninput="this.value = this.value.replace(/\s+/g, '-')"
                       class="w-full text-sm font-mono border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 text-left"
                       required>
                <p class="text-xs text-gray-400 mt-1">می‌تواند فارسی یا انگلیسی باشد؛ فاصله‌ها خودکار به خط تیره تبدیل می‌شوند. تغییر آن آدرس صفحه‌ی منتشرشده را هم عوض می‌کند.</p>
                @error('slug')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- خلاصه --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">چکیده</label>
                <textarea name="excerpt" rows="2"
                          class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('excerpt', $post->excerpt) }}</textarea>
            </div>

            {{-- ویرایشگر --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">محتوا</label>
                <textarea name="content" id="content">{{ old('content', $post->content) }}</textarea>
                @error('content')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- SEO — ماژول سئو فعال ⇒ جعبه‌ی سئوی ماژول (تب‌دار، امتیاز، تحلیل)؛ وگرنه کارت پایه‌ی هسته (۲۰۲۶-۱۱-۰۹) --}}
            {{-- زبان‌ها و ترجمه‌ها — ماژول چندزبانگی (translation) --}}
            @if(module_active('translation') && view()->exists('translation::metabox'))
                @include('translation::metabox', ['model' => $post, 'type' => 'post'])
            @endif

            @if(module_active('seo') && view()->exists('seo::metabox'))
                @include('seo::metabox', ['model' => $post, 'type' => 'post'])
            @else
            {{-- SEO --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">تنظیمات SEO</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">عنوان SEO
                            <span id="metaTitleCount" class="text-gray-400 mr-1">{{ strlen(old('meta_title', $post->meta_title ?? '')) }}/60</span>
                        </label>
                        <input type="text" name="meta_title"
                               value="{{ old('meta_title', $post->meta_title) }}"
                               maxlength="60" id="metaTitle"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">توضیحات SEO
                            <span id="metaDescCount" class="text-gray-400 mr-1">{{ strlen(old('meta_description', $post->meta_description ?? '')) }}/160</span>
                        </label>
                        <textarea name="meta_description" rows="2" maxlength="160" id="metaDesc"
                                  class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('meta_description', $post->meta_description) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">کلمات کلیدی</label>
                        <input type="text" name="meta_keywords"
                               value="{{ old('meta_keywords', $post->meta_keywords) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>
            @endif

            {{-- اطلاعات پست --}}
            <div class="bg-gray-50 rounded-xl border border-gray-100 p-4 text-xs text-gray-500 flex flex-wrap gap-4">
                <span>ایجاد: {{ $post->created_at->format('Y/m/d H:i') }}</span>
                <span>آخرین ویرایش: {{ \App\Support\JalaliDate::format($post->updated_at) }} {{ \App\Support\JalaliDate::faDigits($post->updated_at->format('H:i')) }}</span>
                <span>بازدید: {{ number_format($post->view_count) }}</span>
                <span>زمان خواندن: {{ $post->reading_time }}</span>
            </div>

        </div>

        {{-- ============ سایدبار راست ============ --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- دکمه‌های ذخیره --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره تغییرات
                </button>
                <a href="{{ route('admin.posts.index') }}"
                   class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">
                    انصراف
                </a>
                <button type="button"
                        onclick="if(confirm('پست حذف شود؟')) document.getElementById('deletePostForm').submit()"
                        class="w-full text-red-500 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                    حذف پست
                </button>
            </div>

            {{-- وضعیت --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700">وضعیت انتشار</h3>
                <select name="status" id="statusSelect"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="draft"      {{ old('status', $post->status) === 'draft'      ? 'selected' : '' }}>پیش‌نویس</option>
                    <option value="published"  {{ old('status', $post->status) === 'published'  ? 'selected' : '' }}>منتشرشده</option>
                    <option value="scheduled"  {{ old('status', $post->status) === 'scheduled'  ? 'selected' : '' }}>زمان‌بندی</option>
                    <option value="archived"   {{ old('status', $post->status) === 'archived'   ? 'selected' : '' }}>آرشیو</option>
                </select>

                {{-- ۲۰۲۶-۱۱-۱۶ — تاریخ انتشار قابل ویرایش. جدا از «تاریخ زمان‌بندی» است:
                     آن یکی فقط برای حالت «زمان‌بندی‌شده» و باید در آینده باشد؛ این یکی تاریخی
                     است که روی سایت نشان داده می‌شود و می‌تواند گذشته باشد. خالی گذاشتنش
                     تاریخ فعلی را دست‌نخورده نگه می‌دارد (در کنترلر). --}}
                <div>
                    <label class="block text-xs text-gray-500 mb-1">تاریخ انتشار</label>
                    <input type="datetime-local" name="published_at"
                           value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 @error('published_at') border-red-400 @enderror">
                    @error('published_at')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    <p class="text-[11px] text-gray-400 mt-1">
                        شمسی روی سایت: {{ $post->published_at ? \App\Support\JalaliDate::format($post->published_at) : '—' }}
                        · آخرین به‌روزرسانی: {{ $post->updated_at ? \App\Support\JalaliDate::format($post->updated_at) : '—' }}
                    </p>
                </div>

                <div id="scheduledAtRow" class="{{ old('status', $post->status) === 'scheduled' ? '' : 'hidden' }}">
                    <label class="block text-xs text-gray-500 mb-1">تاریخ انتشار</label>
                    <input type="datetime-local" name="scheduled_at"
                           value="{{ old('scheduled_at', $post->scheduled_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1"
                           class="w-4 h-4 text-blue-600 rounded border-gray-300"
                           {{ old('is_featured', $post->is_featured) ? 'checked' : '' }}>
                    <span class="text-sm text-gray-700">پست ویژه</span>
                </label>

                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_commentable" value="1"
                           class="w-4 h-4 text-blue-600 rounded border-gray-300"
                           {{ old('is_commentable', $post->is_commentable) ? 'checked' : '' }}>
                    <span class="text-sm text-gray-700">اجازه کامنت</span>
                </label>
            </div>

            {{-- تصویر شاخص --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تصویر شاخص</h3>
                <div id="imagePreview"
                     class="w-full h-36 border-2 border-dashed border-gray-200 rounded-lg flex items-center justify-center mb-2 overflow-hidden cursor-pointer hover:border-blue-400 transition"
                     onclick="window.openMediaPicker({ folder: 'posts', onSelect: setFeaturedImage })">
                    @if($post->featured_image)
                        <img id="previewImg" src="{{ Storage::url($post->featured_image) }}"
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
                <input type="hidden" name="featured_image" id="featured_image" value="{{ old('featured_image', $post->featured_image) }}">
            </div>

            @include('admin.posts._author_select', ['selectedAuthor' => $post->user_id])

            {{-- دسته‌بندی --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">دسته‌بندی</h3>
                <select name="category_id"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">انتخاب دسته‌بندی</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}"
                                {{ old('category_id', $post->category_id) == $cat->id ? 'selected' : '' }}>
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
                                   {{ in_array($tag->id, old('tags', $selectedTags)) ? 'checked' : '' }}>
                            <span class="text-xs text-gray-700">{{ $tag->name }}</span>
                            @if($tag->color)
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $tag->color }}"></span>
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

document.getElementById('statusSelect').addEventListener('change', function () {
    document.getElementById('scheduledAtRow').classList.toggle('hidden', this.value !== 'scheduled');
});

const metaTitle = document.getElementById('metaTitle');
const metaDesc  = document.getElementById('metaDesc');
document.getElementById('metaTitleCount') && metaTitle.addEventListener('input', () => document.getElementById('metaTitleCount').textContent = metaTitle.value.length + '/60');
document.getElementById('metaDescCount') && metaDesc.addEventListener('input',  () => document.getElementById('metaDescCount').textContent  = metaDesc.value.length  + '/160');
</script>
@endpush
