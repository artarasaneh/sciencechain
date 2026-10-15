{{-- «عمومی ‹ طرح‌بندی» — طبق قانون ۴.۱۰ RULES.md از layouts/app.blade.php جدا شده (عیناً همون متن، همون جای include). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/general-layout.blade.php --}}/* «طرح‌بندی» (Capture #82) — رفتار واقعی هر ۴ حالت، طبق توضیح
           دقیق کاربر (نه حدسی):
           - شبکه: پیش‌فرض خودِ بوت‌استرپ (.container با max-width های
             استاندارد) — بدون هیچ override ای، همون چیزی که «قالب رو
             پیش‌فرض بر همون اساس ساختیم».
           - تمام عرض: صفر فاصله از طرفین در همه‌جای سایت — !important
             چون این یک انتخاب سراسری/ساختاریه، نه یک لایه‌ی پیش‌فرضِ
             قابل‌بازنویسی مثل «استایل کلی سایت».
           - جعبه‌ای: عیناً رفتار «عرض محتوا: جعبه‌ای»ی کانتینر ArtMentor
             (max-width + margin:auto وسط‌چین)، همون ۱۱۴۰px پیش‌فرض واقعی
             که آن‌جا هم استفاده شده — این‌بار روی کل صفحه (هدر+محتوا+
             فوتر با هم، در #bsc-layout-wrap)، نه فقط یک کانتینر تنها.
           - جعبه‌ای با حاشیه: فعلاً عیناً جعبه‌ای — طبق توضیح صریح کاربر،
             تمایز واقعی‌اش (فضای حاشیه برای ویجت‌های معین) به یک قابلیت
             هنوز-نساخته وابسته است؛ عمداً حدسی چیزی اضافه نشد. */
        body.layout-full-width .container {
            max-width: 100% !important;
            padding-right: 0 !important;
            padding-left: 0 !important;
        }
        /* کانتینر بالا padding صفر دارد ولی .row بوت‌استرپ هنوز حاشیه‌ی منفی
           نصف gutter می‌گیرد → هر ردیف ۱۲px از دو طرف صفحه بیرون می‌زد (اسکرول
           افقی + بریده‌شدن لوگو، پیدا شد روی سایت الفانتا شاپ ۲۰۲۶-۱۰-۱۳).
           فقط ردیف‌های مستقیم کانتینر خنثی می‌شوند؛ ردیف‌های تودرتو داخل col
           با padding ستون جبران می‌شوند و دست نمی‌خورند. */
        body.layout-full-width .container > .row {
            margin-right: 0;
            margin-left: 0;
        }
        body.layout-boxed #bsc-layout-wrap,
        body.layout-boxed-bordered #bsc-layout-wrap {
            max-width: var(--bsc-site-width, 1140px);
            margin: 0 auto;
            box-shadow: 0 0 32px rgba(0,0,0,.08);
        }
        body.layout-boxed,
        body.layout-boxed-bordered {
            background: #e9ecef;
        }
