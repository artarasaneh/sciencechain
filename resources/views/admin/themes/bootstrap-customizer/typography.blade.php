{{-- ═══ تایپوگرافی ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/typography.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/typography.js (TYPOGRAPHY_GSE_TARGETS + draft + کارت‌ها)
     ③ ذخیره (PHP):         BootstrapCustomizerController — typographyDefaults() / typographyRules() / applyTypographySettings()
                            / uploadFont() (مسیر …/customizer/font)؛ ۱۱ کاشی = کلیدهای GSE_STYLE_KEYS (global/menus/headings/h1..h6/paragraphs/links)
     ③′ منطق فونت‌ها:       app/Support/CustomFonts.php (فونت دلخواه/@font-face، فونت ویرایشگرها، گوگل) + app/Support/Typography.php
     ④′ سایت (فونت‌ها):      CustomFonts::headHtml() در <head> ِ layouts/app.blade.php قالب و index.blade.php آرت‌منتور (بوم ویرایشگر)؛
                            فهرست «انتخاب فونت» آرت‌منتور ⇐ window.pbExtraFonts
     ④ سایت (CSS):          چاپ مشترک GSE در layouts/app.blade.php ($bsGseSelectors / آینه‌ی JS BSC_GSE_SELECTORS) — چندبخشی، دست نزن
     ⑤ پیش‌نمایش زنده:      پیام مشترک gse_style (همان آینه‌ی BSC_GSE_SELECTORS) + پیام typo_fonts (frontend/partials/_typography_preview.blade.php)
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/merge GSE + spread draft + صدا زدن init در bootstrap-customizer.js. --}}
{{-- طبق قانون ۴.۸ RULES.md — زیربخش «تایپوگرافی» (سطح ۱، data-goto="typography")
     از bootstrap-customizer.blade.php به این partial مستقل منتقل شده.
     «کل سایت»/«عنوان‌ها»/«لینک‌ها» همون هدف‌های موجود GSE رو reuse می‌کنن
     (روی `data-gse-open`، نه id تکراری — توضیح در GSE_TARGETS جاوااسکریپت).
     ۸ کاشی دیگه (منوها/H1..H6/پاراگراف‌ها) هدف‌های تازه‌ان، هرکدوم با
     سلکتور واقعی و بی‌ابهام. --}}
