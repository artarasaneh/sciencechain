{{-- «تایپوگرافی» — پیش‌نمایش زنده‌ی فونت‌ها (داخل <script> اصلی layouts/app.blade.php، بدون تگ <script> خودش؛ طبق قانون ۴.۱۰ RULES.md). آینه‌ی JS App\Support\CustomFonts::fontFaceCss / googleCssUrl. نقشه‌ی فایل‌ها: بالای resources/views/admin/themes/bootstrap-customizer/typography.blade.php --}}
function bscTypographyFontsPreview(v) {
    v = v || {};
    var famRe = /^[\p{L}\p{N} _-]{1,64}$/u, urlRe = /^(\/storage\/fonts\/[A-Za-z0-9._-]+|https?:\/\/[^\s'"()<>\\]+|data:[a-z\-\/+.]+;base64,[A-Za-z0-9+\/=]+)$/;
    var formats = [['eot', 'embedded-opentype'], ['woff2', 'woff2'], ['woff', 'woff'], ['ttf', 'truetype'], ['otf', 'opentype'], ['svg', 'svg']];
    var weights = ['100', '200', '300', '400', '500', '600', '700', '800', '900'];
    var css = '';
    (v.fonts || []).forEach(function (f) {
        var fam = String(f.family || '').trim(), src = [];
        if (!famRe.test(fam)) return;
        formats.forEach(function (x) {
            var u = String((f.files || {})[x[0]] || '').trim();
            if (u && urlRe.test(u)) src.push("url('" + u + (x[0] === 'eot' ? '?#iefix' : '') + "') format('" + x[1] + "')");
        });
        if (!src.length) return;
        css += "@font-face{font-family:'" + fam + "';src:" + src.join(',') + ';font-weight:' + (weights.indexOf(String(f.weight)) > -1 ? f.weight : '400')
            + ';font-style:' + (f.style === 'italic' ? 'italic' : 'normal') + ';font-display:swap}';
    });
    var st = document.getElementById('bscTypoFonts');
    if (!st) { st = document.createElement('style'); st.id = 'bscTypoFonts'; document.head.appendChild(st); }
    st.textContent = css;
    var g = v.google || {}, parts = [];
    if (g.enabled) String(g.families || '').split(/[\n;|]+/).forEach(function (line) {
        var p = line.split(':'), fam = p[0].trim();
        if (!famRe.test(fam)) return;
        var w = (p[1] || '').split(/[,،\s]+/).map(function (x) { return x.trim(); }).filter(function (x, i, a) { return weights.indexOf(x) > -1 && a.indexOf(x) === i; }).sort();
        parts.push('family=' + encodeURIComponent(fam).replace(/%20/g, '+') + ':wght@' + (w.length ? w : ['400', '700']).join(';'));
    });
    var link = document.getElementById('bscGoogleFonts');
    if (!parts.length) { if (link) link.remove(); return; }
    if (!link) { link = document.createElement('link'); link.rel = 'stylesheet'; link.id = 'bscGoogleFonts'; document.head.appendChild(link); }
    link.href = 'https://fonts.googleapis.com/css2?' + parts.join('&') + '&display=swap';
}
