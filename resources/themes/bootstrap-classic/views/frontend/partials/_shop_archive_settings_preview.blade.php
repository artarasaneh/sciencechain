{{-- «فروشگاه ‹ تنظیمات بایگانی» — پیش‌نمایش زنده‌ی سمت سایت (داخل <script> اصلی
     layouts/app.blade.php، بدون تگ <script> خودش). شاخه‌ی listener 'shop_archive'
     فقط این تابع رو صدا می‌زنه؛ آینه‌ی JS منطق vendor/shop/front/shop/index.blade.php.
     فهرست همه‌ی فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/shop-archive.blade.php --}}
function bscShopArchiveSettingsPreview(sv) {
    // «فروشگاه ‹ تنظیمات بایگانی» — بدون ذخیره، فقط شبیه‌سازی روی DOM
    var sg = document.getElementById('bsShopGrid');
    if (sg) {
        if (sv.columns) sg.style.setProperty('--bs-shop-cols', sv.columns);
        var pp = parseInt(sv.perPage, 10);
        Array.prototype.forEach.call(sg.children, function (it, i) {
            it.style.display = (pp > 0 && i >= pp) ? 'none' : '';
        });
    }
    if (sv.sidebar) {
        // آینه‌ی JS منطق $bsSb* در shop/index.blade.php
        var sb = sv.sidebar;
        var has = ['none', 'full-width', 'centered'].indexOf(sb) === -1;
        var both = sb === 'both';
        var narrow = /narrow$/.test(sb);
        var left = sb === 'left' || sb === 'left-narrow';
        var elM = document.getElementById('bsSbMain'), elP = document.getElementById('bsSbProducts');
        var elC = document.getElementById('bsSbCats'), elCi = document.getElementById('bsSbCatsInMain');
        var elCt = document.getElementById('bsShopContainer');
        if (elM) elM.className = (narrow ? 'col-lg-2' : 'col-lg-3') + (left ? ' order-lg-last' : '') + (has ? '' : ' d-none');
        if (elP) elP.className = both ? 'col-lg-6' : (has ? (narrow ? 'col-lg-10' : 'col-lg-9') : 'col-12');
        if (elC) elC.className = 'col-lg-3 order-lg-last' + (both ? '' : ' d-none');
        if (elCi) elCi.className = both ? 'd-none' : '';
        if (elCt) {
            elCt.className = sb === 'full-width' ? 'container-fluid px-4 py-4' : 'container py-4';
            elCt.style.maxWidth = sb === 'centered' ? '960px' : '';
        }
    }
    if (sv.saleBadge !== undefined || sv.newBadgeEnabled !== undefined) {
        // بج‌های حراج/جدید — آینه‌ی $bsSaleBadgeText و شرط بج «جدید» در shop/index.blade.php
        var saleMode = sv.saleBadge;
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-sale-badge]'), function (b) {
            var pct = b.getAttribute('data-bs-sale-badge');
            b.textContent = saleMode === 'percent' ? pct + '%' : (saleMode === 'text-percent' ? 'حراج ' + pct + '%' : pct + '%-');
        });
        var nDays = parseInt(sv.newBadgeDays, 10) || 14;
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-new-badge]'), function (b) {
            var on = !!sv.newBadgeEnabled && parseInt(b.getAttribute('data-bs-new-badge'), 10) <= nDays;
            b.style.display = on ? '' : 'none';
        });
    }
    if (sv.priced !== undefined) {
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-price-ask]'), function (e) { e.style.display = sv.priced ? 'none' : ''; });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-price-row]'), function (e) {
            if (!e.parentNode.querySelector('[data-bs-price-ask]')) return;
            if (sv.priced) e.style.removeProperty('display'); else e.style.setProperty('display', 'none', 'important');
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-buy="cart"]'), function (b) { b.disabled = b.getAttribute('data-zero') === '1' && !sv.priced; });
    }
    if (sv.cardOpts) {
        // آینه‌ی $bsShortTitle/$bsShortDesc/$bsSubtitle/$bsMobileTwoCol در shop/index.blade.php
        var co = sv.cardOpts, cg = document.getElementById('bsShopGrid');
        if (cg) cg.setAttribute('data-mobile-cols', co.mobileTwoCol ? '2' : '1');
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-card-title]'), function (t) { t.classList.toggle('text-truncate', !!co.shortTitle); });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-short-desc]'), function (d) { d.style.display = co.shortDesc ? '' : 'none'; });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-subtitle]'), function (d) { var t = co.subtitle === 'brand' ? d.getAttribute('data-brand') : (co.subtitle === 'category' ? d.getAttribute('data-cat') : ''); d.textContent = t || ''; d.style.display = t ? '' : 'none'; });
    }
    if (sv.cardIcons) {
        // آینه‌ی آیکون‌ها/بج ناموجود/دکمه‌ی سبد در shop/index.blade.php
        var ci = sv.cardIcons, cig = document.getElementById('bsShopGrid');
        if (cig) cig.setAttribute('data-icons-centered', ci.centered ? '1' : '0');
        ['wishlist', 'compare', 'quickview'].forEach(function (k) {
            Array.prototype.forEach.call(document.querySelectorAll('[data-bs-icon="' + k + '"]'), function (e) { e.style.display = ci[k] ? '' : 'none'; });
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-soldout-badge]'), function (e) { e.style.display = ci.soldOutBadge ? '' : 'none'; if (ci.trSoldOut) e.textContent = ci.trSoldOut; });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-buy="soldout"]'), function (e) { if (ci.trSoldOut) e.textContent = ci.trSoldOut; });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-quick-label]'), function (e) { if (ci.trQuick) e.title = ci.trQuick; });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-buy="soldout"]'), function (e) { e.style.display = ci.hideSoldOutBuy ? 'none' : ''; });
        Array.prototype.forEach.call(document.querySelectorAll('[data-bs-buy-label]'), function (e) { e.textContent = ci.addToCartTitle || 'افزودن به سبد'; });
    }
    if (sv.catalog) {
        // «کاتالوگ محصول»: نمای کارت دسته‌ها/محصولات + مرتب‌سازی (آینه‌ی سمت کلاینت روی همین صفحه؛ صفحه‌بندی‌شده‌ها را نمی‌بیند)
        var cg = sv.catalog, cards = document.getElementById('bsCatCards'), pw = document.getElementById('bsProductsWrap');
        var isCat = !!document.querySelector('[data-bs-is-category]');
        var mode = isCat ? cg.categoryView : cg.shopView;
        var hasCards = cards && cards.children.length > 0;
        var showCards = hasCards && mode !== 'products', showProducts = !showCards || String(mode).indexOf('products') === 0;
        if (cards) cards.style.display = showCards ? '' : 'none';
        if (pw) pw.style.display = showProducts ? '' : 'none';
        var gridEl = document.getElementById('bsShopGrid'), sortKey = cg.defaultSort || 'default';
        var selEl = document.getElementById('bsSortSelect');
        if (gridEl && !new URLSearchParams(location.search).get('sort')) {
            var items = Array.prototype.slice.call(gridEl.children), n = function (el, k) { return parseFloat(el.getAttribute('data-p-' + k)) || 0; };
            var cmp = {
                'price-asc': function (a, b) { return n(a, 'price') - n(b, 'price'); },
                'price-desc': function (a, b) { return n(b, 'price') - n(a, 'price'); },
                'date-asc': function (a, b) { return n(a, 'date') - n(b, 'date'); },
                'discount-desc': function (a, b) { return n(b, 'discount') - n(a, 'discount'); },
                'discount-asc': function (a, b) { return n(a, 'discount') - n(b, 'discount'); },
                'title-asc': function (a, b) { return String(a.getAttribute('data-p-title')).localeCompare(String(b.getAttribute('data-p-title')), 'fa'); },
                'title-desc': function (a, b) { return String(b.getAttribute('data-p-title')).localeCompare(String(a.getAttribute('data-p-title')), 'fa'); },
                'popular': function (a, b) { return (n(b, 'featured') - n(a, 'featured')) || (n(b, 'id') - n(a, 'id')); },
                'featured': function (a, b) { return (n(b, 'featured') - n(a, 'featured')) || (n(b, 'date') - n(a, 'date')); }
            }[sortKey] || function (a, b) { return n(b, 'date') - n(a, 'date'); };
            items.sort(cmp).forEach(function (el) { gridEl.appendChild(el); });
            if (selEl) selEl.value = (sortKey === 'default') ? 'date-desc' : sortKey;
        }
    }
    if (sv.more) {
        // آینه‌ی ابزارک‌ها/شبکه‌لیست/ارسال رایگان/متحرک فروش/توضیحات دسته در shop/index.blade.php
        var mo = sv.more;
        if (window.bsApplyWidgetToggle) window.bsApplyWidgetToggle(mo.widgetToggle);
        var vt = document.getElementById('bsViewToggle');
        if (vt) {
            vt.style.display = mo.gridToggle ? '' : 'none';
            if (!mo.gridToggle) {
                var gg = document.getElementById('bsShopGrid'); if (gg) gg.setAttribute('data-view', 'grid');
                Array.prototype.forEach.call(vt.querySelectorAll('[data-bs-view]'), function (x) { x.classList.toggle('active', x.getAttribute('data-bs-view') === 'grid'); });
            }
        }
        var fsb = document.getElementById('bsFreeShipBar');
        if (fsb) {
            var hasMin = fsb.querySelector('strong') && fsb.querySelector('strong').textContent.trim() !== '0';
            fsb.style.display = (mo.freeShipOn && hasMin) ? '' : 'none';
            var fst = fsb.querySelector('[data-bs-freeship-title]'); if (fst && mo.freeShipTitle) fst.textContent = mo.freeShipTitle;
        }
        var sa = document.getElementById('bsSaleAnim');
        if (sa) { sa.textContent = mo.saleAnimText || ''; sa.style.display = (mo.saleAnimOn && (mo.saleAnimText || '').trim() !== '') ? '' : 'none'; }
        var dt = document.getElementById('bsCatDescTop'), db = document.getElementById('bsCatDescBottom');
        if (dt && db) {
            var has = dt.textContent.trim() !== '' || db.textContent.trim() !== '';
            var txt = dt.textContent.trim() || db.textContent.trim();
            dt.textContent = txt; db.textContent = txt;
            dt.style.display = (has && !mo.descBelow) ? '' : 'none';
            db.style.display = (has && mo.descBelow) ? '' : 'none';
        }
        var ppWrap = document.getElementById('bsPerPageWrap');
        if (ppWrap) ppWrap.style.display = mo.accordionDropdown ? '' : 'none';
    }
    if (sv.imageHover) {
        var hg = document.getElementById('bsShopGrid');
        if (hg) hg.setAttribute('data-hover', sv.imageHover);
    }
    if (sv.categoryBar) {
        var cbWrap = document.getElementById('bsCatBar');
        if (cbWrap) {
            cbWrap.style.display = sv.categoryBar === 'disabled' ? 'none' : '';
            Array.prototype.forEach.call(cbWrap.querySelectorAll('[data-catbar]'), function (v) {
                if (v.getAttribute('data-catbar') === sv.categoryBar) v.style.removeProperty('display');
                else v.style.setProperty('display', 'none', 'important');
            });
        }
    }
    var bc = document.getElementById('bsShopBreadcrumb');
    // محتوای سفارشی «نوع عنوان» (تصویر/کد کوتاه/برگه) — آینه‌ی $bsShopTitleCustom
    var tBlock = document.getElementById('bsShopTitleBlock');
    var customHtml = '';
    if (sv.titleType === 'custom-image' && sv.titleImage) {
        customHtml = '<img src="' + String(sv.titleImage).replace(/"/g, '&quot;') + '" alt="" class="img-fluid w-100 rounded">';
    } else if (sv.titleType === 'custom-shortcode' && sv.titleShortcode) {
        customHtml = sv.titleShortcode;
    }
    var applyCustom = function (html) {
        if (!tBlock) return;
        tBlock.innerHTML = html;
        tBlock.style.display = html ? '' : 'none';
        if (bc) bc.style.display = (html || sv.titleType === 'disabled') ? 'none' : '';
        var st2 = document.getElementById('bsShopTitle');
        if (st2) st2.style.display = (html || sv.titleType === 'disabled' || sv.titleTag === 'disabled') ? 'none' : '';
    };
    if (sv.titleType === 'custom-page-content' && sv.titlePage) {
        fetch('?bs_preview_title_page=' + encodeURIComponent(sv.titlePage), { credentials: 'same-origin' })
            .then(function (r) { return r.text(); })
            .then(function (t) {
                var d = new DOMParser().parseFromString(t, 'text/html');
                var b = d.getElementById('bsShopTitleBlock');
                applyCustom(b ? b.innerHTML.trim() : '');
            });
    } else {
        applyCustom(customHtml);
    }
    var titleOff = sv.titleType === 'disabled' || customHtml !== '' || sv.titleType === 'custom-page-content' && !!sv.titlePage;
    if (bc && sv.titleType !== undefined) bc.style.display = titleOff ? 'none' : '';
    var st = document.getElementById('bsShopTitle');
    if (st && (sv.titleTag || titleOff)) {
        if (titleOff || sv.titleTag === 'disabled') {
            st.style.display = 'none';
        } else {
            st.style.display = '';
            if (st.tagName.toLowerCase() !== sv.titleTag && st.className.indexOf('d-none') === -1) {
                var nt = document.createElement(sv.titleTag);
                nt.id = st.id; nt.className = st.className; nt.innerHTML = st.innerHTML;
                st.parentNode.replaceChild(nt, st);
            }
        }
    }
}
