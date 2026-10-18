// «تنظیمات برگه خانه» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه. هیچ GSE_TARGETS ندارد (رادیو ساده + دو <select>، نه پاپ‌آپ GSE).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/home-settings.blade.php
//
// ⚠️ پیش‌نمایش زنده‌ی این بخش از الگوی معمول sendPreview/postMessage پیروی نمی‌کند (چون اثرش «کدوم route رندر
// می‌شه» است، نه یک استایل DOM قابل شبیه‌سازی): با هر change/click خودِ `iframe.src` به
// `/?bs_pv_display=...&bs_pv_front=...` ری‌لود می‌شود (فقط query، بدون ذخیره). به همین دلیل هیچ تابع
// `resendHomeSettingsPreview` هم لازم نیست — ری‌لود با هر رخداد خودش کامله، نه چیزی که با ناوبری آیفریم گم بشه.
// `home_posts_page` عمداً در این پیش‌نمایش نیست — اثر واقعی‌اش روی URL خودِ همون برگه‌ست، نه روی صفحه‌ی
// اصلی‌ای که آیفریم نشونش می‌ده (تصمیم/یافته‌ی audit ۲۰۲۶-۱۰-۰۴، نه یک Honest Gap).

/** کلیدهای draft — spread در همون جای قبلی. */
export function homeSettingsDraft() {
    return {
        home_display: document.querySelector('input[name="pbcHomeDisplayRadio"]:checked')?.value || 'static-page',
        home_front_page: document.getElementById('pbcHomeFrontPageSelect').value,
        home_posts_page: document.getElementById('pbcHomePostsPageSelect').value,
    };
}

/**
 * رادیوی «آخرین نوشته‌ها/برگه ایستا» + دو دراپ‌داون «صفحه نخست»/«برگه نوشته‌ها» + پیش‌نمایش زنده‌ی
 * query-reload آیفریم (فقط برای home_display/home_front_page — توضیح بالا).
 * @param {{draft: Object, iframe: HTMLIFrameElement}} deps
 */
export function initHomeSettingsSection({ draft, iframe }) {
    document.querySelectorAll('input[name="pbcHomeDisplayRadio"]').forEach(radio => {
        radio.addEventListener('change', function () {
            draft.home_display = this.value;
            document.getElementById('pbcHomeStaticFields').style.display = this.value === 'static-page' ? '' : 'none';
        });
    });
    document.getElementById('pbcHomeFrontPageSelect').addEventListener('change', function () { draft.home_front_page = this.value; });
    document.getElementById('pbcHomePostsPageSelect').addEventListener('change', function () { draft.home_posts_page = this.value; });

    ['change', 'click'].forEach(ev => document.querySelector('[data-page="home-settings"]').addEventListener(ev, () => setTimeout(() => {
        iframe.src = '/?bs_pv_display=' + encodeURIComponent(draft.home_display || 'static-page') + '&bs_pv_front=' + encodeURIComponent(draft.home_front_page || '');
    }, 200)));
}
