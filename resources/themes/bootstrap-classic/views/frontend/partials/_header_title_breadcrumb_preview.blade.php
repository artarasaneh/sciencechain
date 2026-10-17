{{-- «سربرگ ‹ عنوان و راهنمای مسیر» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی layouts/app.blade.php، بدون
     <script> خودش). شاخه‌های listener 'title_bar' / 'title_particles' فقط این دو تابع رو صدا می‌زنن؛ bscEscapeHtml /
     bscLoadParticles / bsParticlesInit مشترکن. آینه‌ی PHP: _title_bar.blade.php + App\Support\TitleBreadcrumb.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/header-title-breadcrumb.blade.php --}}
function bscTitleBarPreview(value) {
        var tv = value || {}, tbar = document.getElementById('bsTitleBar');
        // «نوع عنوان» یک بخش (مثلاً «وبلاگ ‹ تنظیمات بایگانی») جای مقدار سراسری روی همین صفحه — آینه‌ی TitleBreadcrumb::type()
        window.bscTbLast = tv;
        if (window.bscTbTypeOverride) tv = Object.assign({}, tv, { type: window.bscTbTypeOverride });
        var tbody = document.body;
        // آینه‌ی TitleBreadcrumb::bodyClasses()/customHtml() + _title_bar: نوار وقتی «عنوان و راهنمای مسیر» یا «نوع عنوان» دلخواهِ
        // دارای محتوا؛ محتوای برگه با fetch (همون PatternPage::html سایت) و فقط آخرین درخواست اعمال می‌شه.
        var apply = function (custom) {
            var on = tv.type === 'title-breadcrumb' || custom !== '';
            tbody.classList.toggle('bs-tb-on', on); tbody.classList.toggle('bs-tb-custom', custom !== ''); tbody.classList.toggle('bs-tb-off', tv.type === 'disabled');
            tbody.className = tbody.className.replace(/\bbs-hp-\S+/g, '').replace(/\s+/g, ' ').trim();
            if (on && String(tv.headerPos || '').indexOf('overlay') === 0) tbody.classList.add('bs-hp-' + tv.headerPos);
            tbody.classList.toggle('bs-tb-keep-title', tv.type === 'title-breadcrumb' && tv.location === 'breadcrumb-plus-title-above');
            if (!tbar) return;
            tbar.hidden = !on;
            tbar.classList.toggle('is-custom', custom !== '');
            var cb = tbar.querySelector('.bs-tb-custom-body'); if (cb) cb.innerHTML = custom;
            // «سربرگ بعد از عنوان»: نوار بلافاصله بعد از «بنر سربرگ» (همون جای stack «bsTitleBarTop» سایت)؛ وگرنه سر جای خودش
            var home = document.getElementById('bsTitleBarHome'), banner = document.getElementById('bsHdrBanner');
            if (on && tv.headerPos === 'after-title' && banner) { if (banner.nextElementSibling !== tbar) banner.after(tbar); }
            else if (home && home.nextElementSibling !== tbar) home.after(tbar);
        };
        if (tbar) {
            var LM = { 'default': [1, 1, 'stack'], 'breadcrumb-and-title': [1, 1, 'stack'], 'title-only': [1, 0, 'stack'], 'breadcrumb-only': [0, 1, 'stack'], 'title-above-content': [1, 0, 'start'], 'title-right-breadcrumb-left': [1, 1, 'row'], 'breadcrumb-left': [1, 1, 'bcleft'], 'breadcrumb-title-above-content': [1, 1, 'start'], 'breadcrumb-plus-title-above': [0, 1, 'stack'] };
            var lm = LM[tv.location] || LM['default'];
            tbar.className = 'bs-tb bs-tb-l-' + lm[2] + (tbar.classList.contains('is-custom') ? ' is-custom' : '');
            tbar.querySelector('.bs-tb-row').hidden = !lm[0]; tbar.querySelector('.bs-tb-br').hidden = !(lm[1] && !tv.hideBreadcrumb);
            var tcr = []; try { tcr = JSON.parse(tbar.getAttribute('data-crumbs')); } catch (e) {}
            var thi = (tv.homeIcon || '').trim() || 'fa-solid fa-house', tsi = (tv.sepIcon || '').trim() || 'fa-solid fa-angle-left', th = '';
            tcr.forEach(function (c, i) {
                th += '<li class="breadcrumb-item">' + (i === 0 && tv.homeType === 'icon' ? '<a href="' + bscEscapeHtml(c[1] || '#') + '" class="text-decoration-none"><i class="' + bscEscapeHtml(thi) + '"></i></a>' : (c[1] ? '<a href="' + bscEscapeHtml(c[1]) + '" class="text-decoration-none">' + bscEscapeHtml(c[0]) + '</a>' : '<span>' + bscEscapeHtml(c[0]) + '</span>')) + '</li>';
                if (i < tcr.length - 1) th += '<li class="bs-tb-sep" aria-hidden="true"><i class="' + bscEscapeHtml(tsi) + '"></i></li>';
            });
            tbar.querySelector('.bs-tb-path ol').innerHTML = th;
        }
        window.bscTbSeq = (window.bscTbSeq || 0) + 1; var seq = window.bscTbSeq;
        var img = String(tv.customImage || '').trim(), sc = String(tv.customShortcode || '').trim(), pg = String(tv.customPage || '');
        if (tv.type === 'custom-page-content' && pg.indexOf('page:') === 0) {
            fetch(BSC_PAGE_URL + '/' + encodeURIComponent(pg.slice(5)), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { if (window.bscTbSeq === seq) apply(t); });
        } else {
            apply(tv.type === 'custom-image' && img ? '<img src="' + bscEscapeHtml(img) + '" alt="" class="d-block w-100">' : (tv.type === 'custom-shortcode' ? sc : ''));
        }
}
function bscTitleParticlesPreview(value) {
        var tpe = document.getElementById('bsTbParticles'); if (!tpe) return;
        var tpv = value || {}; tpe.hidden = !tpv.enabled;
        if (tpv.enabled) window.bscLoadParticles(function () { window.bsParticlesInit(tpe, tpv); });
}
