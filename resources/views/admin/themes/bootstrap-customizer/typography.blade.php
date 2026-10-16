{{-- ═══ تایپوگرافی ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/typography.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/typography.js (TYPOGRAPHY_GSE_TARGETS + draft + کارت‌ها)
     ③ ذخیره (PHP):         BootstrapCustomizerController — typographyDefaults() / typographyRules() / applyTypographySettings()
                            + TYPOGRAPHY_FONT_FORMATS؛ ۱۱ کاشی = کلیدهای GSE_STYLE_KEYS (global/menus/headings/h1..h6/paragraphs/links)
     ④ سایت (CSS):          چاپ مشترک GSE در layouts/app.blade.php ($bsGseSelectors / آینه‌ی JS BSC_GSE_SELECTORS) — چندبخشی، دست نزن
     ⑤ پیش‌نمایش زنده:      پیام مشترک gse_style (همان آینه‌ی BSC_GSE_SELECTORS)
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/merge GSE + spread draft + صدا زدن init در bootstrap-customizer.js. --}}
{{-- طبق قانون ۴.۸ RULES.md — زیربخش «تایپوگرافی» (سطح ۱، data-goto="typography")
     از bootstrap-customizer.blade.php به این partial مستقل منتقل شده.
     «کل سایت»/«عنوان‌ها»/«لینک‌ها» همون هدف‌های موجود GSE رو reuse می‌کنن
     (روی `data-gse-open`، نه id تکراری — توضیح در GSE_TARGETS جاوااسکریپت).
     ۸ کاشی دیگه (منوها/H1..H6/پاراگراف‌ها) هدف‌های تازه‌ان، هرکدوم با
     سلکتور واقعی و بی‌ابهام. دو کارت «افزودن فونت» فقط UI+ذخیره‌ی یک آیتم
     تکی هستن (نه repeater چندتایی — عکس مرجع فقط یک کارت «در حال افزودن»
     نشون داد). --}}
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

    <div class="pbc-section-bar"><span>افزودن فونت‌های دلخواه</span> <i class="fa-solid fa-pen-nib"></i></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>بارگذاری فونت‌های دلخواه</span>
            <button type="button" class="pbc-btn-small" id="pbcTypoAddCustomFontBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
        </div>
    </div>
    <div class="pbc-font-card" id="pbcTypoCustomFontCard" style="display:none">
        <div class="pbc-font-card-header">
            <span>در حال افزودن</span>
            <div class="pbc-font-card-header-icons">
                <button type="button" id="pbcTypoCustomFontClose" title="بستن"><i class="fa-solid fa-xmark"></i></button>
                <button type="button" title="کپی"><i class="fa-regular fa-copy"></i></button>
                <button type="button" id="pbcTypoCustomFontCollapse" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>
                <button type="button" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
            </div>
        </div>
        <div class="pbc-font-card-body" id="pbcTypoCustomFontBody">
            <div class="pbc-field-label" style="margin-bottom:10px">
                <span>نام CSS فونت</span>
                <input type="text" class="pbc-color-hex" id="pbcTypoFontName" style="flex:1;max-width:160px" value="{{ $settings['typo_custom_font_name'] }}">
            </div>
            @foreach ([
                ['fmt' => 'otf', 'accept' => '.otf'],
                ['fmt' => 'ttf', 'accept' => '.ttf'],
                ['fmt' => 'woff', 'accept' => '.woff'],
                ['fmt' => 'woff2', 'accept' => '.woff2'],
                ['fmt' => 'svg', 'accept' => '.svg'],
            ] as $ff)
                @php $ffPascal = ucfirst($ff['fmt']); @endphp
                <div class="pbc-field-label" style="margin-bottom:10px">
                    <span>{{ $ff['fmt'] }}</span>
                    <div style="display:flex;align-items:center;gap:6px;flex:1;max-width:190px;margin-right:10px">
                        <button type="button" class="pbc-btn-small" id="pbcTypoFont{{ $ffPascal }}Pick">بارگذاری</button>
                        <input type="file" id="pbcTypoFont{{ $ffPascal }}File" accept="{{ $ff['accept'] }}" style="display:none">
                        <input type="text" class="pbc-color-hex" id="pbcTypoFont{{ $ffPascal }}Url" style="flex:1;min-width:0" placeholder="فایلی انتخاب نشده" value="{{ $settings['typo_custom_font_' . $ff['fmt']] }}">
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>افزودن فونت به ویرایشگر وردپرس</span>
            <button type="button" class="pbc-btn-small" id="pbcTypoAddWpFontBtn"><i class="fa-solid fa-plus"></i> افزودن</button>
        </div>
    </div>
    <div class="pbc-font-card" id="pbcTypoWpFontCard" style="display:none">
        <div class="pbc-font-card-header">
            <span>در حال افزودن</span>
            <div class="pbc-font-card-header-icons">
                <button type="button" id="pbcTypoWpFontClose" title="بستن"><i class="fa-solid fa-xmark"></i></button>
                <button type="button" title="کپی"><i class="fa-regular fa-copy"></i></button>
                <button type="button" id="pbcTypoWpFontCollapse" title="جمع‌کردن"><i class="fa-solid fa-chevron-up"></i></button>
                <button type="button" title="جابه‌جایی"><i class="fa-solid fa-bars"></i></button>
            </div>
        </div>
        <div class="pbc-font-card-body" id="pbcTypoWpFontBody">
            <div class="pbc-field-label">
                <span>خانواده فونت</span>
                <div style="display:flex;align-items:center;gap:6px;flex:1;max-width:190px;margin-right:10px">
                    <span class="pbc-btn-small" style="cursor:default"><i class="fa-regular fa-folder-open"></i></span>
                    <input type="text" class="pbc-color-hex" id="pbcTypoWpFontFamily" style="flex:1;min-width:0" value="{{ $settings['typo_wp_editor_font_family'] }}">
                </div>
            </div>
        </div>
    </div>

    <div class="pbc-section-bar"><span>تنظیمات بیشتر</span> <i class="fa-solid fa-font"></i></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>غیرفعال کردن فونت‌های گوگل</span>
            <label class="pbc-switch">
                <input type="checkbox" id="pbcTypoDisableGoogleFonts" {{ $settings['typo_disable_google_fonts'] ? 'checked' : '' }}>
                <span class="pbc-switch-track"></span>
            </label>
        </div>
    </div>
</div>
