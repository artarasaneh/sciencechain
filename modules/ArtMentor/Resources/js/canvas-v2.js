// ═══ کانواس آرت‌منتور (نسخه‌ی ۲) — سمت ویرایشگر ════════════════════════════════
// قاعده‌ی کاربر (۲۰۲۶-۱۲-۰۸): «هیچ تفاوتی بین صفحه‌ی ویرایشگر و صفحه‌ی منتشرشده نباید
// باشد؛ تنها فرق، خودِ ابزار ویرایشگر است.»
//
// کانواس قدیمی (#pb-canvas) یک div داخل صفحه‌ی ادمین بود با رندرر JS جدا
// (renderWidgetHTML + قالب‌های container-node) ⇒ CSS قالب در آن نبود، @media هرگز اجرا
// نمی‌شد و هر ویجت دو پیاده‌سازی داشت. کانواس جدید یک iframe از خودِ صفحه‌ی منتشرشده
// است (PageBuilderController::canvasFrame) و هر بخش را همان PageRenderer سایت می‌سازد
// (canvasRender). این mixin فقط:
//   - با هر تغییر config، بخش‌های عوض‌شده را (یک درخواست در پرواز، بقیه جمع می‌شوند)
//     از سرور می‌گیرد و به iframe می‌دهد؛
//   - عرض iframe را با دستگاه فعال یکی می‌کند (تبلت/موبایل = عرض واقعی ⇒ @media واقعی)؛
//   - پل (window.pbCanvasBridge) برای انتخاب/منوی راست‌کلیک/حذف/افزودن/میان‌بر کیبورد.
// پیش‌فرض برگه‌ها از فاز د؛ برگشت: ?canvas=v1 یا دکمه‌ی نوار بالا (localStorage pbCanvasMode).

/**
 * state + متدهایی که در شیء Alpine ویرایشگر (pageBuilder) پخش می‌شوند.
 * @returns {object}
 */
