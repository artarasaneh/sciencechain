{{-- ═══ سطح ۳ — پروژه‌ها ‹ تنظیمات بایگانی ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/project-archive-settings.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/project-archive-settings.js
                            (کلیدهای draft + رفتار پنل + ارسال پیش‌نمایش بعد از لود آیفریم)
     ③ ذخیره (PHP):         BootstrapCustomizerController — projectArchiveSettingsDefaults() / projectArchiveSettingsRules() /
                            applyProjectArchiveSettingsSettings() (طبق RULES.md ۴.۸ داخل همون کنترلر — grep: projectArchiveSettings)
     ④ مقادیر محاسبه‌ای سایت: app/Support/ProjectArchiveSettings.php
     ⚠️ $bcBlogTitleTypeOptions/$bcBlogSidebarOptions در bootstrap-customizer.blade.php (نه این‌جا) تعریف
     می‌شن — «وبلاگ ‹ تنظیمات بایگانی»/«وبلاگ ‹ تنظیمات برای هر نوشته»/«وبلاگ ‹ صفحه جستجو»/«پروژه‌ها ‹
     تنظیمات برای هر نوشته»/«فروشگاه» هم عیناً همین‌ها رو استفاده می‌کنن؛ @include این‌ها رو از محدوده‌ی
     parent به ارث می‌بره.
     ⑤ رندر آرشیو پروژه‌ها:  resources/themes/bootstrap-classic/views/frontend/partials/_project_archive_listing.blade.php
                            (بدنه‌ی مشترک؛ یکسان‌سازی ۲۰۲۶-۱۰-۲۰ — مصرف‌کننده‌ها: frontend/projects/index.blade.php
                            /projects/، frontend/project-category/show.blade.php، frontend/project-tag/show.blade.php؛
                            این کامنت قبلاً می‌گفت «جدا نشد»، از همان تاریخ دیگر درست نیست — اصلاح شد)
     ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_project_archive_settings_preview.blade.php
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/صدا زدن در bootstrap-customizer.js؛ @include ⑥ در layouts/app.blade.php قالب + شاخه‌ی
     msg.field === 'project_archive' در همون listener.
     ⚠️ دست‌نخورده (چندبخشی/مشترک، طبق RULES.md ۴.۱۰.۶): ثابت‌های کلاس
     BLOG_ARCHIVE_TITLE_TYPE_OPTIONS/BLOG_ARCHIVE_SIDEBAR_OPTIONS/BLOG_ARCHIVE_PATTERN_OPTIONS/
     BLOG_SEARCH_SORT_ORDER_OPTIONS/BLOG_SEARCH_SORT_BY_OPTIONS/BLOG_ARCHIVE_EXCERPT_BY_OPTIONS در
     BootstrapCustomizerController.php (با «وبلاگ ‹ تنظیمات بایگانی»/«وبلاگ ‹ صفحه جستجو»/«فروشگاه» مشترک)،
     و دیکشنری/توابع رندر الگوی ۱۵کاشی‌ای (BLOG_ARCHIVE_PATTERNS/renderBlogPatternTile/blogPatternLabel/
     bcGridRects در bootstrap-customizer.js — این بخش عیناً همین‌ها را reuse می‌کند، طبق تصریح قبلی کاربر
     «توضیحات کافی آن در قسمت وبلاگ گفته شده»). همچنین GSE_TARGETS این بخش ندارد (مثل «وبلاگ ‹ تنظیمات
     بایگانی»، گرید الگو یک دراپ‌داون mockup است نه کاشی GSE؛ کاشی‌های GSE واقعی در «پروژه‌ها ‹ استایل
     دهی آرشیو» هستند، زیربخش خواهر، خارج از scope این جداسازی).
     ⑦ آپلود «نوع عنوان ‹ تصویر دلخواه»: uploadProjectArchiveTitleImage() در BootstrapCustomizerController
     + route «themes.bootstrap.customizer.project-title-image» + ProjectArchiveSettings::storeImage().
     ⚠️ audit دوم (۲۰۲۶-۱۰-۱۷، تصمیم صریح کاربر — پاریتی کامل با «وبلاگ ‹ تنظیمات بایگانی»): «نوع عنوان»
     (۶ گزینه، قبلاً فقط disabled واقعی بود) و «الگو» (۱۵ کاشی، قبلاً کاملاً بی‌اثر بود) الان کاملاً واقعی‌اند —
     ProjectArchiveSettings::titleContentFor()/titleBarOverride()/pattern()/layout()/itemClasses() همگی
     منطق BlogArchiveSettings را مستقیم reuse می‌کنند (بدون کپی/دوبار تعریف). پیش‌نمایش زنده‌ی «عنوان
     بایگانی»/«توضیحات بایگانی» هم همین دور اضافه شد.
     ⚠️ ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: ساخت کامل taxonomy پروژه‌ها): ۴ فیلد نامک/عنوان دسته‌بندی+برچسب دیگر
     Honest Gap نیستند — واقعاً پیشوند URL واقعی (route) را کنترل می‌کنند (routes/web.php، عیناً الگوی
     $bsProjectSlug پایین‌تر در همون فایل، نه سیستم سراسریِ App\Support\Permalinks که فقط نوشته/برگه/
     محصول را مدیریت می‌کند). مدل جدید App\Models\ProjectCategory/ProjectTag (taxonomy مستقل، تخت/
     بدون زیردسته)، کنترلرهای ادمین/فرانت جدید، صفحات frontend/project-category//project-tag/ با همون
     بدنه‌ی مشترک frontend/partials/_project_archive_listing.blade.php که /projects هم استفاده می‌کند.
     task_e3f61bb8 دیگر لازم نیست. --}}
