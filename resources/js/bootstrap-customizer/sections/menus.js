// «فهرست‌ها» (بوت‌استرپ کاستومایزر) — پنل واقعی مدیریت منو. کل JS این بخش
// در همین فایل: menusPanel + همه‌ی توابع menus* + پاپ‌آپ «افزودن موارد».
// bootstrap-customizer.js فقط import و initMenusSection() رو صدا می‌زنه.
// نقشه‌ی کامل فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/menus.blade.php
//
// طبق تصمیم صریح کاربر («روی همون سیستم واقعی منو کار کنه»)، این بخش هیچ
// Setting بوت‌استرپی نداره و اصلاً به draft/publish وصل نیست — مستقیم AJAX
// روی همون Menu/MenuController واقعی (namespace admin.menus.*) کار می‌کنه.
// معماری درخت/Sortable عیناً پورت وانیلا-جاوااسکریپتِ `menuItemsManager()`ی
// Alpine از admin/menus/edit.blade.php است (همون الگوریتم path/splice/
// group مشترک برای drag تودرتو).
//
// menusEscapeHtml به‌صورت export جدا هم در دسترسه چون بخش «ابزارک‌ها»ی
// همین فایل اصلی (هنوز جدا نشده) ازش reuse می‌کنه.

import { megaEditFieldsHtml, bindMegaEditFields, applyMegaEditFields } from '../../customizer/menu-mega.js';

export function menusEscapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

/**
 * سیم‌کشی کامل پنل «فهرست‌ها».
 * @param {{iframe: HTMLIFrameElement, showPage: Function, openIconPicker: Function}} deps
 */
