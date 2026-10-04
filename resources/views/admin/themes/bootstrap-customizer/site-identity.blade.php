            {{-- ═══ سطح ۲ — هویت سایت (Capture277) ═══
                 طبق پاسخ صریح کاربر به فورک معماری («هر قالب مجزا
                 است»)، این یک Setting کاملاً مستقل و مخصوص همین قالبه —
                 **نه** site_name/site_description/site_favicon سراسری
                 سایت. «نمادک سایت»: عیناً همون الگوی پیش‌نمایش+حذف+
                 بارگذاریِ «سربرگ ‹ لوگو» reuse شد (باکس پیش‌نمایش +
                 دکمه‌ی گرد قرمز ✕).
                 ⚠️ به‌روزرسانی (۲۰۲۶-۱۰-۰۴): این کامنت قبلاً می‌گفت هر سه
                 فیلد «بدون sendPreview»ان چون هیچ اثر واقعی روی سایت
                 ندارن — این دیگه درست نیست؛ از کامیت ۷e62d1d (۲۰۲۶-۰۹-۳۰)
                 هر سه فیلد اثر واقعی دارن (`<title>`/`.bs-tagline`/
                 favicon — ر.ک. `bs_site_title()`/`bs_site_tagline()` در
                 app/helpers.php) و پیش‌نمایش زنده‌شون هم وصله
                 (`sendSiteIdentityPreview()` در bootstrap-customizer.js).
                 طبق قانون ۴.۸ RULES.md از bootstrap-customizer.blade.php
                 جدا شد (audit کامل + تست end-to-end + ۴ باگ واقعی رفع
                 شد: ۱) این فیلد به لیست reapply-روی-iframe-load اضافه
                 نشده بود، پس ناوبری داخل پیش‌نمایش drift رو گم می‌کرد؛
                 ۲-۴) خالی‌کردن هرکدوم از عنوان/معرفی/آیکون در پیش‌نمایش
                 زنده هیچ اثری نداشت (به‌جای برگشت به fallback واقعی،
                 مقدار قبلی می‌ماند) — ۲۰۲۶-۱۰-۰۴. --}}
            <div class="pbc-page" data-page="site-identity">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>هویت سایت</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>عنوان سایت</span></div>
                    <input type="text" class="pb-input" style="width:100%" id="pbcSiteIdentityTitle" value="{{ $settings['site_identity_title'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>معرفی کوتاه</span></div>
                    <input type="text" class="pb-input" style="width:100%" id="pbcSiteIdentityTagline" value="{{ $settings['site_identity_tagline'] }}">
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label" style="margin-bottom:6px"><span>نمادک سایت</span></div>
                    <div id="pbcSiteIdentityIconPreview" style="position:relative;margin:0 0 10px;{{ $settings['site_identity_icon'] ? '' : 'display:none' }}">
                        <img id="pbcSiteIdentityIconPreviewImg" src="{{ $settings['site_identity_icon'] }}" style="max-width:120px;border-radius:6px;display:block">
                        <button type="button" id="pbcSiteIdentityIconRemove" title="حذف" style="position:absolute;top:6px;left:6px;width:22px;height:22px;border-radius:50%;background:#e74c3c;color:#fff;border:none;cursor:pointer;font-size:12px;line-height:1;padding:0">✕</button>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center">
                        <button type="button" class="pbc-btn-small" id="pbcSiteIdentityIconPick">{{ $settings['site_identity_icon'] ? 'تغییر تصویر' : 'انتخاب آیکون سایت' }}</button>
                        <input type="file" id="pbcSiteIdentityIconFile" accept="image/*" style="display:none">
                        <input type="text" id="pbcSiteIdentityIconUrl" style="display:none" value="{{ $settings['site_identity_icon'] }}">
                    </div>
                </div>

                <p class="pbc-info-note">آیکون سایت همان چیزی است که در برگه‌های مرورگر، نوارهای نشانه‌گذاری و در برنامه‌های موبایل روی صفحه‌ی نمایش مشاهده می‌شود. باید مربع شکل باشد، حداقل ۵۱۲ در ۵۱۲ پیکسل باشد.</p>
            </div>
