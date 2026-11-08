{{-- ═══ سطح ۳ — وبلاگ ‹ تنظیمات برای هر نوشته ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/blog-single-settings.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/blog-single-settings.js
                            (کلیدهای draft + رفتار پنل + ارسال پیش‌نمایش بعد از لود آیفریم)
     ③ ذخیره (PHP):         BootstrapCustomizerController — blogSingleSettingsDefaults() / blogSingleSettingsRules() /
                            applyBlogSingleSettings() (طبق RULES.md ۴.۸ داخل همون کنترلر — grep: blogSingleSettings)
     ④ مقادیر محاسبه‌ای سایت: app/Support/BlogSingleSettings.php
     ⑤ رندر تک‌نوشته‌ی وبلاگ: resources/themes/bootstrap-classic/views/frontend/posts/show.blade.php
                            (مارک‌آپ خودش جدا نشد — این فایل خودش قبلاً مستقل/تک‌منظوره‌ست؛ کلاس‌های
                            bs-bsg-* در همین فایل به «وبلاگ ‹ طرح‌ها برای هر نوشته» (زیربخش خواهر GSE-only،
                            خارج از scope این جداسازی) هم تعلق دارن)
     ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_blog_single_settings_preview.blade.php
     ⑦ تست:                 tests/Feature/CustomizerBlogSingleSettingsTest.php
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/صدا زدن در bootstrap-customizer.js؛ @include ⑥ در layouts/app.blade.php قالب + شاخه‌ی
     msg.field === 'blog_single' در همون listener.
     ⚠️ دست‌نخورده (چندبخشی/مشترک، طبق RULES.md ۴.۱۰.۶):
     - GSE_TARGETS['blog-single-*'] و کلیدهای blog_single_*_style (متعلق به «وبلاگ ‹ طرح‌ها برای هر
       نوشته» — زیربخش خواهر GSE-only، صفحه‌ی جدای `data-page="blog-single-styling"`).
     - $bcBlogSidebarOptions (در bootstrap-customizer.blade.php، قبل از هر دو بخش «وبلاگ» تعریف
       می‌شه؛ «تنظیمات بایگانی»/«صفحه جستجو»/«پروژه‌ها» هم عیناً همین رو استفاده می‌کنن).
     - $bcBlogSingleRelatedColumnsOptions: عمداً **در همین partial تعریف نشد** — در
       bootstrap-customizer.blade.php، بلافاصله قبل از همین @include، دست‌نخورده می‌مونه، چون
       «پروژه‌ها ‹ تنظیمات برای هر نوشته» (project-single-settings، که بعد از این بخش می‌آد) هم
       عیناً همین آرایه رو reuse می‌کنه (`$bcBlogSingleRelatedColumnsOptions[$settings['project_single_related_columns']]`).
       اگه این آرایه به داخل partial منتقل می‌شد، چون Blade مقادیر php-block تعریف‌شده‌ی داخل یک
       include را به scope والد برنمی‌گردونه، بخش «پروژه‌ها» با یک undefined-variable واقعی
       (⇐ به‌خاطر قانون ۴.۳ RULES.md یعنی ۵۰۰ واقعی) خراب می‌شد. این یک وابستگی ضمنیِ
       forward-reference بود که ضمن audit پیدا شد، نه یک آرایه‌ی از قبل مستند؛ این یادداشت برای
       جلوگیری از تکرار همون اشتباه در آینده‌ست.
     - BLOG_SINGLE_RELATED_COLUMNS_OPTIONS (ثابت کلاس کنترلر، چندبخشی: project_single هم استفاده
       می‌کنه) — در کنترلر دست‌نخورده می‌مونه، فقط در blogSingleSettingsRules() رفرنس می‌شه.
     - $bcBlogSingleFeaturesCol1/$bcBlogSingleFeaturesCol2: این دو **به داخل همین partial منتقل
       شدن** — برخلاف RelatedColumnsOptions، پروژه‌ها نسخه‌ی کاملاً جدای خودشون
       ($bcProjectSingleFeaturesCol1/2) رو دارن، پس اینجا reuse نمی‌شن.
     ⚠️ به‌روزرسانی (audit دوم، ۲۰۲۶-۱۰-۱۷): یادداشت قبلی این‌جا می‌گفت
     blog_single_title_meta_enabled/blog_single_meta_block_enabled/blog_single_related_image_size
     هر سه هانست‌گپ‌ان — کهنه بود. هر سه از ۲۰۲۶-۱۰-۱۰ پیاده‌سازی شدن (titleMetaEnabled()/metaBlockEnabled()/
     relatedImageSize()+relatedImageAspectRatio() در app/Support/BlogSingleSettings.php، مصرف واقعی در
     posts/show.blade.php) و دیگه هانست‌گپ نیستن.
     ⚠️ ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر): چک‌باکس «منبع» (کلید feature `source`، ستون دوم «ویژگی‌ها») حذف شد —
     Honest Gap واقعی بود (پیدا‌شده در audit دوم ۲۰۲۶-۱۰-۱۷؛ هیچ `data-bs-sg="source"` در
     posts/show.blade.php وجود نداشت و مدل Post هیچ ستون/مفهوم معادل «منبع پست» ندارد، مفهوم
     قالب‌های وردپرسی aggregator، بدون معادل در این پروژه). داده‌ی قدیمی ذخیره‌شده با `source` در آرایه
     بی‌اثر می‌ماند (هیچ‌وقت اثر نداشت، الان هم فقط دیگر در پنل تیک‌زدنی نیست).
     ⚠️ ۳ باگ قانون تک‌خطی (RULES.md ۲.۱) — از قبل در این بخش بودن (موقع جداسازی عیناً کپی شدن)،
     ضمن audit زنده‌ی کاربر پیدا و در ۲۰۲۶-۱۰-۱۰ رفع شدن: «مطالب قبلی و بعدی» (چک‌باکس، ۲خطی چون
     عرض ستون ۲px از نیاز واقعی کمتر بود) → الگوی ellipsis+title عیناً از general-share-icons کپی شد؛
     «اندازه تصاویر مرتبط» (select عرض auto، با طولانی‌ترین option یعنی «تصویر بندانگشتی گالری
     art-shop» تا ۲۰۱px عریض می‌شد و لیبل رو به ۲خط می‌شکوند) → عرض select عیناً الگوی ۱۱۰px
     pbcShopSingleLiveVisitors (shop-single-settings.blade.php) کپی شد؛ «عنوان نوشته های مرتبط»
     (input ثابت ۱۶۰px، لیبل ۴کلمه‌ای جا نمی‌شد) → عرض input به ۱۳۰px کم شد، لیبل nowrap شد. --}}
