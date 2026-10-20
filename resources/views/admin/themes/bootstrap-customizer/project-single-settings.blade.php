{{-- ═══ سطح ۳ — پروژه‌ها ‹ تنظیمات برای هر نوشته ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/project-single-settings.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/project-single-settings.js
                            (کلیدهای draft + رفتار پنل + ارسال پیش‌نمایش بعد از لود آیفریم)
     ③ ذخیره (PHP):         BootstrapCustomizerController — projectSingleSettingsDefaults() / projectSingleSettingsRules() /
                            applyProjectSingleSettings() (طبق RULES.md ۴.۸ داخل همون کنترلر — grep: projectSingleSettings)
     ④ مقادیر محاسبه‌ای سایت: app/Support/ProjectSingleSettings.php
     ⑤ رندر تک‌پروژه:       resources/themes/bootstrap-classic/views/frontend/projects/show.blade.php
                            (مارک‌آپ خودش جدا نشد — این فایل خودش قبلاً مستقل/تک‌منظوره‌ست؛ کلاس‌های
                            bs-proj-s-* در همین فایل به «پروژه‌ها ‹ طرح‌ها برای هر نوشته» (زیربخش خواهر
                            GSE-only، خارج از scope این جداسازی) هم تعلق دارن)
     ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_project_single_settings_preview.blade.php
     ⑦ تست:                 tests/Feature/CustomizerProjectSingleSettingsTest.php
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/صدا زدن در bootstrap-customizer.js؛ @include ⑥ در layouts/app.blade.php قالب + شاخه‌ی
     msg.field === 'project_single' در همون listener.
     ⚠️ دست‌نخورده (چندبخشی/مشترک، طبق RULES.md ۴.۱۰.۶):
     - GSE_TARGETS['project-single-*']/project_single_*_style/project_single_style_enabled (متعلق به
       «پروژه‌ها ‹ طرح‌ها برای هر نوشته» — زیربخش خواهر GSE-only، صفحه‌ی جدای data-page="project-single-styling").
     - $bcBlogSidebarOptions (در bootstrap-customizer.blade.php، قبل از بخش‌های «وبلاگ» تعریف می‌شه؛
       «تنظیمات بایگانی»/«صفحه جستجو»/همین بخش هم عیناً همین رو استفاده می‌کنن).
     - $bcBlogSingleRelatedColumnsOptions: در bootstrap-customizer.blade.php، بلافاصله قبل از
       @include('...blog-single-settings')، عمداً دست‌نخورده می‌مونه (طبق یادداشت forward-reference
       بالای blog-single-settings.blade.php) — همین بخش (project_single_related_columns) هم عیناً
       همین آرایه رو reuse می‌کنه.
     - BLOG_ARCHIVE_SIDEBAR_OPTIONS/BLOG_SINGLE_RELATED_COLUMNS_OPTIONS (ثابت‌های کلاس کنترلر،
       چندبخشی: blog_single هم استفاده می‌کنه) — در کنترلر دست‌نخورده می‌مونن، فقط در
       projectSingleSettingsRules() رفرنس می‌شن.
     ⚠️ «هانست گپ» (از قبل موجود، نه رگرسیون این جداسازی — RULES.md ۴.۵):
     - project_single_title_meta_enabled/project_single_meta_block_enabled: ذخیره/بازخوانی می‌شن و در
       پنل toggle دارن، ولی هیچ‌جای projects/show.blade.php خونده نمی‌شن (مثل خودِ «وبلاگ ‹ تنظیمات
       برای هر نوشته» پیش از پیاده‌سازی ۲۰۲۶-۱۰-۱۰ با اسکرین‌شات مرجع کاربر — اینجا چون اسکرین‌شات/
       تصریح مشابهی برای «پروژه‌ها» داده نشده، طبق RULES.md ۱.۱ حدس زده نشد).
     - «بازدید پست» (۱ از ۷ چک‌باکس «ویژگی‌ها»): مدل Project ستون view_count ندارد — هیچ معادل واقعی
       برای رندر وجود ندارد، پس چیزی رندر نمی‌شود.
     ⚠️ ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: ساخت کامل taxonomy پروژه‌ها): «دسته بندی ها»/«برچسب ها» دیگر Honest
     Gap نیستند — مدل Project حالا category()/tags() واقعی دارد (App\Models\ProjectCategory/ProjectTag)؛
     در projects/show.blade.php با همون data-bs-ps، عیناً الگوی «نویسنده»/«تصویر نوشته» بالا، رندر واقعی
     می‌شوند (لینک دسته‌بندی + نشان‌های رنگی برچسب).
     ⚠️ باگ واقعی پیدا و رفع شد ضمن audit (جدا از جداسازی، commit مستقل — جزئیات کامل در CHANGELOG):
     «نویسنده»/«تصویر نوشته»/«مطالب قبلی و بعدی» در چک‌باکس «ویژگی‌ها» واقعاً داده دارند (user/
     featured_image/prev-next) ولی روی رندر واقعی سایت هیچ اثری نداشتند — «نویسنده» attribute
     data-bs-ps داشت ولی هیچ @if حذفی نداشت، «تصویر»/«مطالب قبلی و بعدی» حتی attribute هم نداشتند.
     رفع: عیناً الگوی قبلاً تأییدشده‌ی «وبلاگ ‹ تنظیمات برای هر نوشته» (posts/show.blade.php) کپی شد؛
     چون پیش‌فرض سمت سرور این سه را شامل نمی‌شد، projectSingleSettingsDefaults()/
     ProjectSingleSettings::features() هم به‌روزرسانی شدن تا نصب‌های بدون Setting ذخیره‌شده دقیقاً
     همون ظاهر قبلی (این سه همیشه نمایان) را حفظ کنن — صفر تغییر بصری روی نصب‌های تازه.
     ⚠️ ۲ باگ قانون تک‌خطی (RULES.md ۲.۱) — از قبل در این بخش بودن (موقع جداسازی عیناً کپی شدن، چون
     override مربوط به blog-single-settings موقع جداسازی برای این بخش کپی نشده بود)، رفع شدن: چک‌باکس‌های
     «ویژگی‌ها» (بدون ellipsis/title، می‌توانستن ۲خطی بشکنن) → همون override CSS
     `.pbc-page[data-page="project-single-settings"] .pbc-check-row span` (بالای bootstrap-customizer.blade.php)
     + `title="{{ $bfLabel }}"` روی `.pbc-check-row` اضافه شد؛ «عنوان نوشته های مرتبط» (input ثابت
     ۱۶۰px، لیبل ۴کلمه‌ای جا نمی‌شد) → عرض input به ۱۳۰px کم شد (عیناً الگوی blog-single-settings)،
     لیبل nowrap شد.
     audit دوم (۲۰۲۶-۱۰-۱۷، متدولوژی رسمی چک‌لیست ۱۶موردی): تنها باگ واقعی = مورد ۱ («عنوان نوشته
     های مرتبط» بدون maxlength سمت کلاینت، سرور max:200 ⇒ ۴۲۲ کل انتشار) ⇒ maxlength="200" اضافه
     شد. جزئیات کامل: CHANGELOG-ARCHIVE.md زیر همین عنوان. --}}
