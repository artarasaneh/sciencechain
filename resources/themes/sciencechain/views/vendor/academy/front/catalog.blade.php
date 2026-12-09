{{-- فهرست دوره‌ها و صفحه‌ی دسته‌ی دوره در قالب ساینس‌چین (جای academy::front.catalog هسته؛ کنترلر و داده همان است).
     درخواست صاحب سایت ۲۰۲۶-۱۲-۰۹: چهار دوره در هر ردیف، بدون ستون فیلترها و دسته‌ها، تصویر در کادر ثابت.
     - کارت همان کارت صفحه‌ی اول است (frontend/partials/sc/_course_card): تصویر در کادر ۱۶:۹ با object-fit.
     - دسته‌ها از منوی «دسته بندی ها»ی سربرگ در دسترس‌اند؛ جستجو از نوار بالا (?search=).
     - پارامترهایی که هنوز از بیرون می‌رسند (search، free، discount، sort؛ مثلاً «مشاهده همه»ی صفحه‌ی اول) کار
       می‌کنند و به‌صورت برچسبِ قابل‌حذف بالای فهرست دیده می‌شوند تا معلوم باشد چرا فهرست کوتاه‌تر یا مرتب‌تر است. --}}
@extends('frontend.layouts.app')

@section('title', $title . ' | ' . bs_site_title())

@php
    use Modules\Academy\Support\CourseCatalog;

    $scSearch = CourseCatalog::search(request());
    $scSortLabels = ['bestsellers' => 'پرفروش‌ترین', 'expensive' => 'گران‌ترین', 'inexpensive' => 'ارزان‌ترین'];
    // هر برچسب: [متن، آدرس همین صفحه بدون آن پارامتر]
    $scWithout = fn (string $key) => url()->current() . (($q = http_build_query(\Illuminate\Support\Arr::except(request()->query(), [$key, 'page']))) !== '' ? '?' . $q : '');
    $scChips = [];
    if ($scSearch !== '') {
        $scChips[] = ['جستجو: «' . $scSearch . '»', $scWithout('search')];
    }
    if (CourseCatalog::flag(request(), 'free')) {
        $scChips[] = ['فقط رایگان', $scWithout('free')];
    }
    if (CourseCatalog::flag(request(), 'discount')) {
        $scChips[] = ['فقط تخفیف‌دار', $scWithout('discount')];
    }
    if (isset($scSortLabels[$sort])) {
        $scChips[] = ['ترتیب: ' . $scSortLabels[$sort], $scWithout('sort')];
    }
@endphp

@section('page-content')
@includeIf('frontend.partials._title_bar', ['bsTbTitle' => $title, 'bsTbCrumbs' => $crumbs])
<div class="sc-catalog">
    <div class="container ac-catalog">
        @include('academy::front.partials.crumbs', ['title' => $title, 'crumbs' => $crumbs])

        @if(trim($description) !== '')
            @if($description !== strip_tags($description))
                <div class="mb-4 ac-catalog-desc ar-content">{!! \App\Support\ContentImages::optimize($description) !!}</div>
            @else
                <p class="mb-4 ac-catalog-desc">{{ $description }}</p>
            @endif
        @endif

        <div class="sc-catalog-bar">
            <span class="sc-catalog-count">{{ \App\Support\JalaliDate::faDigits((string) $courses->total()) }} دوره</span>
            @if($scChips !== [])
                <ul class="sc-chips" aria-label="فیلترهای فعال">
                    @foreach($scChips as [$scChipLabel, $scChipUrl])
                        <li><a href="{{ $scChipUrl }}" class="sc-chip" aria-label="حذف {{ $scChipLabel }}">{{ $scChipLabel }}<i class="fa-solid fa-xmark" aria-hidden="true"></i></a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if($courses->isEmpty())
            <div class="sc-catalog-empty">
                <p>دوره‌ای پیدا نشد.</p>
                @if($scChips !== [] || $category !== null)
                    <a href="{{ route('academy.catalog') }}" class="sc-btn sc-btn-outline">همه‌ی دوره‌ها</a>
                @endif
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4 sc-catalog-grid">
                @foreach($courses as $course)
                    <div class="col">
                        @include('frontend.partials.sc._course_card', ['course' => $course])
                    </div>
                @endforeach
            </div>
            @if($courses->hasPages())
                <div class="sc-catalog-pages">
                    {{ $courses->links('frontend.partials.sc._pagination') }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
