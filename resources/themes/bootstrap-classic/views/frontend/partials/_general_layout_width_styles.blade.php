{{-- «عمومی ‹ طرح‌بندی» — طبق قانون ۴.۱۰ RULES.md از layouts/app.blade.php جدا شده (عیناً همون متن، همون جای include). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/general-layout.blade.php (عرض سایت/نوار کناری چسبان/غیرفعال‌سازی واکنشگرا) --}}/* «عرض سایت»: کانتینرهای غیر تمام‌عرض */
        body.bsc-site-width:not(.layout-full-width) .container { max-width: var(--bsc-site-width) !important; }
        /* «نوار کناری چسبان» — 🐛 رفع شد (audit «عمومی» ۲۰۲۶-۱۰-۱۵): قبلاً فقط نوار کناری
           بایگانی فروشگاه (#bsSbMain) را می‌گرفت ([data-bs-sidebar] در هیچ قالبی وجود ندارد)؛
           حالا نوار کناری وبلاگ/پروژه/جستجو (.bs-sbl-col) و تک‌محصول (#bsSingleSidebar) هم.
           فقط از lg (همان نقطه‌ی col-lg-* این ستون‌ها): زیر آن ستون‌ها روی هم می‌چینند و
           ستون چسبان روی محتوای اصلی می‌افتاد. */
        @media (min-width: 992px) {
            body.bsc-sticky-sidebar :is(#bsSbMain, #bsSingleSidebar, .bs-sbl-col) { position: sticky; top: 1rem; align-self: flex-start; }
        }
        /* «غیرفعال‌سازی واکنشگرا»: صفحه همیشه با عرض دسکتاپ */
        body.bsc-no-responsive { min-width: var(--bsc-site-width, 1140px); }
