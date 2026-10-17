{{-- ═══ سطح ۳ — پروژه‌ها ‹ استایل دهی آرشیو (Capture276) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/project-archive-styling.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/project-archive-styling.js
                            (فقط GSE_TARGETS — این صفحه هیچ فیلد/رفتار پنلی جدا از پاپ‌آپ GSE عمومی ندارد)
     ③ ذخیره (PHP):         متد/کلاس مستقل لازم نیست — هر ۱۲ کلید (project_archive_*_style) از قبل در
                            GSE_STYLE_KEYS مشترک کنترلر ذخیره/بازخوانی می‌شن (طبق RULES.md ۴.۱۰.۶ دست نخورد)
     ④ رندر روی سایت:       فایل/کلاس جدید لازم نیست — کلاس‌های .bs-proj-* از قبل در
                            resources/themes/bootstrap-classic/views/frontend/projects/index.blade.php هستن
                            (طبق RULES.md ۴.۱۰.۶ آن فایل قبلاً مستقل/تک‌منظوره‌ست، جابه‌جا نشد — همون
                            استثنایی که برای «پروژه‌ها ‹ تنظیمات بایگانی» هم اعمال شد)؛ سلکتورهای واقعی از
                            app/helpers.php::bs_bar_gse_selectors() می‌آیند (مشترک، دست نخورد) و در
                            layouts/app.blade.php با $bsGseSelectors ادغام می‌شن.
     نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در بوت‌استرپ-کاستومایزر اصلی؛
     Object.assign(GSE_TARGETS, ...) در همون نقطه‌ی قبلی در bootstrap-customizer.js؛ کلیدهای
     project_archive_*_style در bs_bar_gse_selectors() (app/helpers.php) و GSE_STYLE_KEYS (کنترلر) —
     هر دو مشترک چندبخشی، فقط همین‌جا ارجاع داده شدن، دست نخوردن.

     ۱۲ کاشی GSE، طبق تصریح دقیق کاربر برای هر کدوم. دومین
     «آیکون» (بلافاصله بعد از «ادامه مطلب») طبق همون قرارداد
     پیش‌ترِ «وبلاگ ‹ استایل دهی به آرشیو» به «آیکون ادامه
     مطلب» نام‌گذاری شد (نه یک «آیکون» دوم گنگ) — گزارش‌شده،
     نه حدس کورکورانه، چون این پروژه دقیقاً همون جفت
     «ادامه‌مطلب»/«آیکون‌ادامه‌مطلب» رو قبلاً برای وبلاگ داشت.

     audit دوم (۲۰۲۶-۱۰-۱۷): چک‌لیست ۱۶موردی اجرا شد؛ تنها باگ واقعی = مورد ۱۶
     (هندسه). جزئیات کامل: CHANGELOG-ARCHIVE.md زیر همین عنوان. --}}
            <div class="pbc-page" data-page="project-archive-styling">
                <div class="pbc-crumb" data-goto="project"><i class="ti ti-arrow-big-right-lines"></i><span>پروژه‌ها - استایل دهی آرشیو</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="project-archive-container" title="کانتینر"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-posts" title="نوشته ها"><i class="fa-regular fa-file-lines"></i><span>نوشته ها</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-icon" title="آیکون"><i class="fa-regular fa-star"></i><span>آیکون</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-image" title="تصویر"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-title" title="عنوان"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-meta" title="متا"><i class="fa-solid fa-table-cells"></i><span>متا</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-readmore" title="ادامه مطلب"><i class="fa-solid fa-angle-left"></i><span>ادامه مطلب</span></div>
                    {{-- 🐛 رفع شد (audit دوم ۲۰۲۶-۱۰-۱۷، RULES.md ۲.۲): اندازه‌گیری واقعی (Playwright، 1400px) نشون داد متن این
                         کاشی تنها موردیه که واقعاً truncate می‌شه (scrollWidth 90px > clientWidth 73px) و بدون title هیچ
                         راهی برای دیدن متن کامل نبود — دقیقاً همون باگ «وبلاگ ‹ استایل دهی به آرشیو» audit دوم. --}}
                    <div class="pbc-tile" data-gse-open="project-archive-readmore-icon" title="آیکون ادامه مطلب"><i class="fa-regular fa-hand-pointer"></i><span>آیکون ادامه مطلب</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-meta-avatar" title="آواتار"><i class="fa-regular fa-user"></i><span>آواتار</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-meta-author" title="نویسنده"><i class="fa-regular fa-user"></i><span>نویسنده</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-meta-date" title="تاریخ"><i class="fa-regular fa-calendar"></i><span>تاریخ</span></div>
                    <div class="pbc-tile" data-gse-open="project-archive-excerpt" title="چکیده"><i class="fa-regular fa-file-word"></i><span>چکیده</span></div>
                </div>
            </div>
