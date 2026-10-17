{{-- «پاورقی ‹ ابزارک‌ها» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). شاخه‌های listener
     'footer_particles' و 'footer_columns' فقط این دو تابع رو صدا می‌زنن.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/footer-widgets.blade.php --}}
function bscFooterWidgetsParticlesPreview(value) {
    var pel = document.getElementById('bsFwParticles'); if (!pel) return;
    var pcv = value || {};
    pel.hidden = !pcv.enabled;
    if (pcv.enabled) window.bscLoadParticles(function () { window.bsParticlesInit(pel, pcv); });
}
function bscFooterWidgetsColumnsPreview(value) {
    var FW = (function () { var t = 100 / 3, s = 100 / 6; return { 'full': [100], 'half-half': [50, 50], 'two-third-third': [2 * t, t], 'third-two-third': [t, 2 * t], 'three-quarter-quarter': [75, 25], 'quarter-three-quarter': [25, 75], 'third-third-third': [t, t, t], 'quarter-half-quarter': [25, 50, 25], 'half-quarter-quarter': [50, 25, 25], 'quarter-quarter-half': [25, 25, 50], 'four6-one6-one6': [4 * s, s, s], 'one6-four6-one6': [s, 4 * s, s], 'one6-one6-four6': [s, s, 4 * s], 'quarter-x4': [25, 25, 25, 25], 'fifth-x5': [20, 20, 20, 20, 20], 'one6-one6-one6-three6': [s, s, s, 3 * s], 'three6-one6-one6-one6': [3 * s, s, s, s], 'two6-one6-one6-one6-one6': [2 * s, s, s, s, s], 'one6-one6-one6-one6-two6': [s, s, s, s, 2 * s], 'sixth-x6': [s, s, s, s, s, s] }; })();
    var fwCss = ''; (FW[value] || []).forEach(function (w, i) { fwCss += '#bsFooterRow>[data-fw-col="' + i + '"]{flex:0 0 auto;width:' + (Math.round(w * 1000) / 1000) + '%}'; });
    // نمایش خونه‌ها در DOM کامل مدیر — آینه‌ی App\Support\FooterWidgetsLayout::visibilityCss (الگو ⇒ خونه‌های اضافه پنهان؛ «~ انتخاب ~» ⇒ خونه‌های خالی پنهان)
    var fwN = (FW[value] || []).length, fwVis = fwN > 0 ? '#bsFooterRow>.bs-fw-col:nth-child(n+' + (fwN + 1) + '){display:none}' : '#bsFooterRow>.bs-fw-col[data-fw-empty]{display:none}';
    var fwTag = document.getElementById('bsFooterColsCss'); if (fwTag) fwTag.textContent = (fwCss ? '@media (min-width:992px){' + fwCss + '}' : '') + fwVis;
}