<div class="pbc-page" data-page="project-single-settings">
    <div class="pbc-crumb" data-goto="project"><i class="ti ti-arrow-big-right-lines"></i><span>پروژه‌ها - تنظیمات برای هر نوشته</span></div>

    @php
        $bcProjectSingleFeaturesCol1 = ['author' => 'نویسنده', 'categories' => 'دسته بندی ها', 'prev-next' => 'مطالب قبلی و بعدی'];
        $bcProjectSingleFeaturesCol2 = ['featured-image' => 'تصویر نوشته', 'date' => 'تاریخ', 'tags' => 'برچسب ها', 'views' => 'بازدید پست'];
    @endphp

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
            <button type="button" id="pbcProjectSingleSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                <span id="pbcProjectSingleSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['project_single_sidebar']] }}</span>
            </button>
            <div id="pbcProjectSingleSidebarMenu" class="pbc-layout-menu pbc-menu-centered">
                <div class="pbc-sidebar-grid">
                    @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                        <button type="button" class="pbc-sidebar-opt {{ $settings['project_single_sidebar'] === $bcKey ? 'active' : '' }}" data-project-single-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">ویژگی ها</label>
        <div class="pbc-check-cols">
            <div>
                @foreach($bcProjectSingleFeaturesCol1 as $bfKey => $bfLabel)
                    <label class="pbc-check-row" title="{{ $bfLabel }}"><span>{{ $bfLabel }}</span><input type="checkbox" class="pbc-checkbox" data-project-single-feature="{{ $bfKey }}" {{ in_array($bfKey, $settings['project_single_features']) ? 'checked' : '' }}></label>
                @endforeach
            </div>
            <div>
                @foreach($bcProjectSingleFeaturesCol2 as $bfKey => $bfLabel)
                    <label class="pbc-check-row" title="{{ $bfLabel }}"><span>{{ $bfLabel }}</span><input type="checkbox" class="pbc-checkbox" data-project-single-feature="{{ $bfKey }}" {{ in_array($bfKey, $settings['project_single_features']) ? 'checked' : '' }}></label>
                @endforeach
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>عنوان متا پست</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['project_single_title_meta_enabled'] ? 'is-active' : '' }}" id="pbcProjectSingleTitleMetaEnabled">{{ $settings['project_single_title_meta_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>بلوک متا پست</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['project_single_meta_block_enabled'] ? 'is-active' : '' }}" id="pbcProjectSingleMetaBlockEnabled">{{ $settings['project_single_meta_block_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-section-bar"><span>نوشته های مرتبط</span> <i class="fa-solid fa-link"></i></div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوشته های مرتبط</label>
            <button type="button" id="pbcProjectSingleRelatedColumnsBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-columns" aria-hidden="true"></i>
                <span id="pbcProjectSingleRelatedColumnsBtnLabel">{{ $bcBlogSingleRelatedColumnsOptions[$settings['project_single_related_columns']] }}</span>
            </button>
            <div id="pbcProjectSingleRelatedColumnsMenu" class="pbc-layout-menu pbc-menu-centered">
                <div class="pbc-sidebar-grid">
                    @foreach ($bcBlogSingleRelatedColumnsOptions as $bcKey => $bcLabel)
                        <button type="button" class="pbc-sidebar-opt {{ $settings['project_single_related_columns'] === $bcKey ? 'active' : '' }}" data-project-single-related-columns="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span style="white-space:nowrap">عنوان نوشته های مرتبط</span>
            <input type="text" class="pb-input" style="width:130px" id="pbcProjectSingleRelatedTitle" maxlength="200" value="{{ $settings['project_single_related_title'] }}">
        </div>
    </div>
</div>
