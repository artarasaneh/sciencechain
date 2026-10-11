@extends('frontend.layouts.app')

@section('title', 'وبلاگ | ' . config('app.name'))

@push('head')
    {!! SEOMeta::generate() !!}
    {!! OpenGraph::generate() !!}
@endpush

@push('styles')
<style>
/* تصویر sidebar — مربعی ۷۰×۷۰ */
.widget-posts__image { width: 70px; height: 70px; flex-shrink: 0; overflow: hidden; border-radius: 2px; }
.widget-posts__image img { width: 70px !important; height: 70px !important; object-fit: cover !important; display: block !important; }
/* تصویر کارت مقاله — نسبت ۳:۲ یکسان برای همه */
.post-card__image { overflow: hidden; }
.post-card__image a { display: block; position: relative; padding-bottom: 66.67%; }
.post-card__image img { position: absolute !important; top: 0 !important; left: 0 !important; width: 100% !important; height: 100% !important; object-fit: cover !important; }
</style>
@endpush

@section('page-content')
            <div class="block-header block-header--has-breadcrumb block-header--has-title">
                <div class="container">
                    <div class="block-header__body">
                        <nav class="breadcrumb block-header__breadcrumb" aria-label="breadcrumb">
                            <ol class="breadcrumb__list">
                                <li class="breadcrumb__spaceship-safe-area" role="presentation"></li>
                                <li class="breadcrumb__item breadcrumb__item--parent breadcrumb__item--first">
                                    <a href="{{ route('home') }}" class="breadcrumb__item-link">خانه</a>
                                </li>
                                <li class="breadcrumb__item breadcrumb__item--current breadcrumb__item--last" aria-current="page">
                                    <span class="breadcrumb__item-link">وبلاگ</span>
                                </li>
                                <li class="breadcrumb__title-safe-area" role="presentation"></li>
                            </ol>
                        </nav>
                        <h1 class="block-header__title">وبلاگ</h1>
                    </div>
                </div>
            </div>
            <div class="block blog-view blog-view--layout--grid">
                <div class="container">
                    <div class="blog-view__body">
                        <div class="blog-view__item blog-view__item-sidebar">
                            <div class="card widget widget-search">
                                <form action="{{ route('search') }}" method="GET" class="widget-search__form">
                                    <input class="widget-search__input" type="search" name="q"
                                           value="{{ request('q') }}" placeholder="جستجو در مقالات...">
                                    <button type="submit" class="widget-search__button">
                                        <svg width="20" height="20">
                                            <path d="M19.2,17.8c0,0-0.2,0.5-0.5,0.8c-0.4,0.4-0.9,0.6-0.9,0.6s-0.9,0.7-2.8-1.6c-1.1-1.4-2.2-2.8-3.1-3.9C10.9,14.5,9.5,15,8,15
    c-3.9,0-7-3.1-7-7s3.1-7,7-7s7,3.1,7,7c0,1.5-0.5,2.9-1.3,4c1.1,0.8,2.5,2,4,3.1C20,16.8,19.2,17.8,19.2,17.8z M8,3C5.2,3,3,5.2,3,8
    c0,2.8,2.2,5,5,5c2.8,0,5-2.2,5-5C13,5.2,10.8,3,8,3z" />
                                        </svg>
                                    </button>
                                    <div class="widget-search__field"></div>
                                </form>
                            </div>

                            @php
                                // 🐛 رفع باگ واقعی: having() روی یک ستون withCount (ساب‌کوئری،
                                // نه GROUP BY واقعی) توی SQLite خطای «HAVING clause on a
                                // non-aggregate query» می‌داد (باعث ۵۰۰ کامل صفحه‌ی /blog
                                // می‌شد) — دقیقاً همون کلاس باگی که در ابزارک «ابر برچسب»
                                // رفع شد؛ فیلتر صفرها با Collection بعد از get() انجام می‌شه.
                                $sidebarCategories = \App\Models\Category::withCount('posts')->get()
                                    ->filter(fn ($c) => $c->posts_count > 0)
                                    ->sortByDesc('posts_count')->take(10)->values();
                                $sidebarLatestPosts = \App\Models\Post::published()
                                    ->with('category')->latest('published_at')->limit(5)->get();
                                $sidebarTags = \App\Models\Tag::withCount('posts')->get()
                                    ->filter(fn ($t) => $t->posts_count > 0)
                                    ->sortByDesc('posts_count')->take(20)->values();
                            @endphp

                            {{-- دسته‌بندی‌ها --}}
                            @if($sidebarCategories->isNotEmpty())
                            <div class="card widget widget-categories">
                                <div class="widget__header">
                                    <h4>دسته‌بندی‌ها</h4>
                                </div>
                                <ul class="widget-categories__list widget-categories__list--root">
                                    @foreach($sidebarCategories as $cat)
                                    <li class="widget-categories__item">
                                        <a href="{{ route('category.show', $cat->slug) }}" class="widget-categories__link">
                                            {{ $cat->name }}
                                            <span class="widget-categories__count">{{ $cat->posts_count }}</span>
                                        </a>
                                    </li>
                                    @endforeach
                                </ul>
                            </div>
                            @endif

                            {{-- آخرین مقالات --}}
                            @if($sidebarLatestPosts->isNotEmpty())
                            <div class="card widget widget-posts">
                                <div class="widget__header">
                                    <h4>آخرین مقالات</h4>
                                </div>
                                <ul class="widget-posts__list">
                                    @foreach($sidebarLatestPosts as $sp)
                                    <li class="widget-posts__item">
                                        <div class="widget-posts__image">
                                            <a href="{{ route('blog.show', $sp->slug) }}">
                                                @if($sp->featured_image)
                                                    <img src="{{ asset('storage/' . $sp->featured_image) }}" alt="{{ $sp->title }}">
                                                @else
                                                    <img src="{{ theme_asset('images/posts/post-1-70x70.jpg') }}" alt="{{ $sp->title }}">
                                                @endif
                                            </a>
                                        </div>
                                        <div class="widget-posts__info">
                                            <div class="widget-posts__name">
                                                <a href="{{ route('blog.show', $sp->slug) }}">{{ Str::limit($sp->title, 50) }}</a>
                                            </div>
                                            <div class="widget-posts__date">{{ $sp->created_at->translatedFormat('d F Y') }}</div>
                                        </div>
                                    </li>
                                    @endforeach
                                </ul>
                            </div>
                            @endif

                            {{-- تگ‌ها --}}
                            @if($sidebarTags->isNotEmpty())
                            <div class="card widget-tags widget">
                                <div class="widget__header">
                                    <h4>برچسب‌ها</h4>
                                </div>
                                <div class="widget-tags__body tags">
                                    <div class="tags__list">
                                        @foreach($sidebarTags as $tag)
                                        <a href="{{ route('tag.show', $tag->slug) }}">{{ $tag->name }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                        <div class="blog-view__item blog-view__item-posts">
                            <div class="block posts-view">
                                <div class="posts-view__list posts-list posts-list--layout--grid-2">
                                    <div class="posts-list__body">
@forelse($posts as $post)
                                        <div class="posts-list__item">
                                            <div class="post-card post-card--layout--grid-sm">
                                                <div class="post-card__image">
                                                    <a href="{{ route('blog.show', $post->slug) }}">
                                                        @if($post->featured_image)
                                                            <img src="{{ asset('storage/' . $post->featured_image) }}" alt="{{ $post->title }}">
                                                        @else
                                                            <img src="{{ theme_asset('images/posts/post-1-730x485.jpg') }}" alt="{{ $post->title }}">
                                                        @endif
                                                    </a>
                                                </div>
                                                <div class="post-card__content">
                                                    @if($post->category)
                                                    <div class="post-card__category">
                                                        <a href="{{ route('category.show', $post->category->slug) }}">{{ $post->category->name }}</a>
                                                    </div>
                                                    @endif
                                                    <div class="post-card__title">
                                                        <h2><a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a></h2>
                                                    </div>
                                                    <div class="post-card__date">
                                                        توسط <a href="#">{{ $post->user->name ?? 'نویسنده' }}</a>
                                                        در {{ $post->created_at->translatedFormat('d F Y') }}
                                                    </div>
                                                    @if($post->excerpt)
                                                    <div class="post-card__excerpt">
                                                        <div class="typography">{{ Str::limit($post->excerpt, 140) }}</div>
                                                    </div>
                                                    @endif
                                                    <div class="post-card__more">
                                                        <a href="{{ route('blog.show', $post->slug) }}" class="btn btn-secondary btn-sm">ادامه مطلب</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
@empty
                                        <div class="posts-list__item" style="grid-column:1/-1;text-align:center;padding:3rem">
                                            <p>هنوز مقاله‌ای منتشر نشده است.</p>
                                        </div>
@endforelse
                                    </div>
                                </div>
                                {{-- Pagination --}}
                                @if($posts->hasPages())
                                <div class="posts-view__pagination">
                                    <ul class="pagination">
                                        {{-- قبلی --}}
                                        <li class="page-item {{ $posts->onFirstPage() ? 'disabled' : '' }}">
                                            <a class="page-link page-link--with-arrow"
                                               href="{{ $posts->previousPageUrl() ?? '#' }}" aria-label="قبلی">
                                                <span class="page-link__arrow page-link__arrow--left" aria-hidden="true">
                                                    <svg width="7" height="11"><path d="M6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z"/></svg>
                                                </span>
                                            </a>
                                        </li>
                                        {{-- صفحات --}}
                                        @foreach($posts->getUrlRange(1, $posts->lastPage()) as $page => $url)
                                        <li class="page-item {{ $posts->currentPage() == $page ? 'active' : '' }}">
                                            @if($posts->currentPage() == $page)
                                                <span class="page-link">{{ $page }}</span>
                                            @else
                                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                                            @endif
                                        </li>
                                        @endforeach
                                        {{-- بعدی --}}
                                        <li class="page-item {{ !$posts->hasMorePages() ? 'disabled' : '' }}">
                                            <a class="page-link page-link--with-arrow"
                                               href="{{ $posts->nextPageUrl() ?? '#' }}" aria-label="بعدی">
                                                <span class="page-link__arrow page-link__arrow--right" aria-hidden="true">
                                                    <svg width="7" height="11"><path d="M0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9C-0.1,9.8-0.1,10.4,0.3,10.7z"/></svg>
                                                </span>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="block-space block-space--layout--before-footer"></div>
@endsection
