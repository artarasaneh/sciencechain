{{-- فهرست ساده‌ی ابزارک‌های یک واحد (ستون پاورقی / نوار کناری تم) — دقیقاً همون
     حلقه‌ای که قبلاً inline در _footer/_sidebar_col بود؛ جدا شد تا خروجیش به‌صورت
     رشته به App\Support\WidgetCache داده بشه. همون حلقه‌ی widgets.zone رو reuse
     می‌کنه تا ۴ سوییچ مشترک (عنوان پنهان/کانتینر حذف/وسط‌چین و مخفی در موبایل)
     و «کانتینر» (containerStyle) روی سایت هم اعمال بشن، نه فقط پیش‌نمایش زنده. --}}
@include('widgets.zone', ['widgets' => $widgets, 'pbcTitleTag' => $pbcTitleTag ?? 'h5'])
