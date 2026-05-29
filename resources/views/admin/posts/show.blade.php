@extends('admin.layouts.app')

@section('title', $post->title)
@section('page-title', 'جزئیات پست')

@section('content')

{{-- نوار بالا: breadcrumb + دکمه‌های عملیات --}}
<div class="flex items-center justify-between mb-5">
    <div class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('admin.posts.index') }}" class="hover:text-blue-600">پست‌ها</a>
        <span>/</span>
        <span class="text-gray-700 truncate max-w-xs">{{ $post->title }}</span>
    </div>
    <div class="flex items-center gap-2">
        @if($post->status === 'published')
            <a href="{{ route('blog.show', $post->slug) }}" target="_blank"
               class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-blue-600 border border-gray-200 hover:border-blue-300 px-3 py-1.5 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
                مشاهده در سایت
            </a>
        @endif
        @if($post->status !== 'published')
            <form method="POST" action="{{ route('admin.posts.publish', $post) }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-3 py-1.5 rounded-lg transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M5 13l4 4L19 7"/>
                    </svg>
                    انتشار سریع
                </button>
            </form>
        @endif
        <a href="{{ route('admin.posts.edit', $post) }}"
           class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-3 py-1.5 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
            </svg>
            ویرایش
        </a>
        <form method="POST" action="{{ route('admin.posts.destroy', $post) }}"
              onsubmit="return confirm('پست «{{ $post->title }}» حذف شود؟')">
            @csrf @method('DELETE')
            <button type="submit"
                    class="inline-flex items-center gap-1.5 border border-red-200 hover:bg-red-50 text-red-600 text-sm font-medium px-3 py-1.5 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                حذف
            </button>
        </form>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

    {{-- ستون اصلی --}}
    <div class="xl:col-span-2 space-y-4">

        {{-- عنوان و خلاصه --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h1 class="text-xl font-bold text-gray-900 leading-relaxed mb-3">{{ $post->title }}</h1>
            @if($post->excerpt)
                <p class="text-sm text-gray-500 leading-relaxed border-r-4 border-blue-200 pr-3">
                    {{ $post->excerpt }}
                </p>
            @endif
            <div class="flex flex-wrap gap-2 mt-4 text-xs text-gray-400 font-mono">
                <span>/{{ $post->slug }}</span>
            </div>
        </div>

        {{-- تصویر شاخص --}}
        @if($post->featured_image)
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <img src="{{ Storage::url($post->featured_image) }}" alt="{{ $post->title }}"
                     class="w-full max-h-80 object-cover">
            </div>
        @endif

        {{-- محتوای پست --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-sm font-semibold text-gray-600 mb-4 pb-2 border-b border-gray-100">محتوا</h3>
            <div class="prose prose-sm max-w-none text-gray-700 leading-relaxed [&>*]:text-right"
                 style="direction: rtl">
                {!! $post->content !!}
            </div>
        </div>

        {{-- دیدگاه‌های اخیر --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-700">
                    دیدگاه‌ها
                    @if($post->comments->isNotEmpty())
                        <span class="mr-1 text-xs font-normal text-gray-400">({{ $post->comments->count() }} مورد آخر)</span>
                    @endif
                </h3>
                <a href="{{ route('admin.comments.index', ['post_id' => $post->id]) }}"
                   class="text-xs text-blue-600 hover:underline">مشاهده همه</a>
            </div>

            @forelse($post->comments as $comment)
                <div class="flex items-start gap-3 py-3 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                    <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-sm font-bold text-gray-600 flex-shrink-0">
                        {{ mb_substr($comment->author_name ?? $comment->user?->name ?? '؟', 0, 1) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-sm font-medium text-gray-800">
                                {{ $comment->author_name ?? $comment->user?->name ?? 'مهمان' }}
                            </span>
                            @php
                                $badge = match($comment->status) {
                                    'approved' => 'bg-green-100 text-green-700',
                                    'pending'  => 'bg-yellow-100 text-yellow-700',
                                    'spam'     => 'bg-red-100 text-red-600',
                                    default    => 'bg-gray-100 text-gray-600',
                                };
                                $label = match($comment->status) {
                                    'approved' => 'تأییدشده',
                                    'pending'  => 'در انتظار',
                                    'spam'     => 'اسپم',
                                    default    => $comment->status,
                                };
                            @endphp
                            <span class="text-xs px-1.5 py-0.5 rounded-full {{ $badge }}">{{ $label }}</span>
                            <span class="text-xs text-gray-400 mr-auto">{{ $comment->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-sm text-gray-600 line-clamp-2">{{ $comment->content }}</p>
                    </div>
                    <a href="{{ route('admin.comments.show', $comment) }}"
                       class="text-xs text-blue-600 hover:underline flex-shrink-0">مشاهده</a>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-6">هیچ دیدگاهی ثبت نشده است.</p>
            @endforelse
        </div>

    </div>

    {{-- سایدبار --}}
    <div class="space-y-4">

        {{-- وضعیت و آمار --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
            <h3 class="text-sm font-semibold text-gray-700 mb-1">اطلاعات پست</h3>

            {{-- وضعیت --}}
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500">وضعیت</span>
                @php
                    $statusConfig = match($post->status) {
                        'published' => ['bg-green-100 text-green-700', 'منتشرشده'],
                        'draft'     => ['bg-gray-100 text-gray-600', 'پیش‌نویس'],
                        'scheduled' => ['bg-blue-100 text-blue-700', 'زمان‌بندی'],
                        'archived'  => ['bg-orange-100 text-orange-700', 'آرشیو'],
                        default     => ['bg-gray-100 text-gray-600', $post->status],
                    };
                @endphp
                <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $statusConfig[0] }}">
                    {{ $statusConfig[1] }}
                </span>
            </div>

            {{-- نویسنده --}}
            @if($post->user)
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500">نویسنده</span>
                    <a href="{{ route('admin.users.show', $post->user) }}"
                       class="text-blue-600 hover:underline">{{ $post->user->name }}</a>
                </div>
            @endif

            {{-- دسته‌بندی --}}
            @if($post->category)
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500">دسته‌بندی</span>
                    <a href="{{ route('admin.categories.edit', $post->category) }}"
                       class="text-blue-600 hover:underline">{{ $post->category->name }}</a>
                </div>
            @endif

            {{-- زمان خواندن --}}
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500">زمان مطالعه</span>
                <span class="text-gray-700">{{ $post->reading_time }}</span>
            </div>

            {{-- بازدید --}}
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500">بازدید</span>
                <span class="text-gray-700">{{ number_format($post->view_count) }}</span>
            </div>

            {{-- ویژه --}}
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500">پست ویژه</span>
                <span class="{{ $post->is_featured ? 'text-yellow-600 font-medium' : 'text-gray-400' }}">
                    {{ $post->is_featured ? 'بله' : 'خیر' }}
                </span>
            </div>

            {{-- امکان کامنت --}}
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500">دیدگاه‌ها</span>
                <span class="{{ $post->is_commentable ? 'text-green-600' : 'text-gray-400' }}">
                    {{ $post->is_commentable ? 'باز' : 'بسته' }}
                </span>
            </div>

            {{-- تاریخ انتشار --}}
            @if($post->published_at)
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500">انتشار</span>
                    <span class="text-gray-700 text-xs">{{ $post->published_at->format('Y/m/d H:i') }}</span>
                </div>
            @endif

            {{-- زمان‌بندی --}}
            @if($post->scheduled_at)
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-500">زمان‌بندی</span>
                    <span class="text-blue-600 text-xs">{{ $post->scheduled_at->format('Y/m/d H:i') }}</span>
                </div>
            @endif

            {{-- تاریخ ایجاد --}}
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500">ایجاد</span>
                <span class="text-gray-700 text-xs">{{ $post->created_at->format('Y/m/d') }}</span>
            </div>

            {{-- آخرین ویرایش --}}
            <div class="flex items-center justify-between text-sm">
                <span class="text-gray-500">آخرین ویرایش</span>
                <span class="text-gray-700 text-xs">{{ $post->updated_at->diffForHumans() }}</span>
            </div>
        </div>

        {{-- تگ‌ها --}}
        @if($post->tags->isNotEmpty())
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تگ‌ها</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($post->tags as $tag)
                        <a href="{{ route('admin.tags.edit', $tag) }}"
                           class="text-xs bg-gray-100 hover:bg-blue-50 hover:text-blue-700 text-gray-600 px-2.5 py-1 rounded-full transition">
                            {{ $tag->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- SEO --}}
        @if($post->meta_title || $post->meta_description || $post->meta_keywords)
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
                <h3 class="text-sm font-semibold text-gray-700 mb-1">SEO</h3>
                @if($post->meta_title)
                    <div>
                        <p class="text-xs text-gray-400 mb-1">عنوان متا</p>
                        <p class="text-sm text-gray-700">{{ $post->meta_title }}</p>
                    </div>
                @endif
                @if($post->meta_description)
                    <div>
                        <p class="text-xs text-gray-400 mb-1">توضیحات متا</p>
                        <p class="text-sm text-gray-700 leading-relaxed">{{ $post->meta_description }}</p>
                    </div>
                @endif
                @if($post->meta_keywords)
                    <div>
                        <p class="text-xs text-gray-400 mb-1">کلمات کلیدی</p>
                        <p class="text-sm text-gray-600 font-mono text-xs">{{ $post->meta_keywords }}</p>
                    </div>
                @endif
            </div>
        @endif

        {{-- عملیات سریع --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-2">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">عملیات سریع</h3>
            <a href="{{ route('admin.posts.edit', $post) }}"
               class="block w-full text-center bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2 rounded-lg transition">
                ویرایش پست
            </a>
            @if($post->status !== 'published')
                <form method="POST" action="{{ route('admin.posts.publish', $post) }}">
                    @csrf
                    <button type="submit"
                            class="w-full bg-green-600 hover:bg-green-700 text-white text-sm py-2 rounded-lg transition">
                        انتشار سریع
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.comments.index', ['post_id' => $post->id]) }}"
               class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm py-2 rounded-lg transition">
                مدیریت دیدگاه‌ها
            </a>
            <form method="POST" action="{{ route('admin.posts.destroy', $post) }}"
                  onsubmit="return confirm('پست «{{ $post->title }}» حذف شود؟')">
                @csrf @method('DELETE')
                <button type="submit"
                        class="w-full text-red-500 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                    حذف پست
                </button>
            </form>
        </div>

    </div>

</div>

@endsection
