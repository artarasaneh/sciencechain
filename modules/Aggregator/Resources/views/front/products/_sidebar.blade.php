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
                <svg width="12" height="12"><path d="M10.8,10.8L10.8,10.8c-0.4,0.4-1,0.4-1.4,0L6,7.4l-3.4,3.4c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L4.6,6L1.2,2.6c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L6,4.6l3.4-3.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L7.4,6l3.4,3.4C11.2,9.8,11.2,10.4,10.8,10.8z" /></svg>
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
                                <span class="filter__arrow"><svg width="12px" height="7px"><path d="M0.286,0.273 L0.286,0.273 C-0.070,0.629 -0.075,1.204 0.276,1.565 L5.516,6.993 L10.757,1.565 C11.108,1.204 11.103,0.629 10.747,0.273 L10.747,0.273 C10.385,-0.089 9.796,-0.086 9.437,0.279 L5.516,4.296 L1.596,0.279 C1.237,-0.086 0.648,-0.089 0.286,0.273 Z" /></svg></span>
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
                                <span class="filter__arrow"><svg width="12px" height="7px"><path d="M0.286,0.273 L0.286,0.273 C-0.070,0.629 -0.075,1.204 0.276,1.565 L5.516,6.993 L10.757,1.565 C11.108,1.204 11.103,0.629 10.747,0.273 L10.747,0.273 C10.385,-0.089 9.796,-0.086 9.437,0.279 L5.516,4.296 L1.596,0.279 C1.237,-0.086 0.648,-0.089 0.286,0.273 Z" /></svg></span>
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
