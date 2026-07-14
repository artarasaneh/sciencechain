import Sortable from 'sortablejs';
import interact from 'interactjs';
import { tsParticles } from 'tsparticles-engine';
import { loadFull } from 'tsparticles';

// Font Awesome 6/7 Free — solid + regular only (no brands, no CDN). This is
// the icon foundation for all builder phases (Phase 1 uses it for the new
// container chooser's close/back buttons). fontawesome.css carries the
// shared icon glyph table; solid.css/regular.css each only add the
// @font-face + family selector for their own weight, so importing brands.css
// would be the only way to pull in the brands font file — we don't.
import '@fortawesome/fontawesome-free/css/fontawesome.css';
import '@fortawesome/fontawesome-free/css/solid.css';
import '@fortawesome/fontawesome-free/css/regular.css';

(async () => { await loadFull(tsParticles); })();

// ── SHAPE DIVIDER PATHS (Part B — file 03) ────────────────────
const SHAPE_DIVIDERS = {
    none: null,
    wave: 'M0,50 C150,100 350,0 500,50 C650,100 850,0 1000,50 L1000,100 L0,100 Z',
    curve: 'M0,100 C250,0 750,0 1000,100 Z',
    drops: 'M0,100 L0,60 Q25,30 50,60 Q75,30 100,60 Q125,30 150,60 Q175,30 200,60 Q225,30 250,60 Q275,30 300,60 Q325,30 350,60 Q375,30 400,60 Q425,30 450,60 Q475,30 500,60 Q525,30 550,60 Q575,30 600,60 Q625,30 650,60 Q675,30 700,60 Q725,30 750,60 Q775,30 800,60 Q825,30 850,60 Q875,30 900,60 Q925,30 950,60 Q975,30 1000,60 L1000,100 Z',
    triangles: 'M0,100 L50,0 L100,100 L150,0 L200,100 L250,0 L300,100 L350,0 L400,100 L450,0 L500,100 L550,0 L600,100 L650,0 L700,100 L750,0 L800,100 L850,0 L900,100 L950,0 L1000,100 Z',
    clouds: 'M0,100 L0,70 Q50,30 100,70 Q150,30 200,70 Q250,30 300,70 Q350,30 400,70 Q450,30 500,70 Q550,30 600,70 Q650,30 700,70 Q750,30 800,70 Q850,30 900,70 Q950,30 1000,70 L1000,100 Z',
    mountains: 'M0,100 L0,80 L100,20 L200,65 L300,10 L400,55 L500,25 L600,70 L700,15 L800,50 L900,30 L1000,60 L1000,100 Z',
    split: 'M0,0 L1000,100 L0,100 Z',
    tilt: 'M0,100 L1000,0 L1000,100 Z',
    arrow: 'M0,0 L500,100 L1000,0 Z',
    pyramids: 'M0,100 L125,0 L250,100 L375,0 L500,100 L625,0 L750,100 L875,0 L1000,100 Z',
    'waves-pattern': 'M0,70 C200,100 400,40 600,70 C800,100 900,50 1000,70 L1000,100 L0,100 Z'
};

