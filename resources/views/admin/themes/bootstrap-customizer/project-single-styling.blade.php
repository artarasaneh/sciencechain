{{-- ═══ سطح ۳ — پروژه‌ها ‹ طرح‌ها برای هر نوشته ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/project-single-styling.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/project-single-styling.js
                            (GSE_TARGETS + draft/وایرینگ توگل مادر «طرح نوشته‌های تکی»)
     ③ ذخیره (PHP):         BootstrapCustomizerController — projectSingleStylingDefaults() /
                            projectSingleStylingRules() / applyProjectSingleStyling() (فقط توگل مادر؛
                            ۲۰ کلید project_single_*_style از قبل در GSE_STYLE_KEYS مشترک کنترلر
                            ذخیره/بازخوانی می‌شن، طبق RULES.md ۴.۱۰.۶ دست‌نخورده موندن)
     ④ رندر روی سایت:       فایل/کلاس جدید لازم نیست — کلاس‌های bs-proj-s-* از قبل در
                            resources/themes/bootstrap-classic/views/frontend/projects/show.blade.php
                            هستن (همون فایلی که «پروژه‌ها ‹ تنظیمات برای هر نوشته» هم ازش استفاده
                            می‌کنه؛ طبق RULES.md ۴.۱۰.۶ مستقل/تک‌منظوره‌ست، جابه‌جا نشد)؛ ۱۶ از ۲۰
                            سلکتور CSS واقعی در $bsGseSelectors/BSC_GSE_SELECTORS (هر دو
                            layouts/app.blade.php) اضافه شدن — به دستور صریح کاربر، بعد از گزارش
                            اولیه‌ی «هیچ سلکتوری نداره».
     ⑤ پیش‌نمایش زنده:      توگل مادر هیچ اثر سایتی نداره (فقط UI پنل، RULES.md ۴.۱ موضوعیت نداره)؛
                            ۱۶ کاشی GSE حالا چون سلکتور واقعی دارن، از مکانیزم عمومی پیش‌نمایش زنده‌ی
                            GSE (gse_style در layouts/app.blade.php) استفاده می‌کنن، مثل بقیه‌ی
                            بخش‌های GSE-only.
     نقاط اتصال مشترک (فقط یک خط، معمولاً دست نزن): @include همین فایل در bootstrap-customizer.blade.php؛
     import + Object.assign(GSE_TARGETS, ...) + import/صدا زدن init/draft در bootstrap-customizer.js.
     ⚠️ دست‌نخورده (چندبخشی/مشترک، طبق RULES.md ۴.۱۰.۶):
     - GSE_STYLE_KEYS (ثابت کلاس کنترلر) — هر ۲۰ کلید project_single_*_style از قبل اونجان.
     - bs_bar_gse_selectors() (app/helpers.php) — چندبخشی، بدون ارتباط به این بخش.
     ⚠️ یافته‌ی audit — ۱۶ از ۲۰ کلید سلکتور واقعی گرفتن (رفع شد، به دستور کاربر). ۴ تای باقی‌مانده
     عمداً selector:null موندن — RULES.md ۴.۵ (هیچ خروجی جعلی ساخته نشد):
     - شکل عنوان ۱/۲: عیناً همون گپِ platform-wide خواهر وبلاگی‌اش (blog-single-related-heading-shape-1/2
       هم از قبل selector:null هستن — حتی خودِ وبلاگ هم این دو رو هیچ‌وقت مارک‌آپ نکرده).
     - لینک‌های متا: معادل وبلاگی‌اش لینک دسته‌بندی پست مرتبطه؛ مدل Project اصلاً دسته‌بندی ندارد.
     - دیدگاه‌ها: مدل Project هیچ سیستم دیدگاهی ندارد (برخلاف Post/PostComments.php) — ساختنش یک
       فیچر کاملاً جدیده (migration/مدل/کنترلر)، نه یک سلکتور CSS؛ تصمیم محصولی جداست. --}}
            <div class="pbc-page" data-page="project-single-styling">
                <div class="pbc-crumb" data-goto="project"><i class="ti ti-arrow-big-right-lines"></i><span>پروژه‌ها - طرح‌ها برای هر نوشته</span></div>

                <div class="pbc-field">
                    <div class="pbc-field-label">
                        <span>طرح نوشته های تکی</span>
                        <button type="button" class="pbc-toggle-pill {{ $settings['project_single_style_enabled'] ? 'is-active' : '' }}" id="pbcProjectSingleStyleEnabled">{{ $settings['project_single_style_enabled'] ? 'فعال' : 'غیرفعال' }}</button>
                    </div>
                </div>

                <div id="pbcProjectSingleStyleBody" style="{{ $settings['project_single_style_enabled'] ? '' : 'display:none' }}">
                    <div class="pbc-grid">
                        <div class="pbc-tile" data-gse-open="project-single-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-date"><i class="fa-regular fa-calendar"></i><span>تاریخ</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-image"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-meta"><i class="fa-solid fa-table-cells"></i><span>متا</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-meta-icon"><i class="fa-regular fa-hand-pointer"></i><span>آیکون متا</span></div>
                    </div>

                    <div class="pbc-section-bar"><span>مطالب قبلی و بعدی</span> <i class="fa-solid fa-arrows-left-right"></i></div>
                    <div class="pbc-grid">
                        <div class="pbc-tile" data-gse-open="project-single-nav-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-nav-icons"><i class="fa-solid fa-arrows-left-right"></i><span>آیکون ها</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-nav-titles"><i class="fa-solid fa-heading"></i><span>عنوان ها</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-nav-subtitle"><i class="fa-solid fa-grip-lines"></i><span>عنوان فرعی</span></div>
                    </div>

                    <div class="pbc-section-bar"><span>نوشته های مرتبط و دیدگاه ها</span> <i class="fa-solid fa-comments"></i></div>
                    <div class="pbc-grid">
                        <div class="pbc-tile" data-gse-open="project-single-related-container"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-title"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-heading-shape-1"><i class="fa-solid fa-shapes"></i><span>شکل عنوان ۱</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-heading-shape-2"><i class="fa-solid fa-shapes"></i><span>شکل عنوان ۲</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-posts"><i class="fa-regular fa-file-lines"></i><span>نوشته ها</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-images"><i class="fa-regular fa-image"></i><span>تصاویر</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-titles"><i class="fa-solid fa-heading"></i><span>عنوان ها</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-meta"><i class="fa-solid fa-table-cells"></i><span>متا</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-related-meta-links"><i class="fa-solid fa-link"></i><span>لینک های متا</span></div>
                        <div class="pbc-tile" data-gse-open="project-single-comments"><i class="fa-solid fa-comments"></i><span>دیدگاه ها</span></div>
                    </div>
                </div>
            </div>
