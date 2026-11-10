{{-- ═══ سطح ۳ — وبلاگ ‹ تنظیمات بایگانی ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/blog-archive-settings.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/blog-archive-settings.js
                            (کلیدهای draft + رفتار پنل + ارسال پیش‌نمایش بعد از لود آیفریم)
     ③ ذخیره (PHP):         BootstrapCustomizerController — blogArchiveDefaults() / blogArchiveRules() /
                            applyBlogArchiveSettings() (طبق RULES.md ۴.۸ داخل همون کنترلر — grep: blogArchive)
     ④ مقادیر محاسبه‌ای سایت: app/Support/BlogArchiveSettings.php
     ⚠️ $bcBlogTitleTypeOptions/$bcBlogSidebarOptions/$bcBlogImageSizeOptions در bootstrap-customizer.blade.php
     (نه این‌جا) تعریف می‌شن — «وبلاگ ‹ تنظیمات برای هر نوشته»/«وبلاگ ‹ صفحه جستجو»/«پروژه‌ها» هم عیناً
     همین‌ها رو استفاده می‌کنن؛ @include این‌ها رو از محدوده‌ی parent به ارث می‌بره.
     ⑤ رندر آرشیو وبلاگ:    frontend/partials/_blog_archive_listing.blade.php (بدنه‌ی مشترک — یکسان‌سازی
                            ۲۰۲۶-۱۰-۲۰) که هر سه‌ی frontend/posts/index.blade.php (/blog)،
                            frontend/category/show.blade.php (/{دسته‌بندی}/{slug})، و
                            frontend/tag/show.blade.php (/tag/{slug}) آن را @include می‌کنن؛ کلاس‌های
                            bs-blog-* در همین partial به «وبلاگ ‹ استایل دهی به آرشیو» (زیربخش خواهر، خارج
                            از scope این جداسازی) هم تعلق دارن)
     ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_blog_archive_settings_preview.blade.php
     ⑦ تست:                 tests/Feature/CustomizerBlogArchiveSettingsTest.php
     ⑧ آپلود «تصویر دلخواه»: route admin.themes.bootstrap.customizer.blog-title-image ⇒ کنترلر
                            uploadBlogArchiveTitleImage() ⇒ BlogArchiveSettings::storeImage() (فایل واقعی، نه data-URI)
     ⑨ (۲۰۲۶-۱۰-۱۷) «نوع عنوان» جای نوار عنوان سراسری: BlogArchiveSettings::titleBarOverride() ⇒ request attribute
                            TitleBreadcrumb::TYPE_OVERRIDE_ATTR (خونده در TitleBreadcrumb::type())؛ آینه‌ی JS window.bscTbTypeOverride
                            در _header_title_breadcrumb_preview.blade.php. «الگو»/«اندازه تصویر»: BlogArchiveSettings::PATTERNS /
                            IMAGE_SIZE_RATIOS (منبع واحد PHP و پیش‌نمایش). «تعداد پست‌ها» در پیش‌نمایش: ?bs_pv_per_page (فقط مدیر)
                            در Front\PostController::index().
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/صدا زدن در bootstrap-customizer.js؛ @include ⑥ در layouts/app.blade.php قالب + شاخه‌ی
     msg.field === 'blog_archive' در همون listener.
     ⚠️ دست‌نخورده (چندبخشی/مشترک، طبق RULES.md ۴.۱۰.۶): GSE_TARGETS['blog-archive-*'] و کلیدهای
     blog_archive_*_style (متعلق به «وبلاگ ‹ استایل دهی به آرشیو»)، ثابت‌های کلاس
     BLOG_ARCHIVE_TITLE_TYPE_OPTIONS/BLOG_ARCHIVE_SIDEBAR_OPTIONS/BLOG_ARCHIVE_PATTERN_OPTIONS/
     BLOG_ARCHIVE_IMAGE_SIZE_OPTIONS/BLOG_ARCHIVE_EXCERPT_BY_OPTIONS (با «وبلاگ ‹ تنظیمات برای هر
     نوشته»/«وبلاگ ‹ صفحه جستجو»/«پروژه‌ها»/«فروشگاه ‹ تنظیمات بایگانی» مشترک)، و دیکشنری/توابع رندر
     الگوی ۱۵کاشی‌ای (BLOG_ARCHIVE_PATTERNS/renderBlogPatternTile/blogPatternLabel در
     bootstrap-customizer.js — «پروژه‌ها» هم عیناً همین‌ها را reuse می‌کند).

     «نوع عنوان»/«نوارکناری»: عیناً همون معماری متن‌محور
     `wireTextGridDropdown` (سربرگ ‹ عنوان و راهنمای مسیر) —
     دو Setting کاملاً جدا و مستقل، فقط همون تابع دوباره صدا
     زده می‌شه. «الگو»: انتخاب‌گر ۱۵کاشی‌ی جدید (mockup
     صفحه‌ی ژنریک، بدون معنای معنایی خاص هرکدوم — عکس مرجع
     هیچ اسمی نداد، شماره‌گذاری «الگو ۱..۱۵» گزارش می‌شه).
     «اندازه تصویر»: لیست دقیق Capture109 با ترجمه‌های
     صریح کاربر. --}}
