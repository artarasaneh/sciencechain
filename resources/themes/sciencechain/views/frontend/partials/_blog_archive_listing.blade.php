{{-- بایگانی وبلاگ (/blog)، دسته (/{دسته‌بندی}/{slug}) و برچسب (/tag/{slug}) در قالب ساینس‌چین. جای بدنه‌ی مشترک
     bootstrap-classic با همان ورودی‌ها ($posts، $bsBlogArchiveTbTitle، $bsBlogArchiveTbCrumbs، $bsBlogArchiveUseTitleType،
     $bsBlogArchiveH1Html، $bsBlogArchiveDesc)؛ کنترلرها، داده و سئو همان هسته‌اند.
     درخواست صاحب سایت ۲۰۲۶-۱۲-۰۹: ۲۰ مقاله در هر صفحه، ۴ ستون در هر ردیف، کادر تصویر یکسان.
     - تعداد در هر صفحه را کنترلر هسته از «وبلاگ ‹ تنظیمات بایگانی ‹ تعداد پست‌ها» می‌خواند؛
       docs/site/theme/activate-theme.php آن را ۲۰ می‌کند.
     - ستون‌ها مثل فهرست دوره‌ها: ۱ / ۲ / ۳ / ۴ در عرض <576 / <992 / <1200 / ≥1200.
     - کارت همان کارت وبلاگ صفحه‌ی اول است (frontend/partials/sc/_post_card) با کادر ۱۶:۹.
     - سئوی صفحه‌بندی کار هسته است و این‌جا دست نخورده: canonical هر صفحه خودش (App\Support\ArchiveSeo)، prev/next،
       «صفحه N» در title و description، ?page=1 ⇒ ۳۰۱ (CanonicalQueryRedirect). این‌جا فقط: پیوند صفحه‌ی ۱ بدون
       ?page=1 (frontend/partials/sc/_pagination) و توضیح دسته/برچسب فقط روی صفحه‌ی ۱، مثل خود هسته.
     - از «وبلاگ ‹ تنظیمات بایگانی» این‌ها کار می‌کنند: تعداد پست‌ها، «نوع عنوان» /blog، «توضیحات بعدی». الگو، نوار کناری،
       اندازه‌ی تصویر، چکیده، «ادامه مطلب»، آیکون‌ها و مدادهای ویرایش این‌جا اثری ندارند. --}}
@php
    $bsBlogArchiveTbTitle ??= 'وبلاگ';
    $bsBlogArchiveTbCrumbs ??= [['خانه', url('/')], ['وبلاگ', null]];
    $bsBlogArchiveUseTitleType ??= false;
    $bsBlogArchiveH1Html ??= null;
    $bsBlogArchiveDesc ??= '';

    // «نوع عنوان» فقط برای /blog: همان منطق بدنه‌ی هسته
    $bsBlogTitleOff = false;
    $bsBlogTitleCustom = '';
    if ($bsBlogArchiveUseTitleType) {
        $bsBlogTitleType = \App\Support\BlogArchiveSettings::titleType();
        $bsBlogTitleOff = $bsBlogTitleType === 'disabled';
        $bsBlogTitleCustom = \App\Support\BlogArchiveSettings::titleContentFor($bsBlogTitleType, \App\Support\BlogArchiveSettings::titleImage(), \App\Support\BlogArchiveSettings::titleShortcode(), \App\Support\BlogArchiveSettings::titlePage());
        if ($bsBlogTitleCustom !== '') {
            $bsBlogTitleOff = true;
        }
        $bsBlogTbOverride = \App\Support\BlogArchiveSettings::titleBarOverride($bsBlogTitleType, $bsBlogTitleCustom);
        if ($bsBlogTbOverride !== null) {
            request()->attributes->set(\App\Support\TitleBreadcrumb::TYPE_OVERRIDE_ATTR, $bsBlogTbOverride);
        }
    }

    $scPage = $posts->currentPage();
    $scFa = fn ($n) => \App\Support\JalaliDate::faDigits((string) $n);
    // توضیح دسته/برچسب فقط روی صفحه‌ی ۱ (هسته هم همین را می‌کند؛ متن یکسان روی صفحه‌ی ۲، ۳، … محتوای تکراری است)
    $scDesc = \App\Support\ArchiveSeo::currentPage() >= 2 ? '' : trim((string) $bsBlogArchiveDesc);
    $scDescIsHtml = $scDesc !== strip_tags($scDesc);
    $scDescAfter = \App\Support\BlogArchiveSettings::descriptionAfter();
    if ($posts->isNotEmpty()) {
        $posts->getCollection()
            ->loadMissing(['user', 'category'])
            ->loadCount(['comments as sc_comments_count' => fn ($q) => $q->approved()]);
    }
    // عرض واقعی کارت در هر شکست (container 540/720/960/1140 با ۲/۲/۳/۴ ستون)
    $scSizes = '(max-width: 575px) 100vw, (max-width: 767px) 260px, (max-width: 991px) 350px, (max-width: 1199px) 305px, 270px';
    $scFirstPageUrl = rtrim(preg_replace('/(?<=[?&])page=\d+(?:&|$)/', '', $posts->url(1)), '?&');
