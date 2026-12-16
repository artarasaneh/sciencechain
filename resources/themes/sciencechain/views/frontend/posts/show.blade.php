{{--
    صفحه‌ی نوشته‌ی وبلاگ (/blog/{slug}) در قالب ساینس‌چین؛ جای frontend/posts/show قالب پایه.
    چیدمان از صفحه‌ی مقاله‌ی roocket.ir گرفته شده (خواست صاحب سایت ۲۰۲۶-۱۲-۰۹)، با رنگ و فونت و کد خود ساینس‌چین؛
    هیچ CSS، تصویر، آیکون، متن یا markupی از روکت کپی نشده.
      ستون اصلی: کارت نوشته (کاور، دسته و زمان مطالعه، عنوان، متن، پانویس با تاریخ و برچسب‌ها و آمار و اشتراک‌گذاری)،
      کارت نویسنده، کارت دیدگاه‌ها.
      ستون کنار (از 992px؛ در موبایل بعد از دیدگاه‌ها): حالت تمرکز، نویسنده، تازه‌ترین نوشته‌ها، نوشته‌های مرتبط.
    منطق هسته دست‌نخورده می‌ماند: اسکیمای BlogPosting (کنترلر) و راهنمای مسیر (_title_bar)، یک h1
    (TitleBreadcrumb::inlineTitleTag)، تأخیر رندر مرتبط‌ها و دیدگاه‌ها (#bsSgRelated و #bsPostComments)، فیلدهای ضد اسپم،
    سؤالات متداول ماژول سئو. رفتار: js/sc-post.js (حالت تمرکز، کپی لینک).
--}}
@extends('frontend.layouts.app')

@section('title', ($post->meta_title ?: $post->title) . ' | ' . bs_site_title())

@section('page-content')
@php
    $scCrumbs = array_values(array_filter([['خانه', url('/')], ['وبلاگ', route('blog.index')],
        $post->category ? [$post->category->name, route('category.show', $post->category->slug)] : null, [$post->title, null]]));
@endphp
@include('frontend.partials._title_bar', ['bsTbTitle' => $post->title, 'bsTbCrumbs' => $scCrumbs])
@php
    $scFa = fn ($n) => \App\Support\JalaliDate::faDigits((string) $n);
    // «وبلاگ ‹ تنظیمات برای هر نوشته»ی کاستومایزر: اینجا فقط روشن/خاموشِ بخش‌ها اثر دارد (docs/site/theme/README.md)
    $scFeat = \App\Support\BlogSingleSettings::features();
    $scOn = fn (string $f) => \App\Support\BlogSingleSettings::isFeatureOn($f, $scFeat);
    $scTitleTag = \App\Support\TitleBreadcrumb::inlineTitleTag();
    $scUrl = route('blog.show', $post->slug);

    // نویسنده: عضو «تیم» اگر با ایمیل وصل است (عکس، سمت، معرفی، صفحه)، وگرنه خود کاربر. آواتار فقط اگر واقعاً بارگذاری شده.
    $scUser = $post->user;
    $scMember = \App\Models\TeamMember::forUser($scUser);
    $scAuthorName = $scMember?->name ?: ($scUser?->display_name ?: $scUser?->name);
    $scAuthorPhoto = $scMember?->photoUrl() ?: ($scUser?->avatar ? \Illuminate\Support\Facades\Storage::url($scUser->avatar) : null);
    $scAuthorOn = $scOn('author') && trim((string) $scAuthorName) !== '';
    $scAuthorPosts = $scAuthorOn ? \App\Models\Post::published()->where('user_id', $scUser->id)->count() : 0;
    $scAuthorBio = $scMember ? $scMember->shortBio() : '';
    $scInitial = mb_substr(trim((string) $scAuthorName), 0, 1);

    // دیدگاه‌ها: کنترلر فقط تأییدشده‌های سطح اول را با پاسخ‌هایشان بار کرده
    $scComments = $post->comments;
    $scCommentTotal = $scComments->count() + $scComments->sum(fn ($c) => $c->replies->count());
    $scCanComment = $post->is_commentable && \App\Support\CommentSettings::allowed();

    // ستون کنار: مرتبط‌ها از هسته (۴ تا)، و ۵ نوشته‌ی تازه که در مرتبط‌ها نیستند (پیوند تکراری در دو فهرست نباشد)
    $scRelated = \App\Support\BlogSingleSettings::relatedColumns() === 'none' ? collect() : $relatedPosts;
    $scRecent = \App\Models\Post::published()->whereKeyNot($post->id)->whereNotIn('id', $scRelated->pluck('id')->all())
        ->latest('published_at')->limit(5)->get(['id', 'title', 'slug', 'published_at', 'content']);

    // اشتراک‌گذاری: همان شبکه‌های «عمومی ‹ آیکون‌های اشتراک‌گذاری»؛ چاپ و کپی لینک و اشتراک دستگاه جدا (دکمه‌ی کپی خودمان)
    $scShareOn = in_array('post', \App\Support\ShareIcons::types(), true);
    $scShareMap = \App\Support\ShareIcons::map($scUrl, (string) $post->title);
    $scShare = $scShareOn ? array_values(array_filter(\App\Support\ShareIcons::icons(),
        fn ($k) => isset($scShareMap[$k]) && ! in_array($k, ['print', 'shortlink', 'device'], true))) : [];
@endphp
<div class="sc-sp" data-sc-sp>
    <div class="container">
        <nav aria-label="breadcrumb" class="sc-sp-crumbs bs-tb-inline">
            <ol class="breadcrumb mb-0">
                @foreach($scCrumbs as $scI => $scCrumb)
                    <li class="breadcrumb-item{{ $scI === count($scCrumbs) - 1 ? ' active' : '' }}"@if($scI === count($scCrumbs) - 1) aria-current="page"@endif>
                        @if(! empty($scCrumb[1]))<a href="{{ $scCrumb[1] }}">{{ $scCrumb[0] }}</a>@else{{ $scCrumb[0] }}@endif
                    </li>
                @endforeach
            </ol>
        </nav>

        <div class="sc-sp-layout">
            <div class="sc-sp-main">
                {{-- ═══ کارت نوشته ═══ --}}
                <article class="sc-sp-card sc-sp-article">
                    @if($post->featured_image && $scOn('featured-image'))
                        <figure class="sc-sp-cover">
                            <img src="{{ asset('storage/' . $post->featured_image) }}"{!! \App\Support\ResponsiveImage::attrs($post->featured_image, true, '(max-width: 767px) 100vw, (max-width: 1199px) 680px, 760px') !!} alt="{{ $post->title }}">
                        </figure>
                    @endif

                    <header class="sc-sp-head">
                        <div class="sc-sp-badges">
                            @if($post->category && $scOn('categories'))
                                <a href="{{ route('category.show', $post->category->slug) }}" class="sc-sp-cat">{{ $post->category->name }}</a>
                            @endif
                            <span class="sc-sp-read"><i class="fa-regular fa-clock" aria-hidden="true"></i>{{ $scFa(\App\Support\JalaliDate::readMinutes($post->content)) }} دقیقه مطالعه</span>
                        </div>
                        <{{ $scTitleTag }} class="sc-sp-title bs-tb-inline">{{ $post->title }}</{{ $scTitleTag }}>
                    </header>

                    @if(str_contains((string) $post->content, 'data-container-id=') && view()->exists('artmentor::partials._runtime_head'))
                        {!! \App\Support\BuilderRuntime::open() !!}
                    @endif
                    <div class="sc-sp-content ar-content">{!! \App\Support\ContentImages::optimize($post->content) !!}</div>
                    {{-- ماژول سئو ‹ تب «اسکیما»: سؤالات متداول قابل‌مشاهده (همان FAQPage در JSON-LD) --}}
                    {!! \App\Support\SeoExtension::get()?->faqHtml($post) !!}

                    <footer class="sc-sp-foot">
                        <div class="sc-sp-foot-row">
                            <div class="sc-sp-info">
                                @if($post->published_at && $scOn('date'))
                                    <span class="sc-sp-date"><i class="fa-regular fa-calendar" aria-hidden="true"></i><time datetime="{{ $post->published_at->toIso8601String() }}">{{ \App\Support\JalaliDate::formatLong($post->published_at) }}</time></span>
                                @endif
                                @if($post->tags->isNotEmpty() && $scOn('tags'))
                                    <span class="sc-sp-tags">
                                        @foreach($post->tags as $scTag)
                                            <a href="{{ route('tag.show', $scTag->slug) }}" rel="tag">#{{ $scTag->name }}</a>
                                        @endforeach
                                    </span>
                                @endif
                            </div>
                            <div class="sc-sp-stats">
                                @if($scOn('views'))
                                    <span title="بازدید"><i class="fa-regular fa-eye" aria-hidden="true"></i>{{ $scFa(number_format((int) $post->view_count)) }}<span class="visually-hidden"> بازدید</span></span>
                                @endif
                                @if($scCanComment || $scCommentTotal > 0)
                                    <a href="#comments" title="دیدگاه‌ها"><i class="fa-regular fa-comment" aria-hidden="true"></i>{{ $scFa($scCommentTotal) }}<span class="visually-hidden"> دیدگاه</span></a>
                                @endif
                            </div>
                        </div>
                        @if($scShareOn)
                            <div class="sc-sp-foot-row">
                                @if(count($scShare) > 0)
                                    <div class="sc-sp-share">
                                        <span>اشتراک‌گذاری:</span>
                                        @foreach($scShare as $scKey)
                                            <a href="{{ $scShareMap[$scKey][1] }}" target="_blank" rel="noopener" title="{{ $scShareMap[$scKey][3] }}" aria-label="اشتراک در {{ $scShareMap[$scKey][3] }}"><i class="{{ $scShareMap[$scKey][0] }}" aria-hidden="true"></i></a>
                                        @endforeach
                                    </div>
                                @endif
                                <button type="button" class="sc-sp-copy" data-sc-copy="{{ $scUrl }}"><i class="fa-solid fa-link" aria-hidden="true"></i><span data-sc-copy-label>کپی لینک نوشته</span></button>
                            </div>
                        @endif
                    </footer>
                </article>

                {{-- ═══ نویسنده ═══ --}}
                @if($scAuthorOn)
                    <section class="sc-sp-card sc-sp-author" aria-label="درباره‌ی نویسنده">
                        @if($scAuthorPhoto)
                            <img src="{{ $scAuthorPhoto }}" alt="{{ $scAuthorName }}" width="72" height="72" loading="lazy" decoding="async" class="sc-sp-avatar">
                        @else
                            <span class="sc-sp-avatar" aria-hidden="true">{{ $scInitial }}</span>
                        @endif
                        <div class="sc-sp-author-body">
                            <span class="sc-sp-author-label">نویسنده</span>
                            @if($scMember)
                                <a href="{{ $scMember->url() }}" class="sc-sp-author-name" rel="author">{{ $scAuthorName }}</a>
                            @else
                                <span class="sc-sp-author-name">{{ $scAuthorName }}</span>
                            @endif
                            <span class="sc-sp-author-role">{{ $scMember?->position ? $scMember->position . ' · ' : '' }}{{ $scFa($scAuthorPosts) }} نوشته در وبلاگ</span>
                            @if($scAuthorBio !== '')<p class="sc-sp-author-bio">{{ $scAuthorBio }}</p>@endif
                        </div>
                        @if($scMember)
                            <a href="{{ $scMember->url() }}" class="sc-btn sc-btn-outline sc-btn-sm">پروفایل نویسنده</a>
                        @endif
                    </section>
                @endif

                {{-- ═══ دیدگاه‌ها ═══ (کنترلر بعد از ثبت به ‎#comments برمی‌گرداند) --}}
                @if($scCanComment || $scCommentTotal > 0)
                    <section class="sc-sp-card sc-sp-comments" id="comments" aria-labelledby="scCommentsTitle">
                        <div class="bs-bsg-comments" id="bsPostComments">{!! \App\Support\PostComments::open() !!}
                            <div class="sc-sp-section-head">
                                <h2 class="sc-sp-section-title" id="scCommentsTitle">دیدگاه‌ها</h2>
                                @if($scCommentTotal > 0)<span class="sc-sp-count">{{ $scFa($scCommentTotal) }} دیدگاه</span>@endif
                            </div>

                            @if(session('success'))
                                <div class="sc-cmt-flash" role="status">{{ session('success') }}</div>
                            @endif

                            @if($scCanComment)
                                @auth
                                    <form action="{{ route('comments.store') }}" method="POST" class="sc-cmt-form">
                                        @csrf
                                        @include('partials._spam_fields')
                                        <input type="hidden" name="post_id" value="{{ $post->id }}">
                                        <label for="scCommentText" class="sc-cmt-label">دیدگاه یا پرسش شما</label>
                                        <textarea id="scCommentText" name="content" class="form-control @error('content') is-invalid @enderror" rows="4" required minlength="5">{{ old('content') }}</textarea>
                                        @error('content')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <button type="submit" class="sc-btn sc-btn-primary sc-btn-sm">ارسال دیدگاه</button>
                                    </form>
                                @else
                                    <div class="sc-cmt-login">
                                        <i class="fa-regular fa-comments" aria-hidden="true"></i>
                                        <p>برای نوشتن دیدگاه یا پرسیدن سؤال، اول وارد حساب کاربری‌تان شوید.</p>
                                        <a href="{{ route('login') }}" class="sc-btn sc-btn-primary sc-btn-sm">ورود به حساب</a>
                                    </div>
                                @endauth
                            @else
                                <p class="sc-cmt-note">ثبت دیدگاه تازه برای این نوشته بسته است.</p>
                            @endif

                            @if($scComments->isNotEmpty())
                                <ul class="sc-cmts">
                                    @foreach($scComments as $scComment)
                                        @include('frontend.partials.sc._comment', ['scCmt' => $scComment, 'scAuthorId' => $post->user_id, 'scReplies' => true])
                                    @endforeach
                                </ul>
                            @else
                                <p class="sc-cmt-note">هنوز دیدگاهی ثبت نشده؛ اولین نفر باشید.</p>
                            @endif
                        {!! \App\Support\PostComments::close() !!}</div>
                    </section>
                    {{-- «سرعت و عملکرد ‹ بخش نظرات پست‌ها»: ساخت محتوای template نزدیک دید --}}
                    @if(\App\Support\PostComments::deferred())
                        @include('frontend.partials._post_comments_assets')
                    @endif
                @endif
            </div>

            {{-- ═══ ستون کنار ═══ --}}
            <aside class="sc-sp-side" aria-label="کنار نوشته">
                <div class="sc-sp-card sc-sp-focus">
                    <button type="button" class="sc-sp-focus-btn" data-sc-focus aria-pressed="false">
                        <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                        <span><strong>حالت تمرکز</strong><small>ستون کنار پنهان می‌شود و متن وسط صفحه می‌آید</small></span>
                    </button>
                </div>

                @if($scAuthorOn)
                    <div class="sc-sp-card sc-sp-writer">
                        @if($scAuthorPhoto)
                            <img src="{{ $scAuthorPhoto }}" alt="" width="48" height="48" loading="lazy" decoding="async" class="sc-sp-avatar">
                        @else
                            <span class="sc-sp-avatar" aria-hidden="true">{{ $scInitial }}</span>
                        @endif
                        <div>
                            <span class="sc-sp-author-label">نوشته‌ی</span>
                            @if($scMember)
                                <a href="{{ $scMember->url() }}" class="sc-sp-writer-name">{{ $scAuthorName }}</a>
                            @else
                                <span class="sc-sp-writer-name">{{ $scAuthorName }}</span>
                            @endif
                        </div>
                    </div>
                @endif

                @if($scRecent->isNotEmpty())
                    <section class="sc-sp-card sc-sp-list" aria-labelledby="scRecentTitle">
                        <h2 class="sc-sp-side-title" id="scRecentTitle">تازه‌ترین نوشته‌ها</h2>
                        <ul class="sc-sp-recent">
                            @foreach($scRecent as $scItem)
                                <li>
                                    <a href="{{ route('blog.show', $scItem->slug) }}">
                                        <span class="sc-sp-recent-title">{{ $scItem->title }}</span>
                                        <span class="sc-sp-recent-meta">@if($scItem->published_at){{ \App\Support\JalaliDate::formatLong($scItem->published_at) }} · @endif{{ $scFa(\App\Support\JalaliDate::readMinutes($scItem->content)) }} دقیقه</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('blog.index') }}" class="sc-sp-all">همه‌ی نوشته‌های وبلاگ <i class="fa-solid fa-arrow-left" aria-hidden="true"></i></a>
                    </section>
                @endif

                @if($scRelated->isNotEmpty())
                    <section class="sc-sp-card sc-sp-list bs-bsg-related" id="bsSgRelated" aria-labelledby="bsSgRelatedTitle">{!! \App\Support\RelatedPosts::open() !!}
                        <h2 class="sc-sp-side-title" id="bsSgRelatedTitle">{{ \App\Support\BlogSingleSettings::relatedTitle() }}</h2>
                        <ul class="sc-sp-related">
                            @foreach($scRelated as $scItem)
                                <li><a href="{{ route('blog.show', $scItem->slug) }}"><i class="fa-solid fa-angle-left" aria-hidden="true"></i><span>{{ $scItem->title }}</span></a></li>
                            @endforeach
                        </ul>
                    {!! \App\Support\RelatedPosts::close() !!}</section>
                    {{-- «سرعت و عملکرد ‹ بخش پست‌های مرتبط»: ساخت محتوای template نزدیک دید --}}
                    @if(\App\Support\RelatedPosts::delayEnabled())
                        @include('frontend.partials._related_posts_assets')
                    @endif
                @endif
            </aside>
        </div>
    </div>

    <button type="button" class="sc-sp-focus-exit" data-sc-focus-exit><i class="fa-solid fa-xmark" aria-hidden="true"></i>خروج از حالت تمرکز</button>
</div>
<script defer src="{{ theme_asset('js/sc-post.js') }}"></script>
@endsection
