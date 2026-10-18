            {{-- ═══ سطح ۳ — فروشگاه ‹ طرح دهی بیشتر ═══

                 ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
                 ① پنل (ظاهر):         همین فایل
                 ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/shop-more-styling.js
                                        (فقط GSE_TARGETS — این صفحه هیچ فیلد/رفتار پنلی جدا از پاپ‌آپ GSE
                                        عمومی ندارد)
                 ③ ذخیره (PHP):         متد/کلاس مستقل لازم نیست — هر ۵ کلید (shop_more_*_style) از قبل در
                                        GSE_STYLE_KEYS مشترک کنترلر ذخیره/بازخوانی می‌شن (طبق RULES.md ۴.۱۰.۶ دست نخورد)
                 ④ رندر روی سایت:       فایل/کلاس جدید لازم نیست — کلاس‌های .bs-msg/.bs-msg-icon/.bs-cart-img/
                                        .bs-cart-remove/.bs-pay-coupon از قبل در
                                        resources/themes/bootstrap-classic/views/vendor/shop/front/cart/index.blade.php
                                        (هر ۵ تا) و .../checkout/step-coupon.blade.php (کوپن پرداخت) هستن (طبق
                                        RULES.md ۴.۱۰.۶ این فایل‌ها قبلاً مستقل/چندمنظوره‌ان، جابه‌جا نشدن)؛ CSS
                                        واقعی از حلقه‌ی عمومی $bsGseSelectors در layouts/app.blade.php تولید
                                        می‌شه (مشترک، دست نخورد)
                 نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
                 Object.assign(GSE_TARGETS, ...) در همون نقطه‌ی قبلی در bootstrap-customizer.js؛ کلیدهای
                 shop_more_*_style در $bsGseSelectors/BSC_GSE_SELECTORS (layouts/app.blade.php) و GSE_STYLE_KEYS
                 (کنترلر) — هر سه مشترک چندبخشی، فقط همین‌جا ارجاع داده شدن، دست نخوردن.

                 audit کامل RULES.md ۴.۱۰ انجام شد (۲۰۲۶-۱۰-۱۸، docs/CUSTOMIZER-AUDIT-PROMPT.md): هر ۵ سلکتور
                 با grep در مارک‌آپ واقعی تأیید شد (از جمله دو نقشه‌ی مستقل «مداد ویرایش ادمین»،
                 _admin_edit_pencils_checkout.blade.php برای ۲ کلید و خودِ cart/index.blade.php برای هر ۵ کلید،
                 که همین سلکتور/کلیدها را مستقل هم تأیید می‌کنن)؛ end-to-end واقعی (افزودن واقعی به سبد → پیام
                 flash واقعی → Setting → bs_global_style_css() → HTML واقعی) تست شد؛ صفر باگ کد پیدا شد. سه نام
                 انگلیسی طبق دستور کاربر (۲۰۲۶-۱۰-۰۳) ترجمه شدن؛ «کوپن پرداخت» تفسیر گزارش‌شده‌ست (متن فشرده‌ی
                 عکس بین «کوپن»/«کوین» مبهم بود). جزئیات کامل در CHANGELOG-ARCHIVE.md. --}}
            <div class="pbc-page" data-page="shop-more-styling">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - طرح دهی بیشتر</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-more-messages-icon" title="آیکون پیام‌ها"><i class="fa-regular fa-comment-dots"></i><span>آیکون پیام‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-more-message" title="پیغام"><i class="fa-solid fa-message"></i><span>پیغام</span></div>
                    <div class="pbc-tile" data-gse-open="shop-more-cart-remove" title="حذف از سبد خرید"><i class="fa-solid fa-trash-can"></i><span>حذف از سبد خرید</span></div>
                    <div class="pbc-tile" data-gse-open="shop-more-payment-coupon" title="کوپن پرداخت"><i class="fa-solid fa-ticket"></i><span>کوپن پرداخت</span></div>
                    <div class="pbc-tile" data-gse-open="shop-more-cart-images" title="تصاویر سبد خرید"><i class="fa-regular fa-images"></i><span>تصاویر سبد خرید</span></div>
                </div>
            </div>