<div class="pbc-page" data-page="typography">
    <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>تایپوگرافی</span></div>

    {{-- طبق درخواست صریح کاربر: فقط اندازه‌ی این متن راهنما کوچیک شده
         (۱۰px به‌جای ۱۲.۵px مشترکِ `.pbc-info-note`) — با `style` روی خودِ
         این المان، نه تغییر خودِ کلاس مشترک (که چند صفحه‌ی دیگه هم ازش
         استفاده می‌کنن — قانون ۲.۳ RULES.md). --}}
    <div class="pbc-info-note" style="font-size:10px">در اینجا می‌توانید خانواده فونت و سبک‌ تایپوگرافی را شخصی‌سازی کنید.</div>

    <div class="pbc-grid">
        <div class="pbc-tile" data-gse-open="whole-site"><i class="ti ti-app-window"></i><span>کل سایت</span></div>
        <div class="pbc-tile" id="pbcOpenMenusStyle"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
        <div class="pbc-tile" data-gse-open="headings"><i class="fa-solid fa-heading"></i><span>عنوان‌ها</span></div>
        <div class="pbc-tile" id="pbcOpenH1Style"><span class="pbc-tile-htag">H1</span><span>H1</span></div>
        <div class="pbc-tile" id="pbcOpenH2Style"><span class="pbc-tile-htag">H2</span><span>H2</span></div>
        <div class="pbc-tile" id="pbcOpenH3Style"><span class="pbc-tile-htag">H3</span><span>H3</span></div>
        <div class="pbc-tile" id="pbcOpenH4Style"><span class="pbc-tile-htag">H4</span><span>H4</span></div>
        <div class="pbc-tile" id="pbcOpenH5Style"><span class="pbc-tile-htag">H5</span><span>H5</span></div>
        <div class="pbc-tile" id="pbcOpenH6Style"><span class="pbc-tile-htag">H6</span><span>H6</span></div>
        <div class="pbc-tile" id="pbcOpenParagraphsStyle"><i class="fa-solid fa-paragraph"></i><span>پاراگراف‌ها</span></div>
        <div class="pbc-tile" data-gse-open="links"><i class="fa-solid fa-link"></i><span>لینک‌ها</span></div>
    </div>

    {{-- ۲۰۲۶-۱۰-۱۶: هر سه بخش زیر واقعی شدند (App\Support\CustomFonts). کارت‌ها با JS از داده‌ی اولیه ساخته می‌شوند
         (sections/typography.js): «✕» حذف، «⧉» کپی (کارت مشابه زیرش)، «▲» جمع/باز، «☰» جابه‌جایی با کشیدن (ترتیب ذخیره
         می‌شود)، آیکون پوشه = انتخاب از فونت‌های موجود. --}}
    <script>
        window.pbcInitialTypoCustomFonts = @json($settings['typo_custom_fonts']);
        window.pbcInitialTypoEditorFonts = @json($settings['typo_editor_fonts']);
        window.pbcTypoFontFamilies = @json($settings['typo_font_families']);
        window.pbcTypoFontUploadUrl = @json(route('admin.themes.bootstrap.customizer.font'));
    </script>

    <div class="pbc-section-bar"><span>افزودن فونت‌های دلخواه</span> <i class="fa-solid fa-pen-nib"></i></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>بارگذاری فونت‌های دلخواه</span>
            <button type="button" class="pbc-btn-small" id="pbcTypoAddCustomFontBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
        </div>
    </div>
    <p class="pbc-info-note" style="font-size:10px">فایل‌ها روی همین سایت ذخیره می‌شوند (WOFF2 کافی است؛ بقیه برای مرورگرهای قدیمی). نام CSS را در پاپ‌آپ استایل به‌کار ببرید.</p>
    <div id="pbcTypoCustomFontList"></div>

    <div class="pbc-section-bar"><span>افزودن فونت به Arta CMS</span> <i class="fa-solid fa-font"></i></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>فونت در ویرایشگرها</span>
            <button type="button" class="pbc-btn-small" id="pbcTypoAddEditorFontBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
        </div>
    </div>
    <p class="pbc-info-note" style="font-size:10px">این فونت‌ها در فهرست «انتخاب فونت» آرت‌منتور و پاپ‌آپ استایل اضافه می‌شوند (فونت‌های دلخواه و گوگلِ بالا خودکار اضافه‌اند).</p>
    <div id="pbcTypoEditorFontList"></div>

    <div class="pbc-section-bar"><span>تنظیمات بیشتر</span> <i class="fa-solid fa-font"></i></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>بارگذاری فونت‌های گوگل</span>
            <label class="pbc-switch">
                <input type="checkbox" id="pbcTypoGoogleFontsEnabled" {{ $settings['typo_google_fonts_enabled'] ? 'checked' : '' }}>
                <span class="pbc-switch-track"></span>
            </label>
        </div>
    </div>
    <div id="pbcTypoGoogleFields" style="{{ $settings['typo_google_fonts_enabled'] ? '' : 'display:none' }}">
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>فونت‌های گوگل</span>
                <input type="text" class="pbc-color-hex" id="pbcTypoGoogleFonts" style="flex:1;max-width:190px" placeholder="Lalezar; Roboto:400,700" value="{{ $settings['typo_google_fonts'] }}">
            </div>
        </div>
        <p class="pbc-warning-note" style="font-size:10px">فونت‌ها از سرور گوگل (fonts.googleapis.com) برای بازدیدکنندگان لود می‌شوند و آدرس IP آن‌ها به گوگل می‌رسد؛ برای سایت‌های مشمول GDPR در سیاست حریم خصوصی ذکر کنید یا فونت را دانلود و در «بارگذاری فونت‌های دلخواه» آپلود کنید.</p>
    </div>
</div>
