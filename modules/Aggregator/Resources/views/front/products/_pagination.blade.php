{{--
    صفحه‌بندی مشترک — فاز ۰۷b (بازسازی از پیمایش قبلی $products->links()).
    قبلی این‌ها به view پیش‌فرض ونداری «tailwind» لاراول رندر می‌شدند که
    اصلاً روی سایت لود نمی‌شود (تم فقط Bootstrap + CSS خودش را لود می‌کند،
    نه Tailwind) — نتیجه HTML بی‌استایل که زیر dir=rtl به‌هم‌ریخته دیده
    می‌شد. این مارک‌آپ عیناً از الگوی واقعی و درست تم گرفته شده (همان
    resources/views/frontend/posts/index.blade.php که با کلاس‌های واقعی
    style.rtl.css کار می‌کند) — نه یک ونداری سراسری override شده (که روی
    صفحات ادمین Tailwind-دار هم اثر می‌گذاشت)، بلکه یک partial محلی همین
    ماژول، include شده به‌جای ()links.
--}}
@if($products->hasPages())
<div class="products-view__pagination mt-4">
    <ul class="pagination">
        {{-- قبلی --}}
        <li class="page-item {{ $products->onFirstPage() ? 'disabled' : '' }}">
            <a class="page-link page-link--with-arrow"
               href="{{ $products->previousPageUrl() ?? '#' }}" aria-label="قبلی">
                <span class="page-link__arrow page-link__arrow--left" aria-hidden="true">
                    <svg width="7" height="11"><path d="M6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z"/></svg>
                </span>
            </a>
        </li>
        {{-- صفحات --}}
        @foreach($products->getUrlRange(1, $products->lastPage()) as $page => $url)
        <li class="page-item {{ $products->currentPage() == $page ? 'active' : '' }}">
            @if($products->currentPage() == $page)
                <span class="page-link">{{ $page }}</span>
            @else
                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
            @endif
        </li>
        @endforeach
        {{-- بعدی --}}
        <li class="page-item {{ !$products->hasMorePages() ? 'disabled' : '' }}">
            <a class="page-link page-link--with-arrow"
               href="{{ $products->nextPageUrl() ?? '#' }}" aria-label="بعدی">
                <span class="page-link__arrow page-link__arrow--right" aria-hidden="true">
                    <svg width="7" height="11"><path d="M0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9C-0.1,9.8-0.1,10.4,0.3,10.7z"/></svg>
                </span>
            </a>
        </li>
    </ul>
</div>
@endif
