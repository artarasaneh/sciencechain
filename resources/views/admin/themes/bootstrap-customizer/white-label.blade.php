{{-- ═══ عمومی ‹ برچسب سفید ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/white-label.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/white-label.js
     ③ ذخیره (PHP):         BootstrapCustomizerController — whiteLabelDefaults() / whiteLabelRules() / applyWhiteLabelSettings() + WHITE_LABEL_*
     ④..⑥ سایت:            ندارد — ⚠️ Honest Gap: هیچ فیلدی روی سایت اثر ندارد (پیش‌نمایش زنده هم ندارد)
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php (+ window.pbcInitial*
     همین بخش بالای همان فایل)؛ import/صدا زدن ماژول JS در bootstrap-customizer.js (spread draft، init، resend در iframe load). --}}
{{-- ═══ سطح ۳ — عمومی ‹ برچسب سفید (Capture #83 ادامه) ═══
     طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php جدا شده
     (audit کامل + تست end-to-end واقعی هر ۲۲ فیلد + ۱ باگ واقعی رفع شد:
     خالی‌کردن هر فیلد متنی/تصویری و ذخیره، مقدار قدیمی رو پاک نمی‌کرد —
     جزئیات در applyWhiteLabelSettings(). این بخش GSE_TARGETS ندارد، پس
     JS جدا لازم نبود. فقط UI+ذخیره؛ اعمال واقعی (مخفی‌کردن واقعی
     منوها/ویدیوهای پنل ادمین) خارج از scope همین کار — تأیید شد با
     grep سراسری پروژه که هیچ renderer واقعی این فیلدها رو نمی‌خونه. --}}
<div class="pbc-page" data-page="general-white-label">
    <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>برچسب سفید</span></div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 4px;color:#cfd6df;font-size:13px">غیرفعال کردن ویژگی‌ها</label>
        @foreach (\App\Http\Controllers\Admin\BootstrapCustomizerController::WHITE_LABEL_TOGGLES as $wlKey => $wlLabel)
            <div class="pbc-field-label" style="margin-bottom:0;padding:6px 0">
                <span>{{ $wlLabel }}</span>
                <label class="pbc-switch">
                    <input type="checkbox" data-wl-toggle="{{ $wlKey }}" {{ $settings['wl_' . $wlKey] ? 'checked' : '' }}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
        @endforeach
    </div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>تائیده گرفتن ادمین</span>
            <label class="pbc-switch">
                <input type="checkbox" id="pbcWlAdminConfirmation" {{ $settings['wl_admin_confirmation_enabled'] ? 'checked' : '' }}>
                <span class="pbc-switch-track"></span>
            </label>
        </div>
    </div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">آیکون منو</label>
        <div style="display:flex;align-items:center;gap:8px">
            <button type="button" class="pbc-btn-small" id="pbcWlMenuIconPick">بارگذاری</button>
            <input type="file" id="pbcWlMenuIconFile" accept="image/*" style="display:none">
            <input type="text" class="pbc-color-hex" id="pbcWlMenuIconUrl" style="flex:1" value="{{ $settings['wl_menu_icon'] }}">
        </div>
    </div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">لوگو صفحه خوش آمد گویی</label>
        <div style="display:flex;align-items:center;gap:8px">
            <button type="button" class="pbc-btn-small" id="pbcWlWelcomeLogoPick">بارگذاری</button>
            <input type="file" id="pbcWlWelcomeLogoFile" accept="image/*" style="display:none">
            <input type="text" class="pbc-color-hex" id="pbcWlWelcomeLogoUrl" style="flex:1" value="{{ $settings['wl_welcome_logo'] }}">
        </div>
    </div>

    <p class="pbc-warning-note">هشدار: اگر تنظیمات زیر را تغییر دهید، فایل style.css در چایلدتم ریست و بازنویسی خواهد شد.</p>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">نام قالب</label>
        <input type="text" class="pbc-color-hex" id="pbcWlThemeName" style="width:100%" value="{{ $settings['wl_theme_name'] }}">
    </div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">توضیحات</label>
        <input type="text" class="pbc-color-hex" id="pbcWlThemeDescription" style="width:100%" value="{{ $settings['wl_theme_description'] }}">
    </div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">تصویر قالب</label>
        <div style="display:flex;align-items:center;gap:8px">
            <button type="button" class="pbc-btn-small" id="pbcWlThemeImagePick">بارگذاری</button>
            <input type="file" id="pbcWlThemeImageFile" accept="image/*" style="display:none">
            <input type="text" class="pbc-color-hex" id="pbcWlThemeImageUrl" style="flex:1" value="{{ $settings['wl_theme_image'] }}">
        </div>
    </div>

    <div class="pbc-section-bar"><span>جزئیات افزونه هسته</span> <i class="fa-solid fa-plug"></i></div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">نام</label>
        <input type="text" class="pbc-color-hex" id="pbcWlPluginName" style="width:100%" value="{{ $settings['wl_plugin_name'] }}">
    </div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">توضیحات</label>
        <input type="text" class="pbc-color-hex" id="pbcWlPluginDescription" style="width:100%" value="{{ $settings['wl_plugin_description'] }}">
    </div>

    <div class="pbc-section-bar"><span>نویسنده و لینک</span> <i class="fa-solid fa-user"></i></div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">نام</label>
        <input type="text" class="pbc-color-hex" id="pbcWlAuthorName" style="width:100%" value="{{ $settings['wl_author_name'] }}">
    </div>

    <div class="pbc-field">
        <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">لینک</label>
        <input type="text" class="pbc-color-hex" id="pbcWlAuthorLink" style="width:100%;direction:ltr;text-align:left" value="{{ $settings['wl_author_link'] }}">
    </div>
</div>
