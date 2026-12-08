{{--
    سایدبار فیلتر مشترک — فاز ۰۷b. دو حالت:
    - $category ست شده (صفحه‌ی دسته‌بندی): لینک والد (اگر باشد) + دسته‌ی
      فعلی highlight شده + فرزندان مستقیم به‌عنوان زیرلینک.
    - $category === null (/products، بدون دسته‌ی جاری): درخت سطح‌بالا
      ($topCategories) بدون هیچ highlight ای، چون این صفحه به یک دسته
      محدود نیست.
    ورودی‌های مشترک: $priceMin, $priceMax, $sort, $filterActionUrl (آدرس
    submit فرم فیلتر قیمت — در /products صفحه‌ی index، در صفحه‌ی دسته‌بندی
    همان دسته‌ی جاری).
--}}
<div class="sidebar sidebar--offcanvas--always">
    <div class="sidebar__backdrop"></div>
    <div class="sidebar__body">
        <div class="sidebar__header">
            <div class="sidebar__title">فیلترها</div>
            <button class="sidebar__close" type="button">
                <svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><path d="M2.1.7 6 4.6 9.9.7l1.4 1.4L7.4 6l3.9 3.9-1.4 1.4L6 7.4l-3.9 3.9-1.4-1.4L4.6 6 .7 2.1z"/></svg>
            </button>
        </div>
        <div class="sidebar__content">
            <div class="widget widget-filters widget-filters--offcanvas--always" data-collapse data-collapse-opened-class="filter--opened">
                <div class="widget__header widget-filters__header">
                    <h4>فیلترها</h4>
                </div>
                <div class="widget-filters__list">
                    {{-- دسته‌بندی‌ها --}}
                    <div class="widget-filters__item">
                        <div class="filter filter--opened" data-collapse-item>
                            <button type="button" class="filter__title" data-collapse-trigger>
                                دسته‌بندی‌ها
                                <span class="filter__arrow"><svg width="12" height="7" viewBox="0 0 12 7" aria-hidden="true"><path d="M1.3 0 6 4.7 10.7 0 12 1.3 6 7 0 1.3z"/></svg></span>
                            </button>
                            <div class="filter__body" data-collapse-content>
                                <div class="filter__container">
                                    <div class="filter-categories">
                                        <ul class="filter-categories__list">
                                            @if($category)
                                                @if($category->parent)
                                                <li class="filter-categories__item">
                                                    <a href="{{ route('aggregator.products.category', $category->parent->slug) }}">↑ {{ $category->parent->name }}</a>
                                                </li>
                                                @endif
                                                <li class="filter-categories__item filter-categories__item--current">
                                                    <span>{{ $category->name }}</span>
                                                </li>
                                                @foreach($children as $child)
                                                <li class="filter-categories__item" style="padding-inline-start:1rem;">
                                                    <a href="{{ route('aggregator.products.category', $child->slug) }}">{{ $child->name }}</a>
                                                </li>
                                                @endforeach
                                            @else
                                                @foreach($topCategories as $top)
                                                <li class="filter-categories__item">
                                                    <a href="{{ route('aggregator.products.category', $top->slug) }}">{{ $top->name }}</a>
                                                </li>
                                                @endforeach
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    {{-- فیلتر محدوده قیمت --}}
                    <div class="widget-filters__item">
                        <div class="filter filter--opened" data-collapse-item>
                            <button type="button" class="filter__title" data-collapse-trigger>
                                محدوده قیمت
                                <span class="filter__arrow"><svg width="12" height="7" viewBox="0 0 12 7" aria-hidden="true"><path d="M1.3 0 6 4.7 10.7 0 12 1.3 6 7 0 1.3z"/></svg></span>
                            </button>
                            <div class="filter__body" data-collapse-content>
                                <div class="filter__container">
                                    <form method="GET" action="{{ $filterActionUrl }}" id="price-filter-form">
                                        @if($sort)<input type="hidden" name="sort" value="{{ $sort }}">@endif
                                        <div class="d-flex" style="gap:.5rem;">
                                            <input type="number" name="price_min" value="{{ $priceMin }}" placeholder="حداقل" class="form-control form-control-sm" min="0">
                                            <input type="number" name="price_max" value="{{ $priceMax }}" placeholder="حداکثر" class="form-control form-control-sm" min="0">
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm mt-2 w-100">اعمال فیلتر</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @if($priceMin !== null || $priceMax !== null)
                <div class="widget-filters__actions d-flex mt-4 mx-4">
                    <a href="{{ $filterActionUrl }}{{ $sort ? '?sort=' . $sort : '' }}" class="btn btn-secondary btn-sm">پاک کردن فیلتر قیمت</a>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
