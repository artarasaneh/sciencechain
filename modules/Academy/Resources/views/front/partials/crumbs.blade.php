{{-- راهنمای مسیر و عنوانِ خودِ صفحه‌های آموزش (داخل container). نوار «عنوان و راهنمای مسیر» قالب جداست و صفحه پیش از
     container با @includeIf('frontend.partials._title_bar') می‌گذاردش؛ همان الگوی بایگانی وبلاگ
     (frontend/partials/_blog_archive_listing): کلاس bs-tb-inline این دو را وقتی نوار روشن است پنهان می‌کند و وقتی نوار
     h1 را دارد عنوانِ صفحه div است. ورودی‌ها: $title، $crumbs (آرایه‌ی [برچسب، آدرس|null])، $heading (پیش‌فرض true). --}}
@php
    $acHeading = $heading ?? true;
    $acTitleTag = \App\Support\TitleBreadcrumb::inlineTitleTag();
@endphp
<nav aria-label="breadcrumb" class="mb-3 bs-tb-inline">
    <ol class="breadcrumb small mb-0">
        @foreach($crumbs as $acI => $acCrumb)
            <li class="breadcrumb-item{{ $acI === count($crumbs) - 1 ? ' active' : '' }}"@if($acI === count($crumbs) - 1) aria-current="page"@endif>
                @if(! empty($acCrumb[1]))<a href="{{ $acCrumb[1] }}" class="text-decoration-none">{{ $acCrumb[0] }}</a>@else{{ $acCrumb[0] }}@endif
            </li>
        @endforeach
    </ol>
</nav>
@if($acHeading)
    <{{ $acTitleTag }} class="h4 mb-4 bs-tb-inline">{{ $title }}</{{ $acTitleTag }}>
@endif
