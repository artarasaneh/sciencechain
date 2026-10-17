{{-- ═══ سطح ۳ — سربرگ ‹ لوگو (Capture #215/#216) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-logo.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-logo.js
                            (کاشی‌های GSE + کلیدهای draft + رفتار پنل + ارسال پیش‌نمایش بعد از لود آیفریم)
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerLogoDefaults() / headerLogoRules() /
                            applyHeaderLogoSettings() + uploadHeaderLogo() (route …/customizer/logo در routes/web.php)
                            (طبق RULES.md ۴.۸ داخل همون کنترلر — grep: headerLogo)
     ④ آدرس لوگو روی سایت: app/Support/HeaderLogo.php (url / fallbackUrl / altUrl) + storeUpload()
                            (آپلود واقعی در public/uploads/branding با کوچک‌سازی خودکار — نه data-URI؛ منطق مشترک با
                            «شبکه‌های اجتماعی»: app/Support/BrandingImageUpload.php + js/bootstrap-customizer/branding-image-upload.js)
     ⑤ رندر لوگوی هدر:      resources/themes/bootstrap-classic/views/frontend/partials/_header_logo_brand.blade.php
     ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_header_logo_preview.blade.php
     ⑦ تست:                 tests/Feature/CustomizerHeaderLogoTest.php + CustomizerLogoPreviewTest.php
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/صدا زدن در bootstrap-customizer.js؛ @include ⑤ در components/theme/header.blade.php؛
     @include ⑥ و دو شاخه‌ی header_logo_* در listener پیام‌ها + CSS .bsc-brand + کلیدهای
     logo_style/logo_alt_text_style در نقشه‌ی سلکتورهای GSE در layouts/app.blade.php قالب؛
     المان‌های «لوگو»/«لوگوی جایگزین» نوار بالا: bs_render_topbar_element() در app/helpers.php
     (بقیه‌ی نوارها: bs_render_bar() همون‌جا، آدرس‌ها از ④)؛ بازرندر زنده‌ی همه‌ی ناحیه‌ها با
     تغییر لوگو: bscRerenderTopbarZones() در layouts/app.blade.php قالب.
     «لوگوی جایگزین» تا تصویر نداره بی‌اثره: return '' در bs_render_topbar_element()/bscRenderTopbarElement()
     (مدیر واردشده به‌جاش راهنمای HeaderLogo::ALT_HINT می‌بینه — showAltHint() / BSC_LOGO_ALT_HINT در ⑥)؛
     غیرفعال‌سازی پنل: logoAltEnabled()/syncLogoAltAvailability() در ② + fieldset.pbc-logo-alt-fields و گزینه‌ی
     دراپ‌داون «المان» در createElementZoneRepeater (bootstrap-customizer.js) + CSS .is-disabled در bootstrap-customizer.blade.php.

     «لوگو» یک override واقعیه (تصمیم صریح کاربر، ۲۰۲۶-۰۹-۱۳): اگه ست
     بشه، جای لوگوی سراسری سایت روی همین قالب می‌شینه (navbar-brand +
     المان «لوگو»ی نوار بالا). «لوگوی جایگزین» تصویر المان «لوگوی
     جایگزین»ی نوارهاست و تا خالیه هیچ اثری نداره (نه نام سایت؛ تصمیم صریح
     کاربر ۲۰۲۶-۱۰-۱۶). «متن راهنما»ی مرجع طبق دستور صریح کاربر
     کلاً حذف شد. «افکت شیب» (فقط UI+ذخیره، بدون اثر روی سایت) به دستور
     کاربر حذف شد (۲۰۲۶-۱۰-۱۶). --}}
<div class="pbc-page" data-page="header-logo">
    <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>لوگو</span></div>

    <div class="pbc-field">
        <div id="pbcHeaderLogoPreview" style="position:relative;margin:0 0 10px;{{ $settings['header_logo_override'] ? '' : 'display:none' }}">
            <img id="pbcHeaderLogoPreviewImg" src="{{ $settings['header_logo_override'] }}" style="max-width:100%;border-radius:6px;display:block">
            <button type="button" id="pbcHeaderLogoRemove" title="حذف" aria-label="حذف" style="position:absolute;top:6px;left:6px;width:22px;height:22px;border-radius:50%;background:#e74c3c;color:#fff;border:none;cursor:pointer;font-size:12px;line-height:1;padding:0">✕</button>
        </div>
        <div style="display:flex;align-items:center;gap:8px">
            <button type="button" class="pbc-btn-small" id="pbcHeaderLogoPick">بارگذاری</button>
            <input type="file" id="pbcHeaderLogoFile" accept="image/*" style="display:none">
            <input type="text" class="pbc-color-hex" id="pbcHeaderLogoUrl" style="flex:1" placeholder="آدرس لوگو" value="{{ $settings['header_logo_override'] }}">
        </div>
        <p class="pbc-field-hint">خالی‌گذاشتن یعنی از لوگوی پیش‌فرض/سراسری سایت استفاده بشه.</p>
    </div>
    <script>window.pbcHeaderLogoUploadUrl = @json(route('admin.themes.bootstrap.customizer.logo'));</script>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>لوگوی جایگزین</span>
        </div>
        <div style="display:flex;align-items:center;gap:8px">
            <button type="button" class="pbc-btn-small" id="pbcHeaderLogoAltPick">بارگذاری</button>
            <input type="file" id="pbcHeaderLogoAltFile" accept="image/*" style="display:none">
            <input type="text" class="pbc-color-hex" id="pbcHeaderLogoAltUrl" style="flex:1" value="{{ $settings['header_logo_alt_image'] }}">
        </div>
    </div>

    <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-pen-nib"></i></div>
    <div class="pbc-grid">
        <div class="pbc-tile" data-gse-open="logo"><i class="fa-regular fa-image"></i><span>لوگو</span></div>
        <div class="pbc-tile" data-gse-open="logo-alt-text" title="لوگوی جایگزین"><i class="fa-regular fa-folder-open"></i><span>لوگوی جایگزین</span></div>
    </div>
</div>
