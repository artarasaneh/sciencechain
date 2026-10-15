{{-- ═══ عمومی ‹ کدهای دلخواه ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/custom-codes.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/custom-codes.js
     ③ ذخیره (PHP):         BootstrapCustomizerController — customCodesDefaults() / customCodesRules() / applyCustomCodesSettings()
     ④ منطق سایت:          app/Support/CustomCodes.php
     ⑤ markup سایت:         سه جای تک/سه‌خطی در layouts/app.blade.php (grep: CustomCodes::) — عمداً partial نشد: PhpEngine
        خروجی هر partial را ltrim می‌کند و HTML بایت‌به‌بایت یکسان نمی‌ماند (RULES.md ۴.۱۰ ۷)
     ⑥ پیش‌نمایش زنده‌ی سایت: frontend/partials/_custom_codes_preview.blade.php (فقط CSS — JS/HTML خام عمداً نه، RULES.md ۴.۱)
     ⑦ تست:                 tests/Feature/CustomizerGeneralSectionTest.php
     نقاط اتصال مشترک (تک‌خطی، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php (+ window.pbcInitial*
     همین بخش بالای همان فایل)؛ import/صدا زدن ماژول JS در bootstrap-customizer.js (spread draft، init، resend در iframe load). --}}
{{-- ═══ سطح ۳ — عمومی ‹ کدهای دلخواه ═══
                 ⚠️ طبق تأیید صریح کاربر (چون این پروژه از قبل یک صفحه‌ی
                 مستقل و کاملاً فعال «CSS اضافی» با پیش‌نمایش زنده داره):
                 هر ۴ فیلد این صفحه Setting کاملاً جدا و مستقل از
                 `bootstrap_theme_custom_css`ی «CSS اضافی» هستن — هر دو
                 مستقل روی سایت واقعی اعمال می‌شن (نه جایگزین هم). --}}
            <div class="pbc-page" data-page="general-custom-codes">
                <div class="pbc-crumb" data-goto="general"><i class="ti ti-arrow-big-right-lines"></i><span>کدهای دلخواه</span></div>

                <p class="pbc-info-note">بروزرسانی‌های CSS های سفارشی به‌صورت زنده — سایر گزینه‌ها نیاز به ذخیره و بستن دارند.</p>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">کد CSS دلخواه</label>
                    <textarea class="pbc-color-hex" id="pbcCustomCodesCss" rows="6" style="width:100%;resize:vertical;text-align:left;direction:ltr;font-family:monospace;min-height:110px">{{ $settings['custom_codes_css'] }}</textarea>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">کد JS دلخواه</label>
                    <textarea class="pbc-color-hex" id="pbcCustomCodesJs" rows="6" style="width:100%;resize:vertical;text-align:left;direction:ltr;font-family:monospace;min-height:110px">{{ $settings['custom_codes_js'] }}</textarea>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">قبل از بسته شدن تگ &lt;/head&gt;</label>
                    <textarea class="pbc-color-hex" id="pbcCustomCodesBeforeHead" rows="6" style="width:100%;resize:vertical;text-align:left;direction:ltr;font-family:monospace;min-height:110px">{{ $settings['custom_codes_before_head'] }}</textarea>
                </div>

                <div class="pbc-field">
                    <label class="pb-label" style="display:block;margin:0 0 8px;color:#cfd6df;font-size:13px">قبل از بسته شدن تگ &lt;/body&gt;</label>
                    <textarea class="pbc-color-hex" id="pbcCustomCodesBeforeBody" rows="6" style="width:100%;resize:vertical;text-align:left;direction:ltr;font-family:monospace;min-height:110px">{{ $settings['custom_codes_before_body'] }}</textarea>
                </div>
            </div>
