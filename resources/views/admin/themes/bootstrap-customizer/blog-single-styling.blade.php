{{-- ═══ سطح ۳ — وبلاگ ‹ طرح‌ها برای هر نوشته ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/blog-single-styling.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/blog-single-styling.js
                            (فقط GSE_TARGETS — بدون توگل مادر و بدون init؛ کلیک کاشی‌ها با delegation عمومی
                            document-level در resources/js/customizer/gse-popup.js مدیریت می‌شه، نیازی به
                            وایرینگ مجدد نیست)
     ③ ذخیره (PHP):         فایل/متد جدید لازم نیست — هر ۱۸ کلید blog_single_*_style از قبل در GSE_STYLE_KEYS
                            مشترک BootstrapCustomizerController ذخیره/بازخوانی می‌شن، طبق RULES.md ۴.۱۰.۶ دست‌نخورده موندن.
     ④ رندر روی سایت:       فایل/کلاس جدید لازم نیست — کلاس‌های bs-bsg-* از قبل در
                            resources/themes/bootstrap-classic/views/frontend/posts/show.blade.php هستن
                            (همون فایلی که «وبلاگ ‹ تنظیمات برای هر نوشته» هم ازش استفاده می‌کنه؛ طبق RULES.md
                            ۴.۱۰.۶ مستقل/تک‌منظوره‌ست، جابه‌جا نشد)؛ هر ۱۸ سلکتور CSS واقعی از قبل در
                            $bsGseSelectors/BSC_GSE_SELECTORS (هر دو layouts/app.blade.php) هستن.
     ⑤ پیش‌نمایش زنده:      هر ۱۸ کاشی از مکانیزم عمومی پیش‌نمایش زنده‌ی GSE (gse_style در layouts/app.blade.php)
                            استفاده می‌کنن، مثل بقیه‌ی بخش‌های GSE-only؛ کد اختصاصی لازم نیست.
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import + Object.assign(GSE_TARGETS, ...) در bootstrap-customizer.js (بدون draft/init — این بخش هیچ‌کدوم ندارد).
     ⚠️ دست‌نخورده (چندبخشی/مشترک، طبق RULES.md ۴.۱۰.۶):
     - GSE_STYLE_KEYS (ثابت کلاس کنترلر) — هر ۱۸ کلید blog_single_*_style از قبل اونجان.
     - bs_global_style_css()/bs_gse_selector_css() (app/helpers.php) — چندبخشی، بدون ارتباط اختصاصی به این بخش.
     ✅ هر ۱۸ کلید سلکتور واقعی دارند (بدون Honest Gap باقی‌مانده).
     🔁 تصحیح کامنت کهنه (audit، ۲۰۲۶-۱۰-۱۷): این بلوک وقتی ساخته شد (۲۰۲۶-۰۹-۱۶) ۲۰ کاشی در ۳ گروه داشت
     («نوشته‌های مرتبط و دیدگاه‌ها» ۱۰ کاشی)؛ در ۲۰۲۶-۱۰-۱۵ «شکل عنوان ۱/۲» (۲ کاشی، مفهوم قالب وردپرسی بدون
     مارک‌آپ معادل در این قالب — RULES.md ۴.۵) از گروه «نوشته‌های مرتبط» حذف شدن (دقیقاً هم‌زمان با حذف همین دو
     کاشی از سیبلینگ «پروژه‌ها»/«فروشگاه» و «عمومی ‹ رنگ‌ها و طرح‌ها»)، بدون به‌روزرسانی این کامنت. عدد واقعی
     فعلی: ۱۸ کاشی در ۳ گروه (گروه اصلی ۶، «مطالب قبلی و بعدی» ۴، «نوشته‌های مرتبط و دیدگاه‌ها» ۸). --}}
            <div class="pbc-page" data-page="blog-single-styling">
                <div class="pbc-crumb" data-goto="blog"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ - طرح‌ها برای هر نوشته</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="blog-single-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-title-meta"><i class="fa-regular fa-clock"></i><span>متای عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-image"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-meta"><i class="fa-solid fa-table-cells"></i><span>متا</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-meta-icon"><i class="fa-regular fa-hand-pointer"></i><span>آیکون متا</span></div>
                </div>

                <div class="pbc-section-bar"><span>مطالب قبلی و بعدی</span> <i class="fa-solid fa-arrows-left-right"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="blog-single-nav-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-nav-icons"><i class="fa-solid fa-arrows-left-right"></i><span>آیکون ها</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-nav-titles"><i class="fa-solid fa-heading"></i><span>عنوان ها</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-nav-subtitle"><i class="fa-solid fa-grip-lines"></i><span>عنوان فرعی</span></div>
                </div>

                <div class="pbc-section-bar"><span>نوشته های مرتبط و دیدگاه ها</span> <i class="fa-solid fa-comments"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="blog-single-related-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-posts"><i class="fa-regular fa-file-lines"></i><span>نوشته ها</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-images"><i class="fa-regular fa-image"></i><span>تصاویر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-titles"><i class="fa-solid fa-heading"></i><span>عنوان ها</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-meta"><i class="fa-solid fa-table-cells"></i><span>متا</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-related-meta-links"><i class="fa-solid fa-link"></i><span>لینک های متا</span></div>
                    <div class="pbc-tile" data-gse-open="blog-single-comments"><i class="fa-solid fa-comments"></i><span>دیدگاه ها</span></div>
                </div>
            </div>