<div class="pbc-page" data-page="project-archive-settings">
    <div class="pbc-crumb" data-goto="project"><i class="ti ti-arrow-big-right-lines"></i><span>پروژه‌ها - تنظیمات بایگانی</span></div>

    {{-- ۲۰۲۶-۱۰-۲۰: این راهنما کهنه/اشتباه بود — نامک پروژه‌ها (project_slug و این ۴ فیلد) اصلاً سیستم
         سراسریِ «تنظیمات ‹ پیوندهای یکتا» (App\Support\Permalinks، مخصوص نوشته/برگه/محصول) را استفاده
         نمی‌کند؛ مستقیم در routes/web.php از روی Setting خوانده می‌شود — ذخیره‌ی همین پنل کافی است. --}}
    <p class="pbc-info-note">تغییر نامک فوراً روی آدرس‌های سایت اعمال می‌شود؛ لینک‌های قدیمی با نامک قبلی دیگر کار نمی‌کنند</p>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>غیرفعال کردن پروژه ها</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['project_module_disabled'] ? 'is-active' : '' }}" id="pbcProjectModuleDisabled">{{ $settings['project_module_disabled'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>نامک</span>
            <input type="text" class="pb-input" style="width:160px" dir="ltr" maxlength="200" id="pbcProjectSlug" value="{{ $settings['project_slug'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>عنوان بایگانی ها</span>
            <input type="text" class="pb-input" style="width:160px" maxlength="200" id="pbcProjectArchiveTitle" value="{{ $settings['project_archive_title'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>نامک دسته بندی</span>
            <input type="text" class="pb-input" style="width:160px" dir="ltr" maxlength="200" id="pbcProjectCategorySlug" value="{{ $settings['project_category_slug'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>عنوان دسته بندی</span>
            <input type="text" class="pb-input" style="width:160px" maxlength="200" id="pbcProjectCategoryTitle" value="{{ $settings['project_category_title'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>نامک برچسب ها</span>
            <input type="text" class="pb-input" style="width:160px" dir="ltr" maxlength="200" id="pbcProjectTagSlug" value="{{ $settings['project_tag_slug'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>عنوان برچسب ها</span>
            <input type="text" class="pb-input" style="width:160px" maxlength="200" id="pbcProjectTagTitle" value="{{ $settings['project_tag_title'] }}">
        </div>
    </div>

    <div class="pbc-section-bar"><span>پروژه ها تنظیمات</span> <i class="fa-solid fa-sliders"></i></div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوع عنوان</label>
            <button type="button" id="pbcProjectTitleTypeBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-browser" aria-hidden="true"></i>
                <span id="pbcProjectTitleTypeBtnLabel">{{ $bcBlogTitleTypeOptions[$settings['project_title_type']] }}</span>
            </button>
            <div id="pbcProjectTitleTypeMenu" class="pbc-layout-menu pbc-menu-centered">
                <div class="pbc-sidebar-grid">
                    @foreach ($bcBlogTitleTypeOptions as $bcKey => $bcLabel)
                        <button type="button" class="pbc-sidebar-opt {{ $settings['project_title_type'] === $bcKey ? 'active' : '' }}" data-project-title-type="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- «تصویر دلخواه»: فایل واقعی روی سرور با کوچک‌سازی خودکار (uploadProjectArchiveTitleImage) — عیناً وبلاگ --}}
    <script>window.pbcProjectTitleImageUploadUrl = @json(route('admin.themes.bootstrap.customizer.project-title-image'));</script>
    <div class="pbc-field" id="pbcProjectTitleImageField" style="{{ $settings['project_title_type'] === 'custom-image' ? '' : 'display:none' }}">
        <div style="display:flex;align-items:center;gap:8px">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">تصویر</label>
            <button type="button" class="pbc-btn-small" id="pbcProjectTitleImagePick">بارگذاری</button>
            <input type="file" id="pbcProjectTitleImageFile" accept="image/*" style="display:none">
            <input type="text" class="pbc-color-hex" id="pbcProjectTitleImageUrl" style="flex:1" placeholder="آدرس تصویر" value="{{ $settings['project_title_image'] }}">
        </div>
    </div>

    <div class="pbc-field" id="pbcProjectTitleShortcodeField" style="{{ $settings['project_title_type'] === 'custom-shortcode' ? '' : 'display:none' }}">
        <div style="display:flex;align-items:center;gap:8px">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea;white-space:nowrap">کد کوتاه</label>
            <input type="text" class="pbc-color-hex" style="flex:1" maxlength="20000" id="pbcProjectTitleShortcode" placeholder="HTML یا کد کوتاه" value="{{ $settings['project_title_shortcode'] }}">
        </div>
    </div>

    <div class="pbc-field" id="pbcProjectTitlePageField" style="{{ $settings['project_title_type'] === 'custom-page-content' ? '' : 'display:none' }}">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">برگه</label>
            <select class="pbc-select" id="pbcProjectTitlePage">
                <option value="">— انتخاب کنید —</option>
                @foreach ($settings['home_pages'] as $bcPg)
                    <option value="{{ $bcPg->id }}" {{ (string) $settings['project_title_page'] === (string) $bcPg->id ? 'selected' : '' }}>{{ $bcPg->title }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
            <button type="button" id="pbcProjectSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                <span id="pbcProjectSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['project_sidebar']] }}</span>
            </button>
            <div id="pbcProjectSidebarMenu" class="pbc-layout-menu pbc-menu-centered">
                <div class="pbc-sidebar-grid">
                    @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                        <button type="button" class="pbc-sidebar-opt {{ $settings['project_sidebar'] === $bcKey ? 'active' : '' }}" data-project-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">الگو</label>
            <button type="button" id="pbcProjectPatternBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-layout-grid" aria-hidden="true"></i>
                <span id="pbcProjectPatternBtnLabel">~ انتخاب ~</span>
            </button>
            <div id="pbcProjectPatternMenu" class="pbc-layout-menu pbc-divider-menu">
                <div class="pbc-divider-scroll">
                    <div class="pbc-pattern-grid" id="pbcProjectPatternGrid"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label" style="margin-bottom:6px"><span>توضیحات بایگانی</span></div>
        <div class="pbc-textarea-card">
            <textarea class="pbc-input" rows="3" style="resize:vertical" maxlength="2000" id="pbcProjectArchiveDescription">{{ $settings['project_archive_description'] }}</textarea>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>توضیحات بعدی</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['project_archive_description_after'] ? 'is-active' : '' }}" id="pbcProjectDescriptionAfter">{{ $settings['project_archive_description_after'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>نگهدارنده</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['project_placeholder_enabled'] ? 'is-active' : '' }}" id="pbcProjectPlaceholderEnabled">{{ $settings['project_placeholder_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>ارتفاع تصویر ۲ تایی</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['project_dual_image_height'] ? 'is-active' : '' }}" id="pbcProjectDualImageHeight">{{ $settings['project_dual_image_height'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">تعداد پست ها در هر صفحه</label>
            <input type="number" class="pb-input" style="width:64px" min="1" max="50" step="1" id="pbcProjectPostsPerPageNum" value="{{ $settings['project_posts_per_page'] }}">
        </div>
        <input type="range" style="width:100%;margin-top:8px" min="1" max="20" step="1" id="pbcProjectPostsPerPageRange" value="{{ $settings['project_posts_per_page'] }}">
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>ترتیب</span>
            <select class="pbc-select" id="pbcProjectOrder">
                <option value="default" {{ $settings['project_order'] === 'default' ? 'selected' : '' }}>~ پیش‌فرض ~</option>
                <option value="asc" {{ $settings['project_order'] === 'asc' ? 'selected' : '' }}>صعودی</option>
                <option value="desc" {{ $settings['project_order'] === 'desc' ? 'selected' : '' }}>نزولی</option>
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>ترتیب نمایش</span>
            <select class="pbc-select" id="pbcProjectOrderby">
                <option value="default" {{ $settings['project_orderby'] === 'default' ? 'selected' : '' }}>~ پیش‌فرض ~</option>
                <option value="date" {{ $settings['project_orderby'] === 'date' ? 'selected' : '' }}>تاریخ</option>
                <option value="id" {{ $settings['project_orderby'] === 'id' ? 'selected' : '' }}>شناسه</option>
                <option value="title" {{ $settings['project_orderby'] === 'title' ? 'selected' : '' }}>عنوان</option>
                <option value="random" {{ $settings['project_orderby'] === 'random' ? 'selected' : '' }}>تصادفی</option>
                <option value="menu_order" {{ $settings['project_orderby'] === 'menu_order' ? 'selected' : '' }}>ترتیب منو</option>
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">چکیده</label>
            <input type="number" class="pb-input" style="width:64px" min="0" max="200" step="1" id="pbcProjectExcerptLengthNum" value="{{ $settings['project_excerpt_length'] }}">
        </div>
        <input type="range" style="width:100%;margin-top:8px" min="0" max="100" step="1" id="pbcProjectExcerptLengthRange" value="{{ $settings['project_excerpt_length'] }}">
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>شمارش چکیده</span>
            <select class="pbc-select" id="pbcProjectExcerptBy">
                <option value="words" {{ $settings['project_excerpt_by'] === 'words' ? 'selected' : '' }}>کلمات</option>
                <option value="chars" {{ $settings['project_excerpt_by'] === 'chars' ? 'selected' : '' }}>حروف</option>
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>ادامه مطلب</span>
            <input type="text" class="pb-input" style="width:160px" maxlength="100" id="pbcProjectReadmoreText" value="{{ $settings['project_readmore_text'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>آیکون ادامه مطلب</span>
            <button type="button" class="pbc-social-icon-preview" id="pbcProjectReadmoreIconPick" data-icon="{{ $settings['project_readmore_icon'] }}"><i class="{{ $settings['project_readmore_icon'] ?: 'fa-solid fa-angle-left' }}"></i></button>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>آیکون هاور</span>
            <button type="button" class="pbc-social-icon-preview" id="pbcProjectHoverIconPick" data-icon="{{ $settings['project_hover_icon'] }}"><i class="{{ $settings['project_hover_icon'] ?: 'fa-solid fa-link' }}"></i></button>
        </div>
    </div>
</div>
