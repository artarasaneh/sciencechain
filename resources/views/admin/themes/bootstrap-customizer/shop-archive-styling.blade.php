{{-- ═══ سطح ۳ — فروشگاه ‹ استایل دهی آرشیوی ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/shop-archive-styling.js
                            (فقط GSE_TARGETS — این صفحه هیچ فیلد/رفتار پنلی جدا از پاپ‌آپ GSE
                            عمومی ندارد)
     ③ ذخیره (PHP):         متد/کلاس مستقل لازم نیست — هر ۲۴ کلید (shop_archive_*_style) از قبل در
                            GSE_STYLE_KEYS مشترک کنترلر ذخیره/بازخوانی می‌شن (طبق RULES.md ۴.۱۰.۶ دست نخورد)
     ④ رندر روی سایت:       فایل/کلاس جدید لازم نیست — کلاس‌های .bs-arch-* از قبل در
                            resources/themes/bootstrap-classic/views/vendor/shop/front/shop/index.blade.php
                            هستن (طبق RULES.md ۴.۱۰.۶ آن فایل قبلاً مستقل/تک‌منظوره‌ست، جابه‌جا نشد — همون
                            استثنایی که برای «فروشگاه ‹ تنظیمات بایگانی» هم اعمال شد)؛ CSS واقعی از حلقه‌ی
                            عمومی $bsGseSelectors در layouts/app.blade.php تولید می‌شه (مشترک، دست نخورد)
     نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در shop-archive.blade.php؛
     Object.assign(GSE_TARGETS, ...) در همون نقطه‌ی قبلی در bootstrap-customizer.js؛ کلیدهای
     shop_archive_*_style در $bsGseSelectors/BSC_GSE_SELECTORS (layouts/app.blade.php) و GSE_STYLE_KEYS
     (کنترلر) — هر سه مشترک چندبخشی، فقط همین‌جا ارجاع داده شدن، دست نخوردن.

     audit کامل RULES.md ۴.۱۰ انجام شد (۲۰۲۶-۱۰-۱۸، docs/CUSTOMIZER-AUDIT-PROMPT.md): هر ۲۴ سلکتور
     (شامل هر ۵ طرح نوار دسته‌بندی type-1..type-5) با grep در مارک‌آپ واقعی تأیید شد؛ end-to-end واقعی
     (Setting → bs_global_style_css() → HTML واقعی /shop) تست شد؛ geometry (ارتفاع ثابت کاشی‌ها +
     ellipsis + بدون اسکرول افقی) در ۱۲۸۰/۳۹۰px تأیید شد؛ صفر باگ کد پیدا شد. جزئیات در
     CHANGELOG-ARCHIVE.md. --}}
            <div class="pbc-page" data-page="shop-archive-styling">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - استایل دهی آرشیوی</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-archive-products" title="محصولات"><i class="fa-solid fa-cube"></i><span>محصولات</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-container" title="کانتینر"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-title" title="عنوان"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-image" title="تصویر"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-sale-badge" title="نشان حراجی"><i class="fa-solid fa-percent"></i><span>نشان حراجی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-category" title="دسته‌بندی"><i class="fa-solid fa-tag"></i><span>دسته‌بندی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-short-description" title="توضیحات کوتاه"><i class="fa-regular fa-file-lines"></i><span>توضیحات کوتاه</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-new-badge" title="نشان جدید"><i class="fa-solid fa-certificate"></i><span>نشان جدید</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-price" title="قیمت"><i class="fa-solid fa-dollar-sign"></i><span>قیمت</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-rating" title="ستاره‌ها"><i class="fa-solid fa-star"></i><span>ستاره‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-add-to-cart" title="افزودن به سبد"><i class="fa-solid fa-cart-plus"></i><span>افزودن به سبد</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-sale-price" title="قیمت - حراج"><i class="fa-solid fa-sack-dollar"></i><span>قیمت - حراج</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-view-toggle" title="تغییر نمایش به حالت شبکه‌ای"><i class="fa-solid fa-table-cells-large"></i><span>تغییر نمایش به حالت شبکه‌ای</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-result-count" title="تعداد نتایج"><i class="fa-solid fa-list-ol"></i><span>تعداد نتایج</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-wishlist" title="علاقمندی‌ها"><i class="fa-regular fa-heart"></i><span>علاقمندی‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-icons" title="آیکون‌ها"><i class="fa-solid fa-icons"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-quickview" title="نمایش سریع"><i class="fa-regular fa-eye"></i><span>نمایش سریع</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-compare" title="مقایسه"><i class="fa-solid fa-code-compare"></i><span>مقایسه</span></div>
                </div>

                <div class="pbc-section-bar"><span>استایل‌های بیشتر</span> <i class="fa-solid fa-paintbrush"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-archive-category-bar-icon" title="آیکون نوار دسته‌بندی"><i class="fa-solid fa-shapes"></i><span>آیکون نوار دسته‌بندی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-category-bar-items" title="موارد نوار دسته‌بندی"><i class="fa-solid fa-list"></i><span>موارد نوار دسته‌بندی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-sale-animation" title="متحرک فروش"><i class="fa-solid fa-bolt"></i><span>متحرک فروش</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-popup" title="پاپ آپ"><i class="fa-solid fa-window-restore"></i><span>پاپ آپ</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-cart-mini-popup" title="سبد خرید کوچک پاپ‌آپ"><i class="fa-solid fa-cart-shopping"></i><span>سبد خرید کوچک پاپ‌آپ</span></div>
                    <div class="pbc-tile" data-gse-open="shop-archive-cart-notice" title="اعلان سبد خرید"><i class="fa-solid fa-bell"></i><span>اعلان سبد خرید</span></div>
                </div>
            </div>
