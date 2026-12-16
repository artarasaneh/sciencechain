/* ویجت «فیلتر طبقه‌بندی» آرت‌منتور (taxonomy-filter) — رفتار سایت و کانواس، ۲۰۲۶-۱۲-۰۹. کد خودمان (هیچ کد المنتور).
 * رندرر: modules/ArtMentor/Resources/views/widgets/taxonomy-filter.blade.php — منطق سرور: Support\TaxonomyFilter.
 *
 * کلیک روی یک مورد ⇒ انتخاب (تکی؛ یا «چند انتخابی» با «و»/«یا») ⇒ پارامتر آدرس pbf-{key}-{tax} با
 * history.replaceState عوض می‌شود ⇒ همان endpoint صفحه‌بندی AJAX «شبکه حلقه» (loopGridWidgetPage) صفحه‌ی ۱ را با این
 * پارامترها برمی‌گرداند و جای آیتم‌ها و صفحه‌بندی شبکه می‌نشیند (pb_url = آدرس واقعی صفحه برای پیوندهای صفحه‌بندی).
 * مورد فعال دوباره ⇒ برداشته می‌شود؛ «همه» ⇒ بدون فیلتر.
 *
 * کانواس ویرایشگر (html.pb-canvas): شبکه از پیش‌نویس ویرایشگر رندر می‌شود، نه نسخه‌ی ذخیره‌شده ⇒ پارامترها به پل
 * ویرایشگر (window.parent.pbCanvasBridge.filterQuery) می‌روند و بخش‌ها با همین پارامترها دوباره از سرور می‌آیند.
 * یک شنونده‌ی کلیک روی document ⇒ فیلتری که بعداً وارد صفحه می‌شود (کانواس) هم کار می‌کند.
 */
(function () {
    'use strict';
    if (window.pbTaxFilter) return; // هر رندر کانواس اسکریپت را دوباره می‌آورد
    var seq = {};

    function items(root) { return Array.prototype.slice.call(root.querySelectorAll(':scope > .pb-tf__item')); }

    /** نامک‌های انتخاب‌شده‌ی یک فیلتر (به ترتیب فهرست). */
    function selected(root) {
        return items(root).filter(function (b) {
            return b.getAttribute('data-term') && b.getAttribute('aria-pressed') === 'true';
        }).map(function (b) { return b.getAttribute('data-term'); });
    }

    /** حالت دکمه‌ها از روی فهرست نامک‌ها. */
    function paint(root, terms) {
        items(root).forEach(function (b) {
            var t = b.getAttribute('data-term');
            b.setAttribute('aria-pressed', (t ? terms.indexOf(t) !== -1 : terms.length === 0) ? 'true' : 'false');
        });
    }

    /** آدرس تازه‌ی صفحه با فیلتر این طبقه‌بندی (و شماره‌ی صفحه‌ی شبکه به ۱). */
    function nextUrl(root, terms) {
        var u = new URL(window.location.href);
        var name = 'pbf-' + root.getAttribute('data-key') + '-' + root.getAttribute('data-tax');
        u.searchParams.delete(name);
        u.searchParams.delete(name + '-op');
        if (terms.length) {
            u.searchParams.set(name, terms.join(','));
            if (terms.length > 1 && root.getAttribute('data-op') === 'or') u.searchParams.set(name + '-op', 'or');
        }
        u.searchParams.delete('loop_page');
        u.searchParams.delete('loop_page_' + root.getAttribute('data-grid'));
        return u;
    }

    /** پارامترهای pbf-* یک آدرس. */
    function filterParams(u) {
        var out = {};
        u.searchParams.forEach(function (v, k) { if (k.indexOf('pbf-') === 0) out[k] = v; });
        return out;
    }

    function load(gridId, u) {
        var grid = document.querySelector('[data-container-id="' + gridId + '"]');
        var ci = grid ? grid.querySelector('.pb-ci') : null;
        if (!grid || !ci || typeof window.pbWidgetPageUrl !== 'function') { window.location.assign(u.toString()); return; }
        var n = (seq[gridId] = (seq[gridId] || 0) + 1);
        var qs = '?container_id=' + encodeURIComponent(gridId) + '&target_page=1&pb_url=' + encodeURIComponent(u.pathname + u.search);
        var p = filterParams(u);
        Object.keys(p).forEach(function (k) { qs += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(p[k]); });
        grid.setAttribute('data-pb-tf-loading', '');
        grid.setAttribute('aria-busy', 'true');
        fetch(window.pbWidgetPageUrl('loopgrid', grid) + qs, { cache: 'no-store', headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (data) {
                if (n !== seq[gridId] || !data || typeof data.itemsHtml !== 'string') return;
                ci.innerHTML = data.itemsHtml;
                if (typeof window.pbLoopGridReplacePagination === 'function') window.pbLoopGridReplacePagination(gridId, data.paginationHtml || '');
                if (typeof window.pbInitScope === 'function') {
                    window.pbInitScope(ci);
                    var pag = grid.querySelector('[data-loop-pagination="' + gridId + '"]');
                    if (pag) window.pbInitScope(pag);
                }
            })
            .catch(function () { if (n === seq[gridId]) window.location.assign(u.toString()); })
            .finally(function () {
                if (n !== seq[gridId]) return;
                grid.removeAttribute('data-pb-tf-loading');
                grid.removeAttribute('aria-busy');
            });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target instanceof Element ? e.target.closest('.pb-tf__item') : null;
        var root = btn ? btn.parentElement : null;
        if (!root || !root.hasAttribute('data-pb-tf')) return;
        var term = btn.getAttribute('data-term') || '';
        var cur = selected(root);
        var next;
        if (!term) next = [];
        else if (root.getAttribute('data-multi') === '1') {
            next = cur.indexOf(term) === -1 ? cur.concat([term]) : cur.filter(function (t) { return t !== term; });
        } else next = (cur.length === 1 && cur[0] === term) ? [] : [term];

        var gridId = root.getAttribute('data-grid');
        var u = nextUrl(root, next);
        // فیلترهای دیگرِ همین شبکه و همین طبقه‌بندی هم همین حالت را نشان دهند
        document.querySelectorAll('[data-pb-tf][data-grid="' + gridId + '"][data-tax="' + root.getAttribute('data-tax') + '"]').forEach(function (r) { paint(r, next); });
        try { window.history.replaceState(window.history.state, '', u.toString()); } catch (err) { /* آدرس دیگری از همان مبدأ نیست */ }

        var bridge = null;
        try { bridge = document.documentElement.classList.contains('pb-canvas') && window.parent !== window ? window.parent.pbCanvasBridge : null; } catch (err) { bridge = null; }
        if (bridge) {
            if (bridge.filterQuery) bridge.filterQuery(filterParams(u), gridId);
            return;
        }
        load(gridId, u);
    });

    window.pbTaxFilter = { params: function () { return filterParams(new URL(window.location.href)); } };
})();