export function canvasV2Mixin() {
    return {
        canvasV2: window.PB_CANVAS_V2 === true,
        canvasV2Available: !!window.PB_CANVAS_FRAME_URL,
        canvasFrameUrl: window.PB_CANVAS_FRAME_URL || '',
        canvasRenderMs: null,
        canvasDropLine: null,
        _canvasRendered: {},
        _canvasOrder: [],
        _canvasBusy: false,
        _canvasAgain: false,
        _canvasTimer: null,
        _canvasIndex: null,
        _canvasAvail: 0,
        _canvasInsertBefore: null,
        _canvasBridgeObj: null,

        /** راه‌اندازی (از init() ویرایشگر، فقط در حالت نسخه‌ی ۲). */
        _initCanvasV2() {
            window.pbCanvasBridge = this._canvasBridge();
            this.$watch('config', () => {
                this._canvasIndex = null;
                this._canvasPlaceInserted();
                clearTimeout(this._canvasTimer);
                this._canvasTimer = setTimeout(() => this._canvasSync(), 60);
            });
            this.$watch('selected', (v) => this._canvasAgent()?.select(v ? v.id : null));
            // انتخاب‌گر ساختار کانتینر تازه (همان activeStructurePickerId کانواس قدیمی)
            this.$watch('activeStructurePickerId', () => { this._canvasIndex = null; this._canvasAgent()?.refresh(); });
            this._canvasPickerLoop();
            this.$watch('chooser.open', (open) => { if (!open) setTimeout(() => { this._canvasInsertBefore = null; }, 0); });
            const wrap = document.getElementById('pb-canvas-wrap');
            if (wrap) {
                const measure = () => { this._canvasAvail = wrap.clientWidth; };
                measure();
                new ResizeObserver(measure).observe(wrap);
            }
        },

        /**
         * دکمه‌ی «+» بخش (افزودن کانتینر قبل): کانتینرِ تازه‌ی انتخاب‌گر ساختار سراسری را از
         * ته صفحه به قبل از بخش هدف می‌برد.
         */
        _canvasPlaceInserted() {
            const ib = this._canvasInsertBefore;
            const list = this.config.containers;
            if (!ib || list.length !== ib.count + 1) return;
            this._canvasInsertBefore = null;
            const added = list[list.length - 1];
            const at = list.findIndex((c) => c.id === ib.id);
            if (at < 0 || added.id === ib.id) return;
            list.splice(list.length - 1, 1);
            list.splice(at, 0, added);
            this.saveHistory('کانتینر افزوده‌شده');
        },

        /**
         * کانتینری که انتخاب‌گر ساختارش باز است (برای نسخه‌ی شناور روی iframe).
         * @returns {object[]} صفر یا یک گره — برای x-for (تا partial همان متغیر node را ببیند)
         */
        canvasPickerNodes() {
            const id = this.activeStructurePickerId;
            const node = id ? this.findContainer(id) : null;
            return node ? [node] : [];
        },

        /**
         * جای انتخاب‌گر ساختار شناور را هر فریم با کادر واقعی کانتینر در iframe یکی می‌کند
         * و ارتفاعش را به iframe می‌گوید تا همان‌قدر جا در صفحه باز شود.
         */
        _canvasPickerLoop() {
            let lastH = -1;
            const tick = () => {
                const el = document.getElementById('pb-canvas-picker');
                const f = document.getElementById('pb-canvas-frame');
                const wrap = document.getElementById('pb-canvas-wrap');
                const agent = this._canvasAgent();
                const id = agent && this._canvasBridgeObj ? this._canvasBridgeObj.pickerId() : null;
                const r = id ? agent.rectOf(id) : null;
                if (el && f && wrap && r) {
                    const fr = f.getBoundingClientRect();
                    const wr = wrap.getBoundingClientRect();
                    const s = f.offsetWidth ? fr.width / f.offsetWidth : 1;
                    el.style.display = 'block';
                    el.style.left = (fr.left - wr.left + wrap.scrollLeft + r.left * s) + 'px';
                    el.style.top = (fr.top - wr.top + wrap.scrollTop + r.top * s) + 'px';
                    el.style.width = (r.width * s) + 'px';
                    const h = Math.ceil(el.offsetHeight / s);
                    if (h !== lastH && h > 0) { lastH = h; agent.pickerHeight(h); }
                } else if (el) {
                    el.style.display = 'none';
                }
                requestAnimationFrame(tick);
            };
            requestAnimationFrame(tick);
        },

        /** @returns {object|null} API داخل iframe (canvas-frame.js) */
        _canvasAgent() {
            const f = document.getElementById('pb-canvas-frame');
            return (f && f.contentWindow && f.contentWindow.pbCanvasAgent) || null;
        },

        /**
         * عرض iframe: تبلت/موبایل دقیقاً عرض breakpoint (همان مرزهای @media رندرر PHP)؛
         * دسکتاپ کل فضای موجود — اگر کمتر از مرز تبلت باشد، iframe با عرض دسکتاپی رندر و
         * کوچک‌نمایی می‌شود تا @media تبلت به‌اشتباه روی «دسکتاپ» اعمال نشود.
         * @returns {string}
         */
        canvasFrameStyle() {
            const bp = this.activeBreakpoint;
            const avail = this._canvasAvail || 0;
            let w;
            if (bp === 'tablet') w = this.CANVAS_BREAKPOINTS.tablet;
            else if (bp === 'mobile') w = this.CANVAS_BREAKPOINTS.mobile;
            else w = Math.max(avail, this.CANVAS_BREAKPOINTS.tablet + 1);
            const scale = avail && w > avail ? avail / w : 1;
            const h = scale < 1 ? `calc(${(100 / scale).toFixed(3)}%)` : '100%';
            return `display:block;border:0;background:#fff;width:${w}px;height:${h};margin:0 auto;`
                + (scale < 1 ? `transform:scale(${scale.toFixed(4)});transform-origin:top center;margin-left:${((avail - w) / 2).toFixed(1)}px;` : '');
        },

        /** سوییچ کانواس قدیمی/جدید (بعد از ذخیره، با بارگذاری دوباره). */
        async toggleCanvasMode() {
            const next = this.canvasV2 ? 'v1' : 'v2';
            if (this.isDirty) await this.save();
            try { localStorage.setItem('pbCanvasMode', next); } catch (e) { /* حالت خصوصی */ }
            const url = new URL(window.location.href);
            url.searchParams.set('canvas', next);
            window.location.href = url.toString();
        },

        /**
         * فهرست id ⇒ {type, depth, parent, index, empty, label, height, loop, picker} برای لایه‌ی iframe.
         * height = عمق زیردرخت (برای سقف تودرتویی هنگام جابه‌جایی)؛ loop = شبکه/چرخ‌وفلک
         * حلقه (فرزند دستی نمی‌پذیرد، «خالی» یعنی بدون الگو)؛ picker = انتخاب‌گر ساختارش باز است.
         * @returns {Map<string, object>}
         */
        _canvasNodeIndex() {
            if (this._canvasIndex) return this._canvasIndex;
            const map = new Map();
            const walk = (list, depth, parent) => (list || []).reduce((max, n, i) => {
                const kids = n.children || [];
                const ct = n.type !== 'widget' && n.layout ? n.layout.containerType : null;
                const isLoop = ct === 'loop-grid' || ct === 'loop-carousel';
                const lg = n.loopGrid || {};
                const info = {
                    type: n.type, depth, parent, index: i,
                    empty: n.type !== 'widget' && (isLoop ? !lg.templatePageId : !kids.length),
                    label: n.type === 'widget' ? this.widgetLabel(n) : '',
                    loop: isLoop ? { kind: ct, templatePageId: lg.templatePageId || null, templateName: lg.templateName || '' } : null,
                    picker: n.type !== 'widget' && !isLoop && !kids.length && !n.structurePickerDismissed && n.id === this.activeStructurePickerId,
                    height: 0,
                };
                map.set(n.id, info);
                if (kids.length) info.height = walk(kids, depth + 1, n.id) + 1;
                return Math.max(max, info.height);
            }, 0);
            walk(this.config.containers, 0, null);
            this._canvasIndex = map;
            return map;
        },

        /**
         * همگام‌سازی iframe با config: فقط بخش‌های عوض‌شده رندر می‌شوند؛ هم‌زمان فقط یک
         * درخواست در پرواز است و تغییرات وسط آن در دور بعد جمع می‌شوند.
         * @param {boolean} force  همه‌ی بخش‌ها (بار اول / بارگذاری دوباره‌ی iframe)
         */
        async _canvasSync(force = false) {
            const agent = this._canvasAgent();
            if (!agent || !window.PB_CANVAS_RENDER_URL) return;
            if (this._canvasBusy) { this._canvasAgain = true; return; }

            const containers = JSON.parse(JSON.stringify(this.config.containers));
            const order = containers.map((c) => c.id);
            const json = {};
            const changed = [];
            containers.forEach((c) => {
                json[c.id] = JSON.stringify(c);
                if (force || this._canvasRendered[c.id] !== json[c.id]) changed.push(c.id);
            });
            if (!changed.length) {
                if (order.join('|') !== this._canvasOrder.join('|')) { agent.order(order); this._canvasOrder = order; }
                return;
            }

            this._canvasBusy = true;
            try {
                const res = await fetch(window.PB_CANVAS_RENDER_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ containers, sections: changed }),
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                (this._canvasAgent() || agent).apply(data, order);
                changed.forEach((id) => { this._canvasRendered[id] = json[id]; });
                Object.keys(this._canvasRendered).forEach((id) => { if (!(id in json)) delete this._canvasRendered[id]; });
                this._canvasOrder = order;
                this.canvasRenderMs = data.ms ?? null;
                (this._canvasAgent() || agent).select(this.selected ? this.selected.id : null);
            } catch (e) {
                console.error('[pb-canvas] render failed', e);
                this.showToast('پیش‌نمایش کانواس به‌روز نشد (' + e.message + ') — تغییرات شما محفوظ است.', 'error');
            } finally {
                this._canvasBusy = false;
                if (this._canvasAgain) { this._canvasAgain = false; this._canvasSync(); }
            }
        },

        /**
         * محل افزودن یک ویجت که از پنل المان‌ها روی iframe رها شده.
         * @param {string} type
         * @param {string|null} parentId  null ⇒ یک بخش تازه در انتها
         * @param {number|null} index
         */
        _canvasDropWidget(type, parentId, index) {
            if (!type) return;
            const openEdit = () => { if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab(); };
            // همان شاخه‌های کانواس قدیمی (pagebuilder.js ‹ initElementPanelDrag ‹ drop)
            if (!this.config.containers.length) {
                if (type === 'grid') { this.addGrid(null); openEdit(); return; }
                if (type === 'loop-grid') { this.addLoopGrid(null); this.$nextTick(openEdit); return; }
                if (type === 'loop-carousel') { this.addLoopCarousel(null); this.$nextTick(openEdit); return; }
                const c = this.buildPresetContainer('c100');
                const column = c.children[0];
                if (type !== 'container') column.children.push(this.defaultWidget(type));
                this.config.containers.push(c);
                this.saveHistory(type === 'container' ? 'کانتینر افزوده‌شده' : this.widgetLabel({ widget: type }) + ' افزوده‌شده');
                this.isDirty = true;
                this.$nextTick(() => this.selectContainer(column.id));
                openEdit();
                return;
            }
            const toRoot = (create) => {
                const before = this.config.containers.length;
                create();
                const list = this.config.containers;
                if (index == null || list.length !== before + 1 || index >= before) return;
                list.splice(index, 0, list.pop());
            };
            if (type === 'container') { parentId ? this.openContainerChooser(parentId) : toRoot(() => this.addContainer(null)); openEdit(); return; }
            if (type === 'grid') { parentId ? this.openGridChooser(parentId) : toRoot(() => this.addGrid(null)); openEdit(); return; }
            if (type === 'loop-grid') { toRoot(() => this.addLoopGrid(parentId)); openEdit(); return; }
            if (type === 'loop-carousel') { toRoot(() => this.addLoopCarousel(parentId)); openEdit(); return; }
            if (!parentId) {
                // ویجت روی فاصله‌ی بین بخش‌ها ⇒ بخش تک‌ستونه‌ی تازه (همان preset «c100» برگه‌ی خالی)
                const c = this.buildPresetContainer('c100');
                c.children[0].children.push(this.defaultWidget(type));
                const list = this.config.containers;
                list.splice(index == null ? list.length : Math.min(index, list.length), 0, c);
                this.saveHistory(this.widgetLabel({ widget: type }) + ' افزوده‌شده');
                this.isDirty = true;
                this.$nextTick(() => this.selectContainer(c.children[0].children[0].id));
                openEdit();
                return;
            }
            this.addWidget(parentId, type, index);
            openEdit();
        },

        /**
         * آیا گره‌ی id می‌تواند زیر parentId برود؟ (نه داخل خودش/نوه‌اش، نه داخل ویجت یا
         * شبکه‌ی حلقه، و نه عمیق‌تر از سقف تودرتویی — همان max_nesting_depth رندرر PHP)
         * @param {string} id
         * @param {string|null} parentId  null ⇒ ریشه (بخش)
         * @returns {boolean}
         */
        _canvasCanMove(id, parentId) {
            const idx = this._canvasNodeIndex();
            const info = idx.get(id);
            if (!info) return false;
            if (!parentId) return true;
            const p = idx.get(parentId);
            if (!p || p.type === 'widget' || p.loop) return false;
            for (let cur = parentId; cur; cur = (idx.get(cur) || {}).parent) if (cur === id) return false;
            const max = Number(window.PB_MAX_NESTING_DEPTH ?? 10);
            return p.depth + 1 + info.height <= max;
        },

        /**
         * جابه‌جایی یک گره (کشیدن در کانواس). index در فهرست مقصد *بدون* خودِ گره حساب شده
         * (canvas-frame.js ‹ slotIn). ویجتی که روی ریشه رها شود داخل یک کانتینر تازه می‌رود
         * (ریشه فقط کانتینر می‌پذیرد).
         * @param {string} id
         * @param {string|null} parentId
         * @param {number} index
         */
        _canvasMoveNode(id, parentId, index) {
            if (!this._canvasCanMove(id, parentId)) return;
            const info = this._canvasNodeIndex().get(id);
            const src = info.parent ? (this.findContainer(info.parent) || {}).children : this.config.containers;
            const from = src ? src.findIndex((n) => n.id === id) : -1;
            if (from < 0) return;
            if ((info.parent || null) === (parentId || null) && from === index) return;
            const dst = parentId ? (this.findContainer(parentId) || {}).children : this.config.containers;
            if (!dst) return;
            const [node] = src.splice(from, 1);
            let moved = node;
            if (!parentId && node.type === 'widget') {
                moved = this.defaultContainer();
                moved.structurePickerDismissed = true;
                moved.children.push(node);
            }
            dst.splice(Math.max(0, Math.min(index, dst.length)), 0, moved);
            this.saveHistory('جابجایی');
            this.isDirty = true;
        },

        /**
         * پایان کشیدن دستگیره‌ی عرض: همان layout.width کانواس قدیمی (initResize)، ولی روی
         * دستگاه فعال (setResponsiveField) — در تبلت عرض تبلت عوض می‌شود، نه دسکتاپ.
         * @param {Object<string, number>} widths  id ⇒ درصد
         */
        _canvasResize(widths) {
            let any = false;
            Object.entries(widths || {}).forEach(([id, pct]) => {
                const c = this.findContainer(id);
                if (!c || !c.layout) return;
                this.setResponsiveField(c, 'layout.width', { value: pct, unit: '%' });
                any = true;
            });
            if (!any) return;
            this.saveHistory('کانتینر عرض ویرایش‌شده');
            this.isDirty = true;
        },

        /**
         * پل ویرایشگر برای canvas-frame.js.
         * @returns {object}
         */
        _canvasBridge() {
            const self = this;
            const frameOffset = () => {
                const f = document.getElementById('pb-canvas-frame');
                if (!f) return { x: 0, y: 0, s: 1 };
                const r = f.getBoundingClientRect();
                return { x: r.left, y: r.top, s: f.offsetWidth ? r.width / f.offsetWidth : 1 };
            };
            const closeMenus = () => {
                self.contextMenu.show = false;
                self.widgetContextMenu.show = false;
            };
            const api = {
                ready() { self._canvasRendered = {}; self._canvasOrder = []; self._canvasSync(true); },
                /** @returns {string|null} کانتینری که انتخاب‌گر ساختارش باز است */
                pickerId() {
                    const id = self.activeStructurePickerId;
                    const i = id ? self._canvasNodeIndex().get(id) : null;
                    return i && i.picker ? id : null;
                },
                editLoopTemplate(pageId) { closeMenus(); self.openLoopTemplateEditor(pageId); },
                canMove(id, parentId) { return self._canvasCanMove(id, parentId); },
                moveNode(id, parentId, index) { closeMenus(); self._canvasMoveNode(id, parentId, index); },
                resize(widths) { self._canvasResize(widths); },
                has(id) { return self._canvasNodeIndex().has(id); },
                info(id) { return self._canvasNodeIndex().get(id) || null; },
                select(id) {
                    closeMenus();
                    if (!id) { self.selected = null; return; }
                    if (!self.selected || self.selected.id !== id) self.selectContainer(id);
                },
                settings(id) { closeMenus(); self.openHandleSettings(id); },
                remove(id) { closeMenus(); self.deleteContainer(id); },
                addBefore(id) {
                    // همان انتخاب‌گر ساختار سراسری نوار بالا (کد قفل‌شده دست نخورده)؛ کانتینری که
                    // می‌سازد ته صفحه اضافه می‌شود و _canvasPlaceInserted آن را قبل از این بخش می‌برد.
                    closeMenus();
                    self._canvasInsertBefore = { id, count: self.config.containers.length };
                    self.openContainerChooser();
                },
                addSection() { closeMenus(); self.openContainerChooser(); },
                addWidgetTo(id) {
                    closeMenus();
                    self.selectContainer(id);
                    if (typeof window.pbSwitchTab === 'function') window.pbSwitchTab('elements');
                },
                contextMenu(id, x, y) {
                    const o = frameOffset();
                    const ev = { clientX: o.x + x * o.s, clientY: o.y + y * o.s, preventDefault() {}, stopPropagation() {} };
                    const info = self._canvasNodeIndex().get(id);
                    if (info && info.type === 'widget') self.openWidgetContextMenu(ev, id);
                    else self.openContextMenu(ev, id);
                },
                dropWidget(type, parentId, index) { self._canvasDropWidget(type, parentId, index); },
                keydown(e) {
                    const ev = new KeyboardEvent('keydown', {
                        key: e.key, code: e.code, ctrlKey: e.ctrlKey, metaKey: e.metaKey, shiftKey: e.shiftKey, altKey: e.altKey,
                        bubbles: true, cancelable: true,
                    });
                    return !document.dispatchEvent(ev);
                },
            };
            this._canvasBridgeObj = api;
            return api;
        },
    };
}
