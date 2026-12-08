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
// سوییچ: ?canvas=v2 یا دکمه‌ی «کانواس جدید» نوار بالا (localStorage pbCanvasMode).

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
         * فهرست id ⇒ {type, depth, parent, empty} برای لایه‌ی iframe.
         * @returns {Map<string, object>}
         */
        _canvasNodeIndex() {
            if (this._canvasIndex) return this._canvasIndex;
            const map = new Map();
            const walk = (list, depth, parent) => (list || []).forEach((n, i) => {
                map.set(n.id, {
                    type: n.type, depth, parent, index: i,
                    empty: n.type !== 'widget' && !(n.children || []).length,
                    label: n.type === 'widget' ? this.widgetLabel(n) : '',
                });
                if (n.children) walk(n.children, depth + 1, n.id);
            });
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
            if (!parentId) {
                this.addContainer();
                const c = this.config.containers[this.config.containers.length - 1];
                this.addWidget(c.id, type);
                return;
            }
            this.addWidget(parentId, type, index);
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
            return {
                ready() { self._canvasRendered = {}; self._canvasOrder = []; self._canvasSync(true); },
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
        },
    };
}
