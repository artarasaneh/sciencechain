// طبق قانون ۴.۹ RULES.md — کمک‌تابع مشترک بین هر سه پاپ‌آپ این پنل
// (رنگ، آیکون، GSE): جابجایی با گرفتن هدرشون. از bootstrap-customizer.js
// منتقل شد؛ عمداً بدون هیچ وابستگی دیگه‌ای، تا هم createColorPicker()
// (modules/customizer/color-picker.js) هم initGsePopup()
// (modules/customizer/gse-popup.js) هم خودِ bootstrap-customizer.js
// (برای پاپ‌آپ آیکون) بتونن بدون import حلقوی از همین یک‌جا وارد کنن.

/**
 * یک پاپ‌آپ را با گرفتن `handleEl` (هدرش) قابل کشیدن به هر جای صفحه می‌کند.
 * `cardEl` خودِ کارتی‌ست که جابجا می‌شود (نه overlay/backdrop).
 */
export function makeDraggable(handleEl, cardEl) {
    if (!handleEl || !cardEl) return;
    let dragging = false, startX = 0, startY = 0, startLeft = 0, startTop = 0;
    handleEl.style.cursor = 'move';
    handleEl.addEventListener('mousedown', function (e) {
        if (e.target.closest('button, input, select, a, textarea')) return;
        const rect = cardEl.getBoundingClientRect();
        // اولین بار که درگ می‌شه، کارت (که معمولاً با flex والدش
        // وسط‌چین شده) به موقعیت مطلقِ فعلیِ خودش «قفل» می‌شه — وگرنه با
        // اولین حرکت موس، به‌خاطر flex والدش می‌پره جای دیگه.
        cardEl.style.position = 'fixed';
        cardEl.style.margin = '0';
        cardEl.style.left = rect.left + 'px';
        cardEl.style.top = rect.top + 'px';
        dragging = true;
        startX = e.clientX; startY = e.clientY;
        startLeft = rect.left; startTop = rect.top;
        e.preventDefault();
    });
    document.addEventListener('mousemove', function (e) {
        if (!dragging) return;
        const rect = cardEl.getBoundingClientRect();
        let newLeft = startLeft + (e.clientX - startX);
        let newTop = startTop + (e.clientY - startY);
        // همیشه بخشی از کارت (حداقل ۸۰px از هدرش) قابل‌دیدن/گرفتن بمونه.
        newLeft = Math.max(80 - rect.width, Math.min(newLeft, window.innerWidth - 80));
        newTop = Math.max(0, Math.min(newTop, window.innerHeight - 40));
        cardEl.style.left = newLeft + 'px';
        cardEl.style.top = newTop + 'px';
    });
    document.addEventListener('mouseup', function () { dragging = false; });
}
