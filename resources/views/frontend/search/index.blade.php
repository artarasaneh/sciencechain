@extends('frontend.layouts.app')

@section('page-content')
<div class="max-w-4xl mx-auto px-4 py-10">

    {{-- فرم جستجو --}}
    <div class="mb-8">
        <form action="{{ route('search') }}" method="GET">
            <div class="flex gap-2">
                <input type="text" name="q" value="{{ $keyword }}"
                       placeholder="دنبال چه مطلبی می‌گردید؟" autofocus
                       class="flex-1 border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-xl text-sm font-medium transition">
                    جستجو
                </button>
            </div>
        </form>
    </div>

    @if($keyword && mb_strlen($keyword) < 2)
        {{-- عبارت کوتاه --}}
        <div class="text-center py-14">
            <p class="text-gray-500 text-sm">عبارت جستجو باید حداقل ۲ کاراکتر باشد.</p>
        </div>

    @elseif($posts !== null && $keyword)
        {{-- هدر نتایج --}}
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-lg font-bold text-gray-800">
                نتایج جستجو برای:
                <span class="text-blue-600">«{{ $keyword }}»</span>
            </h1>
            <span class="text-sm text-gray-400">{{ $posts->total() }} نتیجه</span>
        </div>

        @if($posts->isEmpty())
            <div class="text-center py-16">
                <svg class="w-16 h-16 mx-auto mb-4 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <p class="text-gray-600 font-medium">نتیجه‌ای برای «{{ $keyword }}» یافت نشد.</p>
                <p class="text-sm text-gray-400 mt-1">کلمه دیگری امتحان کنید یا از کلمات کلی‌تر استفاده کنید.</p>
                <a href="{{ route('blog.index') }}" class="mt-4 inline-block text-sm text-blue-600 hover:underline">
                    مشاهده همه مطالب ←
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach($posts as $post)
                    <article class="bg-white rounded-xl border border-gray-100 p-5 hover:shadow-md transition group">
                        <div class="flex gap-4">
                            @if($post->featured_image)
                                <a href="{{ route('blog.show', $post->slug) }}" class="flex-shrink-0">
                                    <img src="{{ Storage::url($post->featured_image) }}" alt=""
                                         class="w-24 h-24 rounded-xl object-cover group-hover:scale-105 transition duration-300">
                                </a>
                            @endif
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap mb-1.5">
                                    @if($post->category)
                                        <a href="{{ route('category.show', $post->category->slug) }}"
                                           class="text-xs font-medium text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full">
                                            {{ $post->category->name }}
                                        </a>
                                    @endif
                                </div>
                                <h2 class="text-base font-bold text-gray-800 mb-2 line-clamp-1">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-blue-600 transition">
                                        {!! \App\Http\Controllers\Front\SearchController::highlight($post->title, $keyword) !!}
                                    </a>
                                </h2>
                                @if($post->excerpt)
                                    <p class="text-sm text-gray-500 line-clamp-2 leading-relaxed">
                                        {!! \App\Http\Controllers\Front\SearchController::highlight($post->excerpt, $keyword) !!}
                                    </p>
                                @endif
                                <div class="flex items-center gap-3 mt-3 text-xs text-gray-400 flex-wrap">
                                    <span>{{ $post->user?->display_name ?? $post->user?->name }}</span>
                                    <span>{{ $post->published_at?->diffForHumans() }}</span>
                                    <span>{{ $post->reading_time }}</span>
                                    <span class="flex items-center gap-0.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        {{ number_format($post->view_count) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Pagination --}}
            @if($posts->hasPages())
                <div class="mt-6">{{ $posts->appends(['q' => $keyword])->links() }}</div>
            @endif
        @endif

    @else
        {{-- حالت اولیه --}}
        <div class="text-center py-16 text-gray-400">
            <svg class="w-20 h-20 mx-auto mb-4 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <p class="text-base font-medium text-gray-500">جستجو در مطالب سایت</p>
            <p class="text-sm mt-1">عبارت مورد نظر را در کادر بالا وارد کنید.</p>
        </div>
    @endif

</div>
@endsection
