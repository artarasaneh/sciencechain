            {{-- ═══ سطح ۲ — هویت سایت (Capture277) ═══

                 ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
                 ① پنل (ظاهر):      resources/views/admin/themes/bootstrap-customizer/site-identity.blade.php  ← همین فایل
                 ② پنل (رفتار JS):  resources/js/bootstrap-customizer/sections/site-identity.js
                                     (بدون GSE_TARGETS؛ draft + رفتار پنل + پیش‌نمایش)
                 ③ ذخیره (PHP):     BootstrapCustomizerController — siteIdentityDefaults() /
                                     siteIdentityRules() / applySiteIdentitySettings() (طبق RULES.md ۴.۸/۴.۱۰.۳
                                     داخل همون کنترلر — grep: siteIdentity)
                 ④ مقادیر محاسبه‌ای سایت: app/Support/SiteIdentity.php (title()/tagline()/icon()) —
                                     توابع سراسری bs_site_title()/bs_site_tagline() (app/helpers.php، ده‌ها
                                     caller دیگر) الان فقط delegate می‌کنن؛ favicon مستقیم از SiteIdentity::icon()
                 ⑤ رندر:            favicon در resources/themes/bootstrap-classic/views/layouts/app.blade.php
                                     (خط `$bsSiteIcon = \App\Support\SiteIdentity::icon()`)؛ `<title>` از
                                     bs_site_title()؛ `.bs-tagline` در هر جایی از تم که این کلاس را رندر می‌کند
                 ⑥ پیش‌نمایش زنده‌ی سایت: resources/themes/bootstrap-classic/views/frontend/partials/_site_identity_preview.blade.php
                 ⑦ تست:             tests/Feature/CustomizerSiteIdentityTest.php
                 نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
                 import + initSiteIdentitySection/resendSiteIdentityPreview در bootstrap-customizer.js؛
                 @include ⑥ در layouts/app.blade.php قالب + شاخه‌ی msg.field === 'site_identity' در همون listener؛
                 route آپلود آیکون (themes.bootstrap.customizer.site-identity-icon) در routes/web.php.
                 ⚠️ دست‌نخورده (چندبخشی/مشترک، طبق RULES.md ۴.۱۰.۶): BSC_SITE_NAME/BSC_GLOBAL_SITE_NAME/
                 BSC_FALLBACK_FAVICON_URL (layouts/app.blade.php — BSC_SITE_NAME در رندر نوارها هم استفاده می‌شه).

                 طبق پاسخ صریح کاربر به فورک معماری («هر قالب مجزا
                 است»)، این یک Setting کاملاً مستقل و مخصوص همین قالبه —
                 **نه** site_name/site_description/site_favicon سراسری سایت.
                 ✅ audit دوم (۲۰۲۶-۱۰-۱۷): جداسازی کامل RULES.md ۴.۱۰ انجام شد (قبلاً فقط ۴.۸ بود، commit جدا)؛
                 «آیکون» از data-URI به آپلود واقعی (BrandingImageUpload) تبدیل شد؛ «عنوان»/«معرفی»
                 maxlength گرفتن. جزئیات کامل: CHANGELOG-ARCHIVE.md زیر همین عنوان. --}}
            <div class="pbc-page" data-page="site-identity">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>هویت سایت</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>عنوان سایت</span></div>
                    <input type="text" class="pb-input" style="width:100%" id="pbcSiteIdentityTitle" maxlength="200" value="{{ $settings['site_identity_title'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>معرفی کوتاه</span></div>
                    <input type="text" class="pb-input" style="width:100%" id="pbcSiteIdentityTagline" maxlength="300" value="{{ $settings['site_identity_tagline'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>نمادک سایت</span></div>
                    <div id="pbcSiteIdentityIconPreview" style="position:relative;margin:0 0 10px;{{ $settings['site_identity_icon'] ? '' : 'display:none' }}">
                        <img id="pbcSiteIdentityIconPreviewImg" src="{{ $settings['site_identity_icon'] }}" style="max-width:120px;border-radius:6px;display:block">
                        <button type="button" id="pbcSiteIdentityIconRemove" title="حذف" aria-label="حذف" style="position:absolute;top:6px;left:6px;width:22px;height:22px;border-radius:50%;background:#e74c3c;color:#fff;border:none;cursor:pointer;font-size:12px;line-height:1;padding:0">✕</button>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center">
                        <button type="button" class="pbc-btn-small" id="pbcSiteIdentityIconPick">{{ $settings['site_identity_icon'] ? 'تغییر تصویر' : 'انتخاب آیکون سایت' }}</button>
                        <input type="file" id="pbcSiteIdentityIconFile" accept="image/*" style="display:none">
                        <input type="text" id="pbcSiteIdentityIconUrl" style="display:none" value="{{ $settings['site_identity_icon'] }}">
                    </div>
                </div>

                <p class="pbc-info-note">آیکون سایت همان چیزی است که در برگه‌های مرورگر، نوارهای نشانه‌گذاری و در برنامه‌های موبایل روی صفحه‌ی نمایش مشاهده می‌شود. باید مربع شکل باشد، حداقل ۵۱۲ در ۵۱۲ پیکسل باشد.</p>
            </div>
            <script>window.pbcSiteIdentityIconUploadUrl = @json(route('admin.themes.bootstrap.customizer.site-identity-icon'));</script>
