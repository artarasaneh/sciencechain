@extends('frontend.layouts.app')

@section('content')

{{-- =================== HERO =================== --}}
<section class="bg-gradient-to-bl from-blue-700 to-blue-900 text-white py-20 px-4">
    <div class="max-w-4xl mx-auto text-center">
        <h1 class="text-3xl md:text-5xl font-bold leading-tight mb-5">
            {{ app(\App\Services\SettingService::class)->get('site_name', config('app.name')) }}
        </h1>
        <p class="text-blue-100 text-lg mb-8 max-w-xl mx-auto">
            {{ app(\App\Services\SettingService::class)->get('site_description', 'مطالب، مقالات و آموزش‌های تخصصی') }}
        </p>
        <form action="{{ route('search') }}" method="GET" class="flex gap-2 max-w-md mx-auto">
            <input type="text" name="q" placeholder="دنبال چه مطلبی می‌گردید؟"
                   class="flex-1 rounded-xl px-4 py-3 text-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
            <button type="submit"
                    class="bg-white text-blue-700 font-semibold px-5 py-3 rounded-xl text-sm hover:bg-blue-50 transition">
                جستجو
            </button>
        </form>
    </div>
</section>

<div class="max-w-6xl mx-auto px-4 py-12">

    {{-- =================== آخرین پست‌ها =================== --}}
    <section class="mb-14">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                <span class="w-1 h-6 bg-blue-600 rounded-full inline-block"></span>
                آخرین مطالب
            </h2>
            <a href="{{ route('blog.index') }}" class="text-sm text-blue-600 hover:underline">همه مطالب ←</a>
        </div>

        @if($latestPosts->isEmpty())
            <p class="text-gray-400 text-sm text-center py-10">مطلبی منتشر نشده است.</p>
        @else
            {{-- اولین پست بزرگ --}}
            @php($featured = $latestPosts->first())
            <div class="grid grid-cols-1 lg:grid-cols-5 gap-5 mb-5">
                <a href="{{ route('blog.show', $featured->slug) }}"
                   class="lg:col-span-3 group relative rounded-2xl overflow-hidden block bg-gray-800 h-72">
                    @if($featured->featured_image)
                        <img src="{{ Storage::url($featured->featured_image) }}"
                             alt="{{ $featured->title }}"
                             class="w-full h-full object-cover opacity-75 group-hover:opacity-90 group-hover:scale-105 transition duration-300">
                    @else
                        <div class="w-full h-full bg-gradient-to-br from-blue-600 to-blue-900"></div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent flex flex-col justify-end p-5">
                        @if($featured->category)
                            <span class="text-xs text-blue-300 font-medium mb-1">{{ $featured->category->name }}</span>
                        @endif
                        <h3 class="text-white font-bold text-lg leading-snug line-clamp-2">{{ $featured->title }}</h3>
                        <p class="text-gray-300 text-xs mt-2">{{ $featured->published_at?->diffForHumans() }}</p>
                    </div>
                </a>

                {{-- ۲ پست بعدی --}}
                <div class="lg:col-span-2 flex flex-col gap-5">
                    @foreach($latestPosts->skip(1)->take(2) as $post)
                        <a href="{{ route('blog.show', $post->slug) }}"
                           class="group flex gap-3 bg-white rounded-xl border border-gray-100 p-3 hover:shadow-md transition overflow-hidden">
                            @if($post->featured_image)
                                <img src="{{ Storage::url($post->featured_image) }}" alt=""
                                     class="w-20 h-20 rounded-lg object-cover flex-shrink-0 group-hover:scale-105 transition duration-300">
                            @else
                                <div class="w-20 h-20 rounded-lg bg-blue-50 flex-shrink-0 flex items-center justify-center">
                                    <svg class="w-7 h-7 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                            @endif
                            <div class="flex-1 min-w-0">
                                @if($post->category)
                                    <span class="text-xs text-blue-500 font-medium">{{ $post->category->name }}</span>
                                @endif
                                <h3 class="text-sm font-semibold text-gray-800 mt-0.5 line-clamp-2 group-hover:text-blue-600 transition">
                                    {{ $post->title }}
                                </h3>
                                <p class="text-xs text-gray-400 mt-1">{{ $post->published_at?->diffForHumans() }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- بقیه پست‌ها --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($latestPosts->skip(3) as $post)
                    <article class="bg-white rounded-xl border border-gray-100 overflow-hidden hover:shadow-md transition group">
                        <a href="{{ route('blog.show', $post->slug) }}" class="block overflow-hidden h-40">
                            @if($post->featured_image)
                                <img src="{{ Storage::url($post->featured_image) }}" alt="{{ $post->title }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                    <svg class="w-10 h-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                            @endif
                        </a>
                        <div class="p-4">
                            @if($post->category)
                                <a href="{{ route('category.show', $post->category->slug) }}"
                                   class="text-xs text-blue-500 font-medium">{{ $post->category->name }}</a>
                            @endif
                            <h3 class="text-sm font-semibold text-gray-800 mt-1 mb-2 line-clamp-2">
                                <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-blue-600 transition">
                                    {{ $post->title }}
                                </a>
                            </h3>
                            <div class="flex items-center justify-between text-xs text-gray-400">
                                <span>{{ $post->user?->display_name ?? $post->user?->name }}</span>
                                <span>{{ $post->published_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- =================== پست‌های محبوب + دسته‌بندی =================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        {{-- پست‌های پربازدید --}}
        <section class="lg:col-span-2">
            <h2 class="text-xl font-bold text-gray-800 mb-5 flex items-center gap-2">
                <span class="w-1 h-6 bg-orange-500 rounded-full inline-block"></span>
                پربازدیدترین مطالب
            </h2>
            <div class="space-y-3">
                @foreach($popularPosts as $i => $post)
                    <div class="flex items-center gap-4 bg-white rounded-xl border border-gray-100 p-3 hover:shadow-sm transition">
                        <span class="flex-shrink-0 w-9 h-9 rounded-xl font-bold text-sm flex items-center justify-center
                                     {{ $i === 0 ? 'bg-orange-500 text-white' : ($i === 1 ? 'bg-orange-100 text-orange-600' : 'bg-gray-100 text-gray-500') }}">
                            {{ $i + 1 }}
                        </span>
                        @if($post->featured_image)
                            <img src="{{ Storage::url($post->featured_image) }}" alt=""
                                 class="w-12 h-12 rounded-lg object-cover flex-shrink-0">
                        @endif
                        <div class="flex-1 min-w-0">
                            <a href="{{ route('blog.show', $post->slug) }}"
                               class="text-sm font-medium text-gray-800 hover:text-blue-600 transition line-clamp-1">
                                {{ $post->title }}
                            </a>
                            <p class="text-xs text-gray-400 mt-0.5">{{ number_format($post->view_count) }} بازدید</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- دسته‌بندی‌ها --}}
        <section>
            <h2 class="text-xl font-bold text-gray-800 mb-5 flex items-center gap-2">
                <span class="w-1 h-6 bg-green-500 rounded-full inline-block"></span>
                دسته‌بندی‌ها
            </h2>
            <div class="bg-white rounded-xl border border-gray-100 divide-y divide-gray-50 overflow-hidden shadow-sm">
                @forelse($topCategories as $category)
                    <a href="{{ route('category.show', $category->slug) }}"
                       class="flex items-center justify-between px-4 py-3 hover:bg-blue-50 transition group">
                        <span class="text-sm text-gray-700 group-hover:text-blue-600 transition">{{ $category->name }}</span>
                        <span class="text-xs bg-gray-100 text-gray-500 px-2.5 py-1 rounded-full font-medium group-hover:bg-blue-100 group-hover:text-blue-600 transition">
                            {{ $category->posts_count }}
                        </span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-sm text-gray-400 text-center">دسته‌بندی‌ای یافت نشد</p>
                @endforelse
                <a href="{{ route('blog.index') }}"
                   class="block px-4 py-3 text-center text-sm text-blue-600 hover:bg-blue-50 transition font-medium">
                    مشاهده همه ←
                </a>
            </div>
        </section>

    </div>
</div>

@endsection
