{{-- فهرست دوره‌ها و صفحه‌ی دسته‌ی دوره (Http/Controllers/Front/CatalogController). فیلترها فرم GET ساده‌اند و دقیقاً
     همان پارامترهای Rocket LMS را می‌سازند (free=on، discount=on، sort=…)؛ بدون جاوااسکریپت کار می‌کند. --}}
@extends('frontend.layouts.app')

@section('title', $title . ' | ' . bs_site_title())

@section('page-content')
@includeIf('frontend.partials._title_bar', ['bsTbTitle' => $title, 'bsTbCrumbs' => $crumbs])
<div class="container py-4 ac-catalog">
    @include('academy::front.partials.crumbs', ['title' => $title, 'crumbs' => $crumbs])

    @if(trim($description) !== '')
        @if($description !== strip_tags($description))
            <div class="mb-4 ac-catalog-desc ar-content">{!! \App\Support\ContentImages::optimize($description) !!}</div>
        @else
            <p class="mb-4 ac-catalog-desc">{{ $description }}</p>
        @endif
    @endif

    <div class="row g-4">
        <aside class="col-lg-3">
            @php
                $acSearch = \Modules\Academy\Support\CourseCatalog::search(request());
                // شمار فیلترهای فعال برای دکمه‌ی موبایل (ترتیب فیلتر نیست)
                $acActive = ($acSearch !== '' ? 1 : 0)
                    + (\Modules\Academy\Support\CourseCatalog::flag(request(), 'free') ? 1 : 0)
                    + (\Modules\Academy\Support\CourseCatalog::flag(request(), 'discount') ? 1 : 0);
            @endphp
            {{-- موبایل: فیلتر و دسته‌ها پشت یک دکمه تا دوره‌ها در صفحه‌ی اول دیده شوند؛ از lg همیشه باز
                 (collapse بوت‌استرپ + d-lg-block؛ تصمیم کاربر ۲۰۲۶-۱۲-۰۷) --}}
            <button class="btn btn-outline-secondary w-100 mb-3 d-flex d-lg-none justify-content-between align-items-center ac-catalog-toggle" type="button"
                    data-bs-toggle="collapse" data-bs-target="#acCatalogAside" aria-expanded="false" aria-controls="acCatalogAside">
                <span><i class="fa-solid fa-sliders me-2" aria-hidden="true"></i>فیلترها و دسته‌ها</span>
                @if($acActive > 0)
                    <span class="badge text-bg-primary">{{ $acActive }}</span>
                @endif
            </button>
            <div class="collapse d-lg-block" id="acCatalogAside">
                <form method="GET" action="{{ url()->current() }}" class="card mb-3 ac-catalog-filters">
                    <div class="card-header fw-bold">فیلترها</div>
                    <div class="card-body">
                        <label class="form-label small" for="acSearch">جستجو در عنوان</label>
                        <input type="search" id="acSearch" name="search" value="{{ $acSearch }}" class="form-control form-control-sm mb-3" maxlength="100">

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="free" value="on" id="acFree" @checked(\Modules\Academy\Support\CourseCatalog::flag(request(), 'free'))>
                            <label class="form-check-label" for="acFree">فقط رایگان</label>
                        </div>
                        @if(\Modules\Academy\Support\CourseCatalog::shopReady())
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="discount" value="on" id="acDiscount" @checked(\Modules\Academy\Support\CourseCatalog::flag(request(), 'discount'))>
                                <label class="form-check-label" for="acDiscount">فقط تخفیف‌دار</label>
                            </div>
                        @endif

                        <label class="form-label small" for="acSort">ترتیب</label>
                        <select id="acSort" name="sort" class="form-select form-select-sm mb-3">
                            <option value="newest" @selected($sort === 'newest')>جدیدترین</option>
                            <option value="bestsellers" @selected($sort === 'bestsellers')>پرطرفدارترین</option>
                            @if(\Modules\Academy\Support\CourseCatalog::shopReady())
                                <option value="expensive" @selected($sort === 'expensive')>گران‌ترین</option>
                                <option value="inexpensive" @selected($sort === 'inexpensive')>ارزان‌ترین</option>
                            @endif
                        </select>

                        <button type="submit" class="btn btn-primary btn-sm w-100">اعمال</button>
                    </div>
                </form>

                @if($categories->isNotEmpty())
                    <nav class="card mb-3 ac-catalog-categories" aria-label="دسته‌های دوره">
                        <div class="card-header fw-bold">دسته‌ها</div>
                        <div class="list-group list-group-flush">
                            <a href="{{ route('academy.catalog') }}" class="list-group-item list-group-item-action {{ $category === null ? 'active' : '' }}">همه‌ی دوره‌ها</a>
                            @foreach($categories as $acCat)
                                <a href="{{ route('academy.category', $acCat->slug) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $category?->id === $acCat->id || $category?->parent_id === $acCat->id ? 'active' : '' }}">
                                    <span>{{ $acCat->name }}</span>
                                    <span class="badge text-bg-light">{{ (int) $acCat->catalog_count }}</span>
                                </a>
                            @endforeach
                        </div>
                    </nav>
                @endif
            </div>
        </aside>

        <div class="col-lg-9">
            @if($courses->isEmpty())
                <div class="alert alert-light border text-center py-5">دوره‌ای با این فیلترها پیدا نشد.</div>
            @else
                <p class="small text-secondary mb-3">{{ $courses->total() }} دوره</p>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4">
                    @foreach($courses as $course)
                        @include('academy::front.partials.course-card', ['course' => $course])
                    @endforeach
                </div>
                <div class="mt-4">
                    {{ $courses->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