function pageBuilder(initialConfig, pageId, csrfToken) {
    return {
        config: initialConfig || { version: '1.0', containers: [] },
        csrf: csrfToken,
        selected: null,
        selectedPath: null,
        history: [],
        historyIndex: -1,
        isDirty: false,
        isSaving: false,
        saveTimer: null,
        toast: { show: false, message: '', type: 'success' },
        activeTab: 'layout',
        activeBreakpoint: 'desktop',
        // Phase 5.1: single named source for the editor canvas's preview
        // width per device — mirrored (by value/convention, not literally
        // shared) by PB_BREAKPOINT_TABLET/PB_BREAKPOINT_MOBILE in
        // resources/views/builder/render.blade.php, which needs the same
        // numbers for its @media query boundaries.
        CANVAS_BREAKPOINTS: { tablet: 1024, mobile: 767 },
        stateTab: { background: 'normal', border: 'normal', shadow: 'normal', transform: 'normal', overlay: 'normal' },
        widgetPickerFor: null,
        activeSidebarSections: {
            container: true, items: true,
            background: true, overlay: false, border: false, shadow: false, divider: false, kit: false,
            layoutAdvanced: true, motion: false, particles: false, transform: false, responsive: false, customAttrs: false, custom: false
        },
        dividerTab: 'top',
        // Phase 7.2a: which single Transform row (rotate/skew/scale/offset)
        // is expanded — UI-only, never persisted, mirrors the pencil-click
        // "one at a time" pattern (opening a new row's pencil closes any
        // other already-open row, since this is a single value not a set).
        transformRowOpen: null,
        conditionalRulesError: '',
        contextMenu: { show: false, x: 0, y: 0, containerId: null },
        _clipboard: null,

        // ── SINGLE-INSTANCE STRUCTURE CHOOSER (Phase 1) ──────────
        // `chooser` backs the NEW global overlay (toolbar "+" entry point):
        // a single reactive field rendered once, so at most one instance of
        // IT can ever be open. `activeStructurePickerId` backs the EXISTING
        // per-node inline picker (still used by addContainer()/addGrid()'s
        // pre-existing callers and ctxReopenStructure()) — that mechanism
        // renders one potential picker per empty/undismissed node, so a
        // coordinator is what makes only one of those visible at a time
        // (BUILDER-AUDIT.md defect 1.1). The two mechanisms are also
        // mutually exclusive of EACH OTHER: opening either one clears the
        // other's active slot (openContainerChooser() clears
        // activeStructurePickerId; addContainer()/addGrid()/
        // ctxReopenStructure() clear chooser.open) so at most one structure
        // chooser — old or new — is ever visible across the whole canvas.
        chooser: { open: false, insertion: null },
        activeStructurePickerId: null,
        _panelDragInitialized: false,
        pbUploadProgress: 0,
        pbUploadTarget: null,

        // ── INIT ──────────────────────────────────────────────
        init() {
            // Clipboard is session-only — intentionally not restored from localStorage.
            // User must explicitly Copy in this session before Paste is enabled.
            this._clipboard = null;
            this.$nextTick(() => {
                this.initSortable();
                window.pbAddChild = (id) => this.addChildContainer(id);
                window.pbDuplicate = (id) => this.duplicateContainer(id);
                window.pbDelete = (id) => this.deleteContainer(id);
                let _mutationDebounce;
                const observer = new MutationObserver(() => {
                    if (this._isDragging) return;
                    clearTimeout(_mutationDebounce);
                    _mutationDebounce = setTimeout(() => { this.refreshSortable(); this.refreshResize(); }, 100);
                });
                const pbCanvas = document.getElementById('pb-canvas');
                if (pbCanvas) observer.observe(pbCanvas, { childList: true, subtree: true });
                this.initResize();
                this.initElementPanelDrag();
                this.saveHistory();
                this.initEntranceAnimations();
                this.initScrollParallax();
                this.initMouseTrack();
                this.initParticles();
            });
            document.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key === 'z') { e.preventDefault(); this.undo(); }
                if ((e.ctrlKey || e.metaKey) && e.key === 'y') { e.preventDefault(); this.redo(); }
                if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); this.save(); }

                // Container clipboard shortcuts (Phase 3.2/3.3/3.8), mirroring
                // the context menu's Ctrl+D/C/V/Shift+V hints. Guarded by
                // isTypingContext() — Ctrl+C/V in particular must keep working
                // as normal text copy/paste inside any input/textarea/color
                // field in the sidebar, not get hijacked into a container
                // clipboard operation.
                if (!this.isTypingContext() && this.selected && (e.ctrlKey || e.metaKey)) {
                    const key = e.key.toLowerCase();
                    if (!e.shiftKey && key === 'd') { e.preventDefault(); this.duplicateContainer(this.selected.id); }
                    else if (!e.shiftKey && key === 'c') { e.preventDefault(); this.copyToClipboard(this.selected.id); }
                    else if (!e.shiftKey && key === 'v') { e.preventDefault(); this.pasteFromClipboard(this.selected.id); }
                    else if (e.shiftKey && key === 'v') { e.preventDefault(); this.pasteStyleToNode(this.selected.id); }
                }
            });
            let _motionDebounce;
            this.$watch('config', () => {
                clearTimeout(_motionDebounce);
                _motionDebounce = setTimeout(() => {
                    this.$nextTick(() => {
                        this.initEntranceAnimations();
                        this.initParticles();
                    });
                }, 300);
            });
            // BUG-01: @click.outside on the context menu never fired because
            // .pb-container-wrapper/.pb-widget-wrapper call @click.stop,
            // which stops the click from bubbling to document before
            // Alpine's outside-click listener (bubble-phase, no .capture)
            // ever sees it. A capture-phase listener runs before any .stop
            // further down the tree, so it isn't affected.
            document.addEventListener('click', (e) => {
                if (this.contextMenu.show && e.button === 0) {
                    const menu = document.querySelector('.pb-context-menu');
                    if (menu && !menu.contains(e.target)) {
                        this.contextMenu.show = false;
                    }
                }
            }, true);
        },

        // ── SORTABLE ──────────────────────────────────────────
        initSortable() {
            if (typeof Sortable === 'undefined') return;
            document.querySelectorAll('.pb-children-area, #pb-canvas').forEach(el => {
                if (el._sortable) { el._sortable.destroy(); el._sortable = null; }
            });

            window.__pbSortableInstances = [];
            const setup = (el) => {
                el._sortable = new Sortable(el, {
                    group: 'pb-containers',
                    handle: '.pb-drag-handle',
                    filter: '.pb-resize-handle, .pb-element-item',
                    preventOnFilter: true,
                    animation: 150,
                    ghostClass: 'pb-ghost',
                    chosenClass: 'pb-chosen',
                    dragClass: 'pb-dragging',
                    fallbackOnBody: true,
                    swapThreshold: 0.65,
                    onMove: (evt) => {
                        if (evt.dragged && evt.to && evt.dragged.contains(evt.to)) {
                            return false;
                        }
                    },
                    onStart: () => {
                        this._isDragging = true;
                        document.body.classList.add('pb-drag-active');
                    },
                    onEnd: () => {
                        this._isDragging = false;
                        document.body.classList.remove('pb-drag-active');
                        this.syncOrderFromDOM();
                        this.saveHistory();
                        this.isDirty = true;
                        this.refreshSortable();
                    }
                });
                window.__pbSortableInstances.push(el._sortable);
            };

            setup(document.getElementById('pb-canvas'));
            document.querySelectorAll('.pb-children-area').forEach(setup);
        },

        refreshSortable() {
            this.$nextTick(() => this.initSortable());
        },

        syncOrderFromDOM() {
            const readList = (el) => {
                const items = [];
                const collectNodes = (parent) => {
                    for (const child of parent.children) {
                        if (child.dataset && child.dataset.containerId) {
                            items.push(child);
                        } else if (child.style && child.style.display === 'contents') {
                            collectNodes(child);
                        }
                    }
                };
                collectNodes(el);
                return items.map(node => {
                    const id = node.dataset.containerId;
                    const found = this.findContainer(id);
                    if (found) {
                        const childArea = node.querySelector('.pb-children-area');
                        if (childArea && childArea.querySelector(':scope > template')) {
                            found.children = readList(childArea);
                        }
                    }
                    return found;
                }).filter(Boolean);
            };
            this.config.containers = readList(document.getElementById('pb-canvas'));
        },

        // ── RESIZE ────────────────────────────────────────────
        initResize() {
            if (typeof interact === 'undefined') return;
            interact('.pb-resize-handle').unset();

            interact('.pb-resize-handle').draggable({
                listeners: {
                    start: (event) => {
                        const h = event.target;
                        h.classList.add('active');
                        h._leftEl = document.querySelector(`[data-container-id="${h.dataset.leftId}"]`);
                        h._rightEl = document.querySelector(`[data-container-id="${h.dataset.rightId}"]`);
                        if (!h._leftEl || !h._rightEl) return;
                        h._parentWidth = (h.closest('.pb-children-area') || h.parentElement).offsetWidth;
                        h._leftStartW = h._leftEl.offsetWidth;
                        h._rightStartW = h._rightEl.offsetWidth;
                        h._totalStartW = h._leftStartW + h._rightStartW;
                    },
                    move: (event) => {
                        const h = event.target;
                        if (!h._leftEl || !h._rightEl) return;
                        const dx = event.dx;
                        const parentWidth = h._parentWidth;
                        let newLeftPx = h._leftEl.offsetWidth + dx;
                        let newRightPx = h._rightEl.offsetWidth - dx;
                        const minPx = parentWidth * 0.10;
                        if (newLeftPx < minPx) { newLeftPx = minPx; newRightPx = h._totalStartW - minPx; }
                        if (newRightPx < minPx) { newRightPx = minPx; newLeftPx = h._totalStartW - minPx; }
                        const leftPct = Math.round((newLeftPx / parentWidth) * 100);
                        const rightPct = 100 - leftPct;
                        // Set both width and flex-basis for live visual feedback:
                        // flexGrow-flagged children (Phase 1 preset children) are
                        // sized via flex-basis, which wins over width on a flex
                        // item — setting only width would silently no-op the drag
                        // for those. Non-flexGrow children ignore the flex-basis
                        // set here since they don't use it once Alpine re-renders.
                        h._leftEl.style.width = leftPct + '%';
                        h._leftEl.style.flexBasis = leftPct + '%';
                        h._rightEl.style.width = rightPct + '%';
                        h._rightEl.style.flexBasis = rightPct + '%';
                        h._pendingLeft = leftPct;
                        h._pendingRight = rightPct;
                    },
                    end: (event) => {
                        const h = event.target;
                        h.classList.remove('active');
                        if (h._pendingLeft == null) return;
                        const leftC = this.findContainer(h.dataset.leftId);
                        const rightC = this.findContainer(h.dataset.rightId);
                        if (leftC) leftC.layout.width = { value: h._pendingLeft, unit: '%' };
                        if (rightC) rightC.layout.width = { value: h._pendingRight, unit: '%' };
                        this.saveHistory();
                        this.isDirty = true;
                        h._pendingLeft = null; h._pendingRight = null;
                    }
                },
                lockAxis: 'x'
            });
        },

        refreshResize() {
            this.$nextTick(() => this.initResize());
        },

        // ── CONTAINER CRUD ────────────────────────────────────
        addContainer(parentId = null) {
            // Cross-system mutual exclusion (BUILDER-AUDIT.md 1.1): this old
            // per-node picker and the new global chooser are two different
            // "structure choosers" over the same canvas — opening one must
            // close the other, not just instances of itself.
            this.chooser.open = false;
            const newContainer = this.defaultContainer();
            if (parentId) {
                const parent = this.findContainer(parentId);
                if (parent) {
                    parent.children.push(newContainer);
                }
            } else {
                this.config.containers.push(newContainer);
            }
            // Claims the single-instance picker slot — this new, empty node
            // is now the only one whose picker is visible, closing whatever
            // else was open (BUILDER-AUDIT.md defect 1.1).
            this.activeStructurePickerId = newContainer.id;
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newContainer.id));
        },

        addChildContainer(parentId) {
            this.addContainer(parentId);
        },

        addGrid(parentId = null) {
            this.chooser.open = false;
            const newGrid = this.defaultGrid();
            if (parentId) {
                const parent = this.findContainer(parentId);
                if (parent) parent.children.push(newGrid);
            } else {
                this.config.containers.push(newGrid);
            }
            this.activeStructurePickerId = newGrid.id;
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newGrid.id));
        },

        // ── SINGLE-INSTANCE STRUCTURE CHOOSER — new creation flow ──
        // Elementor-style two-step flow (BUILDER-AUDIT.md 1.1/1.2): opening
        // this does NOT touch config.containers — nothing is created until a
        // preset is actually chosen (chooseStructurePreset()), so dismissing
        // via close/Escape/outside-click (closeContainerChooser()) always
        // leaves zero artifacts in the tree. `chooser` is a single reactive
        // field rendered by one overlay instance, so opening a new one is
        // structurally single-instance — there is no second copy to close.
        openContainerChooser(parentId = null) {
            // Cross-system mutual exclusion — see addContainer()/addGrid().
            this.activeStructurePickerId = null;
            this.chooser = { open: true, insertion: parentId ? { kind: 'child', parentId } : { kind: 'root' } };
        },

        closeContainerChooser() {
            this.chooser.open = false;
        },

        // Elementor container-preset IDs (Phase 1.3) — order matters only in
        // that it's the order presets render in the grid.
        FLEX_PRESETS: ['c100', 'r100', '50-50', '33-66', '25-25-25-25', '25-50-25', '50-50-50-50', '50-50-100', 'c100-c50-50', '33-33-33-33-33-33', '33-33-33-33-66', '66-33-33-66'],

        // Tokenizes a preset id on '-'; each token is an optional direction
        // marker ('c'=column, 'r'=row — only meaningful for a lone,
        // unsplit token) followed by a percentage-ish integer. Tokens are
        // grouped into rows by accumulating the RAW values until the running
        // sum reaches ~100 — this is what lets one id like "50-50-100" or
        // "33-33-33-33-33-33" describe more than one row stacked
        // vertically, matching Elementor's own multi-row presets. Each row's
        // raw values are then proportionally normalized to sum to exactly
        // 100.00 (last item absorbs the rounding remainder — the same
        // convention already used elsewhere in this file), so e.g. the raw
        // [33, 66] pair becomes the canonical 33.33/66.67 split.
        parsePresetRows(presetId) {
            const tokens = presetId.split('-').map(tok => {
                const m = tok.match(/^([a-z]*)(\d+)$/);
                return { dir: m[1] || null, value: Number(m[2]) };
            });
            const rawRows = [];
            let current = [];
            let sum = 0;
            tokens.forEach(t => {
                current.push(t);
                sum += t.value;
                if (sum >= 99) { rawRows.push(current); current = []; sum = 0; }
            });
            if (current.length) rawRows.push(current);

            return rawRows.map(row => {
                const raw = row.map(t => t.value);
                const rawSum = raw.reduce((a, b) => a + b, 0);
                const normalized = raw.map(v => Math.round((v / rawSum) * 10000) / 100);
                const diff = Math.round((100 - normalized.reduce((a, b) => a + b, 0)) * 100) / 100;
                normalized[normalized.length - 1] = Math.round((normalized[normalized.length - 1] + diff) * 100) / 100;
                const direction = row.length === 1 && row[0].dir === 'c' ? 'column' : 'row';
                return { direction, columns: normalized };
            });
        },

        // Builds the actual node tree for a preset using defaultContainer()
        // for every node (so style/advanced defaults match hand-created
        // containers). Leaf columns get structurePickerDismissed=true
        // (Phase 1.5 — they already have a defined structure from the
        // preset, so they get no picker of their own) and
        // layout.flexGrow=true so containerWrapperStyle() emits
        // flex-basis+flex-grow:1 instead of a bare width (Phase 3.6 —
        // deleting a sibling later lets the rest fill 100% automatically).
        buildPresetContainer(presetId) {
            const rows = this.parsePresetRows(presetId);
            const makeLeaf = (pct) => {
                const leaf = this.defaultContainer();
                leaf.layout.width = { value: pct, unit: '%' };
                leaf.layout.flexGrow = true;
                leaf.structurePickerDismissed = true;
                return leaf;
            };
            const makeRow = (row) => {
                const rowContainer = this.defaultContainer();
                rowContainer.layout.direction = row.direction;
                rowContainer.structurePickerDismissed = true;
                rowContainer.children = row.columns.map(makeLeaf);
                return rowContainer;
            };
            const parent = this.defaultContainer();
            if (rows.length === 1) {
                parent.layout.direction = rows[0].direction;
                parent.children = rows[0].columns.map(makeLeaf);
            } else {
                parent.layout.direction = 'column';
                parent.children = rows.map(makeRow);
            }
            return parent;
        },

        // Small gray-block SVG thumbnail for a preset button (Phase 1.3 —
        // "like Elementor's"): one <rect> per column, one row of rects per
        // parsed row, stacked top-to-bottom when there's more than one row.
        presetThumbnailSvg(presetId) {
            const rows = this.parsePresetRows(presetId);
            const W = 44, H = 30, pad = 2, gap = 2;
            const rowH = (H - pad * 2 - gap * (rows.length - 1)) / rows.length;
            let rects = '';
            rows.forEach((row, ri) => {
                const y = pad + ri * (rowH + gap);
                const usableW = W - pad * 2 - gap * (row.columns.length - 1);
                let x = pad;
                row.columns.forEach((pct) => {
                    const w = usableW * (pct / 100);
                    rects += `<rect x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${w.toFixed(1)}" height="${rowH.toFixed(1)}" fill="#D5DADE" rx="1.5"></rect>`;
                    x += w + gap;
                });
            });
            return `<svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">${rects}</svg>`;
        },

        // The only place a preset picked from the NEW chooser actually
        // mutates config.containers — everything before this point (opening
        // the chooser, browsing presets) is non-destructive.
        chooseStructurePreset(presetId) {
            if (!this.chooser.open || !this.chooser.insertion) return;
            const newContainer = this.buildPresetContainer(presetId);
            if (this.chooser.insertion.kind === 'child') {
                const parent = this.findContainer(this.chooser.insertion.parentId);
                if (parent) parent.children.push(newContainer);
            } else {
                this.config.containers.push(newContainer);
            }
            this.chooser.open = false;
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newContainer.id));
        },

        duplicateContainer(id) {
            const original = this.findContainer(id);
            if (!original) return;
            const clone = JSON.parse(JSON.stringify(original));
            this._regenerateIds(clone);
            const list = this.findParentList(id);
            const idx = list.findIndex(c => c.id === id);
            list.splice(idx + 1, 0, clone);
            this.saveHistory();
            this.isDirty = true;
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        deleteContainer(id) {
            if (!confirm('حذف این کانتینر؟')) return;
            this.removeFromList(id, this.config.containers);
            if (this.selected && this.selected.id === id) this.selected = null;
            this.saveHistory();
            this.isDirty = true;
        },

        removeFromList(id, list) {
            const idx = list.findIndex(c => c.id === id);
            if (idx !== -1) { list.splice(idx, 1); return true; }
            for (const c of list) {
                if (c.children && this.removeFromList(id, c.children)) return true;
            }
            return false;
        },

        findParentList(id, list = null) {
            const isTopCall = list === null;
            if (isTopCall) list = this.config.containers;
            if (list.some(c => c.id === id)) return list;
            for (const c of list) {
                if (c.children) {
                    const found = this.findParentList(id, c.children);
                    if (found) return found;
                }
            }
            return isTopCall ? this.config.containers : null;
        },

        // ── CONTEXT MENU ─────────────────────────────────────
        openContextMenu(event, containerId) {
            this.selectContainer(containerId);
            const menuW = 240, menuH = 340;
            // Phase 3.9: open 2px away from the exact click point so the
            // cursor never lands exactly on the first item — a menu whose
            // top-left is pinned to the click coordinates puts the pointer
            // directly over item 1, and a second, immediate click (e.g. a
            // fast double-click-ish right-click-then-left-click) can land on
            // that same pixel before the user has visually registered the
            // menu, silently "swallowing" what the user meant as a fresh
            // click on the canvas underneath.
            let x = event.clientX + 2, y = event.clientY + 2;
            if (x + menuW > window.innerWidth) x = event.clientX - menuW;
            if (y + menuH > window.innerHeight) y = event.clientY - menuH;
            if (x < 0) x = 4;
            if (y < 0) y = 4;
            this.contextMenu = { show: true, x, y, containerId };
        },

        _regenerateIds(node) {
            node.id = 'c_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5);
            if (node.children && node.children.length) {
                node.children.forEach(child => this._regenerateIds(child));
            }
        },

        ctxContainerRef() {
            return this.contextMenu.containerId ? this.findContainer(this.contextMenu.containerId) : null;
        },

        ctxEditContainer() {
            this.contextMenu.show = false;
        },

        ctxDuplicateContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            this.duplicateContainer(id);
        },

        ctxAddSiblingContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const newC = this.defaultContainer();
            const list = this.findParentList(id);
            const idx = list.findIndex(c => c.id === id);
            list.splice(idx + 1, 0, newC);
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newC.id));
        },

        // ── CLIPBOARD (Phase 3.2/3.3) ──────────────────────────
        // Copy/Paste and Duplicate are two genuinely separate code paths:
        // Duplicate (above, and duplicateContainer()) always clones the
        // right-clicked/selected node itself, in place. Copy/Paste route
        // through this shared clipboard, which is what makes Paste insert
        // whatever was last explicitly copied — possibly a completely
        // different node — rather than re-cloning the paste target.
        CLIPBOARD_KEY: 'artabuilder_clipboard',

        // A minimal shape check — enough to reject empty/corrupt/foreign
        // localStorage content (e.g. another app's data under a colliding
        // key) without needing a full schema validator. Only container/grid
        // nodes are ever copyable (the context menu's @contextmenu handler
        // is only wired to .pb-container-wrapper, never widgets), so
        // requiring a `layout` object is a real, meaningful check, not a
        // rubber stamp.
        isValidClipboardNode(obj) {
            return !!(obj && typeof obj === 'object' && typeof obj.id === 'string' && obj.layout && typeof obj.layout === 'object');
        },

        loadClipboardFromStorage() {
            try {
                const raw = localStorage.getItem(this.CLIPBOARD_KEY);
                if (!raw) return null;
                const parsed = JSON.parse(raw);
                return this.isValidClipboardNode(parsed) ? parsed : null;
            } catch (e) {
                return null;
            }
        },

        // Copy writes to BOTH the reactive in-memory field (so Paste's
        // `:class="{ disabled: !_clipboard }"` binding updates immediately)
        // and localStorage (so the clipboard survives navigation/reload —
        // Alpine's component re-inits from scratch on a full page load,
        // there is no SPA state to carry it across otherwise).
        copyToClipboard(id) {
            const original = this.findContainer(id);
            if (!original) return;
            const clone = JSON.parse(JSON.stringify(original));
            this._clipboard = clone;
            try { localStorage.setItem(this.CLIPBOARD_KEY, JSON.stringify(clone)); } catch (e) { /* storage unavailable/full — in-memory clipboard still works this session */ }
        },

        // Pastes the clipboard element as a new sibling immediately after
        // `targetId` in targetId's OWN parent list — into the right-clicked
        // container's parent at the correct position (Phase 3.2), never
        // inside the target and never overwriting it.
        pasteFromClipboard(targetId) {
            if (!this.isValidClipboardNode(this._clipboard)) return;
            const list = this.findParentList(targetId);
            const idx = list.findIndex(c => c.id === targetId);
            const clone = JSON.parse(JSON.stringify(this._clipboard));
            this._regenerateIds(clone);
            list.splice(idx + 1, 0, clone);
            this.saveHistory();
            this.isDirty = true;
            this.refreshSortable();
            return clone;
        },

        // Style-only transfer (Phase 3.3): background/border/shadow/
        // padding/margin ONLY — never content, layout direction, or
        // children. A value already identical to the target's current one
        // is left untouched, both to honor the plan's explicit "skip"
        // requirement and so a style-paste that changes nothing doesn't
        // create a no-op undo step.
        STYLE_PASTE_KEYS: [['style', 'background'], ['style', 'border'], ['style', 'shadow'], ['advanced', 'padding'], ['advanced', 'margin']],

        pasteStyleToNode(targetId) {
            if (!this.isValidClipboardNode(this._clipboard)) return;
            const target = this.findContainer(targetId);
            if (!target) return;
            const source = this._clipboard;
            let changed = false;
            this.STYLE_PASTE_KEYS.forEach(([group, key]) => {
                if (!source[group] || source[group][key] === undefined) return;
                const sourceVal = JSON.parse(JSON.stringify(source[group][key]));
                if (JSON.stringify(target[group][key]) === JSON.stringify(sourceVal)) return;
                target[group][key] = sourceVal;
                changed = true;
            });
            if (!changed) return;
            this.saveHistory();
            this.isDirty = true;
        },

        ctxCopyContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            this.copyToClipboard(id);
        },

        ctxPasteContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            this.pasteFromClipboard(id);
        },

        ctxPasteStyle() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            this.pasteStyleToNode(id);
        },

        ctxReopenStructure() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const container = this.findContainer(id);
            if (!container) return;
            if (container.children && container.children.length > 0) {
                if (!confirm('تغییر ساختار، محتوای داخل کانتینر را پاک می‌کند. ادامه می‌دهید؟')) return;
            }
            container.children = [];
            container.structurePickerDismissed = false;
            this.activeStructurePickerId = container.id;
            this.chooser.open = false;
            this.saveHistory();
            this.isDirty = true;
        },

        ctxDeleteContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const container = this.findContainer(id);
            if (!container) return;
            if (container.children && container.children.length > 0) {
                if (!confirm('این کانتینر و تمام محتوای آن حذف خواهد شد. آیا مطمئن هستید؟')) return;
            }
            this.removeFromList(id, this.config.containers);
            if (this.selected && this.selected.id === id) this.selected = null;
            this.saveHistory();
            this.isDirty = true;
        },

        defaultContainer() {
            return {
                id: 'c_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
                type: 'container',
                layout: {
                    containerType: 'flex',
                    direction: 'row',
                    justify: 'flex-start',
                    align: 'stretch',
                    wrap: true,
                    gap: { row: 20, col: 20, unit: 'px', linked: true },
                    width: { value: 100, unit: '%' },
                    width_tablet: null,
                    width_mobile: null,
                    minHeight: { value: 0, unit: 'px' },
                    minHeight_tablet: null,
                    minHeight_mobile: null,
                    contentWidth: 'full',
                    boxedMaxWidth: 1200,
                    stretchRows: false
                },
                style: {
                    background: {
                        type: 'classic',
                        // Phase 6.2: transparent/unset by default — a real
                        // container background breaks dark themes (every new
                        // container was opaque white until the designer
                        // explicitly picked a color). generateContainerStyle()
                        // already only emits background-color when this is
                        // truthy, so '' correctly means "inherit, no color".
                        color: '',
                        gradient: {
                            type: 'linear',
                            angle: 135,
                            stops: [{ color: '#667eea', position: 0 }, { color: '#764ba2', position: 100 }]
                        },
                        image: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' },
                        video: { url: '', playOnMobile: false, fallbackImage: '' }
                    },
                    backgroundHover: {
                        type: 'classic',
                        color: '',
                        gradient: {
                            type: 'linear',
                            angle: 135,
                            stops: [{ color: '#667eea', position: 0 }, { color: '#764ba2', position: 100 }]
                        },
                        image: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' },
                        video: { url: '', playOnMobile: false, fallbackImage: '' }
                    },
                    overlay: {
                        enabled: false,
                        type: 'color',
                        color: 'rgba(0,0,0,0.5)',
                        gradient: { type: 'linear', angle: 135, stops: [{ color: '#000000', position: 0 }, { color: '#000000', position: 100 }] },
                        opacity: 50
                    },
                    overlayHover: {
                        enabled: false,
                        type: 'color',
                        color: 'rgba(0,0,0,0.5)',
                        gradient: { type: 'linear', angle: 135, stops: [{ color: '#000000', position: 0 }, { color: '#000000', position: 100 }] },
                        opacity: 50
                    },
                    border: {
                        type: 'none',
                        width: { top: 1, right: 1, bottom: 1, left: 1, linked: true },
                        color: '#e5e7eb',
                        radius: { tl: 0, tr: 0, br: 0, bl: 0, unit: 'px', linked: true }
                    },
                    borderHover: {
                        type: 'none',
                        width: { top: 1, right: 1, bottom: 1, left: 1, linked: true },
                        color: '#e5e7eb',
                        radius: { tl: 0, tr: 0, br: 0, bl: 0, unit: 'px', linked: true },
                        transitionDuration: 300
                    },
                    shadow: { enabled: false, x: 0, y: 4, blur: 16, spread: 0, color: 'rgba(0,0,0,0.1)', inset: false },
                    shadowHover: { enabled: false, x: 0, y: 4, blur: 16, spread: 0, color: 'rgba(0,0,0,0.1)', inset: false },
                    shapeDividers: {
                        top:    { type: 'none', color: '#ffffff', width: 100, height: 100, flip: false, front: false },
                        bottom: { type: 'none', color: '#ffffff', width: 100, height: 100, flip: false, front: false }
                    },
                    globalColors: { containerBg: '', linkColor: '', useBgLayer: false }
                },
                advanced: {
                    // Phase 4.1: stored value starts EMPTY (never a real
                    // number) — 40/20/0 now live only as input placeholders
                    // (DIMENSION_PLACEHOLDERS) and CSS never renders a
                    // padding/margin the user didn't actually type
                    // (generateContainerStyle() skips empty sides entirely).
                    margin:        { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
                    margin_tablet: null,
                    margin_mobile: null,
                    padding:        { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
                    padding_tablet: null,
                    padding_mobile: null,
                    alignSelf: 'auto',
                    order: 0,
                    flexSize: 'default',
                    flexCustom: { grow: 0, shrink: 1, basis: 'auto' },
                    position: 'default',
                    stickyOffset: 0,
                    zIndex: 0,
                    cssId: '',
                    cssClass: '',
                    overflow: 'visible',
                    conditionalDisplay: { enabled: false, rules: [] },
                    motionEffects: {
                        scroll:   { enabled: false, direction: 'vertical', speed: 4, viewportStart: 0, viewportEnd: 100 },
                        mouse:    { enabled: false, effect: 'tilt', speed: 1 },
                        sticky:   'none',
                        entrance: { animation: 'none', duration: 1000, delay: 0 }
                    },
                    blockReveal: { enabled: false, type: 'reveal-left', color: '#6366f1' },
                    particles:   { enabled: false, density: 80, color: '#6366f1', speed: 1, opacity: 1, sizeMin: 2, sizeMax: 5, shape: 'circle' },
                    transform: {
                        rotate: 0, rotateX: 0, rotateY: 0,
                        skewX: 0, skewY: 0,
                        scaleX: 1, scaleY: 1,
                        flipH: false, flipV: false,
                        offsetX: 0, offsetY: 0
                    },
                    transformHover: {
                        rotate: 0, rotateX: 0, rotateY: 0,
                        skewX: 0, skewY: 0,
                        scaleX: 1, scaleY: 1,
                        flipH: false, flipV: false,
                        offsetX: 0, offsetY: 0,
                        transitionDuration: 300
                    },
                    responsive: { hideDesktop: false, hideTablet: false, hideMobile: false },
                    hideDesktop: false,
                    hideTablet: false,
                    hideMobile: false,
                    customAttributes: [],
                    customCss: ''
                },
                children: []
            };
        },

        defaultGrid() {
            const base = this.defaultContainer();
            base.layout.containerType = 'grid';
            base.layout.gridOverviewToggle = true;
            base.layout.gridCols = 3;
            base.layout.gridRowsCount = 2;
            base.layout.gridRowGap = '';
            base.layout.gridColGap = '';
            base.layout.gridAutoFlow = 'row';
            base.layout.gridJustifyItems = 'stretch';
            base.layout.gridAlignItems = 'stretch';
            return base;
        },

        // ── SELECTION ─────────────────────────────────────────
        selectContainer(id) {
            this.selected = this.findContainer(id);
            this.activeTab = 'layout';
        },

        // ── SETTINGS HANDLE (Phase 2.2/2.3) ────────────────────
        // The type name shown inside the handle chip (nested containers
        // only) and used to build its "ویرایش {type}" tooltip/aria-label.
        // `depth` is passed in from the Blade recursion since it isn't part
        // of the node's own data.
        handleLabel(node, depth) {
            if (node.layout && node.layout.gridCols != null) return 'شبکه‌ای';
            return depth === 0 ? 'کانتینر' : 'ستون';
        },

        // Clicking the handle chip both selects the node AND switches the
        // left panel to its settings ("ویرایش") tab — item 3's "selects the
        // element and opens its settings panel". Plain clicks elsewhere on
        // the wrapper only select (existing behavior, unchanged).
        openHandleSettings(id) {
            this.selectContainer(id);
            if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
        },

        // Guards the global Ctrl+C/V/D/Shift+V shortcuts (Phase 3.8) from
        // hijacking normal text copy/paste while the user is typing in any
        // sidebar input/textarea/select or a contenteditable field.
        isTypingContext() {
            const el = document.activeElement;
            if (!el) return false;
            const tag = el.tagName;
            return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
        },

        // Phase 5.1: shrinks + centers the editor canvas to simulate the
        // active device's viewport width. Desktop gets no constraint at all
        // (full width) — only tablet/mobile apply a max-width.
        canvasWrapStyle() {
            if (this.activeBreakpoint === 'tablet') return `max-width:${this.CANVAS_BREAKPOINTS.tablet}px;margin-left:auto;margin-right:auto;`;
            if (this.activeBreakpoint === 'mobile') return `max-width:${this.CANVAS_BREAKPOINTS.mobile}px;margin-left:auto;margin-right:auto;`;
            return '';
        },

        findContainer(id, list = null) {
            const containers = list || this.config.containers;
            for (const c of containers) {
                if (c.id === id) return c;
                if (c.children) {
                    const found = this.findContainer(id, c.children);
                    if (found) return found;
                }
            }
            return null;
        },

        // ── LAYOUT HELPERS ───────────────────────────────────
        childrenAreaStyle(container) {
            let base = '';
            if ((container.style.overlay && container.style.overlay.enabled) || container.style.background.type === 'video' || (container.style.shapeDividers && (container.style.shapeDividers.top.type !== 'none' || container.style.shapeDividers.bottom.type !== 'none'))) {
                base = 'position:relative;z-index:2;';
            }
            const l = container.layout;
            if (l.containerType === 'grid') {
                const cols = l.gridCols || 3;
                const rows = l.gridRowsCount || 2;
                const rg = l.gridRowGap || '0px';
                const cg = l.gridColGap || '0px';
                let gridCss = 'grid-template-columns:repeat(' + cols + ',1fr);grid-template-rows:repeat(' + rows + ',1fr);gap:' + rg + ' ' + cg + ';';
                if (l.gridAutoFlow) gridCss += 'grid-auto-flow:' + l.gridAutoFlow + ';';
                if (l.gridJustifyItems) gridCss += 'justify-items:' + l.gridJustifyItems + ';';
                if (l.gridAlignItems) gridCss += 'align-items:' + l.gridAlignItems + ';';
                return base + gridCss;
            }
            base += 'flex-direction:' + (l.direction || 'row') + ';';
            base += 'justify-content:' + (l.justify || 'flex-start') + ';';
            base += 'align-items:' + (l.align || 'stretch') + ';';
            base += 'flex-wrap:' + (l.wrap ? 'wrap' : 'nowrap') + ';';
            const gUnit = (l.gap && l.gap.unit) || 'px';
            base += 'gap:' + (l.gap ? l.gap.row : 0) + gUnit + ' ' + (l.gap ? l.gap.col : 0) + gUnit + ';';
            return base;
        },

        containerWrapperStyle(container, parent) {
            const bp = this.activeBreakpoint;
            const l = container.layout;
            const bpWidth = (bp !== 'desktop' && l['width_' + bp]) ? l['width_' + bp] : l.width;
            const val = (bpWidth && bpWidth.value != null) ? bpWidth.value : 100;
            const unit = (bpWidth && bpWidth.unit) || '%';
            // layout.flexGrow (Phase 1.3/3.6): opt-in, set only on children
            // built by the new preset system (buildPresetContainer()). Every
            // other container keeps the exact same 'width:...' output as
            // before — this only changes the CSS property name (and adds
            // flex-grow/shrink) for nodes that explicitly ask for it, so
            // deleting a sibling later lets flex-grow:1 redistribute the
            // freed space instead of leaving a gap.
            const sizeProp = l.flexGrow ? 'flex-basis' : 'width';
            const extra = l.flexGrow ? 'flex-grow:1;flex-shrink:1;' : '';
            if (parent && parent.layout && parent.layout.direction === 'row' && unit === '%') {
                const cols = (parent.children || []).filter(c => c.type !== 'widget');
                const N = cols.length;
                const handleCount = Math.max(0, N - 1);
                if (handleCount > 0) {
                    const pGap = parent.layout.gap;
                    const gapCol = pGap ? pGap.col : 0;
                    const gapUnit = (pGap && pGap.unit) || 'px';
                    const gapPx = gapUnit === 'px' ? (2 * N - 2) * gapCol : 0;
                    const deduction = (handleCount * 8 + gapPx) / N;
                    return extra + sizeProp + ':calc(' + val + '% - ' + deduction.toFixed(1) + 'px)';
                }
                return extra + sizeProp + ':' + val + '%';
            }
            return sizeProp + ':' + val + unit;
        },

        gridEmptyCells(container) {
            if (container.layout.containerType !== 'grid') return [];
            const l = container.layout;
            const totalCells = (l.gridCols || 3) * (l.gridRowsCount || 2);
            const filled = container.children.length;
            const empty = Math.max(0, totalCells - filled);
            return Array.from({ length: empty }, (_, i) => i);
        },

        // ── STYLE GENERATION ──────────────────────────────────
        generateContainerStyle(container, breakpoint = 'desktop', state = 'normal') {
            const l = container.layout;
            const s = container.style;
            const adv = container.advanced;
            const bg = state === 'hover' ? (s.backgroundHover || {}) : (s.background || {});

            let styles = {};

            // Layout props (flex/grid) are on .pb-children-area via childrenAreaStyle(), not here
            styles.display = 'block';

            // Width — always 100% here; actual width is on .pb-container-wrapper
            styles.width = '100%';

            // MinHeight — resolve via breakpoint
            const bpMinH = (breakpoint !== 'desktop' && l['minHeight_' + breakpoint]) ? l['minHeight_' + breakpoint] : l.minHeight;
            if (bpMinH && bpMinH.value > 0) {
                styles.minHeight = bpMinH.value + (bpMinH.unit || 'px');
            }

            if (l.contentWidth === 'boxed') {
                styles.maxWidth = (l.boxedMaxWidth || 1200) + 'px';
                styles.marginLeft = 'auto';
                styles.marginRight = 'auto';
            }

            if (l.stretchRows) {
                styles.alignSelf = 'stretch';
            }

            // Background
            if ((bg.type === 'classic' || bg.type === 'color') && bg.color) {
                styles.backgroundColor = bg.color;
            } else if (bg.type === 'image' && bg.image && bg.image.src) {
                styles.backgroundImage = `url('${bg.image.src}')`;
                styles.backgroundPosition = bg.image.position || 'center center';
                styles.backgroundSize = bg.image.size || 'cover';
                styles.backgroundRepeat = bg.image.repeat || 'no-repeat';
                styles.backgroundAttachment = bg.image.attachment || 'scroll';
            } else if (bg.type === 'gradient') {
                const g = bg.gradient;
                const stops = g.stops.map(st => `${st.color} ${st.position}%`).join(', ');
                if (g.type === 'linear') {
                    styles.backgroundImage = `linear-gradient(${g.angle || 135}deg, ${stops})`;
                } else {
                    styles.backgroundImage = `radial-gradient(circle, ${stops})`;
                }
            } else if (bg.type === 'video') {
                styles.position = 'relative';
                styles.overflow = 'hidden';
            }

            // Global colors — containerBg as fallback when no explicit bg color
            const gc = s.globalColors;
            if (gc && gc.containerBg && (bg.type === 'classic' || bg.type === 'color') && !bg.color) {
                styles.backgroundColor = gc.containerBg;
            }

            // Border (state-aware)
            const b = state === 'hover' ? (s.borderHover || {}) : (s.border || {});
            if (b && b.type && b.type !== 'none') {
                styles.borderStyle = b.type;
                styles.borderColor = b.color || '#e5e7eb';
                styles.borderTopWidth = b.width.top + 'px';
                styles.borderRightWidth = b.width.right + 'px';
                styles.borderBottomWidth = b.width.bottom + 'px';
                styles.borderLeftWidth = b.width.left + 'px';
            }
            if (b && b.radius) {
                const u = b.radius.unit || 'px';
                styles.borderRadius = `${b.radius.tl}${u} ${b.radius.tr}${u} ${b.radius.br}${u} ${b.radius.bl}${u}`;
            }

            // Shadow (state-aware)
            const sh = state === 'hover' ? (s.shadowHover || {}) : (s.shadow || {});
            if (sh && sh.enabled) {
                styles.boxShadow = `${sh.inset ? 'inset ' : ''}${sh.x}px ${sh.y}px ${sh.blur}px ${sh.spread}px ${sh.color}`;
            }

            // Spacing — breakpoint-aware. Phase 4.1: padding/margin sides
            // default to '' (never a real number), so this can't emit a
            // single `margin:`/`padding:` shorthand — one empty side would
            // make the ENTIRE shorthand value invalid CSS (e.g.
            // "10px px px px"), silently dropping even the sides the user
            // DID set. Longhand per-side properties, only for sides that
            // actually have a value, is what makes "empty by default" work
            // correctly rather than by the accident of shorthand parsing.
            const m = this.resolveResponsive(container, 'advanced.margin', breakpoint);
            if (m) {
                if (m.top !== '' && m.top != null) styles.marginTop = m.top + m.unit;
                if (m.right !== '' && m.right != null) styles.marginRight = m.right + m.unit;
                if (m.bottom !== '' && m.bottom != null) styles.marginBottom = m.bottom + m.unit;
                if (m.left !== '' && m.left != null) styles.marginLeft = m.left + m.unit;
            }
            const p = this.resolveResponsive(container, 'advanced.padding', breakpoint);
            if (p) {
                if (p.top !== '' && p.top != null) styles.paddingTop = p.top + p.unit;
                if (p.right !== '' && p.right != null) styles.paddingRight = p.right + p.unit;
                if (p.bottom !== '' && p.bottom != null) styles.paddingBottom = p.bottom + p.unit;
                if (p.left !== '' && p.left != null) styles.paddingLeft = p.left + p.unit;
            }

            // Advanced — align-self, order, flex-size
            if (adv.alignSelf && adv.alignSelf !== 'auto') styles.alignSelf = adv.alignSelf;
            if (adv.order !== 0) styles.order = adv.order;
            if (adv.flexSize === 'grow')        styles.flex = '1 1 auto';
            else if (adv.flexSize === 'shrink') styles.flex = '0 1 auto';
            else if (adv.flexSize === 'none')   styles.flex = '0 0 auto';
            else if (adv.flexSize === 'custom' && adv.flexCustom) styles.flex = `${adv.flexCustom.grow} ${adv.flexCustom.shrink} ${adv.flexCustom.basis}`;

            // Position
            if (adv.position !== 'default') {
                styles.position = adv.position;
                if (adv.position === 'sticky') styles.top = (adv.stickyOffset || 0) + 'px';
            }

            // Z-index
            if (adv.zIndex !== 0) styles.zIndex = adv.zIndex;

            // Overflow
            if (adv.overflow === 'hidden') styles.overflow = 'hidden';

            // Transform
            const t = adv.transform;
            if (t) {
                let transforms = [];
                if (t.rotate) transforms.push(`rotate(${t.rotate}deg)`);
                if (t.rotateX) transforms.push(`rotateX(${t.rotateX}deg)`);
                if (t.rotateY) transforms.push(`rotateY(${t.rotateY}deg)`);
                if (t.skewX) transforms.push(`skewX(${t.skewX}deg)`);
                if (t.skewY) transforms.push(`skewY(${t.skewY}deg)`);
                if (t.scaleX !== 1 || t.scaleY !== 1) transforms.push(`scale(${t.scaleX}, ${t.scaleY})`);
                if (t.offsetX || t.offsetY) transforms.push(`translate(${t.offsetX}px, ${t.offsetY}px)`);
                if (t.flipH) transforms.push('scaleX(-1)');
                if (t.flipV) transforms.push('scaleY(-1)');
                if (transforms.length) {
                    styles.transform = transforms.join(' ');
                    if (transforms.some(x => x.startsWith('rotateX') || x.startsWith('rotateY'))) {
                        styles.transformStyle = 'preserve-3d';
                    }
                }
            }

            return Object.entries(styles).map(([k, v]) => {
                const cssKey = k.replace(/([A-Z])/g, m => '-' + m.toLowerCase());
                return cssKey + ':' + v;
            }).join(';');
        },

        // ── RESPONSIVE HELPERS (Part A — file 01) ─────────────
        getResponsiveField(container, path) {
            const parts = path.split('.');
            const fieldName = parts[parts.length - 1];
            let parent = container;
            for (let i = 0; i < parts.length - 1; i++) { parent = parent[parts[i]]; }
            if (this.activeBreakpoint === 'desktop') return parent[fieldName];
            const bpKey = fieldName + '_' + this.activeBreakpoint;
            const bpVal = parent[bpKey];
            return (bpVal !== null && bpVal !== undefined) ? bpVal : parent[fieldName];
        },

        setResponsiveField(container, path, value) {
            const parts = path.split('.');
            const fieldName = parts[parts.length - 1];
            let parent = container;
            for (let i = 0; i < parts.length - 1; i++) { parent = parent[parts[i]]; }
            if (this.activeBreakpoint === 'desktop') {
                parent[fieldName] = value;
            } else {
                parent[fieldName + '_' + this.activeBreakpoint] = value;
            }
        },

        // ── RESPONSIVE RESOLVE (Part B — file 04) ─────────────
        resolveResponsive(container, path, breakpoint) {
            const parts = path.split('.');
            const fieldName = parts[parts.length - 1];
            let parent = container;
            for (let i = 0; i < parts.length - 1; i++) { parent = parent[parts[i]]; }
            if (breakpoint === 'desktop') return parent[fieldName];
            const bpVal = parent[fieldName + '_' + breakpoint];
            return (bpVal !== null && bpVal !== undefined) ? bpVal : parent[fieldName];
        },

        // ── SPACING LINKED HELPER (Part A — file 04) ──────────
        updateSpacingField(container, path, side, value) {
            const cur = this.getResponsiveField(container, path);
            const upd = cur.linked
                ? { ...cur, top: value, right: value, bottom: value, left: value }
                : { ...cur, [side]: value };
            this.setResponsiveField(container, path, upd);
        },

        // Phase 4.2 link/unlink toggle icon + tooltip text, shared by every
        // 4-side dimensions control (padding, margin, border-width,
        // border-radius).
        linkTooltip(isLinked) {
            return isLinked ? 'اتصال مقادیر' : 'جدا کردن مقادیر';
        },

        // Phase 4.1: the numbers padding/margin used to be hardcoded WITH
        // (40/20 padding, 0 margin) now live here only, surfaced purely as
        // input placeholders — never written into a container's actual
        // data until the user types something themselves.
        DIMENSION_PLACEHOLDERS: {
            padding: { top: 40, right: 20, bottom: 40, left: 20 },
            margin: { top: 0, right: 0, bottom: 0, left: 0 },
        },
        dimPlaceholder(group, side) {
            const g = this.DIMENSION_PLACEHOLDERS[group];
            return (g && g[side] != null) ? g[side] : 0;
        },

        // ── CONDITIONAL DISPLAY HELPERS (Part A — file 04) ────
        conditionalRulesText(container) {
            try { return JSON.stringify(container.advanced.conditionalDisplay.rules, null, 2); }
            catch (e) { return '[]'; }
        },

        setConditionalRulesText(container, value) {
            try {
                container.advanced.conditionalDisplay.rules = JSON.parse(value);
                this.conditionalRulesError = '';
            } catch (e) {
                this.conditionalRulesError = 'خطا در تجزیه JSON: ' + e.message;
            }
        },

        // ── RECURSIVE CANVAS RENDERER (Part D — file 01) ──────
        renderWidgetHTML(widget) {
            const c = widget.content || {};
            if (widget.widget === 'heading') {
                return `<div style="font-size:${c.fontSize||32}px;font-weight:${c.fontWeight||700};color:${c.color||'#1e293b'};text-align:${c.align||'right'};padding:8px">${c.text || 'عنوان'}</div>`;
            }
            if (widget.widget === 'text') {
                return `<div style="font-size:${c.fontSize||16}px;line-height:${c.lineHeight||1.8};color:${c.color||'#374151'};text-align:${c.align||'right'};padding:8px;white-space:pre-wrap">${c.text || 'متن'}</div>`;
            }
            if (widget.widget === 'html') {
                return `<div style="padding:8px">${c.html || ''}</div>`;
            }
            if (widget.widget === 'button') {
                return `<div style="text-align:${c.align||'center'};padding:8px"><span style="display:inline-block;background:${c.bgColor||'#6366f1'};color:${c.textColor||'#fff'};padding:${c.paddingY||12}px ${c.paddingX||24}px;border-radius:${c.borderRadius||8}px;font-size:${c.fontSize||14}px;font-weight:600">${c.text || 'دکمه'}</span></div>`;
            }
            return '';
        },

        renderChildrenHTML(container, depth = 0) {
            if (!container.children || container.children.length === 0) return '';
            const isRow = container.layout && container.layout.direction === 'row' && container.type !== 'grid';
            let html = '';
            container.children.forEach((child, index) => {
                const selClass = this.selected && this.selected.id === child.id ? 'pb-selected' : '';
                if (child.type === 'widget') {
                    html += `<div class="pb-widget-wrapper ${selClass}" data-container-id="${child.id}">
                        <div class="pb-widget-overlay"><div class="pb-overlay-label" style="color:#fff;font-size:11px">${this.widgetLabel(child)}</div></div>
                        <div class="pb-widget-preview">${this.renderWidgetHTML(child)}</div>
                    </div>`;
                } else {
                    const style = this.generateContainerStyle(child, this.activeBreakpoint);
                    const inner = this.renderChildrenHTML(child, depth + 1);
                    const emptyClass = (!child.children || child.children.length === 0) ? 'empty' : '';
                    html += `<div class="pb-container-wrapper ${selClass}" data-container-id="${child.id}" style="width:${(child.layout.width.value||100)+(child.layout.width.unit||'%')}">
                        <div class="pb-container-overlay">
                            <div class="pb-overlay-label"><span class="pb-drag-handle">&#10783;</span> ستون</div>
                            <div class="pb-overlay-actions">
                                <button class="pb-overlay-btn" onclick="window.pbAddChild('${child.id}')" title="افزودن فرزند">＋</button>
                                <button class="pb-overlay-btn" onclick="window.pbDuplicate('${child.id}')" title="تکثیر">⎘</button>
                                <button class="pb-overlay-btn pb-overlay-danger" onclick="window.pbDelete('${child.id}')" title="حذف">✕</button>
                            </div>
                        </div>
                        <div class="pb-container-inner" style="${style}">
                            <div class="pb-children-area ${emptyClass}" data-parent-id="${child.id}">
                                ${inner || '<span style="color:#94a3b8;font-size:11px">محتوا اینجا</span>'}
                            </div>
                        </div>
                    </div>`;
                }
                if (isRow && index < container.children.length - 1) {
                    const nextId = container.children[index + 1].id;
                    html += `<div class="pb-resize-handle" data-left-id="${child.id}" data-right-id="${nextId}" data-parent-id="${container.id}"></div>`;
                }
            });
            return html;
        },

        // ── HISTORY ───────────────────────────────────────────
        saveHistory() {
            const clone = JSON.parse(JSON.stringify(this.config));
            this.history = this.history.slice(0, this.historyIndex + 1);
            this.history.push(clone);
            if (this.history.length > 50) this.history.shift();
            this.historyIndex = this.history.length - 1;
        },

        undo() {
            if (this.historyIndex > 0) {
                this.historyIndex--;
                this.config = JSON.parse(JSON.stringify(this.history[this.historyIndex]));
                this.selected = null;
                this.$nextTick(() => { this.refreshSortable(); this.refreshResize(); });
            }
        },

        redo() {
            if (this.historyIndex < this.history.length - 1) {
                this.historyIndex++;
                this.config = JSON.parse(JSON.stringify(this.history[this.historyIndex]));
                this.selected = null;
                this.$nextTick(() => { this.refreshSortable(); this.refreshResize(); });
            }
        },

        // ── SAVE / PUBLISH ────────────────────────────────────
        async save() {
            if (this.isSaving) return;
            this.isSaving = true;
            try {
                const res = await fetch(`/api/builder/${pageId}/save`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ config: this.config })
                });
                const data = await res.json();
                this.isDirty = false;
                this.showToast(data.message || 'ذخیره شد', 'success');
            } catch (e) {
                this.showToast('خطا در ذخیره‌سازی', 'error');
            } finally {
                this.isSaving = false;
            }
        },

        autoSave() {
            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => this.save(), 2000);
        },

        async publish() {
            await this.save();
            try {
                const res = await fetch(`/api/builder/${pageId}/publish`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                });
                const data = await res.json();
                this.showToast(data.message || 'منتشر شد', 'success');
            } catch (e) {
                this.showToast('خطا در انتشار', 'error');
            }
        },

        showToast(message, type = 'success') {
            this.toast = { show: true, message, type };
            setTimeout(() => this.toast.show = false, 3000);
        },

        // ── HELPERS ───────────────────────────────────────────
        toggleSection(key) {
            this.activeSidebarSections[key] = !this.activeSidebarSections[key];
        },

        setPaddingLinked(value, unit) {
            if (this.selected.style.padding.linked) {
                ['top', 'right', 'bottom', 'left'].forEach(s => this.selected.style.padding[s] = parseInt(value) || 0);
            }
        },

        setMarginLinked(value, unit) {
            if (this.selected.style.margin.linked) {
                ['top', 'right', 'bottom', 'left'].forEach(s => this.selected.style.margin[s] = parseInt(value) || 0);
            }
        },

        // ── ELEMENT PANEL DRAG ────────────────────────────────
        initElementPanelDrag() {
            if (this._panelDragInitialized) return;
            this._panelDragInitialized = true;

            const self = this;
            let draggedWidgetType = null;

            document.querySelectorAll('#pb-panel-elements .pb-element-item').forEach(item => {
                item.addEventListener('dragstart', (e) => {
                    draggedWidgetType = item.getAttribute('data-widget-type');
                    e.dataTransfer.effectAllowed = 'copy';
                    e.dataTransfer.setData('text/widget', draggedWidgetType);
                    if (window.__pbSortableInstances) {
                        window.__pbSortableInstances.forEach(s => { try { s.option('disabled', true); } catch(ex){} });
                    }
                });
                item.addEventListener('dragend', () => {
                    draggedWidgetType = null;
                    if (window.__pbSortableInstances) {
                        window.__pbSortableInstances.forEach(s => { try { s.option('disabled', false); } catch(ex){} });
                    }
                    document.querySelectorAll('.pb-drop-active').forEach(el => el.classList.remove('pb-drop-active'));
                });
            });

            const canvas = document.getElementById('pb-canvas');
            if (!canvas) return;

            canvas.addEventListener('dragover', (e) => {
                if (!draggedWidgetType) return;
                const dropZone = e.target.closest('.pb-children-area, .pb-container-inner');
                if (dropZone) {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'copy';
                    document.querySelectorAll('.pb-drop-active').forEach(el => el.classList.remove('pb-drop-active'));
                    dropZone.classList.add('pb-drop-active');
                } else if (e.target.closest('#pb-canvas') && draggedWidgetType === 'container') {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'copy';
                }
            });

            canvas.addEventListener('dragleave', (e) => {
                const dropZone = e.target.closest('.pb-children-area, .pb-container-inner');
                if (dropZone && !dropZone.contains(e.relatedTarget)) {
                    dropZone.classList.remove('pb-drop-active');
                }
            });

            canvas.addEventListener('drop', (e) => {
                if (!draggedWidgetType) return;
                const type = draggedWidgetType;
                draggedWidgetType = null;
                e.preventDefault();
                e.stopPropagation();
                document.querySelectorAll('.pb-drop-active').forEach(el => el.classList.remove('pb-drop-active'));

                const resolveParentId = (target) => {
                    const childrenArea = target.closest('.pb-children-area');
                    if (childrenArea) {
                        const pid = childrenArea.getAttribute('data-parent-id') || childrenArea.dataset.parentId;
                        if (pid) return pid;
                    }
                    const nodeWrapper = target.closest('[data-node-id]');
                    if (nodeWrapper) {
                        return nodeWrapper.getAttribute('data-node-id') || null;
                    }
                    return null;
                };

                if (type === 'container') {
                    const parentId = resolveParentId(e.target);
                    if (parentId) {
                        self.addChildContainer(parentId);
                    } else {
                        self.addContainer(null);
                    }
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }

                const parentId = resolveParentId(e.target);
                if (parentId) {
                    self.addWidget(parentId, type);
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                }
            });
        },

        // ── WIDGETS ───────────────────────────────────────────
        openWidgetPicker(containerId) {
            this.widgetPickerFor = this.widgetPickerFor === containerId ? null : containerId;
        },

        addWidget(parentId, widgetType) {
            const parent = this.findContainer(parentId);
            if (!parent) return null;
            const widget = this.defaultWidget(widgetType);
            parent.children.push(widget);
            this.widgetPickerFor = null;
            this.saveHistory();
            this.isDirty = true;
            this.$nextTick(() => this.selectContainer(widget.id));
            return widget.id;
        },

        defaultWidget(widgetType) {
            const base = {
                id: 'w_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
                type: 'widget',
                widget: widgetType,
                style: {
                    background: { type: 'color', color: '' },
                    border: { type: 'none', width: { top:0, right:0, bottom:0, left:0 }, color: '#e5e7eb', radius: { tl:0, tr:0, br:0, bl:0, unit:'px' } },
                    shadow: { enabled: false, x:0, y:4, blur:16, spread:0, color:'rgba(0,0,0,0.1)' },
                    padding: { top:8, right:8, bottom:8, left:8, unit:'px', linked:true },
                    margin:  { top:0, right:0, bottom:0, left:0, unit:'px', linked:true }
                },
                advanced: { cssId:'', cssClass:'', customCss:'', hideDesktop:false, hideTablet:false, hideMobile:false }
            };
            const contents = {
                heading: { text:'عنوان جدید', tag:'h2', color:'#1e293b', align:'right', fontSize:32, fontWeight:700 },
                text:    { text:'متن نمونه خود را اینجا وارد کنید.', color:'#374151', align:'right', fontSize:16, lineHeight:1.8 },
                html:    { html:'<p>محتوای HTML اینجا</p>' },
                button:  { text:'کلیک کنید', url:'#', target:'_self', align:'center', bgColor:'#6366f1', textColor:'#ffffff', paddingX:24, paddingY:12, borderRadius:8, fontSize:14 },
                image:   { src:'', alt:'', align:'center', width:'100%', link:'', linkTarget:'_self' },
                video:   { src:'', type:'url', align:'center', autoplay:false, loop:false, muted:true, controls:true, width:'100%' },
                divider: { color:'#e5e7eb', thickness:1, style:'solid', width:'100%' },
                spacer:  { height:40 }
            };
            return { ...base, content: contents[widgetType] || {} };
        },

        generateWidgetStyle(widget) {
            const s = widget.style || {};
            const p = s.padding || {};
            const m = s.margin  || {};
            const css = [];
            if (p.unit !== undefined) {
                const pu = p.unit || 'px';
                css.push(`padding:${p.top||0}${pu} ${p.right||0}${pu} ${p.bottom||0}${pu} ${p.left||0}${pu}`);
            }
            if (m.unit !== undefined) {
                const mu = m.unit || 'px';
                css.push(`margin:${m.top||0}${mu} ${m.right||0}${mu} ${m.bottom||0}${mu} ${m.left||0}${mu}`);
            }
            if (s.background && s.background.color) css.push(`background-color:${s.background.color}`);
            return css.join(';');
        },

        widgetLabel(w) {
            return { heading:'عنوان', text:'متن', html:'HTML', button:'دکمه', image:'تصویر', video:'ویدیو', divider:'جداکننده', spacer:'فاصله‌گذار' }[w.widget] || w.widget;
        },

        // ── UPLOAD ────────────────────────────────────────────
        async pbUploadFile(file, type, widget) {
            if (!file) return;

            // حجم فایل را قبل از آپلود چک کن (100MB)
            const maxBytes = 100 * 1024 * 1024;
            if (file.size > maxBytes) {
                alert('حجم فایل بیشتر از ۱۰۰ مگابایت است.');
                return;
            }

            this.pbUploadProgress = 2;
            this.pbUploadTarget = widget.id;

            return new Promise((resolve, reject) => {
                const form = new FormData();
                form.append('file', file);

                const xhr = new XMLHttpRequest();
                xhr.open('POST', '/api/builder/upload');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.upload.onprogress = (e) => {
                    if (e.lengthComputable) {
                        this.pbUploadProgress = Math.round((e.loaded / e.total) * 90) + 5;
                    }
                };
                xhr.onload = () => {
                    this.pbUploadProgress = 0;
                    this.pbUploadTarget = null;

                    // وقتی post_max_size از سرور رد میشه، 413 برمیگردونه
                    if (xhr.status === 413) {
                        alert('حجم فایل از محدودیت سرور بیشتر است. لطفاً فایل کوچک‌تری انتخاب کنید.');
                        reject(new Error('413'));
                        return;
                    }

                    // گاهی PHP یک warning HTML قبل از JSON اضافه میکنه — JSON را extract میکنیم
                    let res = null;
                    const raw = xhr.responseText;
                    const jsonStart = raw.indexOf('{');
                    try {
                        res = JSON.parse(jsonStart >= 0 ? raw.slice(jsonStart) : raw);
                    } catch (e) {
                        alert('خطای سرور — لطفاً مجدد تلاش کنید.');
                        reject(e);
                        return;
                    }

                    if (xhr.status >= 200 && xhr.status < 300 && res.success) {
                        widget.content.src = res.url;
                        this.pbUploadProgress = 100;
                        this.isDirty = true;
                        setTimeout(() => { this.pbUploadProgress = 0; }, 1500);
                        resolve(res.url);
                    } else {
                        const msg = res.message || res.errors?.file?.[0] || 'خطا در آپلود';
                        alert(msg);
                        reject(new Error(msg));
                    }
                };
                xhr.onerror = () => {
                    this.pbUploadProgress = 0;
                    this.pbUploadTarget = null;
                    alert('خطای شبکه — مجدد تلاش کنید');
                    reject(new Error('network error'));
                };
                xhr.send(form);
            });
        },

        pbYoutubeEmbed(url) {
            if (!url) return '';
            const match = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([A-Za-z0-9_-]{11})/);
            return match ? 'https://www.youtube.com/embed/' + match[1] : url;
        },

        // ── HOVER CSS INJECTION (Part A — file 02, extended file 03/06) ─
        generateHoverCSS(container) {
            const hoverStyles = this.generateContainerStyle(container, this.activeBreakpoint, 'hover');
            let css = '';
            if (hoverStyles) {
                css += `[data-container-id="${container.id}"]:hover .pb-container-inner { ${hoverStyles} }`;
            }
            const gc = container.style.globalColors;
            if (gc && gc.linkColor) {
                css += `\n[data-container-id="${container.id}"] a { color: ${gc.linkColor}; }`;
            }
            // Hover transform (Part E — file 06)
            const th = container.advanced && container.advanced.transformHover;
            if (th) {
                const ht = [];
                if (th.rotate) ht.push(`rotate(${th.rotate}deg)`);
                if (th.rotateX) ht.push(`rotateX(${th.rotateX}deg)`);
                if (th.rotateY) ht.push(`rotateY(${th.rotateY}deg)`);
                if (th.skewX) ht.push(`skewX(${th.skewX}deg)`);
                if (th.skewY) ht.push(`skewY(${th.skewY}deg)`);
                if (th.scaleX !== 1 || th.scaleY !== 1) ht.push(`scale(${th.scaleX}, ${th.scaleY})`);
                if (th.offsetX || th.offsetY) ht.push(`translate(${th.offsetX}px, ${th.offsetY}px)`);
                if (th.flipH) ht.push('scaleX(-1)');
                if (th.flipV) ht.push('scaleY(-1)');
                if (ht.length) {
                    css += `\n[data-container-id="${container.id}"]:hover { transform: ${ht.join(' ')}; transition: transform ${th.transitionDuration || 300}ms ease; }`;
                }
            }
            return css;
        },

        generateHoverCSSRecursive(container) {
            let css = this.generateHoverCSS(container);
            if (container.children) {
                container.children.forEach(child => {
                    if (child.type !== 'widget') {
                        css += '\n' + this.generateHoverCSSRecursive(child);
                    }
                });
            }
            return css;
        },

        // ── CUSTOM CSS INJECTION (Part D/E — file 06) ─────────
        generateCustomCSS(container) {
            const customCss = container.advanced && container.advanced.customCss;
            if (!customCss || !customCss.trim()) return '';
            return customCss.replace(/\bselector\b/g, `[data-container-id="${container.id}"]`);
        },

        generateCustomCSSRecursive(container) {
            let css = this.generateCustomCSS(container);
            if (container.children) {
                container.children.forEach(child => {
                    if (child.type !== 'widget') {
                        css += '\n' + this.generateCustomCSSRecursive(child);
                    }
                });
            }
            return css;
        },

        // ── CUSTOM ATTRIBUTES (Phase 7.3 — Elementor's key|value-per-line
        // textarea convention: the designer types the FULL attribute name
        // themselves, one per line, so a `data-` prefix is only present when
        // they actually typed it — this function must NOT add one on top).
        customAttrsObject(container) {
            const attrs = container.advanced && container.advanced.customAttributes;
            if (!attrs || !attrs.length) return {};
            const result = {};
            attrs.forEach(attr => {
                if (attr.key && attr.key.trim()) {
                    result[attr.key.trim()] = attr.value || '';
                }
            });
            return result;
        },

        // Bare `x-bind="obj"` (Alpine's multi-attribute form) only evaluates
        // once at mount — Alpine's own directive source wraps the `x-bind:foo`
        // single-attribute form in a reactive `effect()`, but NOT the bare
        // object form, so it never re-applies attributes after the initial
        // render. That's fine for attributes fixed at creation time, but the
        // whole point of Phase 7.3's textarea is editing this live and seeing
        // it reflected immediately — so this container-node's custom
        // attributes go through `x-effect` (genuinely reactive) calling this,
        // which manually diffs and re-applies data-* mounts to the target
        // element instead of relying on x-bind's one-shot object binding.
        applyCustomAttrs(el, container) {
            const next = this.customAttrsObject(container);
            const prevKeys = el._pbCustomAttrKeys || [];
            prevKeys.forEach(key => { if (!(key in next)) el.removeAttribute(key); });
            Object.entries(next).forEach(([key, value]) => el.setAttribute(key, value));
            el._pbCustomAttrKeys = Object.keys(next);
        },

        // Textarea getter/setter pair (same pattern as conditionalRulesText/
        // setConditionalRulesText): the array of {key,value} stays the real
        // stored shape (unchanged from before this phase, so nothing about
        // persistence/save format changes), the textarea is just a derived
        // one-line-per-entry text view of it.
        customAttributesText(container) {
            const attrs = (container.advanced && container.advanced.customAttributes) || [];
            return attrs.map(a => `${a.key || ''}|${a.value || ''}`).join('\n');
        },
        setCustomAttributesText(container, text) {
            container.advanced.customAttributes = text.split('\n')
                .map(line => {
                    const idx = line.indexOf('|');
                    if (idx === -1) return { key: line.trim(), value: '' };
                    return { key: line.slice(0, idx).trim(), value: line.slice(idx + 1).trim() };
                })
                .filter(a => a.key);
        },

        // ── SHAPE DIVIDERS (Part B/D — file 03) ───────────────
        renderShapeDividers(container) {
            const dividers = container.style.shapeDividers;
            if (!dividers) return '';
            const render = (cfg, position) => {
                if (!cfg || cfg.type === 'none' || !SHAPE_DIVIDERS[cfg.type]) return '';
                const path = SHAPE_DIVIDERS[cfg.type];
                const posStyle = position === 'top' ? 'top:0' : 'bottom:0';
                const isTop = position === 'top';
                const flipX = cfg.flip ? 'scaleX(-1)' : '';
                const flipY = isTop ? 'scaleY(-1)' : '';
                const transform = [flipX, flipY].filter(Boolean).join(' ') || 'none';
                const zIndex = cfg.front ? 2 : 0;
                return `<div style="position:absolute;left:0;right:0;${posStyle};height:${cfg.height || 100}px;width:100%;overflow:hidden;z-index:${zIndex};transform:${transform};line-height:0"><svg viewBox="0 0 1000 100" preserveAspectRatio="none" style="width:${cfg.width || 100}%;height:100%;fill:${cfg.color || '#ffffff'}"><path d="${path}"/></svg></div>`;
            };
            return render(dividers.top, 'top') + render(dividers.bottom, 'bottom');
        },

        getShapeDividerKeys() {
            return Object.keys(SHAPE_DIVIDERS);
        },

        getShapePath(key) {
            return SHAPE_DIVIDERS[key] || '';
        },

        // ── MOTION EFFECTS (Part B — file 05) ────────────────
        initEntranceAnimations() {
            if (this._entranceObserver) {
                this._entranceObserver.disconnect();
                this._entranceObserver = null;
            }
            const root = document.getElementById('pb-canvas-wrap');
            if (!root) return;

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    const el = entry.target;
                    const cid = el.dataset.containerId;
                    if (!cid) return;
                    const container = this.findContainer(cid);
                    if (!container || !container.advanced) return;

                    const entrance = container.advanced.motionEffects && container.advanced.motionEffects.entrance;
                    if (entrance && entrance.animation !== 'none') {
                        el.style.animationDuration = (entrance.duration || 1000) + 'ms';
                        el.style.animationDelay   = (entrance.delay   || 0)    + 'ms';
                        el.classList.add('pb-anim-' + entrance.animation);
                    }

                    const blockReveal = container.advanced.blockReveal;
                    if (blockReveal && blockReveal.enabled) {
                        const panel = el.querySelector('.pb-reveal-left,.pb-reveal-right,.pb-reveal-top,.pb-reveal-bottom');
                        if (panel) panel.classList.add('pb-reveal-active');
                    }

                    observer.unobserve(el);
                });
            }, { threshold: 0.2, root });

            document.querySelectorAll('[data-container-id]').forEach(el => {
                const cid = el.dataset.containerId;
                const container = this.findContainer(cid);
                if (!container || !container.advanced) return;
                const entrance = container.advanced.motionEffects && container.advanced.motionEffects.entrance;
                const blockReveal = container.advanced.blockReveal;
                if ((entrance && entrance.animation !== 'none') || (blockReveal && blockReveal.enabled)) {
                    observer.observe(el);
                }
            });

            this._entranceObserver = observer;
        },

        initScrollParallax() {
            const wrap = document.getElementById('pb-canvas-wrap');
            if (!wrap || this._scrollListenerAttached) return;
            let ticking = false;
            wrap.addEventListener('scroll', () => {
                if (!ticking) {
                    requestAnimationFrame(() => {
                        this.applyScrollParallax(wrap);
                        ticking = false;
                    });
                    ticking = true;
                }
            });
            this._scrollListenerAttached = true;
        },

        applyScrollParallax(wrap) {
            const wrapRect = wrap.getBoundingClientRect();
            document.querySelectorAll('[data-container-id]').forEach(el => {
                const cid = el.dataset.containerId;
                const container = this.findContainer(cid);
                if (!container || !container.advanced) return;
                const scroll = container.advanced.motionEffects && container.advanced.motionEffects.scroll;
                if (!scroll || !scroll.enabled) return;

                const elRect = el.getBoundingClientRect();
                const elTop = elRect.top - wrapRect.top;
                const progress = 1 - (elTop + elRect.height) / (wrapRect.height + elRect.height);
                const clamped = Math.max(0, Math.min(1, progress));

                const start = (scroll.viewportStart || 0)   / 100;
                const end   = (scroll.viewportEnd   || 100) / 100;
                if (clamped < start || clamped > end) return;

                const scrollProgress = (clamped - start) / Math.max(end - start, 0.001);
                const offset = (scrollProgress - 0.5) * (scroll.speed || 4) * 50;
                const inner = el.querySelector('.pb-container-inner');
                if (!inner) return;
                inner.style.transform = scroll.direction === 'horizontal'
                    ? `translateX(${offset}px)`
                    : `translateY(${offset}px)`;
            });
        },

        initMouseTrack() {
            const wrap = document.getElementById('pb-canvas-wrap');
            if (!wrap || this._mouseListenerAttached) return;
            wrap.addEventListener('mousemove', (e) => this.applyMouseTrack(e, wrap));
            wrap.addEventListener('mouseleave', () => {
                document.querySelectorAll('[data-container-id]').forEach(el => {
                    const inner = el.querySelector('.pb-container-inner');
                    if (inner) inner.style.transform = '';
                });
            });
            this._mouseListenerAttached = true;
        },

        applyMouseTrack(e, wrap) {
            document.querySelectorAll('[data-container-id]').forEach(el => {
                const cid = el.dataset.containerId;
                const container = this.findContainer(cid);
                if (!container || !container.advanced) return;
                const mouse = container.advanced.motionEffects && container.advanced.motionEffects.mouse;
                if (!mouse || !mouse.enabled) return;

                const rect = el.getBoundingClientRect();
                const x = (e.clientX - (rect.left + rect.width  / 2)) / (rect.width  / 2);
                const y = (e.clientY - (rect.top  + rect.height / 2)) / (rect.height / 2);
                const speed = mouse.speed || 1;
                const inner = el.querySelector('.pb-container-inner');
                if (!inner) return;

                if (mouse.effect === 'tilt') {
                    inner.style.transform = `perspective(1000px) rotateX(${y * speed * 10}deg) rotateY(${x * speed * 10}deg)`;
                } else if (mouse.effect === 'move') {
                    inner.style.transform = `translate(${x * speed * 10}px, ${y * speed * 10}px)`;
                } else if (mouse.effect === 'scale') {
                    inner.style.transform = `scale(${1 + Math.abs(x) * speed * 0.05})`;
                }
            });
        },

        _forEachContainer(list, fn) {
            for (const c of list) {
                fn(c);
                if (c.children) this._forEachContainer(c.children, fn);
            }
        },

        initParticles() {
            if (typeof tsParticles === 'undefined') return;
            clearTimeout(this._particlesTimer);
            this._particlesTimer = setTimeout(() => {
                this._forEachContainer(this.config.containers, container => {
                    if (!container.advanced || !container.advanced.particles) return;
                    const p = container.advanced.particles;
                    if (!p.enabled) return;
                    const elId = 'particles-' + container.id;
                    const el = document.getElementById(elId);
                    if (!el) return;
                    tsParticles.load(elId, {
                        fullScreen: { enable: false },
                        particles: {
                            number:  { value: p.density || 80 },
                            color:   { value: p.color   || '#6366f1' },
                            move:    { enable: true, speed: p.speed || 1 },
                            opacity: { value: p.opacity ?? 1 },
                            shape:   { type: p.shape || 'circle' },
                            size:    { value: { min: p.sizeMin ?? 2, max: p.sizeMax ?? 5 } }
                        },
                        background: { color: 'transparent' }
                    });
                });
            }, 300);
        },

        // ── STRUCTURE PICKER ─────────────────────────────────
        applyStructurePreset(containerId, presetIndex) {
            const container = this.findContainer(containerId);
            if (!container) return;

            const presets = [
                [50, 50],
                [33.33, 33.33, 33.34],
                [33.33, 66.67],
                [25, 25, 25, 25],
                [100],
                [66.67, 33.33]
            ];
            const gridColsMap = [2, 3, 2, 4, 1, 2];

            if (container.layout.containerType === 'grid') {
                container.layout.gridCols = gridColsMap[presetIndex];
                container.structurePickerDismissed = true;
            } else {
                if (!container.layout.direction) container.layout.direction = 'row';
                container.layout.wrap = true;
                presets[presetIndex].forEach(w => {
                    const child = this.defaultContainer();
                    child.layout.width = { value: w, unit: '%' };
                    child.layout.flexGrow = true;
                    child.structurePickerDismissed = true;
                    container.children.push(child);
                });
            }

            this.isDirty = true;
            this.saveHistory();
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        addFlexColumn() {
            if (!this.selected || this.selected.layout.containerType === 'grid') return;
            if (this.selected.children.length >= 12) return;

            const child = this.defaultContainer();
            child.structurePickerDismissed = true;
            this.selected.children.push(child);

            const count = this.selected.children.length;
            const equalWidth = Math.round((100 / count) * 100) / 100;
            this.selected.children.forEach(c => {
                if (c.layout && c.layout.width) {
                    c.layout.width = { value: equalWidth, unit: '%' };
                }
            });

            this.isDirty = true;
            this.saveHistory();
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        removeFlexColumn() {
            if (!this.selected || this.selected.layout.containerType === 'grid') return;
            if (this.selected.children.length === 0) return;

            this.selected.children.pop();

            if (this.selected.children.length > 0) {
                const count = this.selected.children.length;
                const equalWidth = Math.round((100 / count) * 100) / 100;
                this.selected.children.forEach(c => {
                    if (c.layout && c.layout.width) {
                        c.layout.width = { value: equalWidth, unit: '%' };
                    }
                });
            }

            this.isDirty = true;
            this.saveHistory();
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        // ── OVERLAY STYLE (Part D — file 02) ──────────────────
        generateOverlayStyle(container) {
            const ov = container.style.overlay;
            if (!ov) return '';
            const styles = [];
            if (ov.type === 'gradient' && ov.gradient) {
                const g = ov.gradient;
                const stops = g.stops.map(s => `${s.color} ${s.position}%`).join(', ');
                const bg = g.type === 'linear'
                    ? `linear-gradient(${g.angle || 135}deg, ${stops})`
                    : `radial-gradient(circle, ${stops})`;
                styles.push(`background:${bg}`);
            } else {
                styles.push(`background:${ov.color || 'rgba(0,0,0,0.5)'}`);
            }
            styles.push(`opacity:${(ov.opacity || 0) / 100}`);
            return styles.join(';');
        }
    };
}

window.pageBuilder = pageBuilder;
