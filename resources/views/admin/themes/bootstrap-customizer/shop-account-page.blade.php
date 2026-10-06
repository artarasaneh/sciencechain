            {{-- ═══ سطح ۳ — فروشگاه ‹ صفحه حساب کاربری ═══
                 عیناً معماری صفحات استایل قبلی، کلیدهای مستقل. «User
                 info» طبق تصریح کاربر به «اطلاعات کاربر» ترجمه شد.
                 طبق قانون ۴.۸ RULES.md به یک partial مستقل منتقل شده —
                 این صفحه فقط شامل ۶ کاشی GSE است (بدون هیچ فیلد settings
                 مستقلی)، پس سمت PHP چیزی برای استخراج به متد خصوصی وجود
                 ندارد؛ هر ۶ کلید `shop_account_*_style` عمداً در آرایه‌ی
                 مشترک `GSE_STYLE_KEYS` (کنترلر) باقی مانده‌اند — دقیقاً
                 همون تصمیمی که برای کلیدهای استایلی «فروشگاه ‹ طرح‌ها
                 برای هر نوشته» گرفته شد. --}}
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
