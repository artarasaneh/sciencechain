{{-- کارت نوشته‌ی وبلاگ قالب ساینس‌چین: بخش وبلاگ صفحه‌ی اول و بایگانی‌های وبلاگ/دسته/برچسب
     (frontend/partials/_blog_archive_listing).
     ورودی‌ها:
       $scPost          نوشته، با user و category بارشده و sc_comments_count (loadCount دیدگاه‌های تأییدشده)
       $scPostHeading   'h2' | 'h3' (پیش‌فرض h3؛ بایگانی h2 می‌دهد چون h1 صفحه همان عنوان بایگانی است)
       $scPostPriority  true فقط برای اولین تصویر صفحه (نامزد LCP)
       $scPostSizes     sizes تصویر (پیش‌فرض ResponsiveImage::SIZES_CARD)
     کادر تصویر ۱۶:۹ ثابت است (کاورها اغلب ۱۲۸۰×۷۲۰)؛ نوشته‌ی بی‌تصویر یک کاور ساده با نشان سایت و نام دسته می‌گیرد. --}}
@php
    $scPostTag = ($scPostHeading ?? 'h3') === 'h2' ? 'h2' : 'h3';
    $scPostUrl = route('blog.show', $scPost->slug);
@endphp
<article class="sc-post-card">
    <div class="sc-post-media{{ $scPost->featured_image ? '' : ' is-empty' }}">
        <a href="{{ $scPostUrl }}" tabindex="-1" aria-hidden="true">
            @if($scPost->featured_image)
                <img src="{{ asset('storage/' . $scPost->featured_image) }}"{!! \App\Support\ResponsiveImage::attrs($scPost->featured_image, (bool) ($scPostPriority ?? false), $scPostSizes ?? \App\Support\ResponsiveImage::SIZES_CARD) !!} alt="{{ $scPost->title }}">
            @else
                <span class="sc-post-noimg">
                    <img src="{{ theme_asset('img/logo.webp') }}" alt="" width="520" height="120" loading="lazy">
                    @if($scPost->category)
                        <span class="sc-post-noimg-cat">{{ $scPost->category->name }}</span>
                    @endif
                </span>
            @endif
        </a>
        @if($scPost->published_at)
            <span class="sc-post-date"><i class="fa-regular fa-calendar" aria-hidden="true"></i>{{ \App\Support\JalaliDate::formatLong($scPost->published_at) }}</span>
        @endif
    </div>
    <div class="sc-post-body">
        <a href="{{ $scPostUrl }}" class="sc-course-title-link"><{{ $scPostTag }} class="sc-post-title">{{ $scPost->title }}</{{ $scPostTag }}></a>
        @if($scPost->excerpt)
            <p class="sc-post-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($scPost->excerpt), 110) }}</p>
        @endif
        <div class="sc-post-foot">
            <span><i class="fa-regular fa-user" aria-hidden="true"></i>{{ $scPost->user?->name ?? bs_site_title() }}</span>
            <span><i class="fa-regular fa-comment" aria-hidden="true"></i>{{ \App\Support\JalaliDate::faDigits((string) (int) $scPost->sc_comments_count) }}</span>
        </div>
    </div>
</article>