export function initMenusSection({ iframe, showPage, openIconPicker }) {
    const menusPanel = {
        csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
        menus: [],
        locations: [],
        currentMenu: null, // {id, name, location, items, routeOptions, categoryOptions}
        sortables: [],
        editingPath: null,
        pickerPagesResults: [],
        pickerPagesSelected: new Set(),
        pickerPostsResults: [],
        pickerPostsSelected: new Set(),
        pickerProductsResults: [],
        pickerProductsSelected: new Set(),
        pickerCategoriesSelected: new Set(),
        pickerTagsSelected: new Set(),
        pickerProductCategoriesSelected: new Set(),
        pickerProductTagsSelected: new Set(),
        pickerRoutesSelected: new Set(),
        // طبق تصمیم صریح کاربر: «هدف پیوند» (target)، «صفت عنوان» (titleAttr) و
        // «کلاس CSS» (cssClass) هر سه واقعاً روی سرور ذخیره و روی سایت رندر
        // می‌شن (schema واقعی + bs_menu_link_attrs). «XFN»/«توضیح» چون نه
        // معادل داده‌ای واقعی داشتن نه مصرف دیگه‌ای در پروژه، حذف شدن
        // (تصمیم صریح کاربر، نه Honest Gap — رفع شد، نه مستند شد).
        advanced: { target: true, titleAttr: false, cssClass: false },
    };

    async function menusApiFetch(url, options = {}) {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': menusPanel.csrf, ...(options.headers || {}) };
        if (options.body) headers['Content-Type'] = 'application/json';
        const res = await fetch(url, { ...options, headers });
        const data = await res.json().catch(() => ({}));
        // فهرست‌ها فوراً روی سایت ذخیره می‌شوند (بدون «انتشار») → پیش‌نمایش بعد از هر تغییر موفق دوباره بارگذاری شود
        if (res.ok && options.method && options.method !== 'GET') {
            clearTimeout(window.__pbcMenusReloadTimer);
            window.__pbcMenusReloadTimer = setTimeout(() => { try { iframe.contentWindow.location.reload(); } catch (e) { /* آیفریم آماده نیست */ } }, 400);
        }
        return { ok: res.ok, data };
    }

    function menusApiErrorMessage(data, fallback) {
        if (data?.message) return data.message;
        if (data?.errors) return Object.values(data.errors).flat().join(' | ');
        return fallback;
    }

    /* ───────────── سطح ۲ — لیست فهرست‌ها + خلاصه‌ی مکان‌ها ───────────── */
    async function menusLoadPanelData() {
        const { data } = await menusApiFetch(window.pbcMenusPanelDataUrl);
        menusPanel.menus = data.menus || [];
        menusPanel.locations = data.locations || [];
        menusRenderMenuList();
        menusRenderLocationsSummary();
        menusPopulateCreateLocationSelect();
    }

    function menusRenderMenuList() {
        const wrap = document.getElementById('pbcMenusList');
        if (menusPanel.menus.length === 0) {
            wrap.innerHTML = '<p class="pbc-info-note">هنوز فهرستی ساخته نشده.</p>';
            return;
        }
        wrap.innerHTML = menusPanel.menus.map(menu => {
            const loc = menusPanel.locations.find(l => l.menu && l.menu.id === menu.id);
            return '<div class="pbc-menu-row" data-menu-id="' + menu.id + '">'
                + '<div><strong>' + menusEscapeHtml(menu.name) + '</strong>'
                + (loc ? '<small>(درحال‌حاضر تخصیص‌یافته روی : ' + menusEscapeHtml(loc.label) + ')</small>' : '<small>(بدون مکان تخصیص‌یافته)</small>')
                + '</div><i class="ti ti-caret-left"></i></div>';
        }).join('');
        wrap.querySelectorAll('[data-menu-id]').forEach(row => {
            row.addEventListener('click', () => menusOpenEditor(+row.dataset.menuId));
        });
    }

    function menusRenderLocationsSummary() {
        document.getElementById('pbcMenusLocationsSummary').textContent =
            'بوسیله‌ی شما می‌توان فهرست‌ها را در ' + menusPanel.locations.length + ' مکان نمایش داد.';
    }

    function menusPopulateCreateLocationSelect() {
        const sel = document.getElementById('pbcMenusCreateLocation');
        sel.innerHTML = menusPanel.locations.map(l => '<option value="' + l.key + '">' + menusEscapeHtml(l.label) + ' (' + l.key + ')</option>').join('')
            + '<option value="">— بدون مکان (خودم می‌نویسم) —</option>';
    }

    document.getElementById('pbcMenusCreateToggle').addEventListener('click', () => {
        const form = document.getElementById('pbcMenusCreateForm');
        form.style.display = form.style.display === 'none' ? '' : 'none';
    });
    document.getElementById('pbcMenusCreateCancel').addEventListener('click', () => {
        document.getElementById('pbcMenusCreateForm').style.display = 'none';
    });
    document.getElementById('pbcMenusCreateSubmit').addEventListener('click', async () => {
        const name = document.getElementById('pbcMenusCreateName').value.trim();
        let location = document.getElementById('pbcMenusCreateLocation').value;
        const errEl = document.getElementById('pbcMenusCreateError');
        errEl.style.display = 'none';
        if (!name) { errEl.textContent = 'نام فهرست را وارد کنید.'; errEl.style.display = ''; return; }
        if (!location) {
            location = prompt('یک مکان دلخواه برای این فهرست بنویسید (فقط حروف لاتین کوچک، عدد، خط تیره و زیرخط):', '') || '';
            if (!location) return;
        }
        const { ok, data } = await menusApiFetch(window.pbcMenusStoreUrl, { method: 'POST', body: JSON.stringify({ name, location }) });
        if (!ok) {
            errEl.textContent = menusApiErrorMessage(data, 'خطا در ایجاد فهرست.');
            errEl.style.display = '';
            return;
        }
        document.getElementById('pbcMenusCreateForm').style.display = 'none';
        document.getElementById('pbcMenusCreateName').value = '';
        await menusLoadPanelData();
        menusOpenEditor(data.menu.id);
    });

    document.getElementById('pbcMenusViewAllLocations').addEventListener('click', () => {
        showPage('menus-locations');
        menusRenderLocationsAdvanced();
    });

    /* ───────────── سطح ۳ — نمای پیشرفته‌ی مکان‌ها ───────────── */
    function menusRenderLocationsAdvanced() {
        const wrap = document.getElementById('pbcMenusLocationsBody');
        wrap.innerHTML = menusPanel.locations.map(loc => {
            const options = ['<option value="">~ گزینش ~</option>']
                .concat(menusPanel.menus.map(m => '<option value="' + m.id + '"' + (loc.menu && loc.menu.id === m.id ? ' selected' : '') + '>' + menusEscapeHtml(m.name) + '</option>'))
                .join('');
            return '<div class="pbc-field">'
                + '<label class="pb-label" style="display:block;margin:0 0 4px;font-size:12.5px;color:#dfe4ea">' + menusEscapeHtml(loc.label) + '</label>'
                + '<select class="pbc-select" style="width:100%" data-location-select="' + loc.key + '">' + options + '</select>'
                + '<a href="javascript:void(0)" data-location-link="' + loc.key + '" style="display:block;margin-top:6px;font-size:11.5px;color:#4d94ff;text-decoration:none">'
                + (loc.menu ? 'ویرایش فهرست' : '+ ایجاد فهرست تازه') + '</a>'
                + '<p data-location-error="' + loc.key + '" style="color:#e74c3c;font-size:11px;margin-top:4px;display:none"></p>'
                + '</div>';
        }).join('');

        wrap.querySelectorAll('[data-location-select]').forEach(sel => {
            sel.addEventListener('change', async () => {
                const key = sel.dataset.locationSelect;
                const loc = menusPanel.locations.find(l => l.key === key);
                const errEl = wrap.querySelector('[data-location-error="' + key + '"]');
                errEl.style.display = 'none';
                const menuId = sel.value;
                if (!menuId) { sel.value = loc.menu ? loc.menu.id : ''; return; }
                const menu = menusPanel.menus.find(m => m.id === +menuId);
                const { ok, data } = await menusApiFetch(window.pbcMenusUpdateUrlTemplate.replace('__ID__', menuId), {
                    method: 'PUT',
                    body: JSON.stringify({ name: menu?.name, location: key }),
                });
                if (!ok) {
                    errEl.textContent = menusApiErrorMessage(data, 'این مکان قبلاً به فهرست دیگری اختصاص دارد.');
                    errEl.style.display = '';
                    sel.value = loc.menu ? loc.menu.id : '';
                    return;
                }
                await menusLoadPanelData();
                menusRenderLocationsAdvanced();
            });
        });
        wrap.querySelectorAll('[data-location-link]').forEach(link => {
            link.addEventListener('click', () => {
                const key = link.dataset.locationLink;
                const loc = menusPanel.locations.find(l => l.key === key);
                if (loc.menu) {
                    menusOpenEditor(loc.menu.id);
                } else {
                    showPage('menus');
                    document.getElementById('pbcMenusCreateForm').style.display = '';
                    document.getElementById('pbcMenusCreateLocation').value = key;
                }
            });
        });
    }

    /* ───────────── سطح ۳ — ویرایشگر یک فهرست ───────────── */
    async function menusOpenEditor(menuId) {
        const url = window.pbcMenusPanelShowUrlTemplate.replace('__ID__', menuId);
        const { ok, data } = await menusApiFetch(url);
        if (!ok) { alert('این فهرست پیدا نشد.'); return; }
        menusPanel.currentMenu = data;
        document.getElementById('pbcMenusEditorCrumb').textContent = 'فهرست‌ها - ' + data.name;
        document.getElementById('pbcMenusEditorName').value = data.name;
        document.getElementById('pbcMenusEditorAutoAddTopPages').checked = !!data.auto_add_new_pages;
        menusRenderEditorLocation();
        menusRenderTree();
        showPage('menus-editor');
    }
    document.getElementById('pbcMenusEditorAutoAddTopPages').addEventListener('change', async function () {
        await menusApiFetch(window.pbcMenusAutoAddUrlTemplate.replace('__ID__', menusPanel.currentMenu.id), {
            method: 'PATCH',
            body: JSON.stringify({ auto_add_new_pages: this.checked }),
        });
    });

    // مکان‌های فهرست — طبق ویدیوی مرجع، یک لیست رادیویی مستقیم روی خودِ
    // صفحه‌ی ویرایشگر (نه پشتِ چرخ‌دنده، نه یک ناوبری جدا به صفحه‌ی
    // دیگه). چون schema واقعی تک‌مکانیه (نه چندمکانی مثل وردپرس)، از
    // radio استفاده می‌شه نه checkbox — صادق به ساختار واقعی دیتابیس.
    function menusRenderEditorLocation() {
        const list = document.getElementById('pbcMenusEditorLocationList');
        list.innerHTML = menusPanel.locations.map(loc => {
            const takenByOther = loc.menu && loc.menu.id !== menusPanel.currentMenu.id;
            return '<label style="display:flex;align-items:center;gap:6px;padding:4px 0;font-size:12px;color:' + (takenByOther ? '#6b7684' : '#dfe4ea') + ';cursor:pointer">'
                + '<input type="radio" name="pbcMenusEditorLocationRadio" value="' + loc.key + '"' + (loc.key === menusPanel.currentMenu.location ? ' checked' : '') + '>'
                + menusEscapeHtml(loc.label) + (takenByOther ? ' <small style="color:#6b7684">(فعلی: ' + menusEscapeHtml(loc.menu.name) + ')</small>' : '')
                + '</label>';
        }).join('');
        list.querySelectorAll('input[name="pbcMenusEditorLocationRadio"]').forEach(radio => {
            radio.addEventListener('change', async () => {
                const errEl = document.getElementById('pbcMenusEditorLocationError');
                errEl.style.display = 'none';
                const { ok, data } = await menusApiFetch(window.pbcMenusUpdateUrlTemplate.replace('__ID__', menusPanel.currentMenu.id), {
                    method: 'PUT',
                    body: JSON.stringify({ name: menusPanel.currentMenu.name, location: radio.value }),
                });
                if (!ok) {
                    errEl.textContent = menusApiErrorMessage(data, 'این مکان قبلاً به فهرست دیگری اختصاص دارد.');
                    errEl.style.display = '';
                    radio.checked = false;
                    const prev = list.querySelector('input[value="' + menusPanel.currentMenu.location + '"]');
                    if (prev) prev.checked = true;
                    return;
                }
                menusPanel.currentMenu.location = radio.value;
                await menusLoadPanelData();
                menusRenderEditorLocation();
            });
        });
    }
    document.getElementById('pbcMenusEditorGearBtn').addEventListener('click', (e) => {
        e.stopPropagation();
        document.getElementById('pbcMenusEditorGearMenu').classList.toggle('is-open');
    });
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('pbcMenusEditorGearMenu');
        const btn = document.getElementById('pbcMenusEditorGearBtn');
        if (menu && !menu.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
            menu.classList.remove('is-open');
        }
    });

    let menusNameSaveTimer = null;
    document.getElementById('pbcMenusEditorName').addEventListener('input', function () {
        const val = this.value;
        clearTimeout(menusNameSaveTimer);
        menusNameSaveTimer = setTimeout(async () => {
            await menusApiFetch(window.pbcMenusUpdateUrlTemplate.replace('__ID__', menusPanel.currentMenu.id), {
                method: 'PUT',
                body: JSON.stringify({ name: val, location: menusPanel.currentMenu.location }),
            });
            menusPanel.currentMenu.name = val;
        }, 500);
    });

    document.getElementById('pbcMenusEditorDelete').addEventListener('click', async () => {
        if (!confirm('این فهرست کامل حذف شود؟ این عمل قابل بازگشت نیست.')) return;
        await menusApiFetch(window.pbcMenusDestroyUrlTemplate.replace('__ID__', menusPanel.currentMenu.id), { method: 'DELETE' });
        await menusLoadPanelData();
        showPage('menus');
    });

    /* ───────────── «گزینه‌های نمایش پیشرفته فهرست» — طبق تصمیم صریح
       کاربر، هر سه فیلد (هدف پیوند/صفت عنوان/کلاس CSS) واقعی‌اند ───────────── */
    const MENUS_ADVANCED_TOGGLES = [
        { key: 'target', label: 'هدف پیوند' },
        { key: 'titleAttr', label: 'صفت عنوان' },
        { key: 'cssClass', label: 'کلاس CSS' },
    ];
    function menusRenderAdvancedToggles() {
        const wrap = document.getElementById('pbcMenusEditorAdvancedToggles');
        wrap.innerHTML = MENUS_ADVANCED_TOGGLES.map(t => (
            '<label style="display:flex;align-items:center;gap:6px;font-size:11.5px;color:#cfd6df;cursor:pointer">'
            + '<input type="checkbox" class="pbc-checkbox" data-advanced-toggle="' + t.key + '"' + (menusPanel.advanced[t.key] ? ' checked' : '') + '>'
            + t.label + '</label>'
        )).join('');
        wrap.querySelectorAll('[data-advanced-toggle]').forEach(cb => {
            cb.addEventListener('change', () => {
                menusPanel.advanced[cb.dataset.advancedToggle] = cb.checked;
                menusRenderTree();
            });
        });
    }

    /* ───────────── درخت آیتم‌ها — path/splice/Sortable، عیناً پورت‌شده
       از menuItemsManager()ی Alpine (admin/menus/edit.blade.php) ───────────── */
    function menusGetNodeByPath(path) {
        let node = null;
        let arr = menusPanel.currentMenu.items;
        for (let i = 0; i < path.length; i++) {
            node = arr[path[i]];
            arr = node?.children || [];
        }
        return node;
    }
    function menusArrayFor(parentPath) {
        if (!parentPath || parentPath.length === 0) return menusPanel.currentMenu.items;
        const node = menusGetNodeByPath(parentPath);
        if (!node.children) node.children = [];
        return node.children;
    }

    function menusRenderTree() {
        const root = document.getElementById('pbcMenusEditorTree');
        const emptyEl = document.getElementById('pbcMenusEditorEmpty');
        root.innerHTML = '';
        const items = menusPanel.currentMenu.items || [];
        emptyEl.style.display = items.length === 0 ? '' : 'none';
        items.forEach((node, index) => root.appendChild(menusBuildNodeElement(node, [index])));
        setTimeout(() => menusInitSortables(), 0);
    }

    function menusBuildNodeElement(node, path) {
        const depth = path.length;
        const isActive = node.is_active !== false;
        const pathStr = JSON.stringify(path);

        const li = document.createElement('li');
        li.className = 'pbc-menu-node';
        li.dataset.path = pathStr;

        const row = document.createElement('div');
        row.className = 'pbc-menu-node-row';
        row.innerHTML = '<span class="pbc-menu-node-handle" title="جابجایی">⠿</span>'
            + '<span class="pbc-menu-node-dot' + (isActive ? '' : ' is-inactive') + '"></span>'
            + '<span class="pbc-menu-node-info">' + menusEscapeHtml(node.label) + '<small>' + menusEscapeHtml(node.url || '') + '</small>'
            + (node.target === '_blank' ? ' <small>(تب جدید)</small>' : '') + '</span>';

        // طبق درخواست صریح کاربر: آیکون به‌جای متن (جای کمتری اشغال کنه
        // تا اسم/محتوای آیتم بهتر خونده بشه) — title هرکدوم متن کامل
        // عمل رو نگه می‌داره (همون قانون همیشگی «ثابت بودن دکمه‌ها»).
        // هر ۴ آیکون داخل یک wrapper مستقل با gap کوچیک‌تر از خودِ ردیف
        // قرار می‌گیرن (نه مستقیم توی row) — چون ردیف اصلی gap:8px داره،
        // بدون این wrapper فاصله‌ی بین خودِ آیکون‌ها هم برابر فاصله‌ی
        // handle/dot/info می‌شد؛ کاربر صریح خواست فقط آیکون‌ها به هم
        // نزدیک‌تر بشن (حذف سمت چپ سرجاش بمونه، بقیه بهش نزدیک بشن) تا
        // فضای بیشتری برای اسم/محتوای آیتم آزاد بشه.
        const actionsWrap = document.createElement('div');
        actionsWrap.className = 'pbc-menu-node-actions';

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button'; toggleBtn.className = 'pbc-menu-node-btn';
        toggleBtn.title = isActive ? 'غیرفعال کردن' : 'فعال کردن';
        toggleBtn.innerHTML = '<i class="ti ti-article-off"></i>';
        toggleBtn.addEventListener('click', () => menusToggleActive(path));
        actionsWrap.appendChild(toggleBtn);

        if (depth < 3) {
            const addChildBtn = document.createElement('button');
            addChildBtn.type = 'button'; addChildBtn.className = 'pbc-menu-node-btn';
            addChildBtn.title = 'افزودن زیرمنو';
            addChildBtn.innerHTML = '<i class="ti ti-menu-3"></i>';
            addChildBtn.addEventListener('click', () => menusOpenPicker(path));
            actionsWrap.appendChild(addChildBtn);
        }

        const editBtn = document.createElement('button');
        editBtn.type = 'button'; editBtn.className = 'pbc-menu-node-btn';
        editBtn.title = 'ویرایش';
        editBtn.innerHTML = '<i class="ti ti-filter-2-edit"></i>';
        editBtn.addEventListener('click', () => menusToggleEditForm(li, path));
        actionsWrap.appendChild(editBtn);

        const delBtn = document.createElement('button');
        delBtn.type = 'button'; delBtn.className = 'pbc-menu-node-btn is-danger';
        delBtn.title = 'حذف';
        delBtn.innerHTML = '<i class="ti ti-square-x"></i>';
        delBtn.addEventListener('click', () => menusDeleteNode(path));
        actionsWrap.appendChild(delBtn);

        row.appendChild(actionsWrap);

        li.appendChild(row);

        if (depth < 3) {
            const childUl = document.createElement('ul');
            childUl.className = 'pbc-menu-children';
            childUl.dataset.parentPath = pathStr;
            childUl.dataset.depth = String(depth + 1);
            (node.children || []).forEach((child, idx) => childUl.appendChild(menusBuildNodeElement(child, [...path, idx])));
            li.appendChild(childUl);
        }

        return li;
    }

    function menusToggleEditForm(li, path) {
        const existing = li.querySelector(':scope > .pbc-menu-edit-form');
        if (existing) { existing.remove(); menusPanel.editingPath = null; return; }
        li.querySelectorAll('.pbc-menu-edit-form').forEach(f => f.remove());
        const node = menusGetNodeByPath(path);
        menusPanel.editingPath = path;

        const form = document.createElement('div');
        form.className = 'pbc-menu-edit-form';
        form.innerHTML = '<input type="text" class="pb-input" data-field="label" maxlength="255" placeholder="برچسب" value="' + menusEscapeHtml(node.label) + '">'
            + '<input type="text" class="pb-input" dir="ltr" data-field="url" maxlength="500" placeholder="آدرس URL" value="' + menusEscapeHtml(node.url || '') + '">'
            + (menusPanel.advanced.target
                ? '<select class="pbc-select" data-field="target"><option value="_self"' + (node.target !== '_blank' ? ' selected' : '') + '>همان تب</option><option value="_blank"' + (node.target === '_blank' ? ' selected' : '') + '>تب جدید</option></select>'
                : '')
            + (menusPanel.advanced.titleAttr ? '<input type="text" class="pb-input" data-field="title_attr" maxlength="255" placeholder="صفت عنوان (title — در هاور لینک دیده می‌شود)" value="' + menusEscapeHtml(node.title_attr || '') + '">' : '')
            + (menusPanel.advanced.cssClass ? '<input type="text" class="pb-input" dir="ltr" data-field="css_class" maxlength="150" placeholder="کلاس CSS (روی لینک این آیتم اضافه می‌شود)" value="' + menusEscapeHtml(node.css_class || '') + '">' : '')
            // «آیکون»/«زیرنویس» خودِ آیتم (هر سطح) — رندر: bs_menu_label_html(); هر دو طبق «قانون تک‌خطی»
            + '<div class="pbc-field-label" style="margin:0"><span>آیکون</span><span style="display:flex;align-items:center;gap:6px">'
            + '<i data-menu-icon-preview class="' + menusEscapeHtml(node.icon || '') + '" style="font-size:16px;min-width:16px"></i>'
            + '<input type="hidden" data-field="icon" value="' + menusEscapeHtml(node.icon || '') + '">'
            + '<button type="button" class="pbc-btn-small" data-action="pick-icon">انتخاب</button>'
            + '<button type="button" class="pbc-btn-small" data-action="clear-icon" title="حذف آیکون"><i class="fa-solid fa-xmark"></i></button></span></div>'
            + '<div class="pbc-field-label" style="margin:0"><span>زیرنویس</span><input type="text" class="pb-input" data-field="subtitle" maxlength="100" style="flex:1;margin-right:10px" placeholder="اختیاری" value="' + menusEscapeHtml(node.subtitle || '') + '"></div>'
            + megaEditFieldsHtml(node, path.length)
            + '<div style="display:flex;gap:8px"><button type="button" class="pbc-btn-small" data-action="save">ذخیره</button><button type="button" class="pbc-btn-small" data-action="cancel">انصراف</button></div>';

        form.querySelector('[data-action="save"]').addEventListener('click', () => {
            node.label = form.querySelector('[data-field="label"]').value.trim() || node.label;
            node.url = form.querySelector('[data-field="url"]').value.trim() || null;
            const targetField = form.querySelector('[data-field="target"]');
            if (targetField) node.target = targetField.value;
            const titleAttrField = form.querySelector('[data-field="title_attr"]');
            if (titleAttrField) { const v = titleAttrField.value.trim(); if (v) node.title_attr = v; else delete node.title_attr; }
            const cssClassField = form.querySelector('[data-field="css_class"]');
            if (cssClassField) { const v = cssClassField.value.trim(); if (v) node.css_class = v; else delete node.css_class; }
            const iconVal = form.querySelector('[data-field="icon"]').value.trim();
            const subVal = form.querySelector('[data-field="subtitle"]').value.trim();
            if (iconVal) node.icon = iconVal; else delete node.icon;
            if (subVal) node.subtitle = subVal; else delete node.subtitle;
            applyMegaEditFields(form, node);
            menusRenderTree();
            menusPersist();
        });
        const setMenuIcon = cls => {
            form.querySelector('[data-field="icon"]').value = cls;
            form.querySelector('[data-menu-icon-preview]').className = cls;
        };
        form.querySelector('[data-action="pick-icon"]').addEventListener('click', () => openIconPicker(setMenuIcon));
        form.querySelector('[data-action="clear-icon"]').addEventListener('click', () => setMenuIcon(''));
        form.querySelector('[data-action="cancel"]').addEventListener('click', () => { menusPanel.editingPath = null; menusRenderTree(); });
        bindMegaEditFields(form);

        li.appendChild(form);
    }

    function menusToggleActive(path) {
        const node = menusGetNodeByPath(path);
        node.is_active = node.is_active === false;
        menusRenderTree();
        menusPersist();
    }

    function menusDeleteNode(path) {
        if (!confirm('این آیتم (و زیرمنوهایش) حذف شود؟')) return;
        const parentPath = path.slice(0, -1);
        const arr = menusArrayFor(parentPath);
        arr.splice(path[path.length - 1], 1);
        menusRenderTree();
        menusPersist();
    }

    function menusInitSortables() {
        menusPanel.sortables.forEach(s => s.destroy());
        menusPanel.sortables = [];
        const tree = document.getElementById('pbcMenusEditorTree');
        const lists = [tree, ...tree.querySelectorAll('.pbc-menu-children')];
        lists.forEach(ul => {
            menusPanel.sortables.push(Sortable.create(ul, {
                group: 'pbc-menu-items',
                handle: '.pbc-menu-node-handle',
                animation: 150,
                forceFallback: true,
                fallbackTolerance: 3,
                onMove: (evt) => menusHandleMove(evt),
                onEnd: (evt) => menusHandleEnd(evt),
            }));
        });
    }
    function menusHandleMove(evt) {
        const toDepth = parseInt(evt.to.dataset.depth || '1', 10);
        if (toDepth > 3) return false;
        if (toDepth === 3 && evt.dragged?.dataset?.path) {
            const draggedNode = menusGetNodeByPath(JSON.parse(evt.dragged.dataset.path));
            if (draggedNode?.children?.length > 0) return false;
        }
        return true;
    }
    function menusHandleEnd(evt) {
        const fromPath = JSON.parse(evt.from.dataset.parentPath || '[]');
        const toPath = JSON.parse(evt.to.dataset.parentPath || '[]');
        const fromArr = menusArrayFor(fromPath);
        const toArr = menusArrayFor(toPath);
        const [moved] = fromArr.splice(evt.oldIndex, 1);
        toArr.splice(evt.newIndex, 0, moved);
        menusRenderTree();
        menusPersist();
    }

    async function menusPersist() {
        const savingEl = document.getElementById('pbcMenusEditorSaving');
        savingEl.style.display = '';
        const { ok, data } = await menusApiFetch(window.pbcMenusItemsUpdateUrlTemplate.replace('__ID__', menusPanel.currentMenu.id), {
            method: 'PUT',
            body: JSON.stringify({ items: menusPanel.currentMenu.items }),
        });
        if (!ok || !data.success) {
            alert('ذخیره‌سازی با خطا مواجه شد.' + (menusApiErrorMessage(data, '') ? '\n' + menusApiErrorMessage(data, '') : ''));
        } else {
            menusPanel.currentMenu.items = data.items;
            // منوها مستقیم در DB ذخیره می‌شن (نه پیش‌نویس) ⇒ پیش‌نمایش رو تازه کن تا تغییر همون لحظه دیده بشه؛
            // پیش‌نویس بقیه‌ی بخش‌ها با resend بلوک iframe load حفظ می‌شه
            if (iframe && iframe.contentWindow) iframe.contentWindow.location.reload();
        }
        savingEl.style.display = 'none';
        await menusLoadPanelData();
    }

    // فیلتر سمت-کلاینتِ لیست‌های آماده (دسته‌ها/برچسب‌ها/دسته‌بندی
    // محصولات/برچسب‌های محصولات/پیوندهای میانبر) — این‌ها بر خلاف
    // برگه‌ها/نوشته‌ها/محصولات، از اول کامل و بدون serversearch لود
    // می‌شن، پس «جستجو» یعنی فیلتر ردیف‌های همون DOM موجود، نه fetch
    // جدید. وضعیت چک‌باکس‌ها (Set های انتخاب) دست‌نخورده می‌مونه چون
    // فقط نمایش (`display`) عوض می‌شه، نه دیتا.
    function menusFilterCheckRows(listId, query) {
        const q = (query || '').trim();
        document.querySelectorAll('#' + listId + ' .pbc-menu-picker-check-row').forEach(row => {
            const text = row.querySelector('span').textContent;
            row.style.display = (q === '' || text.includes(q)) ? '' : 'none';
        });
    }
    [
        ['pbcMenuPickerCategoriesSearch', 'pbcMenuPickerCategoriesSearchBtn', 'pbcMenuPickerCategoriesList'],
        ['pbcMenuPickerTagsSearch', 'pbcMenuPickerTagsSearchBtn', 'pbcMenuPickerTagsList'],
        ['pbcMenuPickerProductCategoriesSearch', 'pbcMenuPickerProductCategoriesSearchBtn', 'pbcMenuPickerProductCategoriesList'],
        ['pbcMenuPickerProductTagsSearch', 'pbcMenuPickerProductTagsSearchBtn', 'pbcMenuPickerProductTagsList'],
        ['pbcMenuPickerRoutesSearch', 'pbcMenuPickerRoutesSearchBtn', 'pbcMenuPickerRoutesList'],
    ].forEach(([inputId, btnId, listId]) => {
        const input = document.getElementById(inputId);
        input.addEventListener('input', () => menusFilterCheckRows(listId, input.value));
        document.getElementById(btnId).addEventListener('click', () => menusFilterCheckRows(listId, input.value));
    });

    /* ───────────── پاپ‌آپ «افزودن موارد» ───────────── */
    let menusPickerParentPath = [];
    function menusOpenPicker(parentPath) {
        menusPickerParentPath = parentPath || [];
        menusPanel.pickerPagesSelected.clear();
        menusPanel.pickerPostsSelected.clear();
        menusPanel.pickerProductsSelected.clear();
        menusPanel.pickerCategoriesSelected.clear();
        menusPanel.pickerTagsSelected.clear();
        menusPanel.pickerProductCategoriesSelected.clear();
        menusPanel.pickerProductTagsSelected.clear();
        menusPanel.pickerRoutesSelected.clear();
        document.getElementById('pbcMenuPickerCustomLabel').value = '';
        document.getElementById('pbcMenuPickerCustomUrl').value = '';
        document.getElementById('pbcMenuPickerGroupSearch').value = '';
        menusApplyPickerGroupFilter('');
        ['pbcMenuPickerPagesSearch', 'pbcMenuPickerPostsSearch', 'pbcMenuPickerProductsSearch',
         'pbcMenuPickerCategoriesSearch', 'pbcMenuPickerTagsSearch', 'pbcMenuPickerProductCategoriesSearch',
         'pbcMenuPickerProductTagsSearch', 'pbcMenuPickerRoutesSearch'].forEach(id => {
            document.getElementById(id).value = '';
        });
        menusRenderPickerCategories();
        menusRenderPickerTags();
        menusRenderPickerProductCategories();
        menusRenderPickerProductTags();
        menusRenderPickerRoutes();
        menusSearchPickerPages('');
        menusSearchPickerPosts('');
        menusSearchPickerProducts('');
        document.getElementById('pbcMenuPickerOverlay').classList.add('is-open');
    }
    document.getElementById('pbcMenusEditorAddItemsBtn').addEventListener('click', () => menusOpenPicker([]));
    document.getElementById('pbcMenuPickerClose').addEventListener('click', () => {
        document.getElementById('pbcMenuPickerOverlay').classList.remove('is-open');
    });
    // طبق قانون دائمی این پنل: فقط یک آکاردئون می‌تونه باز بمونه —
    // کلیک روی هرکدوم، همه‌ی بقیه رو می‌بنده، بعد اگه خودش قبلاً بسته
    // بود بازش می‌کنه (کلیک دوباره روی همون یکی که بازه، می‌بندتش).
    document.querySelectorAll('.pbc-menu-picker-accordion-head').forEach(head => {
        head.addEventListener('click', () => {
            const body = document.getElementById('pbcMenuPicker' + head.dataset.pickerSection.charAt(0).toUpperCase() + head.dataset.pickerSection.slice(1) + 'Body');
            const wasOpen = body.classList.contains('is-open');
            document.querySelectorAll('.pbc-menu-picker-accordion-body').forEach(b => b.classList.remove('is-open'));
            if (!wasOpen) body.classList.add('is-open');
        });
    });
    // جستجوی سراسریِ گروه‌ها — عیناً همون الگوی جستجوی «پنل لیست
    // المان‌ها»ی آرت‌منتور (فیلتر روی عنوان گروه‌ها، نه یک جستجوی
    // متقاطع همه‌ی محتوا).
    function menusApplyPickerGroupFilter(query) {
        const q = (query || '').trim();
        const heads = Array.from(document.querySelectorAll('[data-picker-group]'));
        let anyVisible = false;
        heads.forEach(head => {
            const body = document.getElementById('pbcMenuPicker' + head.dataset.pickerSection.charAt(0).toUpperCase() + head.dataset.pickerSection.slice(1) + 'Body');
            const matches = q === '' || head.textContent.includes(q);
            head.style.display = matches ? '' : 'none';
            if (body) body.style.display = matches ? '' : 'none';
            if (matches) anyVisible = true;
        });
        document.getElementById('pbcMenuPickerGroupEmpty').style.display = anyVisible ? 'none' : '';
    }
    document.getElementById('pbcMenuPickerGroupSearch').addEventListener('input', function () {
        menusApplyPickerGroupFilter(this.value);
    });

    function menusAddNodesToTree(nodes) {
        if (nodes.length === 0) return;
        const arr = menusArrayFor(menusPickerParentPath);
        nodes.forEach(n => arr.push({ label: n.label, url: n.url, target: '_self', is_active: true, children: [] }));
        menusRenderTree();
        menusPersist();
        document.getElementById('pbcMenuPickerOverlay').classList.remove('is-open');
    }

    document.getElementById('pbcMenuPickerCustomAdd').addEventListener('click', () => {
        const label = document.getElementById('pbcMenuPickerCustomLabel').value.trim();
        const url = document.getElementById('pbcMenuPickerCustomUrl').value.trim();
        if (!label) { alert('عنوان را وارد کنید.'); return; }
        menusAddNodesToTree([{ label, url: url || null }]);
    });

    let menusPickerPagesTimer = null;
    document.getElementById('pbcMenuPickerPagesSearch').addEventListener('input', function () {
        clearTimeout(menusPickerPagesTimer);
        const q = this.value;
        menusPickerPagesTimer = setTimeout(() => menusSearchPickerPages(q), 250);
    });
    // دکمه‌ی جستجو — طبق درخواست صریح کاربر، همیشه کنار باکس متنی هست
    // (یک خط)، جدا از دیبانس خودکار، برای جستجوی فوری با کلیک.
    document.getElementById('pbcMenuPickerPagesSearchBtn').addEventListener('click', () => {
        clearTimeout(menusPickerPagesTimer);
        menusSearchPickerPages(document.getElementById('pbcMenuPickerPagesSearch').value);
    });
    let menusPickerPagesRequestId = 0;
    async function menusSearchPickerPages(q) {
        // 🐛 پاسخ‌های fetch ممکنه به ترتیب ارسال نرسن — بدون این محافظ،
        // یک جستجوی قدیمی‌تر (مثلاً همون q='' اولیه‌ی باز شدن پاپ‌آپ)
        // می‌تونه دیرتر از یک جستجوی جدیدتر برگرده و لیست فیلترشده رو
        // بی‌صدا با نتیجه‌ی قدیمی/کامل بازنویسی کنه.
        const requestId = ++menusPickerPagesRequestId;
        const { data } = await menusApiFetch(window.pbcMenusPagesSearchUrl + '?q=' + encodeURIComponent(q || ''));
        if (requestId !== menusPickerPagesRequestId) return;
        menusPanel.pickerPagesResults = Array.isArray(data) ? data : [];
        menusRenderPickerPages();
    }
    function menusRenderPickerPages() {
        const list = document.getElementById('pbcMenuPickerPagesList');
        if (menusPanel.pickerPagesResults.length === 0) {
            list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">برگه‌ای پیدا نشد.</p>';
            return;
        }
        list.innerHTML = menusPanel.pickerPagesResults.map(p => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(p.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-page-id="' + p.id + '"' + (menusPanel.pickerPagesSelected.has(p.id) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-page-id]').forEach(cb => {
            cb.addEventListener('change', () => {
                const id = +cb.dataset.pageId;
                if (cb.checked) menusPanel.pickerPagesSelected.add(id); else menusPanel.pickerPagesSelected.delete(id);
            });
        });
    }
    document.getElementById('pbcMenuPickerPagesAdd').addEventListener('click', () => {
        const nodes = menusPanel.pickerPagesResults.filter(p => menusPanel.pickerPagesSelected.has(p.id));
        menusAddNodesToTree(nodes);
    });

    // «نوشته‌ها» — عیناً همون الگوی «برگه‌ها» (جستجوی debounce‌شده +
    // sequence-guard در برابر race condition پاسخ‌های fetch).
    let menusPickerPostsTimer = null;
    document.getElementById('pbcMenuPickerPostsSearch').addEventListener('input', function () {
        clearTimeout(menusPickerPostsTimer);
        const q = this.value;
        menusPickerPostsTimer = setTimeout(() => menusSearchPickerPosts(q), 250);
    });
    document.getElementById('pbcMenuPickerPostsSearchBtn').addEventListener('click', () => {
        clearTimeout(menusPickerPostsTimer);
        menusSearchPickerPosts(document.getElementById('pbcMenuPickerPostsSearch').value);
    });
    let menusPickerPostsRequestId = 0;
    async function menusSearchPickerPosts(q) {
        const requestId = ++menusPickerPostsRequestId;
        const { data } = await menusApiFetch(window.pbcMenusPostsSearchUrl + '?q=' + encodeURIComponent(q || ''));
        if (requestId !== menusPickerPostsRequestId) return;
        menusPanel.pickerPostsResults = Array.isArray(data) ? data : [];
        menusRenderPickerPosts();
    }
    function menusRenderPickerPosts() {
        const list = document.getElementById('pbcMenuPickerPostsList');
        if (menusPanel.pickerPostsResults.length === 0) {
            list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">نوشته‌ای پیدا نشد.</p>';
            return;
        }
        list.innerHTML = menusPanel.pickerPostsResults.map(p => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(p.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-post-id="' + p.id + '"' + (menusPanel.pickerPostsSelected.has(p.id) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-post-id]').forEach(cb => {
            cb.addEventListener('change', () => {
                const id = +cb.dataset.postId;
                if (cb.checked) menusPanel.pickerPostsSelected.add(id); else menusPanel.pickerPostsSelected.delete(id);
            });
        });
    }
    document.getElementById('pbcMenuPickerPostsAdd').addEventListener('click', () => {
        const nodes = menusPanel.pickerPostsResults.filter(p => menusPanel.pickerPostsSelected.has(p.id));
        menusAddNodesToTree(nodes);
    });

    // «محصولات» — عیناً همون الگو، از `Modules\Shop\Models\Product` واقعی.
    let menusPickerProductsTimer = null;
    document.getElementById('pbcMenuPickerProductsSearch').addEventListener('input', function () {
        clearTimeout(menusPickerProductsTimer);
        const q = this.value;
        menusPickerProductsTimer = setTimeout(() => menusSearchPickerProducts(q), 250);
    });
    document.getElementById('pbcMenuPickerProductsSearchBtn').addEventListener('click', () => {
        clearTimeout(menusPickerProductsTimer);
        menusSearchPickerProducts(document.getElementById('pbcMenuPickerProductsSearch').value);
    });
    let menusPickerProductsRequestId = 0;
    async function menusSearchPickerProducts(q) {
        const requestId = ++menusPickerProductsRequestId;
        const { data } = await menusApiFetch(window.pbcMenusProductsSearchUrl + '?q=' + encodeURIComponent(q || ''));
        if (requestId !== menusPickerProductsRequestId) return;
        menusPanel.pickerProductsResults = Array.isArray(data) ? data : [];
        menusRenderPickerProducts();
    }
    function menusRenderPickerProducts() {
        const list = document.getElementById('pbcMenuPickerProductsList');
        if (menusPanel.pickerProductsResults.length === 0) {
            list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">محصولی پیدا نشد.</p>';
            return;
        }
        list.innerHTML = menusPanel.pickerProductsResults.map(p => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(p.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-product-id="' + p.id + '"' + (menusPanel.pickerProductsSelected.has(p.id) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-product-id]').forEach(cb => {
            cb.addEventListener('change', () => {
                const id = +cb.dataset.productId;
                if (cb.checked) menusPanel.pickerProductsSelected.add(id); else menusPanel.pickerProductsSelected.delete(id);
            });
        });
    }
    document.getElementById('pbcMenuPickerProductsAdd').addEventListener('click', () => {
        const nodes = menusPanel.pickerProductsResults.filter(p => menusPanel.pickerProductsSelected.has(p.id));
        menusAddNodesToTree(nodes);
    });

    function menusRenderPickerCategories() {
        const list = document.getElementById('pbcMenuPickerCategoriesList');
        const opts = menusPanel.currentMenu.categoryOptions || [];
        if (opts.length === 0) { list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">دسته‌بندی‌ای وجود ندارد.</p>'; return; }
        list.innerHTML = opts.map((o, idx) => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(o.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-cat-idx="' + idx + '"' + (menusPanel.pickerCategoriesSelected.has(idx) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-cat-idx]').forEach(cb => {
            cb.addEventListener('change', () => {
                const idx = +cb.dataset.catIdx;
                if (cb.checked) menusPanel.pickerCategoriesSelected.add(idx); else menusPanel.pickerCategoriesSelected.delete(idx);
            });
        });
    }
    document.getElementById('pbcMenuPickerCategoriesAdd').addEventListener('click', () => {
        const opts = menusPanel.currentMenu.categoryOptions || [];
        const nodes = opts.filter((o, idx) => menusPanel.pickerCategoriesSelected.has(idx));
        menusAddNodesToTree(nodes);
    });

    // «برچسب‌ها» (تگ‌های واقعیِ وبلاگ) — دقیقاً همون الگوی «دسته‌ها».
    function menusRenderPickerTags() {
        const list = document.getElementById('pbcMenuPickerTagsList');
        const opts = menusPanel.currentMenu.tagOptions || [];
        if (opts.length === 0) { list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">برچسبی وجود ندارد.</p>'; return; }
        list.innerHTML = opts.map((o, idx) => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(o.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-tag-idx="' + idx + '"' + (menusPanel.pickerTagsSelected.has(idx) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-tag-idx]').forEach(cb => {
            cb.addEventListener('change', () => {
                const idx = +cb.dataset.tagIdx;
                if (cb.checked) menusPanel.pickerTagsSelected.add(idx); else menusPanel.pickerTagsSelected.delete(idx);
            });
        });
    }
    document.getElementById('pbcMenuPickerTagsAdd').addEventListener('click', () => {
        const opts = menusPanel.currentMenu.tagOptions || [];
        const nodes = opts.filter((o, idx) => menusPanel.pickerTagsSelected.has(idx));
        menusAddNodesToTree(nodes);
    });

    // «دسته‌بندی محصولات» — دقیقاً همون الگو، از `ProductCategory` واقعی.
    function menusRenderPickerProductCategories() {
        const list = document.getElementById('pbcMenuPickerProductCategoriesList');
        const opts = menusPanel.currentMenu.productCategoryOptions || [];
        if (opts.length === 0) { list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">دسته‌بندی محصولی وجود ندارد.</p>'; return; }
        list.innerHTML = opts.map((o, idx) => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(o.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-pcat-idx="' + idx + '"' + (menusPanel.pickerProductCategoriesSelected.has(idx) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-pcat-idx]').forEach(cb => {
            cb.addEventListener('change', () => {
                const idx = +cb.dataset.pcatIdx;
                if (cb.checked) menusPanel.pickerProductCategoriesSelected.add(idx); else menusPanel.pickerProductCategoriesSelected.delete(idx);
            });
        });
    }
    document.getElementById('pbcMenuPickerProductCategoriesAdd').addEventListener('click', () => {
        const opts = menusPanel.currentMenu.productCategoryOptions || [];
        const nodes = opts.filter((o, idx) => menusPanel.pickerProductCategoriesSelected.has(idx));
        menusAddNodesToTree(nodes);
    });

    // «برچسب‌های محصولات» — دقیقاً همون الگو، از `ProductTag` واقعی.
    // ⚠️ لینک این آیتم‌ها (طبق محدودیت واقعی مستندشده در کنترلر) به
    // صفحه‌ی عمومیِ فروشگاه اشاره می‌کنه، نه یک آرشیو فیلترشده — چون
    // هیچ route ای برای فیلتر محصولات بر اساس برچسب وجود نداره.
    function menusRenderPickerProductTags() {
        const list = document.getElementById('pbcMenuPickerProductTagsList');
        const opts = menusPanel.currentMenu.productTagOptions || [];
        if (opts.length === 0) { list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">برچسب محصولی وجود ندارد.</p>'; return; }
        list.innerHTML = opts.map((o, idx) => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(o.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-ptag-idx="' + idx + '"' + (menusPanel.pickerProductTagsSelected.has(idx) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-ptag-idx]').forEach(cb => {
            cb.addEventListener('change', () => {
                const idx = +cb.dataset.ptagIdx;
                if (cb.checked) menusPanel.pickerProductTagsSelected.add(idx); else menusPanel.pickerProductTagsSelected.delete(idx);
            });
        });
    }
    document.getElementById('pbcMenuPickerProductTagsAdd').addEventListener('click', () => {
        const opts = menusPanel.currentMenu.productTagOptions || [];
        const nodes = opts.filter((o, idx) => menusPanel.pickerProductTagsSelected.has(idx));
        menusAddNodesToTree(nodes);
    });

    function menusRenderPickerRoutes() {
        const list = document.getElementById('pbcMenuPickerRoutesList');
        const opts = menusPanel.currentMenu.routeOptions || [];
        if (opts.length === 0) { list.innerHTML = '<p style="font-size:11.5px;color:#6b7684;padding:6px 0">روتی در دسترس نیست.</p>'; return; }
        list.innerHTML = opts.map((o, idx) => (
            '<label class="pbc-menu-picker-check-row"><span>' + menusEscapeHtml(o.label) + '</span>'
            + '<input type="checkbox" class="pbc-checkbox" data-route-idx="' + idx + '"' + (menusPanel.pickerRoutesSelected.has(idx) ? ' checked' : '') + '></label>'
        )).join('');
        list.querySelectorAll('[data-route-idx]').forEach(cb => {
            cb.addEventListener('change', () => {
                const idx = +cb.dataset.routeIdx;
                if (cb.checked) menusPanel.pickerRoutesSelected.add(idx); else menusPanel.pickerRoutesSelected.delete(idx);
            });
        });
    }
    document.getElementById('pbcMenuPickerRoutesAdd').addEventListener('click', () => {
        const opts = menusPanel.currentMenu.routeOptions || [];
        const nodes = opts.filter((o, idx) => menusPanel.pickerRoutesSelected.has(idx)).map(o => ({ label: o.label, url: o.url }));
        menusAddNodesToTree(nodes);
    });

    // بارگذاری اولیه‌ی لیست فهرست‌ها — همون لحظه‌ی لود صفحه (نه فقط موقع
    // ناوبری)، چون این پنل هیچ داده‌ی server-render شده‌ای نداره.
    menusLoadPanelData();
    // «نمایش خصوصیات پیشرفته فهرست» یک تنظیم سراسری/مشترکه (نه مخصوص یک
    // فهرست خاص) — چرخ‌دنده‌ش الان روی صفحه‌ی اول «فهرست‌ها» نشسته، پس
    // فقط یک‌بار همین‌جا رندر می‌شه، نه هر بار که یک فهرست خاص باز می‌شه.
    menusRenderAdvancedToggles();

    // 🐛 menusApiFetch/menusApiErrorMessage هم (عیناً مثل menusEscapeHtml
    // بالا) باید در دسترس بخش «ابزارک‌ها» باشن — ازشون برای هر عملیات
    // AJAX واقعی (بارگذاری zoneها، افزودن/کپی/حذف/ذخیره‌ی ابزارک) استفاده
    // می‌کنه؛ قبلاً فقط menusEscapeHtml export شده بود، این دو تا از قلم
    // افتاده بودن — یعنی هر فراخوانی AJAX ابزارک‌ها با
    // «menusApiFetch is not defined» می‌شکست.
    return { menusApiFetch, menusApiErrorMessage };
}
