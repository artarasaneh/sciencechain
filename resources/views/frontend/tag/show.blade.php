@extends('frontend.layouts.app')

@section('page-content')
<div class="max-w-6xl mx-auto px-4 py-10">

    {{-- Breadcrumb --}}
    <nav class="text-xs text-gray-400 mb-6 flex items-center gap-1.5 flex-wrap">
        <a href="{{ route('home') }}" class="hover:text-blue-600">خانه</a>
        <span>/</span>
        <a href="{{ route('blog.index') }}" class="hover:text-blue-600">وبلاگ</a>
        <span>/</span>
        <span class="text-gray-600">#{{ $tag->name }}</span>
    </nav>

    {{-- Header --}}
    <div class="mb-8 flex items-center gap-3">
        <span class="inline-flex items-center gap-2 text-2xl font-bold text-gray-900">
            <span class="w-3 h-3 rounded-full inline-block"
                  style="{{ $tag->color ? 'background-color:' . $tag->color : 'background-color:#6b7280' }}"></span>
            #{{ $tag->name }}
        </span>
        <span class="text-sm text-gray-400">— {{ $posts->total() }} مطلب</span>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">

        {{-- =================== MAIN =================== --}}
        <div class="flex-1 min-w-0">

            @forelse($posts as $post)
                <article class="bg-white rounded-xl border border-gray-100 mb-5 overflow-hidden hover:shadow-md transition group">
                    <div class="flex flex-col sm:flex-row gap-0">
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
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                    <p>هنوز مطلبی با این برچسب وجود ندارد.</p>
                </div>
            @endforelse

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

            {{-- برچسب‌های محبوب --}}
            @php($popularTags = \App\Models\Tag::withCount('posts')->orderByDesc('posts_count')->limit(20)->get())
            @if($popularTags->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm">
                    <h3 class="font-semibold text-sm text-gray-800 mb-3">برچسب‌های محبوب</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach($popularTags as $popularTag)
                            <a href="{{ route('tag.show', $popularTag->slug) }}"
                               class="text-xs px-2.5 py-1 rounded-full border transition
                                      {{ $popularTag->id === $tag->id
                                          ? 'bg-blue-600 border-blue-600 text-white'
                                          : 'border-gray-200 text-gray-600 hover:bg-blue-50 hover:border-blue-200 hover:text-blue-600' }}"
                               @if($popularTag->color && $popularTag->id !== $tag->id)
                                   style="border-color:{{ $popularTag->color }};color:{{ $popularTag->color }}"
                               @endif>
                                #{{ $popularTag->name }}
                                <span class="{{ $popularTag->id === $tag->id ? 'text-blue-200' : 'text-gray-400' }}">({{ $popularTag->posts_count }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

        </aside>
    </div>
</div>
@endsection
