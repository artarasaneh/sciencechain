{{--
    تایپوگرافی واقعی سایت داخل ویرایشگر معمولی نوشته/برگه (Jodit) — ۲۰۲۶-۱۱-۲۵.

    چرا: ناحیه‌ی ویرایش Jodit یک `contenteditable` داخل همان صفحه‌ی ادمین است و preflight تیلویند
    همه‌ی تیترها را هم‌اندازه‌ی متن می‌کند ⇒ h2/h3/لینک/فهرست همه یک‌دست دیده می‌شدند و هیچ شباهتی
    به خروجی سایت نداشتند. همان CSSی که بوم آرت‌منتور استفاده می‌کند این‌جا با ریشه‌ی
    `.jodit-wysiwyg` تزریق می‌شود (`App\Support\EditorContentCss`).

    پارامتر: `$editorForPost` (bool) — ویرایش نوشته ⇒ قواعد بدنه‌ی «قالب تک‌نوشته» هم اعمال شود.
--}}
<style>
    /* پایه‌ی بدنه‌ی متن سایت؛ قبل از قواعد قالب می‌آید تا قالب بتواند بازنویسی کند */
    .jodit-wysiwyg {
        font-family: Vazirmatn, sans-serif;
        font-size: 1rem;
        line-height: 1.5;
        color: #212529;
    }
    {!! \App\Support\EditorContentCss::css('.jodit-wysiwyg', (bool) ($editorForPost ?? false)) !!}
</style>
