@extends('frontend.layouts.app')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-10">

    <div class="flex flex-col lg:flex-row gap-8">

        {{-- =================== MAIN =================== --}}
        <div class="flex-1 min-w-0">

            {{-- Header --}}
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-xl font-bold text-gray-800">وبلاگ</h1>
                <span class="text-sm text-gray-400">{{ $posts->total() }} مطلب</span>
            </div>

            {{-- لیست پست‌ها --}}
            @forelse($posts as $post)
                <article class="bg-white rounded-xl border border-gray-100 mb-5 overflow-hidden hover:shadow-md transition group">
                    <div class="flex flex-col sm:flex-row gap-0">
                        {{-- تصویر --}}
                        @if($post->featured_image)
                            <a href="{{ route('blog.show', $post->slug) }}"
                               class="sm:w-52 flex-shrink-0 overflow-hidden">
                                <img src="{{ Storage::url($post->featured_image) }}" alt="{{ $post->title }}"
                                     class="w-full h-44 sm:h-full object-cover group-hover:scale-105 transition duration-300">
                            </a>
                        @endif
                        <div class="p-5 flex flex-col justify-between flex-1 min-w-0">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap mb-2">
                                    @if($post->category)
                                        <a href="{{ route('category.show', $post->category->slug) }}"
                                           class="text-xs font-medium text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full hover:bg-blue-100 transition">
                                            {{ $post->category->name }}
                                        </a>
                                    @endif
                                    @if($post->is_featured)
                                        <span class="text-xs font-medium text-yellow-700 bg-yellow-50 px-2 py-0.5 rounded-full">ویژه</span>
                                    @endif
                                </div>
                                <h2 class="text-base font-bold text-gray-800 mb-2 line-clamp-2">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-blue-600 transition">
                                        {{ $post->title }}
                                    </a>
                                </h2>
                                @if($post->excerpt)
                                    <p class="text-sm text-gray-500 line-clamp-2 leading-relaxed">{{ $post->excerpt }}</p>
                                @endif
                            </div>
                            <div class="flex items-center justify-between mt-4 pt-3 border-t border-gray-50">
                                <div class="flex items-center gap-2">
                                    <img src="{{ $post->user?->avatar_url }}" alt=""
                                         class="w-6 h-6 rounded-full object-cover">
                                    <span class="text-xs text-gray-500">{{ $post->user?->display_name ?? $post->user?->name }}</span>
                                </div>
                                <div class="flex items-center gap-3 text-xs text-gray-400">
                                    <span>{{ $post->published_at?->diffForHumans() }}</span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        {{ number_format($post->view_count) }}
                                    </span>
                                    <span>{{ $post->reading_time }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="text-center py-16 text-gray-400">
                    <svg class="w-14 h-14 mx-auto mb-3 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <p>مطلبی یافت نشد.</p>
                </div>
            @endforelse

            {{-- Pagination --}}
            @if($posts->hasPages())
                <div class="mt-6">{{ $posts->links() }}</div>
            @endif
        </div>

        {{-- =================== SIDEBAR =================== --}}
        <aside class="w-full lg:w-72 flex-shrink-0 space-y-6">

            {{-- جستجو --}}
            <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm">
                <form action="{{ route('search') }}" method="GET">
                    <div class="relative">
                        <input type="text" name="q" value="{{ request('q') }}"
                               placeholder="جستجو در مطالب..."
                               class="w-full border border-gray-200 rounded-lg pr-3 pl-9 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" class="absolute left-2.5 top-2.5 text-gray-400 hover:text-blue-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>

            {{-- دسته‌بندی‌ها --}}
            @php($sidebarCategories = \App\Models\Category::active()->withCount('posts')->orderBy('order_column')->get())
            @if($sidebarCategories->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                    <h3 class="px-4 py-3 font-semibold text-sm text-gray-800 border-b border-gray-100">دسته‌بندی‌ها</h3>
                    <div class="divide-y divide-gray-50">
                        @foreach($sidebarCategories as $cat)
                            <a href="{{ route('category.show', $cat->slug) }}"
                               class="flex items-center justify-between px-4 py-2.5 text-sm hover:bg-gray-50 transition group">
                                <span class="text-gray-700 group-hover:text-blue-600 transition">{{ $cat->name }}</span>
                                <span class="text-xs text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full">{{ $cat->posts_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- تگ‌های محبوب --}}
            @php($sidebarTags = \App\Models\Tag::withCount('posts')->orderByDesc('posts_count')->limit(15)->get())
            @if($sidebarTags->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm">
                    <h3 class="font-semibold text-sm text-gray-800 mb-3">برچسب‌ها</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach($sidebarTags as $tag)
                            <a href="{{ route('tag.show', $tag->slug) }}"
                               class="text-xs px-2.5 py-1 rounded-full border border-gray-200 text-gray-600 hover:bg-blue-50 hover:border-blue-200 hover:text-blue-600 transition"
                               @if($tag->color) style="border-color:{{ $tag->color }};color:{{ $tag->color }}" @endif>
                                #{{ $tag->name }}
                                <span class="text-gray-400">({{ $tag->posts_count }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- پست‌های محبوب --}}
            @php($popularPosts = app(\App\Repositories\Contracts\PostRepositoryInterface::class)->getPopular(5))
            @if($popularPosts->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                    <h3 class="px-4 py-3 font-semibold text-sm text-gray-800 border-b border-gray-100">پربازدیدترین</h3>
                    <div class="divide-y divide-gray-50">
                        @foreach($popularPosts as $i => $popular)
                            <a href="{{ route('blog.show', $popular->slug) }}"
                               class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 transition group">
                                <span class="flex-shrink-0 w-5 h-5 rounded-full text-xs font-bold flex items-center justify-center mt-0.5
                                             {{ $i === 0 ? 'bg-orange-100 text-orange-600' : 'bg-gray-100 text-gray-500' }}">
                                    {{ $i + 1 }}
                                </span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-gray-700 group-hover:text-blue-600 transition line-clamp-2">
                                        {{ $popular->title }}
                                    </p>
                                    <p class="text-xs text-gray-400 mt-0.5">{{ number_format($popular->view_count) }} بازدید</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

        </aside>
    </div>
</div>
@endsection
