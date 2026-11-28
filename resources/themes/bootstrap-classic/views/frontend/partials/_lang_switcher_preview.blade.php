{{-- المان «سوییچر زبان» نوارها — داده‌ی پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش — مثل _header_social_preview).

     رندر واقعی سایت سمت سرور انجام می‌شود (Modules\Translation\Support\BarSwitcher::html)؛
     این فقط همان فهرست زبان‌ها را به JS می‌دهد تا bscRenderTopbarElement موقع تغییر گزینه‌های
     پنل (عنوان/حالت کشویی/پرچم/سه رنگ) بدون ذخیره همان خروجی را بسازد.

     آرایه‌ی خالی = ماژول چندزبانگی غیرفعال یا سایت تک‌زبانه ⇒ JS همان نشانِ ثابت قبلی را می‌دهد. --}}
var BSC_LANGS = @json(
    module_active('translation') && class_exists(\Modules\Translation\Support\BarSwitcher::class)
        && \Modules\Translation\Support\BarSwitcher::available()
            ? \Modules\Translation\Support\BarSwitcher::languages()
            : []
);
var bscLangSeq = 0;
