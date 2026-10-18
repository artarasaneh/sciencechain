            {{-- ═══ سطح ۳ — فروشگاه ‹ صفحه حساب کاربری ═══

                 ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
                 ① پنل (ظاهر):         همین فایل
                 ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/shop-account-page.js
                                        (فقط GSE_TARGETS — این صفحه هیچ فیلد/رفتار پنلی جدا از پاپ‌آپ GSE
                                        عمومی ندارد)
                 ③ ذخیره (PHP):         متد/کلاس مستقل لازم نیست — هر ۶ کلید (shop_account_*_style) از قبل در
                                        GSE_STYLE_KEYS مشترک کنترلر ذخیره/بازخوانی می‌شن (طبق RULES.md ۴.۱۰.۶ دست نخورد)
                 ④ رندر روی سایت:       فایل/کلاس جدید لازم نیست — کلاس‌های .bs-account-* از قبل در
                                        resources/themes/bootstrap-classic/views/vendor/shop/front/account/_sidebar.blade.php
                                        (اطلاعات کاربر/منوها/آیکون‌ها، shared توی هر صفحه‌ی حساب کاربری) و هر Blade
                                        صفحه‌ی account (dashboard/addresses/wishlist/reviews/wallet/returns/profile/
                                        points) + orders/index.blade.php (صفحه‌بندی، از pagination::bootstrap-5)
                                        هستن (طبق RULES.md ۴.۱۰.۶ این فایل‌ها قبلاً مستقل/چندمنظوره‌ان، جابه‌جا نشدن)؛
                                        CSS واقعی از حلقه‌ی عمومی $bsGseSelectors در layouts/app.blade.php تولید
                                        می‌شه (مشترک، دست نخورد)
                 نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
                 Object.assign(GSE_TARGETS, ...) در همون نقطه‌ی قبلی در bootstrap-customizer.js؛ کلیدهای
                 shop_account_*_style در $bsGseSelectors/BSC_GSE_SELECTORS (layouts/app.blade.php) و GSE_STYLE_KEYS
                 (کنترلر) — هر سه مشترک چندبخشی، فقط همین‌جا ارجاع داده شدن، دست نخوردن.

                 audit کامل RULES.md ۴.۱۰ انجام شد (۲۰۲۶-۱۰-۱۸، docs/CUSTOMIZER-AUDIT-PROMPT.md): هر ۶ سلکتور
                 با grep در مارک‌آپ واقعی تأیید شد (از جمله _admin_edit_pencils_account.blade.php که همین ۶
                 سلکتور را مستقل هم تأیید می‌کند)؛ end-to-end واقعی (Setting → bs_global_style_css() → HTML
                 واقعی) تست شد؛ صفر باگ کد پیدا شد. «User info» طبق تصریح کاربر (۲۰۲۶-۱۰-۰۳) به «اطلاعات
                 کاربر» ترجمه شد. جزئیات کامل در CHANGELOG-ARCHIVE.md. --}}
            <div class="pbc-page" data-page="shop-account-page">
                <div class="pbc-crumb" data-goto="shop"><i class="ti ti-arrow-big-right-lines"></i><span>فروشگاه - صفحه حساب کاربری</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="shop-account-content" title="محتوا"><i class="fa-regular fa-file-lines"></i><span>محتوا</span></div>
                    <div class="pbc-tile" data-gse-open="shop-account-container" title="کانتینر"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-account-user-info" title="اطلاعات کاربر"><i class="fa-regular fa-user"></i><span>اطلاعات کاربر</span></div>
                    <div class="pbc-tile" data-gse-open="shop-account-pagination" title="صفحه‌بندی"><i class="fa-solid fa-table-cells"></i><span>صفحه‌بندی</span></div>
                    <div class="pbc-tile" data-gse-open="shop-account-icons" title="آیکون‌ها"><i class="fa-solid fa-icons"></i><span>آیکون‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="shop-account-menus" title="منوها"><i class="fa-solid fa-bars"></i><span>منوها</span></div>
                </div>
            </div>
