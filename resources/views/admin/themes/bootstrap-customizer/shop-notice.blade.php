            {{-- ═══ سطح ۳ — فروشگاه ‹ اطلاعیه فروشگاه ═══

                 ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
                 ① پنل (ظاهر):         همین فایل
                 ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/shop-notice.js
                                        (کلیدهای draft + رفتار پنل + ارسال پیش‌نمایش بعد از لود آیفریم —
                                        این بخش هیچ GSE_TARGETS ندارد، فقط یک بنر سراسری ساده است)
                 ③ ذخیره (PHP):         BootstrapCustomizerController — shopNoticeDefaults() /
                                        shopNoticeRules() / applyShopNoticeSettings() (داخل همون کنترلر،
                                        طبق RULES.md ۴.۱۰ بند ۳، از ۲۰۲۶-۱۰-۰۳ از قبل جدا بود)
                 ④ رندر روی سایت:       resources/themes/bootstrap-classic/views/layouts/app.blade.php
                                        (خط ~۲۸۶ تعریف متغیرها، ~۶۷۴ رندر #bsShopNotice سراسری روی هر
                                        صفحه، ~۱۴۶۳ شاخه‌ی listener پیش‌نمایش زنده msg.field==='shop_notice')
                                        — فایل/partial مستقل لازم نیست، این یک بنر سراسریه نه بخشی از
                                        یک صفحه‌ی خاص (طبق RULES.md ۴.۱۰.۶)
                 نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
                 import/draft-spread/init-call در همون نقطه‌ی قبلی در bootstrap-customizer.js.

                 audit کامل RULES.md ۴.۱۰ انجام شد (۲۰۲۶-۱۰-۱۸، docs/CUSTOMIZER-AUDIT-PROMPT.md): 🐛 textarea
                 «متن اعلان» بدون `maxlength` سمت کلاینت بود (قانون سرور `max:2000`) ⇒ تایپ بیش از حد کل
                 «انتشار» ۴۲۲ می‌کرد ⇒ `maxlength="2000"` اضافه شد. جزئیات کامل در CHANGELOG-ARCHIVE.md. --}}
            <div class="pbc-page" data-page="shop-notice">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - اطلاعیه فروشگاه</span></div>

                <p class="pbc-info-note"><strong>اعلان فروشگاه</strong><br>اگر فعال شود، این متن در سراسر سایت نمایش داده خواهد شد. می‌توانید از آن برای نشان دادن رویدادها یا تبلیغات به بازدیدکنندگان استفاده کنید.</p>

                <div class="pbc-field">
                    <div class="pbc-textarea-card">
                        <textarea class="pbc-input" rows="3" style="resize:vertical" id="pbcShopNoticeText" maxlength="2000">{{ $settings['shop_notice_text'] }}</textarea>
                    </div>
                </div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>اطلاعیه فروشگاه فعال شود</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['shop_notice_enabled'] ? 'is-active' : '' }}" id="pbcShopNoticeEnabled">{{ $settings['shop_notice_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>
            </div>
