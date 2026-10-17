{{-- ═══ سطح ۳ — وبلاگ ‹ استایل دهی به آرشیو (Capture269) ═══

     ▓▓ نقشه‌ی کامل فایل‌های این بخش (برای هر تغییری فقط همین‌ها) ▓▓
     ① پنل (ظاهر):         resources/views/admin/themes/bootstrap-customizer/blog-archive-styling.blade.php  ← همین فایل
     ② پنل (رفتار JS):     resources/js/bootstrap-customizer/sections/blog-archive-styling.js
                            (فقط GSE_TARGETS — این صفحه هیچ فیلد/رفتار پنلی جدا از پاپ‌آپ GSE عمومی ندارد)
     ③ ذخیره (PHP):         متد/کلاس مستقل لازم نیست — هر ۱۴ کلید (blog_archive_*_style) از قبل در
                            GSE_STYLE_KEYS مشترک کنترلر ذخیره/بازخوانی می‌شن (طبق RULES.md ۴.۱۰.۶ دست نخورد)
     ④ رندر روی سایت:       فایل/کلاس جدید لازم نیست — کلاس‌های .bs-blog-* از قبل در
                            resources/themes/bootstrap-classic/views/frontend/posts/index.blade.php هستن
                            (طبق RULES.md ۴.۱۰.۶ آن فایل قبلاً مستقل/تک‌منظوره‌ست، جابه‌جا نشد — همون
                            استثنایی که برای «وبلاگ ‹ تنظیمات بایگانی» هم اعمال شد)؛ CSS واقعی از حلقه‌ی
                            عمومی $bsGseSelectors در layouts/app.blade.php تولید می‌شه (مشترک، دست نخورد)
     نقاط اتصال مشترک (فقط یک خط، دست نزن): @include همین فایل در بوت‌استرپ-کاستومایزر اصلی؛
     Object.assign(GSE_TARGETS, ...) در همون نقطه‌ی قبلی در bootstrap-customizer.js؛ کلیدهای
     blog_archive_*_style در $bsGseSelectors/BSC_GSE_SELECTORS (layouts/app.blade.php) و GSE_STYLE_KEYS
     (کنترلر) — هر سه مشترک چندبخشی، فقط همین‌جا ارجاع داده شدن، دست نخوردن.

     ۱۰ کاشی گروه اصلی + ۴ کاشی گروه «متا نوشته‌ها». طبق
     تصریح دقیق کاربر، «کانتینر»/«چکیده» (گروه اصلی) و هر ۴
     کاشی «متا نوشته‌ها» بدون تب شناور؛ بقیه با تب شناور.
     ⚠️ یک تفسیر گزارش‌شده: متن کاربر «آیکون تماس» رو در
     لیست ۱۰تایی گروه اصلی آورد — این پایین‌تر هیچ فیلد
     «تماس»ی توی همین صفحه نداره (کپی‌پیستِ اسم از پیام
     قبلی «پاورقی ‹ تنظیمات بیشتر»)؛ چون خودِ این صفحه یک
     فیلد واقعی «آیکون هاور» داره که تا این لحظه بدون کاشی
     استایل مونده بود، جایگزین منطقی همون شد. --}}
            <div class="pbc-page" data-page="blog-archive-styling">
                <div class="pbc-crumb" data-goto="blog"><i class="ti ti-arrow-big-right-lines"></i><span>وبلاگ - استایل دهی به آرشیو</span></div>

                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="blog-archive-container" title="کانتینر"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-posts" title="نوشته‌ها"><i class="fa-regular fa-file-lines"></i><span>نوشته‌ها</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-image" title="تصویر"><i class="fa-regular fa-image"></i><span>تصویر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-hover-icon" title="آیکون هاور"><i class="fa-solid fa-link"></i><span>آیکون هاور</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-package" title="بسته بندی"><i class="fa-solid fa-box"></i><span>بسته بندی</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-title" title="عنوان"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-pagination" title="صفحه بندی"><i class="fa-solid fa-table-cells"></i><span>صفحه بندی</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-readmore" title="ادامه مطلب"><i class="fa-solid fa-arrow-left"></i><span>ادامه مطلب</span></div>
                    {{-- 🐛 رفع شد (audit دوم ۲۰۲۶-۱۰-۱۷، RULES.md ۲.۲): اندازه‌گیری واقعی (Playwright، 1400px) نشون داد متن این
                         کاشی تنها موردیه که واقعاً truncate می‌شه (scrollWidth 90px > clientWidth 73px) و بدون title هیچ
                         راهی برای دیدن متن کامل نبود — اطلاعات واقعاً گم می‌شد. --}}
                    <div class="pbc-tile" data-gse-open="blog-archive-readmore-icon" title="آیکون ادامه مطلب"><i class="fa-regular fa-hand-pointer"></i><span>آیکون ادامه مطلب</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-excerpt" title="چکیده"><i class="fa-regular fa-file-word"></i><span>چکیده</span></div>
                </div>

                <div class="pbc-section-bar"><span>متا نوشته‌ها</span> <i class="fa-solid fa-tag"></i></div>
                <div class="pbc-grid">
                    <div class="pbc-tile" data-gse-open="blog-archive-meta-container" title="کانتینر"><i class="fa-solid fa-square"></i><span>کانتینر</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-meta-avatar" title="آواتار"><i class="fa-regular fa-user"></i><span>آواتار</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-meta-title" title="عنوان"><i class="fa-solid fa-heading"></i><span>عنوان</span></div>
                    <div class="pbc-tile" data-gse-open="blog-archive-meta-date" title="تاریخ"><i class="fa-regular fa-calendar"></i><span>تاریخ</span></div>
                </div>
            </div>