<div class="pbc-page" data-page="blog-single-settings">
    <div class="pbc-crumb" data-goto="blog"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ - تنظیمات برای هر نوشته</span></div>

    {{-- ۲۰۲۶-۱۱-۰۸ — «قالب تک‌نوشته (آرت‌منتور)»: با انتخاب یک برگه‌ی آرت‌منتوری، همه‌ی نوشته‌ها با همان برگه
         نمایش داده می‌شوند (ویجت‌های پویا: عنوان/تاریخ شمسی/زمان مطالعه/تصویر/«محتوای نوشته»/«مرتبط با نوشته‌ی
         جاری») و بقیه‌ی تنظیمات این صفحه فقط برای قالب پیش‌فرض است. App\Support\BlogSingleSettings::templatePageId() --}}
    @if($settings['blog_single_template_pages']->isNotEmpty())
    <div class="pbc-field">
        <div class="pbc-field-label">
            <span style="white-space:nowrap">قالب تک‌نوشته</span>
            <select class="pbc-select" id="pbcBlogSingleTemplate" style="width:150px">
                <option value="" @selected($settings['blog_single_template'] === '')>~ پیش‌فرض قالب ~</option>
                @foreach($settings['blog_single_template_pages'] as $bsTplP)
                    <option value="page:{{ $bsTplP->id }}" @selected($settings['blog_single_template'] === 'page:' . $bsTplP->id)>{{ $bsTplP->title }}</option>
                @endforeach
            </select>
        </div>
    </div>
    @endif

    @php
        $bcBlogSingleFeaturesCol1 = ['featured-image' => 'تصویر نوشته', 'author' => 'نویسنده', 'categories' => 'دسته بندی ها', 'prev-next' => 'مطالب قبلی و بعدی'];
        $bcBlogSingleFeaturesCol2 = ['date' => 'تاریخ', 'tags' => 'برچسب ها', 'views' => 'بازدید پست'];
    @endphp

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوارکناری</label>
            <button type="button" id="pbcBlogSingleSidebarBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-layout-sidebar" aria-hidden="true"></i>
                <span id="pbcBlogSingleSidebarBtnLabel">{{ $bcBlogSidebarOptions[$settings['blog_single_sidebar']] }}</span>
            </button>
            <div id="pbcBlogSingleSidebarMenu" class="pbc-layout-menu pbc-menu-centered">
                <div class="pbc-sidebar-grid">
                    @foreach ($bcBlogSidebarOptions as $bcKey => $bcLabel)
                        <button type="button" class="pbc-sidebar-opt {{ $settings['blog_single_sidebar'] === $bcKey ? 'active' : '' }}" data-blog-single-sidebar="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">ویژگی ها</label>
        <div class="pbc-check-cols">
            <div>
                @foreach($bcBlogSingleFeaturesCol1 as $bfKey => $bfLabel)
                    <label class="pbc-check-row" title="{{ $bfLabel }}"><span>{{ $bfLabel }}</span><input type="checkbox" class="pbc-checkbox" data-blog-single-feature="{{ $bfKey }}" {{ in_array($bfKey, $settings['blog_single_features']) ? 'checked' : '' }}></label>
                @endforeach
            </div>
            <div>
                @foreach($bcBlogSingleFeaturesCol2 as $bfKey => $bfLabel)
                    <label class="pbc-check-row" title="{{ $bfLabel }}"><span>{{ $bfLabel }}</span><input type="checkbox" class="pbc-checkbox" data-blog-single-feature="{{ $bfKey }}" {{ in_array($bfKey, $settings['blog_single_features']) ? 'checked' : '' }}></label>
                @endforeach
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>عنوان متا پست</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['blog_single_title_meta_enabled'] ? 'is-active' : '' }}" id="pbcBlogSingleTitleMetaEnabled">{{ $settings['blog_single_title_meta_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>بلوک متا پست</span>
            <button type="button" class="pbc-toggle-pill {{ $settings['blog_single_meta_block_enabled'] ? 'is-active' : '' }}" id="pbcBlogSingleMetaBlockEnabled">{{ $settings['blog_single_meta_block_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
        </div>
    </div>

    <div class="pbc-section-bar"><span>نوشته های مرتبط</span> <i class="fa-solid fa-link"></i></div>

    <div class="pbc-field">
        <div style="display:flex;align-items:center;justify-content:space-between;position:relative">
            <label class="pb-label" style="margin:0;font-size:13px;color:#dfe4ea">نوشته های مرتبط</label>
            <button type="button" id="pbcBlogSingleRelatedColumnsBtn" style="display:flex;align-items:center;gap:6px;background:#232d3a;border:1px solid #333e4d;border-radius:6px;padding:6px 10px;color:#dfe4ea;cursor:pointer;font-size:12px">
                <i class="ti ti-columns" aria-hidden="true"></i>
                <span id="pbcBlogSingleRelatedColumnsBtnLabel">{{ $bcBlogSingleRelatedColumnsOptions[$settings['blog_single_related_columns']] }}</span>
            </button>
            <div id="pbcBlogSingleRelatedColumnsMenu" class="pbc-layout-menu pbc-menu-centered">
                <div class="pbc-sidebar-grid">
                    @foreach ($bcBlogSingleRelatedColumnsOptions as $bcKey => $bcLabel)
                        <button type="button" class="pbc-sidebar-opt {{ $settings['blog_single_related_columns'] === $bcKey ? 'active' : '' }}" data-blog-single-related-columns="{{ $bcKey }}" data-label="{{ $bcLabel }}" title="{{ $bcLabel }}"><span class="pbc-sidebar-opt-text">{{ $bcLabel }}</span></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span style="white-space:nowrap">اندازه تصاویر مرتبط</span>
            <select class="pbc-select" id="pbcBlogSingleRelatedImageSize" style="max-width:110px;flex:0 0 110px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $bcBlogImageSizeOptions[$settings['blog_single_related_image_size']] }}">
                @foreach ($bcBlogImageSizeOptions as $bcKey => $bcLabel)
                    <option value="{{ $bcKey }}" {{ $settings['blog_single_related_image_size'] === $bcKey ? 'selected' : '' }}>{{ $bcLabel }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span style="white-space:nowrap">عنوان نوشته های مرتبط</span>
            <input type="text" class="pb-input" style="width:130px" id="pbcBlogSingleRelatedTitle" value="{{ $settings['blog_single_related_title'] }}" maxlength="200">
        </div>
    </div>
</div>