<div class="pbc-page" data-page="blog-archive-settings">
    <div class="pbc-crumb" data-goto="blog"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ - تنظیمات بایگانی</span></div>

    {{-- ۲۰۲۶-۱۱-۱۰ — «قالب بایگانی دسته (آرت‌منتور)»: با انتخاب یک برگه‌ی آرت‌منتوری، صفحه‌ی هر دسته‌بندی وبلاگ با همان
         برگه نمایش داده می‌شود («عنوان» پویا = نام دسته، «محتوای نوشته» = توضیحات دسته، «نوشته‌ها ‹ نوشته‌های دسته‌ی جاری»).
         /blog و برچسب‌ها همچنان قالب پیش‌فرض‌اند. App\Support\BlogArchiveSettings::templatePageId() --}}
    @if($settings['blog_archive_template_pages']->isNotEmpty())
    <div class="pbc-field">
        <div class="pbc-field-label">
            <span style="white-space:nowrap">قالب بایگانی دسته</span>
            <select class="pbc-select" id="pbcBlogArchiveTemplate" style="width:150px">
                <option value="" @selected($settings['blog_archive_template'] === '')>~ پیش‌فرض قالب ~</option>
                @foreach($settings['blog_archive_template_pages'] as $bsTplP)
                    <option value="page:{{ $bsTplP->id }}" @selected($settings['blog_archive_template'] === 'page:' . $bsTplP->id)>{{ $bsTplP->title }}</option>
                @endforeach
            </select>
        </div>
    </div>
    @endif

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوع عنوان</label>
            <button type="button" id="pbcBlogTitleTypeBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-browser" aria-hidden="true"></i>
                <span id="pbcBlogTitleTypeBtnLabel">{{ $bcBlogTitleTypeOptions[$settings['blog_archive_title_type']] }}</span>
            </button>
            <div id="pbcBlogTitleTypeMenu" class="pbc-layout-menu pbc-menu-centered">
                <div class="pbc-sidebar-grid">
                    @foreach ($bcBlogTitleTypeOptions as $bcKey => $bcLabel)
                        <button type="button" class="pbc-sidebar-opt {{ $settings['blog_archive_title_type'] === $bcKey ? 'active' : '' }}" data-blog-title-type="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- «تصویر دلخواه»: فایل واقعی روی سرور با کوچک‌سازی خودکار (uploadBlogArchiveTitleImage) — نه data-URI با سقف ~۴۰KB --}}
    <script>window.pbcBlogTitleImageUploadUrl = @json(route('admin.themes.bootstrap.customizer.blog-title-image'));</script>
    <div class="pbc-field" id="pbcBlogTitleImageField" style="{{ $settings['blog_archive_title_type'] === 'custom-image' ? '' : 'display:none' }}">
        <div style="display:flex;align-items:center;gap:8px">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">تصویر</label>
            <button type="button" class="pbc-btn-small" id="pbcBlogTitleImagePick">بارگذاری</button>
            <input type="file" id="pbcBlogTitleImageFile" accept="image/*" style="display:none">
            <input type="text" class="pbc-color-hex" id="pbcBlogTitleImageUrl" style="flex:1" placeholder="آدرس تصویر" value="{{ $settings['blog_archive_title_image'] }}">
        </div>
    </div>

    <div class="pbc-field" id="pbcBlogTitleShortcodeField" style="{{ $settings['blog_archive_title_type'] === 'custom-shortcode' ? '' : 'display:none' }}">
        <div style="display:flex;align-items:center;gap:8px">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">کد کوتاه</label>
            <input type="text" class="pbc-color-hex" id="pbcBlogTitleShortcode" style="flex:1" placeholder="HTML یا کد کوتاه" value="{{ $settings['blog_archive_title_shortcode'] }}">
        </div>
    </div>

    <div class="pbc-field" id="pbcBlogTitlePageField" style="{{ $settings['blog_archive_title_type'] === 'custom-page-content' ? '' : 'display:none' }}">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">برگه</label>
            <select class="pbc-select" id="pbcBlogTitlePage">
                <option value="">— انتخاب کنید —</option>
                @foreach ($settings['home_pages'] as $bcPg)
                    <option value="{{ $bcPg->id }}" {{ (string) $settings['blog_archive_title_page'] === (string) $bcPg->id ? 'selected' : '' }}>{{ $bcPg->title }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
            <button type="button" id="pbcBlogSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                <span id="pbcBlogSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['blog_archive_sidebar']] }}</span>
            </button>
            <div id="pbcBlogSidebarMenu" class="pbc-layout-menu pbc-menu-centered">
                <div class="pbc-sidebar-grid">
                    @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                        <button type="button" class="pbc-sidebar-opt {{ $settings['blog_archive_sidebar'] === $bcKey ? 'active' : '' }}" data-blog-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">الگو</label>
            <button type="button" id="pbcBlogPatternBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-layout-grid" aria-hidden="true"></i>
                <span id="pbcBlogPatternBtnLabel">~ انتخاب ~</span>
            </button>
            <div id="pbcBlogPatternMenu" class="pbc-layout-menu pbc-divider-menu">
                <div class="pbc-divider-scroll">
                    <div class="pbc-pattern-grid" id="pbcBlogPatternGrid"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>توضیحات بعدی</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['blog_archive_description_after'] ? 'is-active' : '' }}" id="pbcBlogDescriptionAfter">{{ $settings['blog_archive_description_after'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>نگهدارنده</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['blog_archive_placeholder_enabled'] ? 'is-active' : '' }}" id="pbcBlogPlaceholderEnabled">{{ $settings['blog_archive_placeholder_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>ارتفاع تصاویر دوتایی</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['blog_archive_dual_image_height'] ? 'is-active' : '' }}" id="pbcBlogDualImageHeight">{{ $settings['blog_archive_dual_image_height'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>اندازه تصویر</span>
            <select class="pbc-select" id="pbcBlogImageSize">
                @foreach ($bcBlogImageSizeOptions as $bcKey => $bcLabel)
                    <option value="{{ $bcKey }}" {{ $settings['blog_archive_image_size'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تعداد پست ها در هر صفحه</label>
            <input type="number" class="pb-input" style="width:64px" min="1" max="50" step="1" id="pbcBlogPostsPerPageNum" value="{{ $settings['blog_archive_posts_per_page'] }}">
        </div>
        <input type="range" style="width:100%;margin-top:8px" min="1" max="20" step="1" id="pbcBlogPostsPerPageRange" value="{{ $settings['blog_archive_posts_per_page'] }}">
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>گزیده ای توسط</span>
            <select class="pbc-select" id="pbcBlogExcerptBy">
                <option value="words" {{ $settings['blog_archive_excerpt_by'] === 'words' ? 'selected' : '' }}>کلمات</option>
                <option value="chars" {{ $settings['blog_archive_excerpt_by'] === 'chars' ? 'selected' : '' }}>حروف</option>
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">چکیده</label>
            <input type="number" class="pb-input" style="width:64px" min="0" max="200" step="1" id="pbcBlogExcerptLengthNum" value="{{ $settings['blog_archive_excerpt_length'] }}">
        </div>
        <input type="range" style="width:100%;margin-top:8px" min="0" max="100" step="1" id="pbcBlogExcerptLengthRange" value="{{ $settings['blog_archive_excerpt_length'] }}">
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>ادامه مطلب</span>
            <input type="text" class="pb-input" style="width:160px" id="pbcBlogReadmoreText" value="{{ $settings['blog_archive_readmore_text'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>ادامه مطلب</span>
            <span style="position:relative;display:inline-flex">
                <button type="button" class="pbc-social-icon-preview" id="pbcBlogReadmoreIconPick" data-icon="{{ $settings['blog_archive_readmore_icon'] }}"><i class="{{ $settings['blog_archive_readmore_icon'] ?: 'fa-solid fa-arrow-left' }}"></i></button>
                <button type="button" id="pbcBlogReadmoreIconClear" title="حذف آیکون (برگشت به پیش‌فرض)" style="position:absolute;top:-6px;right:-6px;width:16px;height:16px;border-radius:50%;background:#e53935;border:none;color:#fff;font-size:9px;line-height:1;cursor:pointer;padding:0{{ $settings['blog_archive_readmore_icon'] ? '' : ';display:none' }}">✕</button>
            </span>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>آیکون هاور</span>
            <span style="position:relative;display:inline-flex">
                <button type="button" class="pbc-social-icon-preview" id="pbcBlogHoverIconPick" data-icon="{{ $settings['blog_archive_hover_icon'] }}"><i class="{{ $settings['blog_archive_hover_icon'] ?: 'fa-solid fa-link' }}"></i></button>
                <button type="button" id="pbcBlogHoverIconClear" title="حذف آیکون (برگشت به پیش‌فرض)" style="position:absolute;top:-6px;right:-6px;width:16px;height:16px;border-radius:50%;background:#e53935;border:none;color:#fff;font-size:9px;line-height:1;cursor:pointer;padding:0{{ $settings['blog_archive_hover_icon'] ? '' : ';display:none' }}">✕</button>
            </span>
        </div>
    </div>
</div>
