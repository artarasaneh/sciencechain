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
                    <svg width="7" height="11" viewBox="0 0 7 11" aria-hidden="true"><path d="M7 1.4 5.6 0 0 5.5 5.6 11 7 9.6 2.9 5.5z"/></svg>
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
                    <svg width="7" height="11" viewBox="0 0 7 11" aria-hidden="true"><path d="M0 1.4 1.4 0 7 5.5 1.4 11 0 9.6 4.1 5.5z"/></svg>
                </span>
            </a>
        </li>
    </ul>
</div>
@endif
