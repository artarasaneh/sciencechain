{{-- ═══ سطح ۳ — پاورقی ‹ پاورقی (الگوی دلخواه) (Capture263) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/footer-pattern.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/footer-pattern.js
                            (کلیدهای draft + listenerهای ۲ دراپ‌داون + ارسال پیش‌نمایش زنده‌ی الگو + resend بعد از لود آیفریم)
     ③ ذخیره (PHP):         BootstrapCustomizerController — footerPatternDefaults() / footerPatternRules() /
                            applyFooterPatternSettings() (طبق RULES.md ۴.۸ داخل همون کنترلر — grep: footerPattern)
     این بخش GSE_TARGETS، کلاس Support و partial رندر/پیش‌نمایش اختصاصی نداره: رندر سایت فقط دو صدا زدنِ
     helper مشترک و پیش‌نمایش یک شاخه‌ی مشترک با «سربرگ ‹ الگوی دلخواه» است (پایین، همون الگوی header-pattern).
     نقاط اتصال مشترک (چندبخشی — جابه‌جا نشدن، فقط این‌جا ذکر می‌شن):
     - closure `$renderPatternOptions` (گزینه‌های «پیش‌فرض/کتابخانه المنتور/برگه‌ها») قبل از @include
       «سربرگ ‹ الگوی دلخواه» در bootstrap-customizer.blade.php (همین فایل ازش استفاده می‌کنه)؛
     - داده‌ی صفحات `header_pattern_pages`/`header_pattern_plain_pages` در edit() کنترلر؛
     - import/صدا زدن در bootstrap-customizer.js (spread draft + initFooterPatternSection + initFooterPatternLivePreview)؛
     - محتوای برگه‌ی انتخابی (ساده یا آرت‌منتوری): app/Support/PatternPage.php (مشترک همه‌ی دراپ‌داون‌های الگو)؛
     - رندر سایت: bs_pattern_html()/bs_pattern_classes() در app/helpers.php (مشترک با سربرگ/موبایل) و
       #bsFtrPatDesk/#bsFtrPatMob/#bsFtrDefault بالای frontend/partials/_footer.blade.php قالب
       (#bsFtrDefault کل پاورقی پیش‌فرض رو می‌پیچه و تا انتهای همون فایل بسته نمی‌شه)؛
     - پیش‌نمایش سایت: شاخه‌ی مشترک header_pattern/footer_pattern در listener پیام‌های layouts/app.blade.php قالب.
     - نشانه‌ی <footer> دور الگو: bs_pattern_footer_landmark() در app/helpers.php (آینه‌ی JS: bscFooterLandmark در لایوت)؛
     - noindex آدرس مستقیم برگه‌ی الگو + حذف از sitemap: App\Support\PatternPage::sitePartIds() (مشترک با سربرگ) ←
       Front\PermalinkController / Front\SitemapController؛ تست‌ها: tests/Feature/FooterPatternTest.php.

     طبق تصریح دقیق کاربر: فقط ۲ دکمه، هر دو عیناً همون closure `$renderPatternOptions`ی
     «سربرگ ‹ الگوی دلخواه» رو reuse می‌کنن — بدون بخش «سربرگ چسبان» که اونجا بود. مقدار ذخیره‌شده
     'default' یا 'page:{id}'.
     ⚠️ تورفتگی خطوط پایین عمداً همون تورفتگی قبلی داخل bootstrap-customizer.blade.php است
     تا HTML پنل بایت‌به‌بایت یکسان بمونه. --}}
<div class="pbc-page" data-page="footer-pattern">
                <div class="pbc-crumb" data-goto="footer"><i class="ti ti-arrow-big-right-lines"></i><span>پاورقی - الگوی دلخواه</span></div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>انتخاب پاورقی</span>
                        <select class="pbc-select" id="pbcFooterPatternSelect">{!! $renderPatternOptions($settings['footer_pattern_select']) !!}</select>
                    </div>
                </div>
                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>تبلت و موبایل</span>
                        <select class="pbc-select" id="pbcFooterPatternTabletMobile">{!! $renderPatternOptions($settings['footer_pattern_tablet_mobile']) !!}</select>
                    </div>
                </div>
                {{-- (تصمیم کاربر ۲۰۲۶-۱۰-۱۶) رفتار مرسوم theme builderها: الگو کل پاورقی پیش‌فرض رو جایگزین می‌کنه
                     (#bsFtrDefault در frontend/partials/_footer.blade.php) — فقط راهنما، بدون اثر روی سایت/پیش‌نمایش --}}
                <p class="pbc-info-note">با انتخاب الگو، پاورقی پیش‌فرض همراه با جداکننده و نوارهای بالا/پائین پاورقی (روی همون اندازه‌ی صفحه) نمایش داده نمی‌شه؛ تنظیماتشون حفظ می‌شه و با برگشت به «پیش‌فرض» برمی‌گردن.</p>
            </div>
