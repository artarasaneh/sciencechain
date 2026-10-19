{{-- ═══ عمومی ‹ برچسب سفید ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/white-label.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/white-label.js
     ③ ذخیره (PHP):         BootstrapCustomizerController — whiteLabelDefaults() / whiteLabelRules() / applyWhiteLabelSettings() + WHITE_LABEL_*
                            + uploadWhiteLabelMenuIcon()/uploadWhiteLabelThemeImage() (آپلود واقعی، نه data-URI — ۲۰۲۶-۱۰-۱۹)
     ④ منطق (PHP):          app/Support/WhiteLabel.php (+ storeMenuIcon()/storeThemeImage() از App\Support\BrandingImageUpload)
     ⑤ اثر واقعی:          admin/layouts/app.blade.php (آیکون منو)، admin/themes/index.blade.php (کارت قالب)،
                            admin/updates/index.blade.php + ShopAnalytics (sales-pdf، weekly-report) (نام هسته)،
                            themes/bootstrap-classic/views/frontend/partials/_footer.blade.php (سازنده)
     ⑥ پیش‌نمایش زنده:      themes/bootstrap-classic/views/frontend/partials/_white_label_preview.blade.php (فقط سازنده —
                            بقیه روی پنل مدیریت‌اند، نه سایتِ داخل آیفریم)
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/صدا زدن ماژول JS در bootstrap-customizer.js (spread draft، init، resend در iframe load). --}}
{{-- ۲۰۲۶-۱۰-۱۵: ۱۲ سوییچ «مخفی کردن …»، «تائیده گرفتن ادمین»، «لوگو صفحه خوش آمد گویی»، «توضیحات افزونه» و هشدار
     «style.css چایلدتم» حذف شدند — کپی یک قالب وردپرسی بودند و در ArtaCMS معادلی نداشتند (Honest Gap، RULES.md ۴.۵). --}}
<div class="pbc-page" data-page="general-white-label">
    <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>برچسب سفید</span></div>

    <p class="pbc-info-note">نام و لوگوی آژانس شما جای «آرتا رسانه» و «ArtaCMS» می‌نشیند. فیلد خالی = همان پیش‌فرض.</p>

    <div class="pbc-section-bar"><span>پنل مدیریت</span> <i class="fa-solid fa-gauge"></i></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>آیکون منو</span>
            <div style="display:flex;align-items:center;gap:8px;flex:1;max-width:200px">
                <button type="button" class="pbc-btn-small" id="pbcWlMenuIconPick">بارگذاری</button>
                <input type="file" id="pbcWlMenuIconFile" accept="image/*" style="display:none">
                <input type="text" class="pbc-color-hex" id="pbcWlMenuIconUrl" style="flex:1;min-width:0" placeholder="آدرس تصویر" value="{{ $settings['wl_menu_icon'] }}">
            </div>
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>نام هسته</span>
            <input type="text" class="pbc-color-hex" id="pbcWlPluginName" style="flex:1;max-width:200px" placeholder="{{ \App\Support\WhiteLabel::DEFAULT_CORE_NAME }}" value="{{ $settings['wl_plugin_name'] }}">
        </div>
    </div>

    <div class="pbc-section-bar"><span>کارت قالب</span> <i class="fa-solid fa-palette"></i></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>نام قالب</span>
            <input type="text" class="pbc-color-hex" id="pbcWlThemeName" style="flex:1;max-width:200px" placeholder="بوت‌استرپ کلاسیک" value="{{ $settings['wl_theme_name'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>توضیحات</span>
            <input type="text" class="pbc-color-hex" id="pbcWlThemeDescription" style="flex:1;max-width:200px" value="{{ $settings['wl_theme_description'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>تصویر قالب</span>
            <div style="display:flex;align-items:center;gap:8px;flex:1;max-width:200px">
                <button type="button" class="pbc-btn-small" id="pbcWlThemeImagePick">بارگذاری</button>
                <input type="file" id="pbcWlThemeImageFile" accept="image/*" style="display:none">
                <input type="text" class="pbc-color-hex" id="pbcWlThemeImageUrl" style="flex:1;min-width:0" placeholder="آدرس تصویر" value="{{ $settings['wl_theme_image'] }}">
            </div>
        </div>
    </div>

    <div class="pbc-section-bar"><span>سازنده (پاورقی سایت)</span> <i class="fa-solid fa-user"></i></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>نام</span>
            <input type="text" class="pbc-color-hex" id="pbcWlAuthorName" style="flex:1;max-width:200px" placeholder="{{ \App\Support\WhiteLabel::DEFAULT_AUTHOR_NAME }}" value="{{ $settings['wl_author_name'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>لینک</span>
            <input type="text" class="pbc-color-hex" id="pbcWlAuthorLink" style="flex:1;max-width:200px;direction:ltr;text-align:left" placeholder="https://" value="{{ $settings['wl_author_link'] }}">
        </div>
    </div>
</div>
<script>
    window.pbcWlMenuIconUploadUrl = @json(route('admin.themes.bootstrap.customizer.white-label-menu-icon'));
    window.pbcWlThemeImageUploadUrl = @json(route('admin.themes.bootstrap.customizer.white-label-theme-image'));
</script>
