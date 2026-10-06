{{-- ═══ سطح ۳ — سربرگ ‹ سربرگ (الگوی دلخواه) (Capture #220) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/header-pattern.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/header-pattern.js
                            (کلیدهای draft + listenerهای ۵ فیلد + ارسال پیش‌نمایش زنده‌ی الگوها + resend بعد از لود آیفریم)
     ③ ذخیره (PHP):         BootstrapCustomizerController — headerPatternDefaults() / headerPatternRules() /
                            applyHeaderPatternSettings() (طبق RULES.md ۴.۸ داخل همون کنترلر — grep: headerPattern)
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - closure `$renderPatternOptions` (گزینه‌های «پیش‌فرض/کتابخانه المنتور/برگه‌ها») درست قبل از @include همین
       فایل در bootstrap-customizer.blade.php — ۸ بخش دیگه هم ازش استفاده می‌کنن (پاورقی ‹ الگوی دلخواه،
       تماس سریع، موبایل قبل/بعد سربرگ، پیشخوان اضافی، بنر)؛
     - داده‌ی صفحات `header_pattern_pages`/`header_pattern_plain_pages` در edit() کنترلر + window.pbcHeaderPattern*Pages
       بالای bootstrap-customizer.blade.php (مشترک با همون بخش‌ها)؛
     - import/صدا زدن در bootstrap-customizer.js (دو spread draft + initHeaderPatternSection)؛
     - رندر سایت: bs_pattern_html()/bs_pattern_classes() در app/helpers.php (مشترک با پاورقی/موبایل) و
       #bsHdrPatDesk/#bsHdrPatMob/#bsHdrDefault در components/theme/header.blade.php قالب؛
     - پیش‌نمایش سایت: شاخه‌ی مشترک header_pattern/footer_pattern در listener پیام‌های layouts/app.blade.php قالب.

     Honest Gap / یافته‌های audit ۲۰۲۶-۱۰-۰۶ (گزارش، نه رفع): «سربرگ چسبان»/«چسبان هوشمند»/«چسبان دلخواه»
     هیچ مصرف‌کننده‌ای روی سایت ندارن (فقط UI+ذخیره). (پیش‌نمایش زنده‌ی الگوها که با ناوبری داخل آیفریم
     گم می‌شد، ۲۰۲۶-۱۰-۰۶ رفع شد — resendHeaderPatternPreview در ②.)

     هر ۳ دراپ‌داون («انتخاب سربرگ»، «تبلت و موبایل»، «چسبان دلخواه») واقعاً از دیتابیس پر می‌شن؛
     مقدار ذخیره‌شده یا 'default' یا 'page:{id}'.
     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="header-pattern">
                <div class="pbc-crumb" data-goto="header"><i class="ti ti-arrow-big-right-lines"></i><span>سربرگ - الگوی دلخواه</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>انتخاب سربرگ</span>
                        <select class="pbc-select" id="pbcHeaderPatternSelect">{!! $renderPatternOptions($settings['header_pattern_select']) !!}</select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تبلت و موبایل</span>
                        <select class="pbc-select" id="pbcHeaderPatternTabletMobile">{!! $renderPatternOptions($settings['header_pattern_tablet_mobile']) !!}</select>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>سربرگ چسبان</span>
                        <label class="pbc-switch">
                            <input type="checkbox" id="pbcHeaderStickyEnabled" {{ $settings['header_sticky_enabled'] ? 'checked' : '' }}>
                            <span class="pbc-switch-track"></span>
                        </label>
                    </div>
                </div>

                <div id="pbcHeaderStickyFields" style="{{ $settings['header_sticky_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>چسبان هوشمند</span>
                            <label class="pbc-switch">
                                <input type="checkbox" id="pbcHeaderStickySmart" {{ $settings['header_sticky_smart'] ? 'checked' : '' }}>
                                <span class="pbc-switch-track"></span>
                            </label>
                        </div>
                    </div>
                    <div class="pbc-field">
                        <div class="pbc-field-label">
                            <span>چسبان دلخواه</span>
                            <select class="pbc-select" id="pbcHeaderStickyCustomSelect">{!! $renderPatternOptions($settings['header_sticky_custom_select']) !!}</select>
                        </div>
                    </div>
                </div>
            </div>
