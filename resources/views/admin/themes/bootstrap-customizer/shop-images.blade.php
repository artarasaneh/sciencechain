            {{-- ═══ سطح ۳ — فروشگاه ‹ تصاویر محصول ═══

                 ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
                 ① پنل (ظاهر):         همین فایل
                 ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/shop-images.js
                                        (کلیدهای draft + رفتار toggle رادیوها + clamp عرض/ارتفاع +
                                        ارسال پیش‌نمایش بعد از لود آیفریم)
                 ③ ذخیره (PHP):         BootstrapCustomizerController — shopImagesDefaults() /
                                        shopImagesRules() / applyShopImagesSettings() (داخل همون
                                        کنترلر، طبق RULES.md ۴.۱۰ بند ۳، از ۲۰۲۶-۱۰-۰۳ از قبل جدا بود)
                 ④ رندر روی سایت:       resources/themes/bootstrap-classic/views/layouts/app.blade.php
                                        (خط ~۲۸۰ تعریف متغیرها، ~۲۹۹ متغیرهای CSS سراسری
                                        --bs-thumb-ratio/--bs-thumb-fit، ~۱۴۷۲ شاخه‌ی listener
                                        پیش‌نمایش زنده msg.field==='shop_images') — فایل/partial مستقل
                                        لازم نیست؛ کلاس `.bs-thumb` (تصاویر فروشگاه/تک‌محصول/سبد/
                                        علاقمندی‌ها/خانه) از همون متغیرها مصرف می‌کند
                 نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
                 import/draft-spread/wrapper/init-call در همون نقطه‌ی قبلی در bootstrap-customizer.js.

                 audit کامل RULES.md ۴.۱۰ انجام شد (۲۰۲۶-۱۰-۱۸، docs/CUSTOMIZER-AUDIT-PROMPT.md): سمت JS
                 (که قبلاً هنوز داخل مونولیت بود، چون این بخش GSE نداشت و قانون قدیمی‌تر ۴.۸ فقط GSE را
                 پوشش می‌داد) به sections/shop-images.js منتقل شد، بدون تغییر رفتار (شامل رفتار toggle و
                 clamp عدد که قبلاً در ۲۰۲۶-۱۰-۱۷ رفع شده بود). صفر باگ کد جدید. جزئیات کامل در
                 CHANGELOG-ARCHIVE.md. --}}
            <div class="pbc-page" data-page="shop-images">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - تصاویر محصول</span></div>

                <p class="pbc-info-note">پس از انتشار تغییرات خود، اندازه تصاویر جدید به‌طور خودکار تولید می‌شوند.</p>

                <div class="pbc-section-title">برش خودکار تصاویر بندانگشتی (cropping)</div>
                <div style="padding:0 16px 12px">
                    <label class="pbc-home-radio-row">
                        <span>1:1</span>
                        <input type="radio" name="pbcShopImagesCropRadio" value="square" id="pbcShopImagesCropSquare" {{ $settings['shop_images_crop_mode'] === 'square' ? 'checked' : '' }}>
                    </label>
                    <p class="pbc-radio-desc">به‌صورت مربعی بریده می‌شوند</p>

                    <label class="pbc-home-radio-row">
                        <span>سفارشی‌سازی</span>
                        <input type="radio" name="pbcShopImagesCropRadio" value="custom" id="pbcShopImagesCropCustom" {{ $settings['shop_images_crop_mode'] === 'custom' ? 'checked' : '' }}>
                    </label>
                    <p class="pbc-radio-desc">تصاویر به ابعاد دلخواه بریده شود</p>
                    <div style="display:flex;align-items:center;justify-content:center;gap:8px;margin:-4px 0 14px">
                        <input type="number" class="pbc-color-hex" id="pbcShopImagesCropWidth" min="1" max="20" value="{{ $settings['shop_images_crop_ratio_width'] }}" style="width:56px;text-align:center" {{ $settings['shop_images_crop_mode'] === 'custom' ? '' : 'disabled' }}>
                        <span style="color:#8b96a5;font-size:12px">:</span>
                        <input type="number" class="pbc-color-hex" id="pbcShopImagesCropHeight" min="1" max="20" value="{{ $settings['shop_images_crop_ratio_height'] }}" style="width:56px;text-align:center" {{ $settings['shop_images_crop_mode'] === 'custom' ? '' : 'disabled' }}>
                    </div>

                    <label class="pbc-home-radio-row">
                        <span>باز نشده</span>
                        <input type="radio" name="pbcShopImagesCropRadio" value="none" id="pbcShopImagesCropNone" {{ $settings['shop_images_crop_mode'] === 'none' ? 'checked' : '' }}>
                    </label>
                    <p class="pbc-radio-desc" style="margin-bottom:0">تصاویر به شکل همان ابعادی که آپلود شده‌اند نمایش داده شوند</p>
                </div>
            </div>
