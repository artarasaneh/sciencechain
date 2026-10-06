{{-- فهرست ساده‌ی ابزارک‌های یک واحد (ستون پاورقی / نوار کناری تم) — دقیقاً همون
     حلقه‌ای که قبلاً inline در _footer/_sidebar_col بود؛ جدا شد تا خروجیش به‌صورت
     رشته به App\Support\WidgetCache داده بشه. --}}
@foreach($widgets as $widget)
    @includeIf('widgets.types.' . $widget->type, ['widget' => $widget])
@endforeach
