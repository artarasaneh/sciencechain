            {{-- ═══ CSS اضافی ═══

                 ▓▓ نقشه‌ی کامل فایل‌های این بخش (RULES.md ۴.۱۰ — برای هر تغییری فقط همین‌ها) ▓▓
                 ① پنل (ظاهر):     resources/views/admin/themes/bootstrap-customizer/extra-css.blade.php  ← همین فایل
                 ② پنل (رفتار JS): resources/js/bootstrap-customizer/sections/extra-css.js
                                   (extraCssDraft/initExtraCssEditor/resendExtraCssPreview + import مستقیم ۳ ماژول CodeMirror)
                 ③ ذخیره (PHP):     BootstrapCustomizerController — extraCssDefaults() / extraCssRules() /
                                   applyExtraCssSettings() (+ sanitizeCustomCss() مشترک — حذف `</style`)
                 ④ رندر سایت:       resources/themes/bootstrap-classic/views/layouts/app.blade.php (چاپ
                                   مستقیم `$bsCustomCss` در یک `<style>` جدا، آخرین قانون صفحه) + شاخه‌ی
                                   پیش‌نمایش `msg.field === 'custom_css'` در همون فایل (تگ زنده‌ی جدا
                                   `pbc-custom-css-live`، مستقل از تگ واقعی)
                 ⑤ تست:             tests/Feature/CustomizerExtraCssTest.php
                 نقاط اتصال مشترک (تک‌خطی، دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
                 import/extraCssDraft spread/initExtraCssEditor/resendExtraCssPreview در bootstrap-customizer.js.

                 audit دوم ۲۰۲۶-۱۰-۱۹: جداسازی کامل ۴.۱۰ سمت JS (CodeMirror از مونولیت به sections/extra-css.js
                 منتقل شد)، صفر باگ کد، ۶ تست Pest جدید شامل regression امنیتی `</style` (audit اول
                 ۲۰۲۶-۱۰-۰۴ با سطح ۴.۸ بود). این کامنت نقشه در همون audit دوم جا افتاده بود — چک نهایی
                 ۲۰۲۶-۱۰-۱۹ پیدا و اضافه کرد (هیچ کد/رفتاری تغییر نکرد). --}}
            <div class="pbc-page" data-page="extra-css">
                <div class="pbc-crumb" data-goto="root"><i class="ti ti-arrow-big-right-lines"></i><span>CSS اضافی</span></div>
                <p class="pbc-field-hint" style="padding:0 16px 10px">
                    این کدها مستقیماً به تمام صفحات قالب بوت‌استرپ اضافه می‌شن —
                    نیازی به تگ &lt;style&gt; نیست، فقط خودِ قوانین CSS رو بنویسید.
                </p>
                <div class="pbc-css-editor-wrap">
                    <textarea id="pbcCustomCssTextarea">{{ $settings['custom_css'] }}</textarea>
                </div>
            </div>
