@extends('frontend.layouts.app')

@section('title', $post->seo_title ?? $post->title . ' | ' . config('app.name'))

@push('head')
    {!! SEOMeta::generate() !!}
    {!! OpenGraph::generate() !!}
@endpush

@push('styles')
<style>
/* ── تصویر شاخص هدر ─────────────────────────────── */
.post-header--has-image          { min-height: 300px; }
.post-header__image              { opacity: .55 !important; }

/* ── آواتار نویسنده ─────────────────────────────── */
.post__author-avatar             { width: 70px; height: 70px; overflow: hidden; flex-shrink: 0; border-radius: 2px; }
.post__author-avatar img         { width: 70px !important; height: 70px !important; object-fit: cover !important; display: block !important; }

/* ── تصاویر پیمایش قبلی/بعدی ────────────────────── */
.post-navigation__item-image     { width: 80px; height: 80px; overflow: hidden; flex-shrink: 0; }
.post-navigation__item-image img { width: 80px !important; height: 80px !important; object-fit: cover !important; display: block !important; }

/* ── آواتار نظرات ───────────────────────────────── */
.comment__avatar                 { width: 38px !important; height: 38px !important; flex-shrink: 0; overflow: hidden; }
.comment__avatar img             { width: 38px !important; height: 38px !important; object-fit: cover !important; display: block !important; }

/* ── کارت مطالب مرتبط ─────────────────────────────*/
.post-card__image                { overflow: hidden; }
.post-card__image a              { display: block; position: relative; padding-bottom: 66.67%; }
.post-card__image img            { position: absolute !important; top: 0 !important; left: 0 !important; width: 100% !important; height: 100% !important; object-fit: cover !important; }

/* ── sidebar آخرین مقالات ───────────────────────── */
.widget-posts__image             { width: 70px; height: 70px; flex-shrink: 0; overflow: hidden; border-radius: 2px; }
.widget-posts__image img         { width: 70px !important; height: 70px !important; object-fit: cover !important; display: block !important; }
</style>
@endpush