@endphp
@include('frontend.partials._title_bar', ['bsTbTitle' => $bsBlogArchiveTbTitle, 'bsTbCrumbs' => $bsBlogArchiveTbCrumbs])
<div class="sc-catalog sc-blog">
    <div class="container sc-archive" id="bsBlogContainer">
        @if($bsBlogArchiveUseTitleType)
            <div id="bsBlogTitleBlock" class="mb-3" @if($bsBlogTitleCustom === '') style="display:none" @endif>{!! $bsBlogTitleCustom !!}</div>
        @endif
        <nav aria-label="breadcrumb" class="mb-3 bs-tb-inline" id="bsBlogBreadcrumb" @if($bsBlogTitleOff) style="display:none" @endif>
            <ol class="breadcrumb small mb-0">
                @foreach($bsBlogArchiveTbCrumbs as $scI => $scCrumb)
                    <li class="breadcrumb-item{{ $scI === count($bsBlogArchiveTbCrumbs) - 1 ? ' active' : '' }}"@if($scI === count($bsBlogArchiveTbCrumbs) - 1) aria-current="page"@endif>
                        @if(! empty($scCrumb[1]))<a href="{{ $scCrumb[1] }}" class="text-decoration-none">{{ $scCrumb[0] }}</a>@else{{ $scCrumb[0] }}@endif
                    </li>
                @endforeach
            </ol>
        </nav>
        @php $scTitleTag = \App\Support\TitleBreadcrumb::inlineTitleTag(); @endphp{{-- یک h1 در صفحه: وقتی نوار عنوان h1 را دارد این div است --}}
        <{{ $scTitleTag }} class="h4 mb-4 bs-tb-inline" id="bsBlogTitle" @if($bsBlogTitleOff) style="display:none" @endif>{!! $bsBlogArchiveH1Html ?? e($bsBlogArchiveTbTitle) !!}</{{ $scTitleTag }}>

        @if($scDesc !== '' && ! $scDescAfter)
            @if($scDescIsHtml)<div class="mb-4 sc-archive-desc ar-content" id="bsBlogCatDesc">{!! $scDesc !!}</div>@else<p class="mb-4 sc-archive-desc" id="bsBlogCatDesc">{{ $scDesc }}</p>@endif
        @endif

        <div class="sc-catalog-bar">
            <span class="sc-catalog-count">
                {{ $scFa($posts->total()) }} مقاله
                @if($scPage > 1 && $scPage <= $posts->lastPage())
                    <span class="sc-catalog-count-sep" aria-hidden="true">·</span> صفحه‌ی {{ $scFa($scPage) }} از {{ $scFa($posts->lastPage()) }}
                @endif
            </span>
        </div>

        @if($posts->isEmpty())
            <div class="sc-catalog-empty">
                <p>{{ $scPage > 1 ? 'این صفحه مطلبی ندارد.' : 'مطلبی یافت نشد.' }}</p>
                @if($scPage > 1 && $posts->total() > 0)
                    <a href="{{ $scFirstPageUrl }}" class="sc-btn sc-btn-outline">صفحه‌ی اول</a>
                @endif
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4 sc-blog-grid" id="bsBlogGrid">
                @foreach($posts as $post)
                    <div class="col">
                        @include('frontend.partials.sc._post_card', ['scPost' => $post, 'scPostHeading' => 'h2', 'scPostPriority' => $loop->first && $scPage === 1, 'scPostSizes' => $scSizes])
                    </div>
                @endforeach
            </div>
            @if($posts->hasPages())
                <div class="sc-catalog-pages">
                    {{ $posts->links('frontend.partials.sc._pagination') }}
                </div>
            @endif
        @endif

        @if($scDesc !== '' && $scDescAfter)
            @if($scDescIsHtml)<div class="mt-5 mb-0 sc-archive-desc ar-content" id="bsBlogCatDesc">{!! $scDesc !!}</div>@else<p class="mt-5 mb-0 sc-archive-desc" id="bsBlogCatDesc">{{ $scDesc }}</p>@endif
        @endif
    </div>
</div>
