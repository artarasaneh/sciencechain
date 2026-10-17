{{-- ═══ سطح ۳ — وبلاگ ‹ صفحه جستجو (Capture112) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/blog-search.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/blog-search.js
                            (کلیدهای draft + رفتار پنل + ارسال پیش‌نمایش بعد از لود آیفریم)
     ③ ذخیره (PHP):         BootstrapCustomizerController — blogSearchDefaults() / blogSearchRules() /
                            applyBlogSearchSettings() (طبق RULES.md ۴.۸ داخل همون کنترلر — grep: blogSearch)
     ④ مقادیر محاسبه‌ای سایت: app/Support/BlogSearchSettings.php
     ⑤ رندر صفحه‌ی جستجو:   resources/themes/bootstrap-classic/views/frontend/search/index.blade.php
                            (مارک‌آپ خودش جدا نشد — این فایل خودش قبلاً مستقل/تک‌منظوره‌ست، طبق RULES.md ۴.۱۰.۶)
                            + app/Http/Controllers/Front/SearchController.php (خوندن posts_per_page/sort_by/sort_order)
     ⑥ پیش‌نمایش زنده‌ی سایت: شاخه‌ی msg.field === 'blog_search' در resources/themes/bootstrap-classic/views/layouts/app.blade.php
                            (فقط «نوارکناری»/«پیشوند عنوان» — «پست تایپ‌ها»/«تعداد»/«ترتیب» نیاز به کوئری واقعی
                            دارن، در iframe بدون ذخیره شبیه‌سازی نمی‌شن، بعد از «انتشار» اعمال می‌شن)
     ⑦ تست:                 e2e/customizer-edit-pencils.spec.mjs (مدادهای «نوار کناری»/«پیشوند عنوان»)؛
                            tests/Feature/CustomizerBlogSearchTest.php (Pest، ذخیره/رندر/Honest Gapها)؛
                            e2e/customizer-blog-search-fuzz.spec.mjs (۴۲۲ fuzz + هندسه‌ی اسکرول افقی)
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/صدا زدن در bootstrap-customizer.js؛ شاخه‌ی msg.field === 'blog_search' در layouts/app.blade.php قالب؛
     bsEditSettingsPage: 'blog-search' در frontend/search/index.blade.php.
     ⚠️ دست‌نخورده (چندبخشی/مشترک، طبق RULES.md ۴.۱۰.۶): $bcBlogSidebarOptions (در bootstrap-customizer.blade.php
     تعریف می‌شه — «وبلاگ ‹ تنظیمات برای هر نوشته»/«پروژه‌ها» هم عیناً همین رو استفاده می‌کنن)، ثابت کلاس
     BLOG_ARCHIVE_SIDEBAR_OPTIONS، و تابع مشترک bscApplyBlogSidebar() در layouts/app.blade.php (پیش‌نمایش
     زنده‌ی «پروژه‌ها» هم همین رو reuse می‌کند). BLOG_SEARCH_SORT_ORDER_OPTIONS/BLOG_SEARCH_SORT_BY_OPTIONS
     مخصوص همین بخش‌اند، منتقل شدن.

     «نوارکناری»: همون تابع `wireTextGridDropdown`، Setting
     مستقل `blog_search_sidebar`. «تعداد پست در هر صفحه»:
     عکس مرجع اسلایدر نشون داد (عیناً الگوی «تنظیمات
     بایگانی») با اینکه متن کاربر «باکس متنی» نوشت — تصمیم
     گزارش‌شده: چون تصویر صریح‌تر و هم‌راستا با فیلد مشابه
     خودِ همین منوعه، عدد+اسلایدر انتخاب شد. --}}
<div class="pbc-page" data-page="blog-search">
    <div class="pbc-crumb" data-goto="blog"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ - صفحه جستجو</span></div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
            <button type="button" id="pbcBlogSearchSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                <span id="pbcBlogSearchSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['blog_search_sidebar']] }}</span>
            </button>
            <div id="pbcBlogSearchSidebarMenu" class="pbc-layout-menu pbc-menu-centered">
                <div class="pbc-sidebar-grid">
                    @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                        <button type="button" class="pbc-sidebar-opt {{ $settings['blog_search_sidebar'] === $bcKey ? 'active' : '' }}" data-blog-search-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>پیشوند عنوان</span>
            <input type="text" class="pb-input" style="width:160px" maxlength="200" id="pbcBlogSearchTitlePrefix" value="{{ $settings['blog_search_title_prefix'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>پست تایپ ها</span>
            <input type="text" class="pb-input" style="width:160px" maxlength="500" id="pbcBlogSearchPostTypes" value="{{ $settings['blog_search_post_types'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تعداد پست در هر صفحه</label>
            <input type="number" class="pb-input" style="width:64px" min="1" max="50" step="1" id="pbcBlogSearchPostsPerPageNum" value="{{ $settings['blog_search_posts_per_page'] }}">
        </div>
        <input type="range" style="width:100%;margin-top:8px" min="1" max="20" step="1" id="pbcBlogSearchPostsPerPageRange" value="{{ $settings['blog_search_posts_per_page'] }}">
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>مرتب سازی پست ها</span>
            <select class="pbc-select" id="pbcBlogSearchSortOrder">
                <option value="default" {{ $settings['blog_search_sort_order'] === 'default' ? 'selected' : '' }}>~ پیش‌فرض ~</option>
                <option value="asc" {{ $settings['blog_search_sort_order'] === 'asc' ? 'selected' : '' }}>صعودی</option>
                <option value="desc" {{ $settings['blog_search_sort_order'] === 'desc' ? 'selected' : '' }}>نزولی</option>
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>مرتب با</span>
            <select class="pbc-select" id="pbcBlogSearchSortBy">
                <option value="default" {{ $settings['blog_search_sort_by'] === 'default' ? 'selected' : '' }}>~ پیش‌فرض ~</option>
                <option value="date" {{ $settings['blog_search_sort_by'] === 'date' ? 'selected' : '' }}>تاریخ</option>
                <option value="id" {{ $settings['blog_search_sort_by'] === 'id' ? 'selected' : '' }}>شناسه</option>
                <option value="title" {{ $settings['blog_search_sort_by'] === 'title' ? 'selected' : '' }}>عنوان</option>
                <option value="random" {{ $settings['blog_search_sort_by'] === 'random' ? 'selected' : '' }}>تصادفی</option>
                <option value="comments" {{ $settings['blog_search_sort_by'] === 'comments' ? 'selected' : '' }}>دیدگاه ها</option>
            </select>
        </div>
    </div>
</div>
