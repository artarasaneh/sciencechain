{{-- صفحه‌بندی قالب ساینس‌چین، جای pagination::bootstrap-5: $paginator->links('frontend.partials.sc._pagination').
     Laravel خودش $paginator و $elements را می‌دهد. فرق با نسخه‌ی Bootstrap:
     - پیوند صفحه‌ی ۱ بدون ?page=1. آن آدرس با CanonicalQueryRedirect هسته ۳۰۱ می‌خورد و پیوند داخلی نباید به ریدایرکت برسد.
     - ارقام فارسی و بدون متن «نمایش ۱ تا ۲۰ از …».
     - زیر 576px فقط صفحه‌ی اول، آخر، جاری و دو همسایه‌اش دیده می‌شوند و جای بقیه یک «…» (همه در HTML می‌مانند،
       فقط با d-none پنهان‌اند) تا دکمه‌ها در یک خط جا شوند.
     همه‌ی پیوندها <a href> واقعی‌اند تا خزنده صفحه‌های بعدی را پیدا کند. --}}
@if($paginator->hasPages())
@php
    // page=1 را از هر جای رشته‌ی پرس‌وجو برمی‌دارد (page=10 و page=12 دست نمی‌خورند)
    $scPageUrl = fn (?string $url) => $url === null ? null : rtrim(preg_replace('/(?<=[?&])page=1(?:&|$)/', '', $url), '?&');
    $scFa = fn ($n) => \App\Support\JalaliDate::faDigits((string) $n);
    $scCurrent = $paginator->currentPage();
    $scLast = $paginator->lastPage();
    $scGap = false; // داخل رشته‌ای از صفحه‌های پنهانِ موبایل که «…»اش چاپ شده
@endphp
<nav class="sc-pages" aria-label="صفحه‌بندی">
    <ul class="pagination">
        @if($paginator->onFirstPage())
            <li class="page-item disabled" aria-disabled="true"><span class="page-link"><i class="fa-solid fa-angle-right" aria-hidden="true"></i><span class="visually-hidden">صفحه‌ی قبل</span></span></li>
        @else
            <li class="page-item"><a class="page-link" href="{{ $scPageUrl($paginator->previousPageUrl()) }}" rel="prev"><i class="fa-solid fa-angle-right" aria-hidden="true"></i><span class="visually-hidden">صفحه‌ی قبل</span></a></li>
        @endif

        @foreach($elements as $element)
            @if(is_string($element))
                <li class="page-item disabled{{ $scGap ? ' d-none d-sm-block' : '' }}" aria-disabled="true"><span class="page-link">…</span></li>
                @php $scGap = true; @endphp
            @endif
            @if(is_array($element))
                @foreach($element as $page => $url)
                    @php $scFar = $page != 1 && $page != $scLast && abs($page - $scCurrent) > 1; @endphp
                    @if($scFar && ! $scGap)
                        <li class="page-item disabled d-sm-none" aria-hidden="true"><span class="page-link">…</span></li>
                    @endif
                    @php $scGap = $scFar; @endphp
                    @if($page == $scCurrent)
                        <li class="page-item active" aria-current="page"><span class="page-link">{{ $scFa($page) }}</span></li>
                    @else
                        <li class="page-item{{ $scFar ? ' d-none d-sm-block' : '' }}"><a class="page-link" href="{{ $scPageUrl($url) }}">{{ $scFa($page) }}</a></li>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if($paginator->hasMorePages())
            <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next"><i class="fa-solid fa-angle-left" aria-hidden="true"></i><span class="visually-hidden">صفحه‌ی بعد</span></a></li>
        @else
            <li class="page-item disabled" aria-disabled="true"><span class="page-link"><i class="fa-solid fa-angle-left" aria-hidden="true"></i><span class="visually-hidden">صفحه‌ی بعد</span></span></li>
        @endif
    </ul>
</nav>
@endif