@section('page-content')
        <div class="block post-view">

            {{-- ===== POST HEADER ===== --}}
            <div class="post-view__header post-header post-header--has-image">
                @if($post->featured_image)
                    <div class="post-header__image"
                         style="background-image: url('{{ asset('storage/' . $post->featured_image) }}');">
                    </div>
                @else
                    <div class="post-header__image"
                         style="background-image: url('{{ theme_asset('images/posts/post-1-1903x500.jpg') }}');">
                    </div>
                @endif
                <div class="post-header__body">
                    @if($post->category)
                    <div class="post-header__categories">
                        <ul class="post-header__categories-list">
                            <li class="post-header__categories-item">
                                <a href="{{ route('category.show', $post->category->slug) }}"
                                   class="post-header__categories-link">{{ $post->category->name }}</a>
                            </li>
                        </ul>
                    </div>
                    @endif
                    <h1 class="post-header__title">{{ $post->title }}</h1>
                    <div class="post-header__meta">
                        <ul class="post-header__meta-list">
                            <li class="post-header__meta-item">
                                توسط <a href="#" class="post-header__meta-link">{{ $post->user->display_name ?? $post->user->name ?? 'نویسنده' }}</a>
                            </li>
                            <li class="post-header__meta-item">{{ $post->created_at->translatedFormat('d F Y') }}</li>
                            <li class="post-header__meta-item">
                                <a href="#comments" class="post-header__meta-link">
                                    {{ $post->comments->count() }} دیدگاه
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="decor post-header__decor decor--type--bottom">
                    <div class="decor__body">
                        <div class="decor__start"></div>
                        <div class="decor__end"></div>
                        <div class="decor__center"></div>
                    </div>
                </div>
            </div>

            <div class="container">
                <div class="post-view__body">

                    {{-- ===== POST MAIN COLUMN ===== --}}
                    <div class="post-view__item post-view__item-post">

                        {{-- محتوای پست --}}
                        <div class="post-view__card post">
                            <div class="post__body typography">
                                {!! $post->content !!}
                            </div>

                            {{-- تگ‌ها + اشتراک‌گذاری --}}
                            <div class="post__footer">
                                @if($post->tags->isNotEmpty())
                                <div class="post__tags tags tags--sm">
                                    <div class="tags__list">
                                        @foreach($post->tags as $tag)
                                            <a href="{{ route('tag.show', $tag->slug) }}">{{ $tag->name }}</a>
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                                <div class="post__share-links share-links">
                                    <ul class="share-links__list">
                                        <li class="share-links__item share-links__item--type--like">
                                            <a href="https://t.me/share/url?url={{ urlencode(url()->current()) }}&text={{ urlencode($post->title) }}" target="_blank">تلگرام</a>
                                        </li>
                                        <li class="share-links__item share-links__item--type--tweet">
                                            <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($post->title) }}" target="_blank">توییتر</a>
                                        </li>
                                        <li class="share-links__item share-links__item--type--pin">
                                            <a href="whatsapp://send?text={{ urlencode($post->title . ' ' . url()->current()) }}">واتساپ</a>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            {{-- باکس نویسنده --}}
                            <div class="post__author">
                                <div class="post__author-avatar">
                                    @if($post->user?->avatar)
                                        <img src="{{ asset('storage/' . $post->user->avatar) }}" alt="{{ $post->user->name }}">
                                    @else
                                        <img src="{{ theme_asset('images/avatars/avatar-4-70x70.jpg') }}" alt="{{ $post->user->name ?? '' }}">
                                    @endif
                                </div>
                                <div class="post__author-info">
                                    <div class="post__author-name">
                                        {{ $post->user->display_name ?? $post->user->name ?? 'نویسنده' }}
                                    </div>
                                    <div class="post__author-about">
                                        {{ $post->user->bio ?? '' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ===== پیمایش پست (قبلی / بعدی) ===== --}}
                        @php
                            $prevPost = \App\Models\Post::published()
                                ->where('published_at', '<', $post->published_at)
                                ->latest('published_at')->first(['id','title','slug','featured_image']);
                            $nextPost = \App\Models\Post::published()
                                ->where('published_at', '>', $post->published_at)
                                ->oldest('published_at')->first(['id','title','slug','featured_image']);
                        @endphp
                        @if($prevPost || $nextPost)
                        <div class="post-view__card post-navigation">
                            <div class="post-navigation__body">
                                @if($prevPost)
                                <a class="post-navigation__item post-navigation__item--prev"
                                   href="{{ route('blog.show', $prevPost->slug) }}">
                                    <div class="post-navigation__item-image">
                                        @if($prevPost->featured_image)
                                            <img src="{{ asset('storage/' . $prevPost->featured_image) }}" alt="{{ $prevPost->title }}">
                                        @else
                                            <img src="{{ theme_asset('images/posts/post-2-80x80.jpg') }}" alt="">
                                        @endif
                                    </div>
                                    <div class="post-navigation__item-info">
                                        <div class="post-navigation__direction">
                                            <div class="post-navigation__direction-arrow"><svg width="7" height="11"><path d="M6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z"/></svg></div>
                                            <div class="post-navigation__direction-title">مطلب قبلی</div>
                                        </div>
                                        <div class="post-navigation__item-title">{{ Str::limit($prevPost->title, 60) }}</div>
                                    </div>
                                </a>
                                @endif
                                @if($nextPost)
                                <a class="post-navigation__item post-navigation__item--next"
                                   href="{{ route('blog.show', $nextPost->slug) }}">
                                    <div class="post-navigation__item-info">
                                        <div class="post-navigation__direction">
                                            <div class="post-navigation__direction-title">مطلب بعدی</div>
                                            <div class="post-navigation__direction-arrow"><svg width="7" height="11"><path d="M0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9C-0.1,9.8-0.1,10.4,0.3,10.7z"/></svg></div>
                                        </div>
                                        <div class="post-navigation__item-title">{{ Str::limit($nextPost->title, 60) }}</div>
                                    </div>
                                    <div class="post-navigation__item-image">
                                        @if($nextPost->featured_image)
                                            <img src="{{ asset('storage/' . $nextPost->featured_image) }}" alt="{{ $nextPost->title }}">
                                        @else
                                            <img src="{{ theme_asset('images/posts/post-3-80x80.jpg') }}" alt="">
                                        @endif
                                    </div>
                                </a>
                                @endif
                            </div>
                        </div>
                        @endif

                        {{-- ===== پست‌های مرتبط ===== --}}
                        @if($relatedPosts->isNotEmpty())
                        <div class="post-view__card">
                            <h2 class="post-view__card-title">مطالب مرتبط</h2>
                            <div class="post-view__card-body">
                                <div class="posts-list posts-list--layout--grid-2">
                                    <div class="posts-list__body">
                                        @foreach($relatedPosts as $rp)
                                        <div class="posts-list__item">
                                            <div class="post-card post-card--layout--grid-sm">
                                                <div class="post-card__image">
                                                    <a href="{{ route('blog.show', $rp->slug) }}">
                                                        @if($rp->featured_image)
                                                            <img src="{{ asset('storage/' . $rp->featured_image) }}" alt="{{ $rp->title }}">
                                                        @else
                                                            <img src="{{ theme_asset('images/posts/post-1-730x485.jpg') }}" alt="{{ $rp->title }}">
                                                        @endif
                                                    </a>
                                                </div>
                                                <div class="post-card__content">
                                                    @if($rp->category)
                                                    <div class="post-card__category">
                                                        <a href="{{ route('category.show', $rp->category->slug) }}">{{ $rp->category->name }}</a>
                                                    </div>
                                                    @endif
                                                    <div class="post-card__title">
                                                        <h2><a href="{{ route('blog.show', $rp->slug) }}">{{ $rp->title }}</a></h2>
                                                    </div>
                                                    <div class="post-card__date">{{ $rp->created_at->translatedFormat('d F Y') }}</div>
                                                    <div class="post-card__more">
                                                        <a href="{{ route('blog.show', $rp->slug) }}" class="btn btn-secondary btn-sm">ادامه مطلب</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                        {{-- ===== دیدگاه‌ها ===== --}}
                        <div class="post-view__card" id="comments">
                            <h2 class="post-view__card-title">دیدگاه‌ها ({{ $post->comments->count() }})</h2>
                            @if($post->comments->isNotEmpty())
                            <div class="post-view__card-body comments-view">
                                <ol class="comments-list comments-list--level--0 comments-view__list">
                                    @foreach($post->comments as $comment)
                                    <li class="comments-list__item">
                                        <div class="comment">
                                            <div class="comment__body">
                                                <div class="comment__avatar">
                                                    @if($comment->user?->avatar)
                                                        <img src="{{ asset('storage/' . $comment->user->avatar) }}" alt="{{ $comment->user->name }}">
                                                    @else
                                                        <img src="{{ theme_asset('images/avatars/avatar-1-38x38.jpg') }}" alt="">
                                                    @endif
                                                </div>
                                                <div class="comment__meta">
                                                    <div class="comment__author">{{ $comment->user->name ?? $comment->author_name ?? 'مهمان' }}</div>
                                                    <div class="comment__date">{{ $comment->created_at->translatedFormat('d F Y') }}</div>
                                                </div>
                                                <div class="comment__content typography">{{ $comment->body }}</div>
                                            </div>
                                        </div>
                                        {{-- پاسخ‌ها --}}
                                        @if($comment->replies->isNotEmpty())
                                        <div class="comments-list__children">
                                            <ol class="comments-list comments-list--level--1">
                                                @foreach($comment->replies as $reply)
                                                <li class="comments-list__item">
                                                    <div class="comment">
                                                        <div class="comment__body">
                                                            <div class="comment__avatar">
                                                                @if($reply->user?->avatar)
                                                                    <img src="{{ asset('storage/' . $reply->user->avatar) }}" alt="{{ $reply->user->name }}">
                                                                @else
                                                                    <img src="{{ theme_asset('images/avatars/avatar-2-38x38.jpg') }}" alt="">
                                                                @endif
                                                            </div>
                                                            <div class="comment__meta">
                                                                <div class="comment__author">{{ $reply->user->name ?? $reply->author_name ?? 'مهمان' }}</div>
                                                                <div class="comment__date">{{ $reply->created_at->translatedFormat('d F Y') }}</div>
                                                            </div>
                                                            <div class="comment__content typography">{{ $reply->body }}</div>
                                                        </div>
                                                    </div>
                                                </li>
                                                @endforeach
                                            </ol>
                                        </div>
                                        @endif
                                    </li>
                                    @endforeach
                                </ol>
                            </div>
                            @else
                            <div class="post-view__card-body">
                                <p class="text-muted">هنوز دیدگاهی ثبت نشده است. اولین نفر باشید!</p>
                            </div>
                            @endif
                        </div>

                        {{-- ===== فرم ارسال دیدگاه ===== --}}
                        <div class="post-view__card">
                            <h2 class="post-view__card-title">ارسال دیدگاه</h2>
                            @auth
                            <form action="{{ route('comments.store') }}" method="POST" class="post-view__card-body">
                                @csrf
                                <input type="hidden" name="post_id" value="{{ $post->id }}">
                                @if($errors->any())
                                    <div class="alert alert-danger mb-3">
                                        @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
                                    </div>
                                @endif
                                <div class="form-group">
                                    <label for="comment-content">دیدگاه شما</label>
                                    <textarea class="form-control" id="comment-content" name="body"
                                              rows="5" required placeholder="دیدگاه خود را بنویسید...">{{ old('body') }}</textarea>
                                </div>
                                <div class="form-group mb-0">
                                    <button type="submit" class="btn btn-primary mt-2">ارسال دیدگاه</button>
                                </div>
                            </form>
                            @else
                            <div class="post-view__card-body">
                                <p>برای ارسال دیدگاه باید <a href="{{ route('login') }}">وارد شوید</a>.</p>
                            </div>
                            @endauth
                        </div>

                    </div>{{-- /post-view__item-post --}}

                    {{-- ===== SIDEBAR ===== --}}
                    <div class="post-view__item post-view__item-sidebar">

                        {{-- جستجو --}}
                        <div class="card widget widget-search">
                            <form action="{{ route('search') }}" method="GET" class="widget-search__form">
                                <input class="widget-search__input" type="search" name="q"
                                       value="{{ request('q') }}" placeholder="جستجو...">
                                <button type="submit" class="widget-search__button">
                                    <svg width="20" height="20"><path d="M19.2,17.8c0,0-0.2,0.5-0.5,0.8c-0.4,0.4-0.9,0.6-0.9,0.6s-0.9,0.7-2.8-1.6c-1.1-1.4-2.2-2.8-3.1-3.9C10.9,14.5,9.5,15,8,15 c-3.9,0-7-3.1-7-7s3.1-7,7-7s7,3.1,7,7c0,1.5-0.5,2.9-1.3,4c1.1,0.8,2.5,2,4,3.1C20,16.8,19.2,17.8,19.2,17.8z M8,3C5.2,3,3,5.2,3,8 c0,2.8,2.2,5,5,5c2.8,0,5-2.2,5-5C13,5.2,10.8,3,8,3z"/></svg>
                                </button>
                                <div class="widget-search__field"></div>
                            </form>
                        </div>

                        @php
                            // 🐛 رفع باگ واقعی: having() روی یک ستون withCount (ساب‌کوئری،
                            // نه GROUP BY واقعی) توی SQLite خطای «HAVING clause on a
                            // non-aggregate query» می‌داد (باعث ۵۰۰ کامل صفحه‌ی پست
                            // می‌شد) — همون کلاس باگی که در posts/index.blade.php و
                            // ابزارک «ابر برچسب» رفع شد؛ فیلتر صفرها با Collection بعد
                            // از get() انجام می‌شه.
                            $sidebarCategories = \App\Models\Category::withCount('posts')->get()
                                ->filter(fn ($c) => $c->posts_count > 0)
                                ->sortByDesc('posts_count')->take(10)->values();
                            $sidebarLatestPosts = \App\Models\Post::published()
                                ->where('id', '!=', $post->id)
                                ->latest('published_at')->limit(5)->get(['id','title','slug','featured_image','created_at']);
                            $sidebarTags = \App\Models\Tag::withCount('posts')->get()
                                ->filter(fn ($t) => $t->posts_count > 0)
                                ->sortByDesc('posts_count')->take(20)->values();
                        @endphp

                        {{-- دسته‌بندی‌ها --}}
                        @if($sidebarCategories->isNotEmpty())
                        <div class="card widget widget-categories">
                            <div class="widget__header"><h4>دسته‌بندی‌ها</h4></div>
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
                            <div class="widget__header"><h4>آخرین مقالات</h4></div>
                            <ul class="widget-posts__list">
                                @foreach($sidebarLatestPosts as $sp)
                                <li class="widget-posts__item">
                                    <div class="widget-posts__image">
                                        <a href="{{ route('blog.show', $sp->slug) }}">
                                            @if($sp->featured_image)
                                                <img src="{{ asset('storage/' . $sp->featured_image) }}" alt="{{ $sp->title }}">
                                            @else
                                                <img src="{{ theme_asset('images/posts/post-1-70x70.jpg') }}" alt="">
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

                        {{-- برچسب‌ها --}}
                        @if($sidebarTags->isNotEmpty())
                        <div class="card widget-tags widget">
                            <div class="widget__header"><h4>برچسب‌ها</h4></div>
                            <div class="widget-tags__body tags">
                                <div class="tags__list">
                                    @foreach($sidebarTags as $tag)
                                    <a href="{{ route('tag.show', $tag->slug) }}">{{ $tag->name }}</a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @endif

                    </div>{{-- /post-view__item-sidebar --}}

                </div>{{-- /post-view__body --}}
            </div>{{-- /container --}}

            <div class="block-space block-space--layout--before-footer"></div>
        </div>{{-- /block post-view --}}
@endsection
