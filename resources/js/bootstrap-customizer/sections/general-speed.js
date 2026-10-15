// «عمومی ‹ سرعت و عملکرد» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/general-speed.blade.php

// پیش‌نمایش زنده ندارد: نتیجه‌ی بصری روشن/خاموش یکسان است (فقط DOM اولیه/کش) — جزئیات در speedPerformanceDefaults().

/** کلیدهای draft — spread در همون جای قبلی. */
export function generalSpeedDraft() {
    return {
        ...Object.fromEntries(Array.from(document.querySelectorAll('[data-speed-delay-toggle]')).map(el => ['speed_delay_' + el.dataset.speedDelayToggle, el.checked])),
        speed_cache_widgets_enabled: document.getElementById('pbcSpeedCacheWidgetsEnabled').checked,
    };
}

/**
 * ۱۳ چک‌باکس «اجزای تأخیر رندر» + سوییچ «Cache Widgets».
 * @param {{draft: Object}} deps
 */
export function initGeneralSpeedSection({ draft }) {
    /* ───────────── «عمومی ‹ سرعت و عملکرد» ───────────── */
    document.querySelectorAll('[data-speed-delay-toggle]').forEach(el => {
        el.addEventListener('change', function () {
            draft['speed_delay_' + this.dataset.speedDelayToggle] = this.checked;
        });
    });
    document.getElementById('pbcSpeedCacheWidgetsEnabled').addEventListener('change', function () {
        draft.speed_cache_widgets_enabled = this.checked;
    });
}
