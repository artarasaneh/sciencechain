{{-- ═══ سطح ۳ — فروشگاه ‹ طرح‌ها برای هر نوشته ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/shop-single-styling.js
                            (فقط GSE_TARGETS — این صفحه هیچ فیلد/رفتار پنلی جدا از پاپ‌آپ GSE
                            عمومی ندارد)
     ③ ذخیره (PHP):         متد/کلاس مستقل لازم نیست — هر ۱۹ کلید (shop_single_*_style) از قبل در
                            GSE_STYLE_KEYS مشترک کنترلر ذخیره/بازخوانی می‌شن (طبق RULES.md ۴.۱۰.۶ دست نخورد)
     ④ رندر روی سایت:       فایل/کلاس جدید لازم نیست — کلاس‌های .bs-single-* از قبل در
                            resources/themes/bootstrap-classic/views/vendor/shop/front/shop/show.blade.php
                            هستن (طبق RULES.md ۴.۱۰.۶ آن فایل قبلاً مستقل/تک‌منظوره‌ست، جابه‌جا نشد — همون
                            استثنایی که برای «فروشگاه ‹ تنظیمات برای هر نوشته» هم اعمال شد)؛ CSS واقعی از
                            حلقه‌ی عمومی $bsGseSelectors در layouts/app.blade.php تولید می‌شه (مشترک، دست نخورد)
     نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     Object.assign(GSE_TARGETS, ...) در همون نقطه‌ی قبلی در bootstrap-customizer.js؛ کلیدهای
     shop_single_*_style در $bsGseSelectors/BSC_GSE_SELECTORS (layouts/app.blade.php) و GSE_STYLE_KEYS
     (کنترلر) — هر سه مشترک چندبخشی، فقط همین‌جا ارجاع داده شدن، دست نخوردن.

     audit کامل RULES.md ۴.۱۰ انجام شد (۲۰۲۶-۱۰-۱۸، docs/CUSTOMIZER-AUDIT-PROMPT.md): هر ۱۹ سلکتور
     با grep در مارک‌آپ واقعی تأیید شد؛ end-to-end واقعی (Setting → bs_global_style_css() → HTML
     واقعی) تست شد؛ geometry (ارتفاع ثابت کاشی‌ها + title + بدون اسکرول افقی) در ۱۲۸۰/۳۹۰px تأیید
     شد؛ صفر باگ کد پیدا شد. جزئیات در CHANGELOG-ARCHIVE.md. --}}
            <div class="pbc-page" data-page="shop-single-styling">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - طرح‌ها برای هر نوشته</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-single-inner-column" title="ستون داخلی"><i class="fa-solid fa-table-columns"></i><span>ستون داخلی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-container" title="کانتینر"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-title" title="عنوان"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-image" title="تصویر"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-sale-price" title="قیمت - حراج"><i class="fa-solid fa-sack-dollar"></i><span>قیمت - حراج</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-price" title="قیمت"><i class="fa-solid fa-dollar-sign"></i><span>قیمت</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-add-to-cart" title="افزودن به سبد"><i class="fa-solid fa-cart-plus"></i><span>افزودن به سبد</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-variations" title="متغیرها"><i class="fa-solid fa-sliders"></i><span>متغیرها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-meta-links" title="لینک های متا"><i class="fa-solid fa-link"></i><span>لینک های متا</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-right-text" title="متن راست"><i class="fa-solid fa-align-right"></i><span>متن راست</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-positive" title="مثبت"><i class="fa-solid fa-plus"></i><span>مثبت</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-negative" title="منفی"><i class="fa-solid fa-minus"></i><span>منفی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-quantity-input" title="ورودی تعداد"><i class="fa-solid fa-hashtag"></i><span>ورودی تعداد</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-compare" title="مقایسه"><i class="fa-solid fa-code-compare"></i><span>مقایسه</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-style-wishlist" title="علاقمندی ها"><i class="fa-regular fa-heart"></i><span>علاقمندی ها</span></div>
                </div>

                <div class="pbc-section-bar"><span>استایل‌دهی بیشتر</span> <i class="fa-solid fa-paintbrush"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-single-tabs-active" title="زبانه فعال"><i class="fa-solid fa-check"></i><span>زبانه فعال</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-tabs" title="زبانه ها"><i class="fa-solid fa-table-cells"></i><span>زبانه ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-tab-content" title="محتوا زبانه"><i class="fa-regular fa-file-lines"></i><span>محتوا زبانه</span></div>
                    <div class="pbc-tile" data-gse-open="shop-single-sticky-add-to-cart" title="افزودن به سبد خرید"><i class="fa-solid fa-cart-shopping"></i><span>افزودن به سبد خرید</span></div>
                </div>
            </div>
