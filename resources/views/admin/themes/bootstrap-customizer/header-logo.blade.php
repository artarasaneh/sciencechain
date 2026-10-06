{{-- ═══ سطح ۳ — سربرگ ‹ لوگو (Capture #215/#216) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-logo.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-logo.js
                            (کاشی‌های GSE + کلیدهای draft + رفتار پنل + ارسال پیش‌نمایش بعد از لود آیفریم)
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerLogoDefaults() / headerLogoRules() /
                            applyHeaderLogoSettings() + ثابت‌های HEADER_LOGO_RESIZE_OPTIONS / HEADER_LOGO_TAYESH_OPTIONS
                            (طبق RULES.md ۴.۸ داخل همون کنترلر — grep: headerLogo)
     ④ آدرس لوگو روی سایت: app/Support/HeaderLogo.php (url / fallbackUrl / altUrl)
     ⑤ رندر لوگوی هدر:      resources/themes/bootstrap-classic/views/frontend/partials/_header_logo_brand.blade.php
     ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_header_logo_preview.blade.php
     ⑦ تست:                 tests/Feature/CustomizerHeaderLogoTest.php + CustomizerLogoPreviewTest.php
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import/صدا زدن در bootstrap-customizer.js؛ @include ⑤ در components/theme/header.blade.php؛
     @include ⑥ و دو شاخه‌ی header_logo_* در listener پیام‌ها + CSS .bsc-brand + کلیدهای
     logo_style/logo_alt_text_style در نقشه‌ی سلکتورهای GSE در layouts/app.blade.php قالب؛
     المان‌های «لوگو»/«لوگوی جایگزین» نوار بالا: bs_render_topbar_element() در app/helpers.php.

     «لوگو» یک override واقعیه (تصمیم صریح کاربر، ۲۰۲۶-۰۹-۱۳): اگه ست
     بشه، جای لوگوی سراسری سایت روی همین قالب می‌شینه (navbar-brand +
     المان «لوگو»ی نوار بالا). «لوگوی جایگزین» تصویر المان «لوگوی
     جایگزین»ی نوار بالاست. «متن راهنما»ی مرجع طبق دستور صریح کاربر
     کلاً حذف شد. «افکت شیب»: فقط UI+ذخیره (Honest Gap — هیچ رندری روی
     سایت نداره)؛ دو دراپ‌داونش منتظر اسکرین‌شات بعدی برای بقیه‌ی
     گزینه‌ها. --}}
<div class="pbc-page" data-page="header-logo">
    <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>لوگو</span></div>

    <div class="pbc-field">
        <div id="pbcHeaderLogoPreview" style="position:relative;margin:0 0 10px;{{ $settings['header_logo_override'] ? '' : 'display:none' }}">
            <img id="pbcHeaderLogoPreviewImg" src="{{ $settings['header_logo_override'] }}" style="max-width:100%;border-radius:6px;display:block">
            <button type="button" id="pbcHeaderLogoRemove" title="حذف" style="position:absolute;top:6px;left:6px;width:22px;height:22px;border-radius:50%;background:#e74c3c;color:#fff;border:none;cursor:pointer;font-size:12px;line-height:1;padding:0">✕</button>
        </div>
        <div style="display:flex;align-items:center;gap:8px">
            <button type="button" class="pbc-btn-small" id="pbcHeaderLogoPick">بارگذاری</button>
            <input type="file" id="pbcHeaderLogoFile" accept="image/*" style="display:none">
            <input type="text" class="pbc-color-hex" id="pbcHeaderLogoUrl" style="flex:1" placeholder="آدرس لوگو" value="{{ $settings['header_logo_override'] }}">
        </div>
        <p class="pbc-field-hint">خالی‌گذاشتن یعنی از لوگوی پیش‌فرض/سراسری سایت استفاده بشه.</p>
    </div>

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

    <div class="pbc-section-bar"><span>افکت شیب</span> <i class="fa-solid fa-wand-magic-sparkles"></i></div>

    <div class="pbc-field">
        <div class="pbc-field-label">
            <span>افکت شیب</span>
            <div style="display:flex;align-items:center;gap:8px">
                <span id="pbcHeaderLogoShapeStateText" style="font-size:11.5px;color:#9aa4b2">{{ $settings['header_logo_shape_effect_enabled'] ? 'فعال' : 'غیرفعال' }}</span>
                <label class="pbc-switch">
                    <input type="checkbox" id="pbcHeaderLogoShapeEnabled" {{ $settings['header_logo_shape_effect_enabled'] ? 'checked' : '' }}>
                    <span class="pbc-switch-track"></span>
                </label>
            </div>
        </div>
    </div>

    <div id="pbcHeaderLogoShapeFields" style="{{ $settings['header_logo_shape_effect_enabled'] ? '' : 'display:none' }}">
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>تغییر اندازه</span>
                <select class="pbc-select" id="pbcHeaderLogoShapeResize">
                    @foreach (['disabled' => '~ غیرفعال ~', '0.9' => '0.9', '1' => '1', '1.1' => '1.1'] as $rzVal => $rzLabel)
                        <option value="{{ $rzVal }}" {{ $settings['header_logo_shape_resize'] === $rzVal ? 'selected' : '' }}>{{ $rzLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="pbc-field">
            <div class="pbc-field-label">
                <span>تایش</span>
                <select class="pbc-select" id="pbcHeaderLogoShapeTayesh">
                    @foreach (['disabled' => '~ غیرفعال ~', '0.8' => '0.8', '0.9' => '0.9', '1' => '1', '1.1' => '1.1', '1.2' => '1.2'] as $tyVal => $tyLabel)
                        <option value="{{ $tyVal }}" {{ $settings['header_logo_shape_tayesh'] === $tyVal ? 'selected' : '' }}>{{ $tyLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="pbc-section-bar"><span>طرح</span> <i class="fa-solid fa-pen-nib"></i></div>
    <div class="pbc-grid">
        <div class="pbc-tile" data-gse-open="logo"><i class="fa-regular fa-image"></i><span>لوگو</span></div>
        <div class="pbc-tile" data-gse-open="logo-alt-text" title="لوگوی جایگزین"><i class="fa-regular fa-folder-open"></i><span>لوگوی جایگزین</span></div>
    </div>
</div>
