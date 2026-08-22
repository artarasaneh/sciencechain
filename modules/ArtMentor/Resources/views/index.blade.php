<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ویرایشگر — {{ $builderTitle ?? $page->title }}</title>
    @vite(['modules/ArtMentor/Resources/js/pagebuilder.js', 'resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/builder-animations.css') }}">
    {{-- TinyMCE self-hosted (المان ویرایشگر متن پیشرفته) --}}
    <script src="{{ asset('tinymce/tinymce.min.js') }}"></script>
    <style>
        /* BUILDER EDITOR STYLES */
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Vazirmatn', 'Segoe UI', sans-serif; background: #1e1e2e; }

        /* TOOLBAR */
        #pb-toolbar {
            height: 56px; background: #1a1a2e; border-bottom: 1px solid #2d2d44;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 16px; position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
        }
        .pb-toolbar-logo { color: #818cf8; font-weight: 700; font-size: 16px; }
        .pb-toolbar-center { display: flex; align-items: center; gap: 8px; }
        .pb-toolbar-right { display: flex; align-items: center; gap: 8px; }
        .pb-btn {
            padding: 6px 14px; border-radius: 6px; font-size: 13px; cursor: pointer;
            border: 1px solid transparent; transition: all 0.15s; font-family: inherit;
        }
        .pb-btn-ghost { background: transparent; color: #94a3b8; border-color: #334155; }
        .pb-btn-ghost:hover { background: #1e293b; color: #e2e8f0; }
        .pb-btn-primary { background: #1967d2; color: white; border-color: #4f46e5; }
        .pb-btn-primary:hover { background: #4f46e5; }
        .pb-btn-success { background: #10b981; color: white; border-color: #059669; }
        .pb-btn-success:hover { background: #059669; }
        .pb-btn-icon { width: 36px; height: 36px; padding: 0; display: flex; align-items: center; justify-content: center; }
        .pb-btn:disabled { opacity: 0.5; cursor: not-allowed; }

        /* RESPONSIVE SWITCHER (Phase 5.1/5.2) — toolbar device radio group */
        #pb-responsive-switcher { display: flex; align-items: center; gap: 2px; background: #12121e; border-radius: 8px; padding: 3px; }
        .pb-rs-btn {
            width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;
            border: none; border-radius: 6px; background: transparent; color: #94a3b8;
            cursor: pointer; font-size: 13px; transition: all 0.15s;
        }
        .pb-rs-btn:hover { color: #e2e8f0; }
        .pb-rs-btn.active { background: #1967d2; color: #fff; }
        .pb-rs-close { color: #f87171; }
        .pb-rs-close:hover { color: #fca5a5; }

        /* LAYOUT */
        #pb-app { display: flex; flex-direction: row-reverse; height: 100vh; padding-top: 56px; }
        #pb-canvas-wrap {
            flex: 1; overflow-y: auto; background: #f1f5f9;
            padding: 24px; position: relative;
        }
        #pb-canvas { min-height: calc(100vh - 104px); padding-top: 32px; }
        #pb-left-panel {
            width: 300px; min-width: 300px; background: #f5f5f5;
            border-right: 1px solid #e6e9ec;
            /* overflow: visible — نه hidden، چون overflow:hidden روی parent باعث می‌شه
               HTML5 drag از داخل پنل در Chrome کار نکنه */
            overflow: visible;
            display: flex; flex-direction: column; flex-shrink: 0;
            font-family: 'Vazirmatn', 'Segoe UI', sans-serif;
        }
        #pb-left-panel.collapsed { width: 14px; min-width: 14px; overflow: hidden; }
        #pb-app { --pb-panel-w: 300px; }
        #pb-app:has(#pb-left-panel.collapsed) { --pb-panel-w: 14px; }
        #pb-left-panel.collapsed #pb-panel-toggle { left: 0 !important; }
        #pb-panel-tabs {
            display: flex; border-bottom: 2px solid #e6e9ec;
            background: #ffffff; flex-shrink: 0;
        }
        .pb-panel-tab {
            flex: 1; padding: 12px 8px; font-size: 13px; font-family: inherit;
            background: transparent; border: none; border-bottom: 2px solid transparent;
            margin-bottom: -2px; cursor: pointer; color: #9b9b9b; font-weight: 500;
            transition: all 0.15s;
        }
        .pb-panel-tab.active { color: #555555; border-bottom-color: #9b9b9b; }
        .pb-panel-content {
            flex: 1; overflow-y: auto; display: flex; flex-direction: column;
            gap: 4px; padding: 8px;
        }
        /* Elements panel: 2-column grid like Elementor */
        #pb-panel-elements {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
            padding: 8px;
            align-content: start;
        }
        .pb-el-section-label {
            grid-column: 1 / -1;
            display: flex; align-items: center; justify-content: space-between;
            color: #475569; font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.08em;
            padding: 10px 4px 4px; margin-top: 4px;
            border-top: 1px solid #e6e9ec;
            cursor: pointer; user-select: none;
        }
        .pb-el-section-label:first-child { border-top: none; margin-top: 0; padding-top: 4px; }
        .pb-el-section-label i {
            font-size: 10px; color: #94a3b8; transition: transform 0.15s ease;
        }
        .pb-el-section-label.pb-collapsed i { transform: rotate(180deg); }

        /* CONTAINER WRAPPER — CSS outline (not border) → zero layout shift.
           Minimal: single #64748b outline color at every depth, same as
           the chip — no more pink/purple depth distinction. */
        .pb-container-wrapper {
            position: relative; outline: 1px solid transparent; outline-offset: 0;
            transition: outline-color 0.12s, outline-width 0.12s; margin-bottom: 16px;
        }
        .pb-container-wrapper.pb-depth-n > .pb-container-inner { height: 100%; }
        .pb-container-wrapper.pb-depth-0 { margin-bottom: 12px; }

        /* Nested container: faint dashed boundary, always on (not just while
           empty/hovered/selected) — otherwise a container disappears
           visually the moment it gets a first child, and there's no way to
           tell where it is except by hovering. Hover/selected below still
           win (higher specificity: 3 classes vs 2) for a more visible cue. */
        .pb-container-wrapper.pb-depth-n { outline: 1px dashed #B0B8C1; }
        /* Depth-0 section hover/selected — clearly visible solid blue */
        .pb-container-wrapper.pb-depth-0.pb-hovered { outline: 2px solid #3b82f6; }
        .pb-container-wrapper.pb-depth-0.pb-selected { outline: 2px solid #3b82f6; }
        .pb-container-wrapper.pb-depth-0.pb-hovered.pb-stretched { outline: none; }
        .pb-container-wrapper.pb-depth-0.pb-selected.pb-stretched { outline: none; }
        .pb-container-wrapper.pb-depth-0.pb-stretched.pb-hovered > .pb-container-inner { outline: 2px solid #3b82f6; }
        .pb-container-wrapper.pb-depth-0.pb-stretched.pb-selected > .pb-container-inner { outline: 2px solid #3b82f6; }
        /* Nested container hover/selected — subtle dashed, same 1px weight
           as the idle #B0B8C1 outline above; selected used to jump to 2px,
           which read as noticeably thicker/heavier the moment you clicked
           into edit mode instead of just changing color like hover does. */
        .pb-container-wrapper.pb-depth-n.pb-hovered { outline: 1px dashed #e0004f; }
        .pb-container-wrapper.pb-depth-n.pb-selected { outline: 1px dashed #e0004f; }

        .pb-container-inner { position: relative; width: 100%; padding: 10px; }
        /* Fix 7 — visually separates a parent container from its children.
           Class not yet applied anywhere (container-node.blade.php out of
           scope for this pass) — ready for when it is. */
        .pb-container-wrapper.pb-has-children > .pb-container-inner {
            outline: 2px solid #94a3b8; outline-offset: 3px; border-radius: 6px;
        }

        /* Minimal top-center chip — same #64748b for every depth, no label,
           just ::: (edit/drag) + (add before) × (delete). */
        .pb-container-overlay {
            display: flex; position: absolute; top: -24px; left: 50%;
            transform: translateX(-50%);
            width: auto; height: 24px; align-items: stretch;
            z-index: 100; border-radius: 6px; overflow: hidden;
            opacity: 0; pointer-events: none; transition: opacity 0.15s;
            white-space: nowrap;
            direction: ltr;
        }
        .pb-container-wrapper.pb-depth-0 > .pb-container-overlay,
        .pb-container-wrapper.pb-depth-n > .pb-container-overlay { background: #64748b; }
        .pb-container-wrapper.pb-hovered > .pb-container-overlay,
        .pb-container-wrapper.pb-selected > .pb-container-overlay {
            opacity: 1; pointer-events: auto;
        }
        /* Thin vertical separator between handle chip and action buttons */
        .pb-overlay-sep { width: 1px; background: rgba(255,255,255,0.3); align-self: stretch; margin: 3px 0; flex-shrink: 0; }
        .pb-overlay-actions { display: flex; gap: 0; }
        .pb-overlay-btn {
            width: 24px; height: 24px; border: none; cursor: pointer;
            background: rgba(255,255,255,0.1); color: white; font-size: 11px;
            display: flex; align-items: center; justify-content: center; padding: 0;
            transition: background 0.15s;
        }
        .pb-overlay-btn:hover { background: rgba(255,255,255,0.25); }
        .pb-overlay-danger:hover { background: rgba(239,68,68,0.6) !important; }
        /* Handle chip: drag affordance only now (label removed). Parent
           .pb-container-overlay clips to its own border-radius, so no
           per-corner radius needed here. */
        .pb-handle-chip {
            display: flex; align-items: center; gap: 5px; height: 24px;
            padding: 0 8px; background: transparent;
            color: white; font-size: 11px; font-weight: 500; cursor: move;
        }
        .pb-handle-chip i { font-size: 10px; }
        .pb-handle-chip span { max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        /* Corner settings — small minimal edit badge at top-RIGHT, inside
           the container bounds. White/neutral, not depth-colored. */
        .pb-corner-settings {
            display: none;
            position: absolute;
            top: 0;
            right: 0;
            left: auto;
            width: 18px;
            height: 18px;
            background: #e0004f;
            border: none;
            color: transparent;
            font-size: 0;
            align-items: center;
            justify-content: center;
            cursor: move;
            z-index: 25;
            border-radius: 0;
        }
        .pb-corner-settings::after {
            content: '';
            display: block;
            width: 10px;
            height: 10px;
            border: 1.5px solid rgba(255,255,255,0.9);
            border-radius: 1px;
        }
        .pb-corner-settings:hover { background: #b8003f; }
        .pb-container-wrapper.pb-hovered > .pb-corner-settings,
        .pb-container-wrapper.pb-selected > .pb-corner-settings {
            display: flex;
        }

        /* DRAG STATES */
        /* Elementor-style drop-line: base look for the ghost placeholder is
           now a plain solid bar, not a full-size translucent box — the
           actual thin sizing (width vs height collapsed, depending on the
           row/column it's currently in) is applied dynamically in
           initSortable()'s onMove handler in pagebuilder.js, since that
           depends on which container the pointer is over at any moment.
           This base rule is just the fallback color/shape for the brief
           instant before that JS runs. */
        .pb-ghost { opacity: 1; background: #1967d2 !important; border: none !important; border-radius: 2px; }
        .pb-chosen { outline: 2px solid #1967d2; }
        .pb-dragging { opacity: 0.9; box-shadow: 0 8px 32px rgba(99,102,241,0.3); }

        /* RESIZE HANDLE */
        .pb-resize-handle {
            width: 8px; cursor: col-resize; background: transparent;
            flex-shrink: 0; position: relative; z-index: 10; transition: background 0.2s;
            display: flex; align-items: center; justify-content: center;
        }
        .pb-resize-handle:hover, .pb-resize-handle.active { background: rgba(99,102,241,0.15); }
        .pb-resize-handle::after {
            content: ''; position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%);
            width: 3px; height: 36px; background: #1967d2; border-radius: 2px; opacity: 0;
            transition: opacity 0.2s;
        }
        .pb-resize-handle:hover::after, .pb-resize-handle.active::after { opacity: 1; }

        /* CHILDREN AREA */
        .pb-children-area {
            display: flex; flex-wrap: wrap; min-height: 40px; width: 100%; gap: 20px;
        }
        .pb-children-area.pb-grid-area {
            display: grid;
        }
        .pb-children-area.empty {
            min-height: 60px; border: 2px dashed #cbd5e1; border-radius: 6px;
            align-items: center; justify-content: center; color: #94a3b8;
            font-size: 12px; padding: 20px;
        }
        body.pb-drag-active .pb-children-area.empty { border-color: #1967d2; background: #f5f3ff; }
        .pb-children-area.empty-nested {
            /* No border here (Phase 2.1): the nested column's own
               .pb-container-wrapper (its parent) already shows the
               #9DA5AE dashed empty-hint outline — a second dashed box
               drawn just inside it would double up the same hint. */
            min-height: 60px; border: none; border-radius: 4px; background: transparent;
        }
        body.pb-drag-active .pb-children-area.empty-nested { border: 2px dashed #1967d2; background: #f5f3ff; border-radius: 6px; }
        .pb-col-empty-add {
            display: flex; align-items: center; justify-content: center;
            width: 100%; min-height: 60px; cursor: pointer;
        }
        .pb-col-add-btn {
            width: 32px; height: 32px; border-radius: 50%; border: 1.5px solid #cbd5e1;
            background: white; color: #94a3b8; display: flex; align-items: center;
            justify-content: center; cursor: pointer; transition: all 0.15s; font-size: 14px;
        }
        .pb-col-add-btn:hover { border-color: #1967d2; color: #1967d2; transform: scale(1.1); }
        .pb-grid-cell-placeholder {
            min-height: 60px; border: 2px dashed #cbd5e1; border-radius: 6px;
            display: flex; align-items: center; justify-content: center;
            color: #94a3b8; font-size: 11px; cursor: pointer;
            transition: all 0.15s;
        }
        .pb-grid-cell-placeholder:hover {
            border-color: #818cf8; color: #1967d2; background: #f5f3ff;
        }
        body.pb-drag-active .pb-grid-cell-placeholder { border-color: #1967d2; background: #f5f3ff; }

        /* STRUCTURE PICKER */
        .pb-structure-picker {
            width: 100%; display: flex; flex-direction: column; align-items: center;
            justify-content: center; padding: 24px 16px; grid-column: 1 / -1;
            border: 2px dashed #cbd5e1; border-radius: 6px; min-height: 80px;
        }
        .pb-structure-picker-title { font-size: 13px; color: #64748b; font-weight: 500; margin-bottom: 16px; }
        .pb-structure-picker-options { display: flex; gap: 8px; flex-wrap: wrap; justify-content: center; }
        .pb-structure-preset {
            width: 64px; height: 44px; border: 2px dashed #cbd5e1; border-radius: 6px;
            cursor: pointer; padding: 6px; transition: all 0.15s; background: #fff;
        }
        .pb-structure-preset:hover { border-color: #1967d2; background: #f5f3ff; }
        .pb-preset-icon { display: flex; gap: 2px; height: 100%; }
        .pb-preset-col { flex: 1; border: 1px dashed #94a3b8; background: #f1f5f9; border-radius: 2px; }
        .pb-structure-picker-skip {
            margin-top: 12px; background: none; border: none; color: #94a3b8;
            font-size: 12px; cursor: pointer; font-family: inherit; transition: color 0.15s;
        }
        .pb-structure-picker-skip:hover { color: #1967d2; }

        /* EMPTY CANVAS — 60%-wide, centered drop zone */
        .pb-empty-canvas {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            width: 60%; min-height: 280px; margin: 24px auto; padding: 24px;
            border: 2px dashed #d1d1d1; border-radius: 12px;
            color: #4f4f4f; transition: border-color 0.2s, background 0.2s; text-align: center;
        }
        .pb-empty-canvas:hover, body.pb-drag-active .pb-empty-canvas { border-color: #818cf8; background: #f5f3ff; }
        .pb-empty-canvas-add {
            width: 48px; height: 48px; border-radius: 50%; border: none;
            background: #1967d2; color: #fff; font-size: 18px; line-height: 1; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: background 0.15s, transform 0.15s; margin-bottom: 14px; padding: 0;
        }
        .pb-empty-canvas-add:hover { background: #4f46e5; transform: scale(1.06); }
        .pb-empty-canvas p { color: #4f4f4f; font-size: 14px; text-align: center; margin: 0; font-family: 'Vazirmatn', 'Segoe UI', sans-serif; }
        /* Smaller drop zone shown after at least one container already
           exists (Fix 1) — same dashed-box look as the root .pb-empty-canvas,
           just shorter. */
        .pb-empty-canvas.pb-between-containers { min-height: 60px; width: 60%; margin: 20px auto; }
        /* Spacing between root containers themselves (the wrapper added
           around each one for the before-canvas insert flow). */
        .pb-root-fragment { margin-bottom: 20px; }
        /* Inline drop-zone states (STATE 2/3) — everything renders inside the
           dashed box itself, no overlay/backdrop. */
        .pb-dropzone-state-initial,
        .pb-dropzone-state-layout,
        .pb-dropzone-state-presets { width: 100%; display: flex; flex-direction: column; align-items: center; }
        /* Positioning context for the before-canvas's close (×) button. */
        .pb-dropzone-state-initial { position: relative; }
        .pb-dropzone-state-layout .pb-chooser-header,
        .pb-dropzone-state-presets .pb-chooser-header { width: 100%; border-bottom: none; padding: 0 0 12px; }
        .pb-dropzone-state-presets .pb-chooser-grid {
            display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px;
            width: 100%; max-height: none; padding: 4px 0 0;
        }

        /* SIDEBAR STYLES */
        .pb-sidebar-header {
            padding: 14px 16px; border-bottom: 1px solid #e6e9ec;
            font-size: 13px; font-weight: 600; color: #555555;
        }
        .pb-sidebar-tabs { display: flex; border-bottom: 1px solid #e6e9ec; }
        .pb-sidebar-tab {
            flex: 1; padding: 10px 8px; text-align: center; font-size: 12px;
            cursor: pointer; color: #9b9b9b; border-bottom: 2px solid transparent;
            transition: all 0.15s; font-family: inherit; background: none;
            border-top: none; border-left: none; border-right: none;
        }
        .pb-sidebar-tab.active { color: #1967d2; border-bottom-color: #1967d2; font-weight: 500; }
        .pb-accordion-header {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px 16px; cursor: pointer; font-size: 13px; font-weight: 500;
            color: #555555; border-bottom: 1px solid #e6e9ec; background: #f9f9f9;
            user-select: none;
        }
        .pb-accordion-header:hover { background: #efefef; }
        .pb-accordion-body { padding: 12px 16px; border-bottom: 1px solid #e6e9ec; background: #ffffff; }
        .pb-field { margin-bottom: 12px; }
        .pb-label { display: block; font-size: 11px; color: #555555; margin-bottom: 4px; font-weight: 500; }
        .pb-input {
            width: 100%; height: 25px; padding: 0 10px; border: 1px solid #d5d8dc; border-radius: 6px;
            font-size: 12px; font-family: inherit; outline: none; transition: border-color 0.15s;
            background: #ffffff; color: #555555;
        }
        .pb-input:focus { border-color: #9b9b9b; box-shadow: 0 0 0 2px rgba(155,155,155,0.15); }
        .pb-select:hover { border-color: #1967d2; }
        .pb-input::placeholder { color: #aaaaaa; opacity: 1; }
        .pb-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24'%3E%3Cpath fill='%236b7280' d='M7 10l5 5 5-5z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: left 8px center;
            padding-left: 28px; cursor: pointer;
        }
        .pb-row { display: flex; gap: 8px; align-items: center; }
        .pb-toggle { position: relative; width: 40px; height: 22px; flex-shrink: 0; }
        .pb-toggle input { opacity: 0; width: 0; height: 0; }
        .pb-toggle-slider { position: absolute; inset: 0; background: #e5e7eb; border-radius: 22px; cursor: pointer; transition: background 0.2s; }
        .pb-toggle-slider::before { content: ''; position: absolute; width: 16px; height: 16px; left: 3px; bottom: 3px; background: white; border-radius: 50%; transition: transform 0.2s; }
        .pb-toggle input:checked + .pb-toggle-slider { background: #1967d2; }
        .pb-toggle input:checked + .pb-toggle-slider::before { transform: translateX(18px); }
        .pb-toggle-text { position:relative; display:inline-flex; align-items:center; justify-content:center; width:64px; height:24px; border-radius:12px; background:#e5e7eb; cursor:pointer; transition:background 0.2s; border:none; padding:0; }
        .pb-toggle-text.active { background:#1967d2; }
        .pb-toggle-text-slider { font-size:11px; font-weight:500; color:#fff; user-select:none; pointer-events:none; }
        .pb-toggle-text:not(.active) .pb-toggle-text-slider { color:#6b7280; }
        .pb-4-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; }
        /* Phase 4.2: shared link/unlink toggle for every 4-side dimensions
           control (padding, margin, border-width, border-radius). */
        .pb-link-btn {
            width: 25px; height: 25px; flex-shrink: 0; display: flex; align-items: center;
            justify-content: center; padding: 0; border: none; border-radius: 4px;
            background: #9ca3af; color: #ffffff; cursor: pointer; font-size: 11px; transition: all 0.15s;
        }
        .pb-link-btn:hover { background: #6b7280; }
        .pb-link-btn.active { background: #9ca3af; color: #ffffff; }
        .pb-btn-group { display: flex; border: 1px solid #d5d8dc; border-radius: 6px; overflow: hidden; }
        .pb-btn-group button {
            flex: 1; padding: 6px 4px; border: none; background: #f9f9f9; cursor: pointer;
            font-size: 11px; color: #555555; border-right: 1px solid #d5d8dc;
            transition: all 0.15s; font-family: inherit;
        }
        .pb-btn-group button:last-child { border-right: none; }
        .pb-btn-group button:hover { background: #e5e7eb; color: #555555; }
        .pb-btn-group button.active { background: #1967d2; color: #fff; }
        /* دکمه‌های فقط‌آیکون (بدون متن) داخل pb-btn-group — سایز یکسان با
           pb-link-btn (25px)؛ فقط سایز عوض می‌شه، بکگراند/بردر دست‌نخورده می‌مونه */
        .pb-btn-group-icons button { flex: none; width: 25px; height: 25px; padding: 0; display: flex; align-items: center; justify-content: center; line-height: 1; }
        .pb-unit-input { display: flex; }
        .pb-unit-input input { border-radius: 6px 0 0 6px; border-right: none; }
        .pb-unit-input select { border-radius: 0 6px 6px 0; width: auto; min-width: 52px; padding: 6px 4px; font-size: 11px; }
        .pb-color-row { display: flex; gap: 6px; align-items: center; }
        .pb-color-preview {
            width: 32px; height: 32px; border-radius: 6px; cursor: pointer;
            flex-shrink: 0; padding: 0; border: 1px solid #e5e7eb;
            background-image: repeating-conic-gradient(#e5e7eb 0% 25%, transparent 0% 50%);
            background-size: 8px 8px; background-position: 0 0;
            position: relative; overflow: hidden;
        }
        .pb-color-preview::after {
            content: ''; position: absolute; inset: 0; border-radius: inherit;
        }

        /* ═══ COLOR PICKER POPUP ═══ */
        .pb-color-picker {
            position: fixed; z-index: 10002; width: 272px;
            background: #fff; border-radius: 10px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.22), 0 2px 8px rgba(0,0,0,0.1);
            direction: ltr; user-select: none; overflow: hidden;
        }
        .pb-cp-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 9px 12px 8px; border-bottom: 1px solid #f1f5f9;
        }
        .pb-cp-title { font-size: 12px; font-weight: 600; color: #374151; direction: rtl; }
        .pb-cp-tools { display: flex; gap: 2px; }
        .pb-cp-tools button {
            width: 27px; height: 27px; border: none; background: transparent;
            border-radius: 5px; cursor: pointer; color: #9ca3af; font-size: 12px;
            display: flex; align-items: center; justify-content: center; padding: 0;
        }
        .pb-cp-tools button:hover { background: #f3f4f6; color: #374151; }
        .pb-cp-gradient {
            width: 100%; height: 190px; position: relative; cursor: crosshair; display: block;
        }
        .pb-cp-dot {
            position: absolute; width: 14px; height: 14px; border-radius: 50%;
            border: 2.5px solid #fff; box-shadow: 0 0 0 1px rgba(0,0,0,0.25), 0 1px 4px rgba(0,0,0,0.3);
            transform: translate(-50%,-50%); pointer-events: none;
        }
        .pb-cp-sliders-row {
            display: flex; align-items: center; gap: 10px; padding: 10px 12px 6px;
        }
        .pb-cp-preview-dot {
            width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
            border: 1px solid rgba(0,0,0,0.12);
        }
        .pb-cp-sliders { flex: 1; display: flex; flex-direction: column; gap: 9px; }
        .pb-cp-slider-wrap { position: relative; height: 13px; border-radius: 7px; overflow: hidden; border: 1px solid rgba(0,0,0,0.07); }
        .pb-cp-hue-wrap {
            background: linear-gradient(to right,#f00 0%,#ff0 17%,#0f0 33%,#0ff 50%,#00f 67%,#f0f 83%,#f00 100%);
        }
        .pb-cp-alpha-bg {
            background-image: repeating-conic-gradient(#ccc 0% 25%, transparent 0% 50%);
            background-size: 6px 6px; position: absolute; inset: 0;
        }
        .pb-cp-alpha-fg { position: absolute; inset: 0; }
        input[type=range].pb-cp-slider {
            -webkit-appearance: none; appearance: none;
            position: absolute; inset: 0; width: 100%; height: 100%;
            background: transparent; cursor: pointer; border: none; outline: none; padding: 0; margin: 0;
        }
        input[type=range].pb-cp-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 15px; height: 15px; border-radius: 50%;
            background: #fff; border: 2px solid #fff;
            box-shadow: 0 0 0 1px rgba(0,0,0,0.25), 0 1px 4px rgba(0,0,0,0.25);
            cursor: pointer;
        }
        .pb-cp-format-row {
            display: flex; align-items: center; gap: 6px; padding: 0 12px 10px;
        }
        .pb-cp-format-tabs {
            display: flex; border: 1px solid #e5e7eb; border-radius: 6px; overflow: hidden; flex-shrink: 0;
        }
        .pb-cp-format-tabs button {
            padding: 4px 7px; font-size: 10px; font-weight: 600; background: #fff;
            border: none; cursor: pointer; color: #9ca3af; letter-spacing: 0.3px;
        }
        .pb-cp-format-tabs button.active { background: #f3f4f6; color: #374151; }
        .pb-cp-format-tabs button:hover:not(.active) { background: #f9fafb; }
        .pb-cp-hex-input {
            flex: 1; height: 30px; border: 1px solid #e5e7eb; border-radius: 6px;
            padding: 0 8px; font-size: 12px; font-family: monospace; color: #374151;
            text-transform: uppercase; letter-spacing: 0.5px; outline: none;
        }
        .pb-cp-hex-input:focus { border-color: #1967d2; box-shadow: 0 0 0 2px rgba(99,102,241,0.15); }
        .pb-cp-swatches {
            display: flex; flex-wrap: wrap; gap: 5px; padding: 8px 12px 11px;
            border-top: 1px solid #f1f5f9;
        }
        .pb-cp-swatch {
            width: 21px; height: 21px; border-radius: 4px; cursor: pointer;
            border: 1px solid rgba(0,0,0,0.1); transition: transform 0.1s;
        }
        .pb-cp-swatch:hover { transform: scale(1.2); }

        /* 4-GRID LABELS (Part A — file 03) */
        .pb-4-grid-labels { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; font-size: 10px; color: #94a3b8; text-align: center; margin-top: 2px; }

        /* Phase 7.1: compact, consistent 8px vertical rhythm for the
           "طرح‌بندی پیشرفته" (Advanced-tab layout) panel specifically —
           visual/spacing only, replaces the ad hoc 4px/6px/12px margins
           that were scattered across its individual controls before. */
        .pb-compact-body .pb-field { margin-bottom: 8px; }
        .pb-compact-body .pb-field:last-child { margin-bottom: 0; }

        /* STATE TABS */
        .pb-state-tabs { display: flex; gap: 4px; margin-bottom: 10px; }
        .pb-state-tabs button { flex: 1; padding: 6px; border: 1px solid #e5e7eb; background: #fff; color: #6b7280; border-radius: 6px; font-size: 11px; cursor: pointer; font-family: inherit; transition: all 0.15s; }
        .pb-state-tabs button.active { background: #1967d2; color: #fff; border-color: #1967d2; }

        /* TOAST */
        .pb-toast {
            position: fixed; bottom: 24px; right: 24px; z-index: 9999;
            padding: 12px 20px; border-radius: 8px; font-size: 13px; font-weight: 500;
            box-shadow: 0 4px 16px rgba(0,0,0,0.15); transition: all 0.3s;
        }
        .pb-toast.success { background: #10b981; color: white; }
        .pb-toast.error { background: #ef4444; color: white; }

        /* CONTEXT MENU */
        .pb-context-menu {
            position: fixed; z-index: 10000; background: #fff; border-radius: 8px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.18), 0 2px 8px rgba(0,0,0,0.08);
            min-width: 220px; padding: 4px 0; font-size: 13px; direction: rtl;
            user-select: none;
        }
        .pb-context-menu-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 8px 14px; cursor: pointer; color: #374151; transition: background 0.1s;
        }
        .pb-context-menu-item:hover { background: #f0ecff; color: #1967d2; }
        .pb-context-menu-item.disabled {
            opacity: 0.4; cursor: not-allowed; pointer-events: none;
        }
        .pb-context-menu-item.danger { color: #ef4444; }
        .pb-context-menu-item.danger:hover { background: #fef2f2; color: #dc2626; }
        /* Phase 3.8: icon + label as one flex group so justify-content:
           space-between on the item still puts the shortcut hint at the
           opposite end (right-aligned in this RTL menu, i.e. visually left
           in an LTR reading — "left-aligned in RTL" per the plan). */
        .pb-context-menu-label { display: flex; align-items: center; gap: 9px; }
        .pb-context-menu-label i { width: 13px; text-align: center; font-size: 12px; color: #9ca3af; }
        .pb-context-menu-item:hover .pb-context-menu-label i { color: inherit; }
        .pb-context-menu-shortcut { font-size: 11px; color: #94a3b8; direction: ltr; }
        .pb-context-menu-separator { height: 1px; background: #e5e7eb; margin: 4px 0; }

        /* CONTAINER CHOOSER (Phase 1 — single-instance overlay) */
        .pb-container-chooser-backdrop {
            position: fixed; inset: 0; background: rgba(15,15,26,0.45); z-index: 10001;
        }
        .pb-container-chooser {
            position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
            z-index: 10002; background: #fff; border-radius: 12px; width: 420px;
            max-width: calc(100vw - 32px); box-shadow: 0 16px 48px rgba(0,0,0,0.25);
            direction: rtl;
        }
        .pb-chooser-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 16px; border-bottom: 1px solid #e2e8f0;
        }
        .pb-chooser-title { font-size: 13px; font-weight: 600; color: #1e293b; font-family: 'Vazirmatn', 'Segoe UI', sans-serif; }
        .pb-chooser-back, .pb-chooser-close {
            width: 28px; height: 28px; display: flex; align-items: center; justify-content: center;
            border: none; background: none; color: #6b7280; cursor: pointer; border-radius: 6px;
            font-size: 13px; transition: all 0.15s;
        }
        .pb-chooser-back:hover, .pb-chooser-close:hover { background: #f1f5f9; color: #1967d2; }
        .pb-chooser-grid {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px;
            padding: 16px; max-height: 60vh; overflow-y: auto;
        }
        .pb-chooser-preset {
            border: 2px solid #e2e8f0; border-radius: 8px; background: #fff;
            padding: 8px 4px; cursor: pointer; transition: all 0.15s;
            display: flex; align-items: center; justify-content: center;
        }
        .pb-chooser-preset:hover { border-color: #1967d2; background: #f5f3ff; }
        .pb-chooser-preset svg rect { fill: #D5DADE; }
        .pb-chooser-preset:hover svg rect { fill: #a5b4fc; }

        /* POPUP 1 — layout type (flexbox / grid) options */
        .pb-layout-type-options { display: flex; gap: 16px; padding: 24px 20px; }
        .pb-layout-type-option {
            flex: 1; display: flex; flex-direction: column; align-items: center; gap: 10px;
            border: 2px solid #e2e8f0; border-radius: 10px; background: #fff;
            padding: 20px 12px; cursor: pointer; transition: all 0.15s; font-family: inherit;
            font-size: 13px; font-weight: 500; color: #1e293b;
        }
        .pb-layout-type-option span { white-space: nowrap; font-size: 13px; font-weight: 400; font-family: 'Vazirmatn', 'Segoe UI', sans-serif; }
        .pb-layout-type-option:hover { border-color: #1967d2; background: #f5f3ff; }

        /* POPUP 2A — flex-direction toggle */
        .pb-chooser-direction-toggle { display: flex; gap: 8px; padding: 0 16px 12px; justify-content: center; }
        .pb-chooser-direction-toggle button {
            width: 34px; height: 34px; border: 2px solid #e2e8f0; border-radius: 8px;
            background: #fff; color: #6b7280; cursor: pointer; transition: all 0.15s;
            display: flex; align-items: center; justify-content: center; font-size: 13px;
        }
        .pb-chooser-direction-toggle button:hover { border-color: #a5b4fc; }
        .pb-chooser-direction-toggle button.active { border-color: #1967d2; background: #1967d2; color: #fff; }

        /* WIDGET WRAPPER — Elementor-exact: green #6e6e6e, outline (no layout shift) */
        .pb-widget-wrapper {
            position: relative; outline: 1px solid transparent; outline-offset: 0;
            transition: outline-color 0.12s, outline-width 0.12s; width: 100%;
        }
        .pb-widget-wrapper:hover { outline: 1px dashed #6e6e6e; }
        .pb-widget-wrapper.pb-selected { outline: 1px dashed #6e6e6e; }
        /* Minimal widget controls — no floating bar, just two small hover-only
           circles: pencil top-left (edit), × top-right (delete). */
        .pb-widget-edit-btn {
            position: absolute; top: 0; left: 0;
            width: 18px; height: 18px;
            border-radius: 0;
            background: #6e6e6e;
            border: none;
            color: white;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; font-size: 10px; opacity: 0; transition: opacity 0.15s;
            z-index: 20;
        }
        .pb-widget-delete-btn { display: none; }
        .pb-widget-wrapper:hover .pb-widget-edit-btn,
        .pb-widget-wrapper.pb-selected .pb-widget-edit-btn {
            opacity: 1;
        }
        .pb-widget-edit-btn:hover { background: #555555; }
        .pb-widget-preview { pointer-events: none; min-height: 24px; }

        /* WIDGET PICKER */
        .pb-widget-picker {
            position: absolute; top: 30px; right: 0; background: #1e293b; border: 1px solid #334155;
            border-radius: 8px; padding: 6px; z-index: 100; display: flex; gap: 4px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
        }
        .pb-widget-picker button {
            padding: 6px 10px; border: none; border-radius: 6px; cursor: pointer;
            background: #334155; color: #e2e8f0; font-size: 11px; font-family: inherit;
            white-space: nowrap; transition: background 0.15s;
        }
        .pb-widget-picker button:hover { background: #d97706; color: white; }

        /* ADD CONTAINER BTN */
        .pb-add-container-btn {
            width: 100%; padding: 10px; border: 2px dashed #cbd5e1; border-radius: 8px;
            background: transparent; cursor: pointer; color: #94a3b8; font-size: 13px;
            margin-top: 8px; transition: all 0.15s; font-family: inherit;
            display: flex; align-items: center; justify-content: center; gap: 6px;
        }
        .pb-add-container-btn:hover { border-color: #818cf8; color: #1967d2; background: #f5f3ff; }

        /* BREAKPOINT SWITCHER (Part A — file 01) */
        .pb-bp-switcher { display:inline-flex; gap:2px; }
        /* ── Icon Picker chips ── */
        .pb-chip { padding:4px 10px; border:1px solid #e5e7eb; border-radius:20px; background:#fff; color:#6b7280; font-size:11px; cursor:pointer; font-family:inherit; transition:all .15s; white-space:nowrap; }
        .pb-chip:hover { border-color:#9b9b9b; color:#555555; background:#f1f5f9; }
        .pb-chip-active { padding:4px 10px; border:1px solid #9b9b9b; border-radius:20px; background:#9b9b9b; color:#fff; font-size:11px; cursor:pointer; font-family:inherit; white-space:nowrap; }
        .pb-bp-switcher button { width:22px; height:22px; border:1px solid #d5d8dc; background:#f9f9f9; border-radius:4px; cursor:pointer; font-size:11px; padding:0; color:#555555; }
        .pb-bp-switcher button.active { background:#555555; border-color:#555555; color:#ffffff; }
        .pb-bp-dropdown { position:relative; display:inline-block; }
        .pb-bp-dropdown-btn { width:25px; height:25px; border:1px solid #d5d8dc; background:#f9f9f9; border-radius:4px; cursor:pointer; font-size:11px; padding:0; color:#555555; display:flex; align-items:center; justify-content:center; }
        .pb-bp-dropdown-btn:hover { background:#f9f9f9; color:#1967d2; border-color:#1967d2; }
        .pb-bp-dropdown-menu { position:absolute; top:26px; left:0; background:#fff; border:1px solid #d5d8dc; border-radius:4px; box-shadow:0 2px 8px rgba(0,0,0,0.1); z-index:9999; display:flex; flex-direction:column; min-width:20px; }
        .pb-bp-dropdown-menu button { width:20px; height:20px; border:none; background:transparent; cursor:pointer; font-size:10px; color:#555555; display:flex; align-items:center; justify-content:center; }
        .pb-bp-dropdown-menu button:hover { background:#f5f5f5; color:#1967d2; }
        .pb-bp-dropdown-menu button.active { background:#555555; color:#fff; }
        .mdi { font-size: 14px; line-height: 1; }
        .pb-slider { -webkit-appearance:none; appearance:none; width:100%; height:3px; background:#d5d8dc; border-radius:2px; outline:none; cursor:pointer; }
        .pb-slider::-webkit-slider-thumb { -webkit-appearance:none; appearance:none; width:14px; height:14px; background:#555555; border-radius:50%; cursor:pointer; border:2px solid #fff; box-shadow:0 1px 3px rgba(0,0,0,0.2); }
        .pb-slider::-moz-range-thumb { width:14px; height:14px; background:#555555; border-radius:50%; cursor:pointer; border:2px solid #fff; box-shadow:0 1px 3px rgba(0,0,0,0.2); }

        /* RESPONSIVE */
        @media (max-width: 1024px) { #pb-left-panel { width: 260px; min-width: 260px; } }
        @media (max-width: 768px) {
            #pb-app { flex-direction: column; }
            #pb-left-panel { width: 100%; min-width: 100%; height: 50vh; border-right: none; border-top: 1px solid #e2e8f0; }
        }

        /* ELEMENT ITEMS — 2-column card grid */
        .pb-element-item {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 6px; padding: 12px 6px 10px; border-radius: 6px; cursor: grab;
            color: #64748b; font-size: 11px; font-family: inherit; text-align: center;
            background: transparent; border: 1px solid #e2e8f0;
            transition: all 0.15s; user-select: none; min-height: 64px;
            line-height: 1.3;
        }
        .pb-element-item:hover {
            background: #eaf2fc; color: #1967d2; border-color: #1967d2;
            transform: translateY(-1px); box-shadow: 0 2px 8px rgba(25,103,210,0.15);
        }
        .pb-element-item:active { cursor: grabbing; transform: translateY(0); }
        /* Grid rows auto-size off each item's *specified* min-height, not
           off a flex-column child's rendered content height — an oversized
           icon inside a 64px-min-height item just overflows/overlaps the
           row below it instead of growing the row. Items holding a --2x
           icon need their own explicit min-height so the row actually
           grows. Padding/gap also tightened here (vs. the 12/6/10 + 6px
           gap base) so the box comes out square (~85px, matching the grid
           column width) instead of a tall rectangle. */
        .pb-element-item--tall { min-height: 85px; padding: 7px 6px; gap: 4px; }
        .pb-el-icon {
            font-size: 22px; width: 40px; height: 40px; display: flex;
            align-items: center; justify-content: center; border-radius: 6px;
            background: transparent; border: 1px solid #e2e8f0; flex-shrink: 0;
        }
        /* Enlarged, borderless variant — only for icons explicitly redone so
           far (container/grid/site-logo/nav-menu/search-bar); the rest of
           the panel keeps the original 40px/bordered look until they're
           redone too. Box scaled proportionally with the glyph (same
           ~0.55 font/box ratio as the original 22px/40px) so it doesn't
           look like an oversized empty ring around a smaller icon. */
        .pb-el-icon--2x {
            font-size: 28px; width: 51px; height: 51px; border: none;
        }
        /* @mdi/font's own .mdi selector sets its own font-size (14px) on the
           <i>, which beats plain inheritance from the parent .pb-el-icon
           span regardless of the span's font-size — so an mdi glyph never
           actually grew with its box, unlike fa-solid/fa-regular icons
           (which set no font-size of their own and do inherit normally).
           `.pb-el-icon i` has higher specificity than `.mdi` alone, so this
           forces every icon inside the box — mdi or fa — to size off the
           box's own font-size instead. */
        .pb-el-icon i { font-size: inherit; }
        .pb-drop-active {
            outline: 2px dashed #7c3aed !important;
            outline-offset: -2px;
            background: rgba(124, 58, 237, 0.08) !important;
        }
        /* Show all drop zones when dragging from panel */
        body.pb-drag-active .pb-children-area {
            outline: 1px dashed rgba(99,102,241,0.25);
            outline-offset: -1px;
        }
        body.pb-drag-active .pb-drop-active {
            outline: 2px dashed #7c3aed !important;
            background: rgba(124,58,237,0.1) !important;
        }

        /* RESPONSIVE VISIBILITY (Part E — file 06) */
        @media (min-width: 1025px) { .pb-hide-desktop { display:none !important; } }
        @media (min-width: 768px) and (max-width: 1024px) { .pb-hide-tablet { display:none !important; } }
        @media (max-width: 767px) { .pb-hide-mobile { display:none !important; } }
        /* Canvas preview overlay for hidden-at-breakpoint */
        .pb-hide-overlay {
            position: absolute; inset: 0; z-index: 10; pointer-events: none;
            background: repeating-linear-gradient(45deg, rgba(239,68,68,0.08) 0, rgba(239,68,68,0.08) 10px, transparent 10px, transparent 20px);
            display: flex; align-items: center; justify-content: center;
        }
        .pb-hide-badge {
            background: rgba(239,68,68,0.85); color: white; font-size: 11px;
            padding: 3px 10px; border-radius: 4px; font-weight: 600;
        }
        /* ──── Fix TinyMCE flex layout در sidebar builder ──── */
        /* مشکل: .tox-tinymce بدون flex اجرا می‌شود → toolbar همه ارتفاع را می‌گیرد → iframe=0px */
        .tox.tox-tinymce {
            display: flex !important;
            flex-direction: column !important;
        }
        .tox .tox-editor-container {
            display: flex !important;
            flex-direction: column !important;
            flex: 1 1 auto !important;
            min-height: 0 !important;
        }
        .tox .tox-editor-header {
            flex: 0 0 auto !important;
        }
        .tox .tox-sidebar-wrap {
            display: flex !important;
            flex-direction: row !important;
            flex: 1 1 auto !important;
            min-height: 0 !important;
        }
        .tox .tox-edit-area {
            flex: 1 1 auto !important;
            min-height: 0 !important;
        }
        .tox .tox-edit-area__iframe {
            height: 100% !important;
        }
    </style>
</head>
<body>
@php
    // site-logo widget auto-sync default (see pageBuilder()'s siteLogoUrl
    // param / renderWidgetHTML()'s site-logo branch) — same source and same
    // defensive try/catch as the frontend renderer's fallback in
    // _render_functions.blade.php.
    try {
        $pbSiteLogoUrl = \App\Models\Setting::get('site_logo', '');
    } catch (\Throwable $e) {
        $pbSiteLogoUrl = '';
    }
@endphp
<script id="pb-config-data" type="application/json">{!! json_encode($builderConfig ?? $page->config ?? ['version'=>'1.0','containers'=>[]]) !!}</script>
<div x-data="pageBuilder(JSON.parse(document.getElementById('pb-config-data').textContent), '{{ $builderSaveUrl ?? route('builder.save', $page->id) }}', '{{ $builderPublishUrl ?? route('builder.publish', $page->id) }}', '{{ csrf_token() }}', @js($pbSiteLogoUrl))"
     @change.window="autoSave()">

    <!-- TOOLBAR -->
    <div id="pb-toolbar">
        <div class="pb-toolbar-logo">&#9889; ArtMentor</div>
        <div class="pb-toolbar-center">
            <button class="pb-btn pb-btn-ghost pb-btn-icon" @click="undo()" :disabled="historyIndex <= 0" title="واگرد (Ctrl+Z)">&#8617;</button>
            <button class="pb-btn pb-btn-ghost pb-btn-icon" @click="redo()" :disabled="historyIndex >= history.length - 1" title="تکرار (Ctrl+Y)">&#8618;</button>
            <button id="pb-open-chooser-btn" class="pb-btn pb-btn-ghost pb-btn-icon" @click="openContainerChooser()" title="{{ __('builder.add_structure') }}" aria-label="{{ __('builder.add_structure') }}">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
            </button>

            <!-- RESPONSIVE SWITCHER (Phase 5.1/5.2) — always-available device
                 radio group; the close (×) button only appears once a
                 non-desktop device is active, since there's nothing to
                 "close" from desktop. -->
            <div id="pb-responsive-switcher" role="radiogroup" aria-label="{{ __('builder.device_switcher') }}">
                <button type="button" class="pb-rs-btn" :class="{ active: activeBreakpoint === 'desktop' }"
                        @click="activeBreakpoint = 'desktop'" role="radio" :aria-checked="activeBreakpoint === 'desktop'"
                        title="{{ __('builder.desktop') }}" aria-label="{{ __('builder.desktop') }}">
                    <i class="fa-solid fa-desktop" aria-hidden="true"></i>
                </button>
                <button type="button" class="pb-rs-btn" :class="{ active: activeBreakpoint === 'tablet' }"
                        @click="activeBreakpoint = 'tablet'" role="radio" :aria-checked="activeBreakpoint === 'tablet'"
                        title="{{ __('builder.tablet') }}" aria-label="{{ __('builder.tablet') }}">
                    <i class="fa-solid fa-tablet-screen-button" aria-hidden="true"></i>
                </button>
                <button type="button" class="pb-rs-btn" :class="{ active: activeBreakpoint === 'mobile' }"
                        @click="activeBreakpoint = 'mobile'" role="radio" :aria-checked="activeBreakpoint === 'mobile'"
                        title="{{ __('builder.mobile') }}" aria-label="{{ __('builder.mobile') }}">
                    <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i>
                </button>
                <button type="button" class="pb-rs-btn pb-rs-close" x-show="activeBreakpoint !== 'desktop'"
                        @click="activeBreakpoint = 'desktop'"
                        title="{{ __('builder.back_to_desktop') }}" aria-label="{{ __('builder.back_to_desktop') }}">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <!-- نشانگر وضعیت ذخیره -->
            <span x-show="isDirty && saveStatus==='idle'" style="font-size:11px;color:#facc15;display:flex;align-items:center;gap:4px">
                <span style="width:7px;height:7px;border-radius:50%;background:#facc15;display:inline-block"></span> تغییرات ذخیره نشده
            </span>
            <span x-show="saveStatus==='saved'" style="font-size:11px;color:#4ade80;display:flex;align-items:center;gap:4px">
                <i class="fa-solid fa-circle-check" style="font-size:12px"></i> ذخیره شد
            </span>
            <span x-show="saveStatus==='published'" style="font-size:11px;color:#4ade80;display:flex;align-items:center;gap:4px">
                <i class="fa-solid fa-circle-check" style="font-size:12px"></i> منتشر شد
            </span>
        </div>
        <div class="pb-toolbar-right">
            <a href="{{ $builderPreviewUrl ?? '/page/' . $page->slug }}" target="_blank" class="pb-btn pb-btn-ghost" style="text-decoration:none">پیش‌نمایش &#8599;</a>

            <!-- دکمه ذخیره -->
            <button class="pb-btn"
                    @click="save()"
                    :disabled="isSaving || isPublishing"
                    :style="saveStatus==='saved'
                        ? 'background:#166534;color:#fff;border-color:#166534'
                        : (isDirty ? 'background:#374151;color:#fff;border-color:#374151' : '')">
                <template x-if="saveStatus==='saving'">
                    <span style="display:flex;align-items:center;gap:6px"><i class="fa-solid fa-circle-notch fa-spin" style="font-size:11px"></i> در حال ذخیره...</span>
                </template>
                <template x-if="saveStatus==='saved'">
                    <span style="display:flex;align-items:center;gap:6px"><i class="fa-solid fa-check"></i> ذخیره شد</span>
                </template>
                <template x-if="saveStatus!=='saving' && saveStatus!=='saved'">
                    <span>ذخیره</span>
                </template>
            </button>

            <!-- دکمه انتشار -->
            <button class="pb-btn pb-btn-success"
                    @click="publish()"
                    :disabled="isSaving || isPublishing"
                    :style="saveStatus==='published' ? 'background:#166534;border-color:#166534' : ''">
                <template x-if="saveStatus==='publishing'">
                    <span style="display:flex;align-items:center;gap:6px"><i class="fa-solid fa-circle-notch fa-spin" style="font-size:11px"></i> در حال انتشار...</span>
                </template>
                <template x-if="saveStatus==='published'">
                    <span style="display:flex;align-items:center;gap:6px"><i class="fa-solid fa-check"></i> منتشر شد</span>
                </template>
                <template x-if="saveStatus!=='publishing' && saveStatus!=='published'">
                    <span>انتشار</span>
                </template>
            </button>
        </div>
    </div>

    <!-- MAIN APP -->
    <div id="pb-app">

        <!-- CANVAS -->
        <div id="pb-canvas-wrap" @click.self="selected = null" :style="canvasWrapStyle()">
            <div id="pb-canvas">

                <!-- Hover + Custom CSS injection (Part A — file 02, Part D — file 06) -->
                <style x-html="config.containers.map(c => generateHoverCSSRecursive(c) + '\n' + generateCustomCSSRecursive(c)).join('\n')"></style>

                <!-- Empty state — drop zone: entire creation flow (layout type → structure
                     presets) renders INLINE inside this dashed box via dropZoneStep, no
                     overlay/backdrop. Dragging any element directly onto it also works
                     (initElementPanelDrag()'s empty-canvas branch). -->
                <div class="pb-empty-canvas"
                     x-show="config.containers.length === 0"
                     x-cloak>

                    <!-- STATE 1 — initial -->
                    <div class="pb-dropzone-state-initial" x-show="dropZoneStep === 'initial'">
                        <button type="button" class="pb-empty-canvas-add" @click.stop="dropZoneStep = 'layout-type'" title="{{ __('builder.add_structure') }}" aria-label="{{ __('builder.add_structure') }}">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        </button>
                        <p>آیتم مورد نظر خود را اینجا کشیده و رها کنید</p>
                    </div>

                    <!-- STATE 2 — layout type selector (flex vs grid) -->
                    <div class="pb-dropzone-state-layout" x-show="dropZoneStep === 'layout-type'" x-cloak>
                        <div class="pb-chooser-header">
                            <button class="pb-chooser-back" @click.stop="dropZoneBack()" title="{{ __('builder.back') }}" aria-label="{{ __('builder.back') }}">
                                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                            </button>
                            <div class="pb-chooser-title">از کدام چیدمان می‌خواهید استفاده کنید؟</div>
                            <button class="pb-chooser-close" @click.stop="dropZoneReset()" title="{{ __('builder.close') }}" aria-label="{{ __('builder.close') }}">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="pb-layout-type-options">
                            <button type="button" class="pb-layout-type-option" data-layout-type="flex" @click.stop="dropZoneNext('flex')">
                                <svg width="48" height="32" viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <rect x="2" y="4" width="16" height="24" rx="2" fill="#D5DADE"></rect>
                                    <rect x="22" y="4" width="24" height="24" rx="2" fill="#D5DADE"></rect>
                                </svg>
                                <span>فلکس باکس</span>
                            </button>
                            <button type="button" class="pb-layout-type-option" data-layout-type="grid" @click.stop="dropZoneNext('grid')">
                                <svg width="48" height="32" viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <rect x="2" y="2" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                    <rect x="26" y="2" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                    <rect x="2" y="17" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                    <rect x="26" y="17" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                </svg>
                                <span>شبکه‌ای</span>
                            </button>
                        </div>
                    </div>

                    <!-- STATE 3A/3B — flex / grid structure presets -->
                    <div class="pb-dropzone-state-presets" x-show="dropZoneStep === 'flex-presets' || dropZoneStep === 'grid-presets'" x-cloak>
                        <div class="pb-chooser-header">
                            <button class="pb-chooser-back" @click.stop="dropZoneBack()" title="{{ __('builder.back') }}" aria-label="{{ __('builder.back') }}">
                                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                            </button>
                            <div class="pb-chooser-title">{{ __('builder.choose_structure') }}</div>
                            <button class="pb-chooser-close" @click.stop="dropZoneReset()" title="{{ __('builder.close') }}" aria-label="{{ __('builder.close') }}">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="pb-chooser-grid">
                            <template x-if="dropZoneStep === 'flex-presets'">
                                <template x-for="presetId in FLEX_PRESETS" :key="presetId">
                                    <button class="pb-chooser-preset"
                                            :data-preset-id="presetId"
                                            @click.stop="dropZoneChooseFlexPreset(presetId)"
                                            x-html="presetThumbnailSvg(presetId)"
                                            :title="presetId"
                                            :aria-label="presetId"></button>
                                </template>
                            </template>
                            <template x-if="dropZoneStep === 'grid-presets'">
                                <template x-for="preset in GRID_PRESETS" :key="preset.id">
                                    <button class="pb-chooser-preset"
                                            :data-preset-id="preset.id"
                                            @click.stop="dropZoneChooseGridPreset(preset)"
                                            x-html="gridPresetThumbnailSvg(preset)"
                                            :title="preset.label"
                                            :aria-label="preset.label"></button>
                                </template>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Containers loop — wrapped in .pb-root-fragment (plain div,
                     NOT display:contents — see CLAUDE.md's Alpine rule) so the
                     inline "insert before" canvas below can be a normal-flow
                     sibling of the root container while x-for still sees a
                     single root element per iteration. syncOrderFromDOM()
                     recurses through .pb-root-fragment so drag-reorder keeps
                     working across this extra wrapper level. -->
                <template x-for="container in config.containers" :key="container.id">
                    <div class="pb-root-fragment"
                         :style="container.layout.stretchRows ? 'width:calc(100% + 48px);margin-left:-24px;margin-right:-24px;' : ''">
                        <div class="pb-empty-canvas pb-between-containers"
                             x-show="beforeCanvas.show && beforeCanvas.targetId === container.id"
                             x-cloak>

                            <div class="pb-dropzone-state-initial" x-show="beforeCanvas.step === 'initial'">
                                <button type="button" class="pb-empty-canvas-add"
                                        @click.stop="beforeCanvas.step = 'layout-type'"
                                        title="افزودن کانتینر">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                </button>
                                <p>کانتینر جدید اضافه کنید</p>
                                <button type="button"
                                        class="pb-chooser-close"
                                        @click.stop="closeBeforeCanvas()"
                                        title="بستن"
                                        aria-label="بستن"
                                        style="position:absolute;top:8px;left:8px;">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </button>
                            </div>

                            <div class="pb-dropzone-state-layout" x-show="beforeCanvas.step === 'layout-type'" x-cloak>
                                <div class="pb-chooser-header">
                                    <button class="pb-chooser-back" @click.stop="beforeCanvasBack()" title="بازگشت">
                                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                                    </button>
                                    <div class="pb-chooser-title">از کدام چیدمان می‌خواهید استفاده کنید؟</div>
                                    <button class="pb-chooser-close" @click.stop="closeBeforeCanvas()" title="بستن">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="pb-layout-type-options">
                                    <button type="button" class="pb-layout-type-option" @click.stop="beforeCanvasNext('flex')">
                                        <svg width="48" height="32" viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                            <rect x="2" y="4" width="16" height="24" rx="2" fill="#D5DADE"></rect>
                                            <rect x="22" y="4" width="24" height="24" rx="2" fill="#D5DADE"></rect>
                                        </svg>
                                        <span>فلکس باکس</span>
                                    </button>
                                    <button type="button" class="pb-layout-type-option" @click.stop="beforeCanvasNext('grid')">
                                        <svg width="48" height="32" viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                            <rect x="2" y="2" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                            <rect x="26" y="2" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                            <rect x="2" y="17" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                            <rect x="26" y="17" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                        </svg>
                                        <span>شبکه‌ای</span>
                                    </button>
                                </div>
                            </div>

                            <div class="pb-dropzone-state-presets"
                                 x-show="beforeCanvas.step === 'flex-presets' || beforeCanvas.step === 'grid-presets'"
                                 x-cloak>
                                <div class="pb-chooser-header">
                                    <button class="pb-chooser-back" @click.stop="beforeCanvasBack()" title="بازگشت">
                                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                                    </button>
                                    <div class="pb-chooser-title">ساختار را انتخاب کنید</div>
                                    <button class="pb-chooser-close" @click.stop="closeBeforeCanvas()" title="بستن">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="pb-chooser-grid">
                                    <template x-if="beforeCanvas.step === 'flex-presets'">
                                        <template x-for="presetId in FLEX_PRESETS" :key="presetId">
                                            <button class="pb-chooser-preset"
                                                    :data-preset-id="presetId"
                                                    @click.stop="beforeCanvasChooseFlex(presetId)"
                                                    x-html="presetThumbnailSvg(presetId)"
                                                    :title="presetId"
                                                    :aria-label="presetId"></button>
                                        </template>
                                    </template>
                                    <template x-if="beforeCanvas.step === 'grid-presets'">
                                        <template x-for="preset in GRID_PRESETS" :key="preset.id">
                                            <button class="pb-chooser-preset"
                                                    :data-preset-id="preset.id"
                                                    @click.stop="beforeCanvasChooseGrid(preset)"
                                                    x-html="gridPresetThumbnailSvg(preset)"
                                                    :title="preset.label"
                                                    :aria-label="preset.label"></button>
                                        </template>
                                    </template>
                                </div>
                            </div>
                        </div>

                        @include('artmentor::partials.container-node', ['nodeVar' => 'container', 'depth' => 0])
                    </div>
                </template>

                <!-- Drop zone between/after existing containers — same inline
                     dropZoneStep flow as the root .pb-empty-canvas above.
                     States 2/3 are duplicated here (not shared with the root
                     block) because the root .pb-empty-canvas that contains
                     them is itself hidden once config.containers.length > 0 —
                     without its own copy, dropZoneStep changes here would
                     have nowhere visible to render. -->
                <div class="pb-empty-canvas pb-between-containers"
                     x-show="config.containers.length > 0"
                     x-cloak>

                    <div class="pb-dropzone-state-initial" x-show="dropZoneStep === 'initial'">
                        <button type="button" class="pb-empty-canvas-add"
                                @click.stop="dropZoneStep = 'layout-type'"
                                title="افزودن کانتینر">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        </button>
                        <p>کانتینر جدید اضافه کنید</p>
                    </div>

                    <div class="pb-dropzone-state-layout" x-show="dropZoneStep === 'layout-type'" x-cloak>
                        <div class="pb-chooser-header">
                            <button class="pb-chooser-back" @click.stop="dropZoneBack()" title="{{ __('builder.back') }}" aria-label="{{ __('builder.back') }}">
                                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                            </button>
                            <div class="pb-chooser-title">از کدام چیدمان می‌خواهید استفاده کنید؟</div>
                            <button class="pb-chooser-close" @click.stop="dropZoneReset()" title="{{ __('builder.close') }}" aria-label="{{ __('builder.close') }}">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="pb-layout-type-options">
                            <button type="button" class="pb-layout-type-option" data-layout-type="flex" @click.stop="dropZoneNext('flex')">
                                <svg width="48" height="32" viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <rect x="2" y="4" width="16" height="24" rx="2" fill="#D5DADE"></rect>
                                    <rect x="22" y="4" width="24" height="24" rx="2" fill="#D5DADE"></rect>
                                </svg>
                                <span>فلکس باکس</span>
                            </button>
                            <button type="button" class="pb-layout-type-option" data-layout-type="grid" @click.stop="dropZoneNext('grid')">
                                <svg width="48" height="32" viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <rect x="2" y="2" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                    <rect x="26" y="2" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                    <rect x="2" y="17" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                    <rect x="26" y="17" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                                </svg>
                                <span>شبکه‌ای</span>
                            </button>
                        </div>
                    </div>

                    <div class="pb-dropzone-state-presets" x-show="dropZoneStep === 'flex-presets' || dropZoneStep === 'grid-presets'" x-cloak>
                        <div class="pb-chooser-header">
                            <button class="pb-chooser-back" @click.stop="dropZoneBack()" title="{{ __('builder.back') }}" aria-label="{{ __('builder.back') }}">
                                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                            </button>
                            <div class="pb-chooser-title">{{ __('builder.choose_structure') }}</div>
                            <button class="pb-chooser-close" @click.stop="dropZoneReset()" title="{{ __('builder.close') }}" aria-label="{{ __('builder.close') }}">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="pb-chooser-grid">
                            <template x-if="dropZoneStep === 'flex-presets'">
                                <template x-for="presetId in FLEX_PRESETS" :key="presetId">
                                    <button class="pb-chooser-preset"
                                            :data-preset-id="presetId"
                                            @click.stop="dropZoneChooseFlexPreset(presetId)"
                                            x-html="presetThumbnailSvg(presetId)"
                                            :title="presetId"
                                            :aria-label="presetId"></button>
                                </template>
                            </template>
                            <template x-if="dropZoneStep === 'grid-presets'">
                                <template x-for="preset in GRID_PRESETS" :key="preset.id">
                                    <button class="pb-chooser-preset"
                                            :data-preset-id="preset.id"
                                            @click.stop="dropZoneChooseGridPreset(preset)"
                                            x-html="gridPresetThumbnailSvg(preset)"
                                            :title="preset.label"
                                            :aria-label="preset.label"></button>
                                </template>
                            </template>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- UNIFIED LEFT PANEL -->
        <div id="pb-left-panel" style="position:relative;">
            <button id="pb-panel-toggle"
                    onclick="(function(btn){var p=btn.closest('#pb-left-panel');p.classList.toggle('collapsed');btn.querySelector('i').style.transform=p.classList.contains('collapsed')?'rotate(0deg)':'rotate(180deg)';})(this)"
                    title="بستن/باز کردن پنل"
                    style="position:absolute;left:-14px;top:50%;transform:translateY(-50%);width:14px;height:48px;background:#f5f5f5;border:1px solid #e6e9ec;border-right:none;border-radius:6px 0 0 6px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#9b9b9b;font-size:10px;z-index:10;">
                <i class="fa-solid fa-chevron-left" style="transition:transform 0.2s;transform:rotate(180deg);" aria-hidden="true"></i>
            </button>

            <!-- Tab headers -->
            <div id="pb-panel-tabs">
                <button id="pb-tab-elements" class="pb-panel-tab active" onclick="pbSwitchTab('elements')">المان‌ها</button>
                <button id="pb-tab-edit" class="pb-panel-tab" onclick="pbSwitchTab('edit')">ویرایش</button>
            </div>

            <!-- Tab: Elements list -->
            <div id="pb-panel-elements" class="pb-panel-content">
                <div style="grid-column:1 / -1;position:relative;margin:12px 0 14px">
                    <i class="fa-solid fa-magnifying-glass" style="position:absolute;top:50%;right:10px;transform:translateY(-50%);color:#9b9b9b;font-size:11px;pointer-events:none" aria-hidden="true"></i>
                    <input type="text" id="pb-element-search" class="pb-input" placeholder="جستجوی المان..." style="padding-right:28px" oninput="pbFilterElements(this.value)">
                </div>
                <div class="pb-el-section-label" onclick="pbToggleSection(this)"><span>طرح‌بندی</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="container">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-view-grid-plus" aria-hidden="true"></i></span><span>کانتینر</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="grid">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-view-grid" aria-hidden="true"></i></span><span>شبکه‌ای</span>
                </div>

                <div class="pb-el-section-label" onclick="pbToggleSection(this)"><span>ابزارهای اصلی</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="heading">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-format-title" aria-hidden="true"></i></span><span>عنوان</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="text">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-text-box-edit" aria-hidden="true"></i></span><span>متن</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="richtext">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span><span>ویرایشگر متن</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="html">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-code" aria-hidden="true"></i></span><span>HTML</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="button">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-button-cursor" aria-hidden="true"></i></span><span>دکمه</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="image">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-regular fa-image" aria-hidden="true"></i></span><span>تصویر</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="video">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-video-box" aria-hidden="true"></i></span><span>ویدیو</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="divider">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-arrow-split-horizontal" aria-hidden="true"></i></span><span>جداکننده</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="spacer">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-format-paragraph-spacing" aria-hidden="true"></i></span><span>فاصله‌گذار</span>
                </div>

                <div class="pb-el-section-label" onclick="pbToggleSection(this)"><span>هدر (Header Builder)</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="site-logo">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-food-apple" aria-hidden="true"></i></span><span>لوگو سایت</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="nav-menu">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-microsoft-xbox-controller-menu" aria-hidden="true"></i></span><span>منوی ناوبری</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="search-bar">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-card-search" aria-hidden="true"></i></span><span>نوار جستجو</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="header-cart">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i></span><span>سبد خرید</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="header-button">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-rectangle-list" aria-hidden="true"></i></span><span>دکمه هدر</span>
                </div>

                <div class="pb-el-section-label" onclick="pbToggleSection(this)"><span>رسانه</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="audio">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-music" aria-hidden="true"></i></span><span>صدا</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="image-gallery">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-images" aria-hidden="true"></i></span><span>گالری تصاویر</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="google-map">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i></span><span>نقشه گوگل</span>
                </div>

                <div class="pb-el-section-label" onclick="pbToggleSection(this)"><span>محتوا</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="icon">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="mdi mdi-emoticon-happy-outline" aria-hidden="true"></i></span><span>آیکون</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="icon-box">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-rocket" aria-hidden="true"></i></span><span>جعبه آیکون</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="image-box">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-image" aria-hidden="true"></i></span><span>جعبه تصویر</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="icon-list">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span><span>لیست آیکون</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="counter">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-hashtag" aria-hidden="true"></i></span><span>شمارنده</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="progress-bar">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-bars-progress" aria-hidden="true"></i></span><span>نوار پیشرفت</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="star-rating">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-star-half-stroke" aria-hidden="true"></i></span><span>ستاره‌بندی</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="testimonial">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-quote-right" aria-hidden="true"></i></span><span>نظر کاربر</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="alert">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span><span>هشدار</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="social-icons">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i></span><span>شبکه‌های اجتماعی</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="countdown">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-clock" aria-hidden="true"></i></span><span>شمارش معکوس</span>
                </div>

                <div class="pb-el-section-label" onclick="pbToggleSection(this)"><span>تعاملی</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="tabs">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-folder-open" aria-hidden="true"></i></span><span>تب‌بندی</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="image-carousel">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-film" aria-hidden="true"></i></span><span>کاروسل تصویر</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="toggle">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-toggle-on" aria-hidden="true"></i></span><span>تغییر وضعیت</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="read-more">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></span><span>بیشتر بخوانید</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="accordion">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span><span>آکاردئون</span>
                </div>

                <div class="pb-el-section-label" onclick="pbToggleSection(this)"><span>ابزار</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="menu-anchor">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-anchor" aria-hidden="true"></i></span><span>لنگر منو</span>
                </div>

                <div class="pb-el-section-label" onclick="pbToggleSection(this)"><span>تعاملی و بازاریابی</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="form">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i></span><span>فرم تماس</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="cta">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-bullhorn" aria-hidden="true"></i></span><span>CTA</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="price-table">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-table-columns" aria-hidden="true"></i></span><span>جدول قیمت</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="testimonial-carousel">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-comments" aria-hidden="true"></i></span><span>کاروسل نظرات</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="toc">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-list-ul" aria-hidden="true"></i></span><span>فهرست مطالب</span>
                </div>

                <div class="pb-el-section-label" onclick="pbToggleSection(this)"><span>مطالب و محصولات</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="posts-grid">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-newspaper" aria-hidden="true"></i></span><span>شبکه مطالب</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="posts-list">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-list-ul" aria-hidden="true"></i></span><span>لیست مطالب</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="products-grid">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-store" aria-hidden="true"></i></span><span>شبکه محصولات</span>
                </div>
                <div class="pb-element-item pb-element-item--tall" draggable="true" data-widget-type="product-categories">
                    <span class="pb-el-icon pb-el-icon--2x"><i class="fa-solid fa-tags" aria-hidden="true"></i></span><span>دسته‌بندی محصولات</span>
                </div>
            </div>

            <!-- Tab: Edit panel -->
            <div id="pb-panel-edit" class="pb-panel-content" style="display:none;padding:0;">

            <!-- No selection -->
            <template x-if="!selected">
                <div style="padding:40px 20px;text-align:center;color:#94a3b8">
                    <div style="font-size:40px;margin-bottom:12px;opacity:0.5">&#128070;</div>
                    <div style="font-size:13px;font-weight:500;color:#64748b">یک المان انتخاب کنید</div>
                    <div style="font-size:11px;margin-top:8px;color:#94a3b8">برای ویرایش روی المان کلیک کنید</div>
                </div>
            </template>

            <!-- Sidebar content -->
            <template x-if="selected">
                <div style="height:100%;display:flex;flex-direction:column">
                    <div class="pb-sidebar-header">
                        <span x-text="selected.type === 'widget' ? 'ویرایش ' + widgetLabel(selected) : (selected.layout && selected.layout.containerType === 'grid' ? 'ویرایش شبکه‌ای' : 'ویرایش کانتینر')"></span>
                        <span style="float:left;font-size:10px;color:#94a3b8;font-weight:400" x-text="selected.id.substring(0,12)+'...'"></span>
                    </div>

                    <!-- TABS -->
                    <div class="pb-sidebar-tabs">
                        <button class="pb-sidebar-tab" :class="{active: activeTab==='layout'}" @click="activeTab='layout'"
                                x-text="selected.type === 'widget' ? 'محتوای المان' : 'طرح‌بندی'"></button>
                        <button class="pb-sidebar-tab" :class="{active: activeTab==='style'}" @click="activeTab='style'">استایل</button>
                        <button class="pb-sidebar-tab" :class="{active: activeTab==='advanced'}" @click="activeTab='advanced'">پیشرفته</button>
                    </div>

                    <div style="flex:1;overflow-y:auto">

                        <!-- ═══ CONTENT TAB (widgets) ═══ -->
                        <template x-if="activeTab === 'layout' && selected.type === 'widget'">
                            <div>
                                <!-- Heading -->
                                <template x-if="selected.widget === 'heading'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">متن عنوان</label>
                                            <textarea class="pb-input" x-model="selected.content.text" rows="4" style="resize:none;min-height:100px"></textarea>
                                        </div>
                                        <div class="pb-field">
                                            <div style="display:flex;align-items:center;justify-content:space-between">
                                                <div style="display:flex;align-items:center;gap:4px">
                                                    <label class="pb-label" style="margin:0">تگ HTML</label>
                                                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                            <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                        </button>
                                                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <select class="pb-input pb-select" style="width:auto"
                                                        :value="getResponsiveField(selected, 'content.tag')"
                                                        @change="setResponsiveField(selected, 'content.tag', $event.target.value)">
                                                    <option value="h1">H1</option><option value="h2">H2</option>
                                                    <option value="h3">H3</option><option value="h4">H4</option>
                                                    <option value="h5">H5</option><option value="h6">H6</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <div style="display:flex;align-items:center;justify-content:space-between">
                                                <div style="display:flex;align-items:center;gap:4px">
                                                    <label class="pb-label" style="margin:0">رنگ متن</label>
                                                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                            <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                        </button>
                                                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="pb-color-row">
                                                    <button type="button" class="pb-color-preview" :style="`background:${getResponsiveField(selected,'content.color')||'transparent'}`" @click.stop="openColorPicker($event, ()=>getResponsiveField(selected,'content.color'), v=>setResponsiveField(selected,'content.color',v))"></button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <div style="display:flex;align-items:center;justify-content:space-between">
                                                <label class="pb-label" style="margin:0">تراز</label>
                                                <div class="pb-btn-group pb-btn-group-icons">
                                                    <button :class="{active: selected.content.align==='right'}"   @click="selected.content.align='right'" title="راست‌چین"><i class="mdi mdi-format-align-right" aria-hidden="true"></i></button>
                                                    <button :class="{active: selected.content.align==='center'}"  @click="selected.content.align='center'" title="وسط‌چین"><i class="mdi mdi-format-align-center" aria-hidden="true"></i></button>
                                                    <button :class="{active: selected.content.align==='left'}"    @click="selected.content.align='left'" title="چپ‌چین"><i class="mdi mdi-format-align-left" aria-hidden="true"></i></button>
                                                    <button :class="{active: selected.content.align==='justify'}" @click="selected.content.align='justify'" title="جاستیفای"><i class="mdi mdi-format-align-justify" aria-hidden="true"></i></button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <!-- Text -->
                                <template x-if="selected.widget === 'text'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">متن</label>
                                            <textarea class="pb-input" x-model="selected.content.text" rows="5" style="resize:vertical;min-height:100px"></textarea>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">رنگ متن</label>
                                            <div class="pb-color-row">
                                                <button type="button" class="pb-color-preview" :style="`background:${selected.content.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.color, v=>selected.content.color=v)"></button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">تراز</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: selected.content.align==='right'}"  @click="selected.content.align='right'">راست</button>
                                                <button :class="{active: selected.content.align==='center'}" @click="selected.content.align='center'">مرکز</button>
                                                <button :class="{active: selected.content.align==='left'}"   @click="selected.content.align='left'">چپ</button>
                                            </div>
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.fontSize" min="8">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">فاصله خطوط</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.lineHeight" min="1" max="4" step="0.1">
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <!-- Rich Text Editor (TinyMCE) -->
                                <template x-if="selected && selected.widget === 'richtext'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9;padding:0">
                                        {{-- textarea مستقیماً در DOM قرار می‌گیرد — TinyMCE این ID را پیدا می‌کند --}}
                                        <textarea id="pb-richtext-editor"
                                            style="width:100%;height:1px;visibility:hidden;display:block;margin:0;padding:0;border:none"
                                            aria-label="ویرایشگر متن پیشرفته"></textarea>
                                        <p style="font-size:11px;color:#94a3b8;text-align:center;padding:6px 0 2px;margin:0">
                                            <i class="fa-solid fa-circle-info"></i>
                                            ویرایشگر متن پیشرفته — تغییرات به‌طور خودکار ذخیره می‌شوند
                                        </p>
                                    </div>
                                </template>
                                <!-- HTML -->
                                <template x-if="selected.widget === 'html'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">کد HTML</label>
                                            <textarea class="pb-input" x-model="selected.content.html" rows="10"
                                                style="resize:vertical;font-family:monospace;font-size:11px;min-height:200px"
                                                placeholder="<p>محتوا</p>"></textarea>
                                        </div>
                                    </div>
                                </template>
                                <!-- Button -->
                                <template x-if="selected.widget === 'button'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">متن دکمه</label>
                                            <input type="text" class="pb-input" x-model="selected.content.text">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">لینک (URL)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.url" placeholder="https://...">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">باز شدن در</label>
                                            <select class="pb-input pb-select" x-model="selected.content.target">
                                                <option value="_self">همین تب</option>
                                                <option value="_blank">تب جدید</option>
                                            </select>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">تراز</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: selected.content.align==='right'}"  @click="selected.content.align='right'">راست</button>
                                                <button :class="{active: selected.content.align==='center'}" @click="selected.content.align='center'">مرکز</button>
                                                <button :class="{active: selected.content.align==='left'}"   @click="selected.content.align='left'">چپ</button>
                                            </div>
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ پس‌زمینه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.bgColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.bgColor, v=>selected.content.bgColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ متن</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.textColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.textColor, v=>selected.content.textColor=v)"></button></div>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">Padding X</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.paddingX" min="0">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">Padding Y</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.paddingY" min="0">
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">انحنا (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.borderRadius" min="0">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه فونت</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.fontSize" min="8">
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <!-- Image -->
                                <template x-if="selected.widget === 'image'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <!-- پیش‌نمایش تصویر انتخاب‌شده -->
                                        <template x-if="selected.content.src">
                                            <div class="pb-field">
                                                <img :src="selected.content.src" style="width:100%;max-height:140px;object-fit:contain;border-radius:8px;border:1px solid #e5e7eb;background:#f8fafc">
                                            </div>
                                        </template>
                                        <!-- دکمه‌های انتخاب تصویر -->
                                        <div class="pb-field" style="display:flex;gap:6px">
                                            <button @click="openMediaPicker(selected,'src')"
                                                    style="flex:1;display:flex;align-items:center;justify-content:center;gap:6px;padding:8px 10px;background:#1967d2;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:Vazirmatn,sans-serif">
                                                <i class="fa-solid fa-photo-film"></i> انتخاب تصویر
                                            </button>
                                            <label style="display:flex;align-items:center;justify-content:center;padding:8px 10px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;cursor:pointer;font-size:12px;color:#374151;gap:5px"
                                                   title="آپلود مستقیم"
                                                   @dragover.prevent @drop.prevent="pbUploadFile($event.dataTransfer.files[0],'image',selected)">
                                                <input type="file" accept="image/*" style="display:none"
                                                       @change="pbUploadFile($event.target.files[0],'image',selected);$event.target.value=''">
                                                <i class="fa-solid fa-upload" style="font-size:13px"></i>
                                            </label>
                                        </div>
                                        <template x-if="selected.content.src">
                                            <div class="pb-field">
                                                <button style="width:100%;padding:6px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;color:#dc2626;font-size:12px;cursor:pointer"
                                                        @click="selected.content.src=''"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> حذف تصویر</button>
                                            </div>
                                        </template>
                                        <div class="pb-field">
                                            <label class="pb-label">یا آدرس URL تصویر</label>
                                            <input type="text" class="pb-input" x-model="selected.content.src" placeholder="https://example.com/image.jpg">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">متن جایگزین (alt)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.alt" placeholder="توضیح تصویر">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">تراز</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: selected.content.align==='right'}"  @click="selected.content.align='right'">راست</button>
                                                <button :class="{active: selected.content.align==='center'}" @click="selected.content.align='center'">مرکز</button>
                                                <button :class="{active: selected.content.align==='left'}"   @click="selected.content.align='left'">چپ</button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">عرض</label>
                                            <input type="text" class="pb-input" x-model="selected.content.width" placeholder="100%">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">لینک (کلیک)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.link" placeholder="https://...">
                                        </div>
                                        <template x-if="selected.content.link">
                                            <div class="pb-field">
                                                <label class="pb-label">باز شدن در</label>
                                                <select class="pb-input pb-select" x-model="selected.content.linkTarget">
                                                    <option value="_self">همین تب</option>
                                                    <option value="_blank">تب جدید</option>
                                                </select>
                                            </div>
                                        </template>
                                        <template x-if="pbUploadProgress > 0 && pbUploadTarget === selected.id">
                                            <div class="pb-field">
                                                <div style="background:#e5e7eb;border-radius:4px;height:6px;overflow:hidden">
                                                    <div style="height:100%;background:#1967d2;transition:width .3s" :style="'width:'+pbUploadProgress+'%'"></div>
                                                </div>
                                                <div style="font-size:11px;color:#1967d2;margin-top:4px;text-align:center" x-text="pbUploadProgress < 100 ? 'در حال آپلود...' : 'آپلود شد ✓'"></div>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                <!-- Video -->
                                <template x-if="selected.widget === 'video'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">نوع منبع</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: selected.content.type==='url'}"    @click="selected.content.type='url'">URL</button>
                                                <button :class="{active: selected.content.type==='upload'}" @click="selected.content.type='upload'">آپلود</button>
                                                <button :class="{active: selected.content.type==='youtube'}" @click="selected.content.type='youtube'">YouTube</button>
                                            </div>
                                        </div>
                                        <template x-if="selected.content.type === 'upload'">
                                            <div class="pb-field">
                                                <!-- پیش‌نمایش ویدیوی انتخاب‌شده -->
                                                <template x-if="selected.content.src">
                                                    <div style="margin-bottom:8px">
                                                        <video :src="selected.content.src" controls style="width:100%;max-height:120px;border-radius:8px;border:1px solid #e5e7eb"></video>
                                                    </div>
                                                </template>
                                                <!-- دکمه‌های انتخاب -->
                                                <div style="display:flex;gap:6px;margin-bottom:6px">
                                                    <button @click="openMediaPicker(selected,'src','video')"
                                                            style="flex:1;display:flex;align-items:center;justify-content:center;gap:6px;padding:8px 10px;background:#1967d2;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:Vazirmatn,sans-serif">
                                                        <i class="fa-solid fa-film"></i> انتخاب از رسانه
                                                    </button>
                                                    <label style="display:flex;align-items:center;justify-content:center;padding:8px 10px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;cursor:pointer;font-size:12px;color:#374151"
                                                           title="آپلود مستقیم">
                                                        <input type="file" accept="video/*" style="display:none"
                                                               @change="pbUploadFile($event.target.files[0],'video',selected);$event.target.value=''">
                                                        <i class="fa-solid fa-upload" style="font-size:13px"></i>
                                                    </label>
                                                </div>
                                                <template x-if="selected.content.src">
                                                    <button style="width:100%;padding:6px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;color:#dc2626;font-size:12px;cursor:pointer"
                                                            @click="selected.content.src=''"><i class="fa-regular fa-trash-can"></i> حذف ویدیو</button>
                                                </template>
                                                <!-- progress آپلود مستقیم -->
                                                <template x-if="pbUploadProgress > 0 && pbUploadTarget === selected.id">
                                                    <div style="margin-top:8px">
                                                        <div style="background:#e5e7eb;border-radius:4px;height:6px;overflow:hidden">
                                                            <div style="height:100%;background:#1967d2;transition:width .3s" :style="'width:'+pbUploadProgress+'%'"></div>
                                                        </div>
                                                        <div style="font-size:11px;color:#1967d2;margin-top:4px;text-align:center" x-text="pbUploadProgress < 100 ? 'در حال آپلود...' : 'آپلود شد ✓'"></div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="selected.content.type !== 'upload'">
                                            <div class="pb-field">
                                                <label class="pb-label" x-text="selected.content.type === 'youtube' ? 'آدرس YouTube' : 'آدرس ویدیو (URL)'"></label>
                                                <!-- دکمه انتخاب از رسانه — فقط برای MP4 (نه YouTube) -->
                                                <template x-if="selected.content.type !== 'youtube'">
                                                    <button type="button"
                                                            @click="openMediaPicker(selected,'src','video')"
                                                            style="width:100%;display:flex;align-items:center;justify-content:center;gap:7px;padding:8px 12px;background:#1967d2;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:Vazirmatn,sans-serif;margin-bottom:6px">
                                                        <i class="fa-solid fa-film"></i> انتخاب از رسانه
                                                    </button>
                                                </template>
                                                <input type="text" class="pb-input" x-model="selected.content.src"
                                                       :placeholder="selected.content.type === 'youtube' ? 'https://www.youtube.com/watch?v=...' : 'https://example.com/video.mp4'">
                                            </div>
                                        </template>
                                        <template x-if="selected.content.src">
                                            <div class="pb-field" style="text-align:center">
                                                <div style="font-size:11px;color:#6b7280;margin-bottom:4px">پیش‌نمایش:</div>
                                                <template x-if="selected.content.type === 'youtube'">
                                                    <iframe :src="pbYoutubeEmbed(selected.content.src)" style="width:100%;height:140px;border-radius:6px;border:0" allowfullscreen></iframe>
                                                </template>
                                                <template x-if="selected.content.type !== 'youtube'">
                                                    <video :src="selected.content.src" controls style="width:100%;max-height:140px;border-radius:6px"></video>
                                                </template>
                                            </div>
                                        </template>
                                        <div class="pb-field">
                                            <label class="pb-label">تراز</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: selected.content.align==='right'}"  @click="selected.content.align='right'">راست</button>
                                                <button :class="{active: selected.content.align==='center'}" @click="selected.content.align='center'">مرکز</button>
                                                <button :class="{active: selected.content.align==='left'}"   @click="selected.content.align='left'">چپ</button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">تنظیمات</label>
                                            <div style="display:flex;flex-direction:column;gap:8px">
                                                <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
                                                    <input type="checkbox" x-model="selected.content.autoplay"> پخش خودکار
                                                </label>
                                                <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
                                                    <input type="checkbox" x-model="selected.content.loop"> حلقه
                                                </label>
                                                <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
                                                    <input type="checkbox" x-model="selected.content.muted"> بی‌صدا
                                                </label>
                                                <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer">
                                                    <input type="checkbox" x-model="selected.content.controls" :checked="selected.content.controls !== false"> نوار کنترل
                                                </label>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">عرض</label>
                                            <input type="text" class="pb-input" x-model="selected.content.width" placeholder="100%">
                                        </div>
                                    </div>
                                </template>
                                <!-- Divider -->
                                <template x-if="selected.widget === 'divider'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">رنگ خط</label>
                                            <div class="pb-color-row">
                                                <button type="button" class="pb-color-preview" :style="`background:${selected.content.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.color, v=>selected.content.color=v)"></button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">ضخامت (px)</label>
                                            <input type="number" class="pb-input" x-model.number="selected.content.thickness" min="1" max="20">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">نوع خط</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: selected.content.style==='solid'}"  @click="selected.content.style='solid'">ممتد</button>
                                                <button :class="{active: selected.content.style==='dashed'}" @click="selected.content.style='dashed'">خط‌چین</button>
                                                <button :class="{active: selected.content.style==='dotted'}" @click="selected.content.style='dotted'">نقطه‌چین</button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">عرض</label>
                                            <input type="text" class="pb-input" x-model="selected.content.width" placeholder="100%">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">تراز</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: !selected.content.align || selected.content.align==='center'}" @click="selected.content.align='center'">مرکز</button>
                                                <button :class="{active: selected.content.align==='right'}" @click="selected.content.align='right'">راست</button>
                                                <button :class="{active: selected.content.align==='left'}"  @click="selected.content.align='left'">چپ</button>
                                            </div>
                                        </div>
                                        <div class="pb-field" style="background:#f8fafc;border-radius:8px;padding:12px;border:1px solid #e5e7eb">
                                            <div style="font-size:11px;color:#6b7280;margin-bottom:6px">پیش‌نمایش:</div>
                                            <hr :style="'border:none;border-top:'+(selected.content.thickness||1)+'px '+(selected.content.style||'solid')+' '+(selected.content.color||'#e5e7eb')+';width:'+(selected.content.width||'100%')+';margin:0 auto'">
                                        </div>
                                    </div>
                                </template>
                                <!-- Spacer -->
                                <template x-if="selected.widget === 'spacer'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">ارتفاع (px)</label>
                                            <input type="number" class="pb-input" x-model.number="selected.content.height" min="1" max="500">
                                            <input type="range" min="1" max="300" style="width:100%;margin-top:6px" x-model.number="selected.content.height">
                                            <div style="text-align:center;font-size:11px;color:#1967d2;font-weight:600;margin-top:4px" x-text="(selected.content.height||40) + 'px'"></div>
                                        </div>
                                        <div class="pb-field" style="background:#f8fafc;border-radius:8px;border:1px dashed #1967d2;overflow:hidden;position:relative">
                                            <div :style="'height:'+(selected.content.height||40)+'px;background:repeating-linear-gradient(45deg,transparent,transparent 4px,rgba(99,102,241,.08) 4px,rgba(99,102,241,.08) 8px);display:flex;align-items:center;justify-content:center'">
                                                <span style="font-size:11px;color:#1967d2;background:rgba(255,255,255,.8);padding:2px 8px;border-radius:4px" x-text="(selected.content.height||40)+'px'"></span>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Icon ── -->
                                <template x-if="selected.widget === 'icon'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">آیکون</label>
                                            <div style="display:flex;gap:8px;align-items:center">
                                                <div style="width:52px;height:52px;border:2px solid #e5e7eb;border-radius:10px;display:flex;align-items:center;justify-content:center;background:#f8fafc;flex-shrink:0;cursor:pointer"
                                                     @click="openIconPicker(cls => { selected.content.icon = cls; isDirty = true })">
                                                    <i :class="selected.content.icon||'fa-solid fa-star'" :style="'font-size:24px;color:'+(selected.content.color||'#1967d2')"></i>
                                                </div>
                                                <button class="pb-btn" style="flex:1;justify-content:center;gap:6px;background:#f1f5f9;color:#374151;border:1px solid #e5e7eb"
                                                        @click="openIconPicker(cls => { selected.content.icon = cls; isDirty = true })">
                                                    <i class="fa-solid fa-icons" style="color:#1967d2"></i> انتخاب آیکون
                                                </button>
                                            </div>
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ</label>
                                                <div class="pb-color-row">
                                                    <button type="button" class="pb-color-preview" :style="`background:${selected.content.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.color, v=>selected.content.color=v)"></button>
                                                </div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.size" min="12" max="200">
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">تراز</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active:selected.content.align==='right'}" @click="selected.content.align='right'">راست</button>
                                                <button :class="{active:selected.content.align==='center'}" @click="selected.content.align='center'">مرکز</button>
                                                <button :class="{active:selected.content.align==='left'}" @click="selected.content.align='left'">چپ</button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">لینک (اختیاری)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.link" placeholder="https://...">
                                        </div>
                                        <template x-if="selected.content.link">
                                            <div class="pb-field">
                                                <label class="pb-label">باز شدن در</label>
                                                <select class="pb-input pb-select" x-model="selected.content.linkTarget">
                                                    <option value="_self">همین تب</option>
                                                    <option value="_blank">تب جدید</option>
                                                </select>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <!-- ── Alert ── -->
                                <template x-if="selected.widget === 'alert'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">نوع هشدار</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active:selected.content.type==='info'}" @click="selected.content.type='info'">اطلاع</button>
                                                <button :class="{active:selected.content.type==='success'}" @click="selected.content.type='success'">موفق</button>
                                                <button :class="{active:selected.content.type==='warning'}" @click="selected.content.type='warning'">هشدار</button>
                                                <button :class="{active:selected.content.type==='danger'}" @click="selected.content.type='danger'">خطر</button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">عنوان</label>
                                            <input type="text" class="pb-input" x-model="selected.content.title">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">متن</label>
                                            <textarea class="pb-input" x-model="selected.content.text" rows="3" style="resize:vertical;min-height:60px"></textarea>
                                        </div>
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">قابل بستن</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.dismissible"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Star Rating ── -->
                                <template x-if="selected.widget === 'star-rating'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">امتیاز</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.rating" min="0" :max="selected.content.maxStars||5" step="0.5">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">حداکثر ستاره</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.maxStars" min="1" max="10">
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ ستاره</label>
                                                <div class="pb-color-row">
                                                    <button type="button" class="pb-color-preview" :style="`background:${selected.content.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.color, v=>selected.content.color=v)"></button>
                                                </div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.size" min="12">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">برچسب</label>
                                            <input type="text" class="pb-input" x-model="selected.content.label" placeholder="مثال: (۴.۵ از ۵)">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">تراز</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active:selected.content.align==='right'}" @click="selected.content.align='right'">راست</button>
                                                <button :class="{active:selected.content.align==='center'}" @click="selected.content.align='center'">مرکز</button>
                                                <button :class="{active:selected.content.align==='left'}" @click="selected.content.align='left'">چپ</button>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Counter ── -->
                                <template x-if="selected.widget === 'counter'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">عدد</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.number">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">مدت انیمیشن (ms)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.duration" min="100" step="100">
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">پیشوند</label>
                                                <input type="text" class="pb-input" x-model="selected.content.prefix" placeholder="مثال: $">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">پسوند</label>
                                                <input type="text" class="pb-input" x-model="selected.content.suffix" placeholder="مثال: +">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">عنوان</label>
                                            <input type="text" class="pb-input" x-model="selected.content.title">
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ عدد</label>
                                                <div class="pb-color-row">
                                                    <button type="button" class="pb-color-preview" :style="`background:${selected.content.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.color, v=>selected.content.color=v)"></button>
                                                </div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه عدد (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.fontSize" min="16">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">تراز</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active:selected.content.align==='right'}" @click="selected.content.align='right'">راست</button>
                                                <button :class="{active:selected.content.align==='center'}" @click="selected.content.align='center'">مرکز</button>
                                                <button :class="{active:selected.content.align==='left'}" @click="selected.content.align='left'">چپ</button>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Audio ── -->
                                <template x-if="selected.widget === 'audio'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">نوع منبع</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active:selected.content.type==='url'}" @click="selected.content.type='url'">URL</button>
                                                <button :class="{active:selected.content.type==='upload'}" @click="selected.content.type='upload'">آپلود</button>
                                            </div>
                                        </div>
                                        <template x-if="selected.content.type==='upload'">
                                            <div class="pb-field">
                                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;background:#f8fafc;border:2px dashed #e2e8f0;border-radius:8px;padding:12px">
                                                    <input type="file" accept="audio/*" style="display:none" @change="pbUploadFile($event.target.files[0],'audio',selected);$event.target.value=''">
                                                    <i class="fa-solid fa-music" style="font-size:22px;color:#6b7280"></i>
                                                    <div><div style="font-size:12px;font-weight:600;color:#374151">انتخاب فایل صوتی</div><div style="font-size:10px;color:#9ca3af">MP3, WAV, OGG, M4A</div></div>
                                                </label>
                                            </div>
                                        </template>
                                        <template x-if="selected.content.type==='url'">
                                            <div class="pb-field">
                                                <label class="pb-label">فایل صوتی</label>
                                                <button type="button"
                                                        @click="openMediaPickerWithCallback(url => selected.content.src=url, 'audio')"
                                                        style="width:100%;display:flex;align-items:center;justify-content:center;gap:7px;padding:8px 12px;background:#1967d2;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:Vazirmatn,sans-serif;margin-bottom:6px">
                                                    <i class="fa-solid fa-music"></i> انتخاب از رسانه
                                                </button>
                                                <input type="text" class="pb-input" x-model="selected.content.src" placeholder="https://example.com/audio.mp3">
                                            </div>
                                        </template>
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">کنترل‌ها</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.controls"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">پخش خودکار</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.autoplay"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">تکرار</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.loop"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Menu Anchor ── -->
                                <template x-if="selected.widget === 'menu-anchor'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">شناسه لنگر (ID)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.anchorId" placeholder="مثال: contact-section">
                                            <div style="font-size:11px;color:#6b7280;margin-top:6px">از این شناسه در لینک‌ها با # استفاده کنید: <code>#contact-section</code></div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Image Box ── -->
                                <template x-if="selected.widget === 'image-box'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <template x-if="selected.content.src">
                                            <div class="pb-field">
                                                <img :src="selected.content.src" style="width:100%;max-height:120px;object-fit:contain;border-radius:8px;border:1px solid #e5e7eb;background:#f8fafc">
                                            </div>
                                        </template>
                                        <div class="pb-field" style="display:flex;gap:6px">
                                            <button @click="openMediaPicker(selected,'src')"
                                                    style="flex:1;display:flex;align-items:center;justify-content:center;gap:6px;padding:8px 10px;background:#1967d2;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:Vazirmatn,sans-serif">
                                                <i class="fa-solid fa-photo-film"></i> انتخاب تصویر
                                            </button>
                                            <label style="display:flex;align-items:center;justify-content:center;padding:8px 10px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;cursor:pointer;font-size:12px;color:#374151"
                                                   title="آپلود مستقیم">
                                                <input type="file" accept="image/*" style="display:none" @change="pbUploadFile($event.target.files[0],'image',selected);$event.target.value=''">
                                                <i class="fa-solid fa-upload" style="font-size:13px"></i>
                                            </label>
                                        </div>
                                        <template x-if="selected.content.src">
                                            <div class="pb-field">
                                                <button style="width:100%;padding:6px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;color:#dc2626;font-size:12px;cursor:pointer"
                                                        @click="selected.content.src=''"><i class="fa-regular fa-trash-can"></i> حذف تصویر</button>
                                            </div>
                                        </template>
                                        <div class="pb-field">
                                            <label class="pb-label">یا آدرس URL تصویر</label>
                                            <input type="text" class="pb-input" x-model="selected.content.src" placeholder="https://...">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">جایگاه تصویر</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: !selected.content.imgPos || selected.content.imgPos==='top'}" @click="selected.content.imgPos='top'">بالا</button>
                                                <button :class="{active: selected.content.imgPos==='left'}" @click="selected.content.imgPos='left'">چپ</button>
                                                <button :class="{active: selected.content.imgPos==='right'}" @click="selected.content.imgPos='right'">راست</button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">عرض تصویر</label>
                                            <input type="text" class="pb-input" x-model="selected.content.imgWidth" placeholder="100%">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">عنوان</label>
                                            <input type="text" class="pb-input" x-model="selected.content.title">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">توضیحات</label>
                                            <textarea class="pb-input" x-model="selected.content.text" rows="3" style="resize:vertical;min-height:60px"></textarea>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">تگ عنوان</label>
                                                <select class="pb-input pb-select" x-model="selected.content.titleTag">
                                                    <option value="h2">H2</option><option value="h3">H3</option><option value="h4">H4</option>
                                                </select>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">تراز</label>
                                                <select class="pb-input pb-select" x-model="selected.content.align">
                                                    <option value="right">راست</option><option value="center">مرکز</option><option value="left">چپ</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">لینک</label>
                                            <input type="text" class="pb-input" x-model="selected.content.link" placeholder="https://...">
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Icon Box ── -->
                                <template x-if="selected.widget === 'icon-box'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">آیکون</label>
                                            <div style="display:flex;gap:8px;align-items:center">
                                                <div style="width:52px;height:52px;border:2px solid #e5e7eb;border-radius:10px;display:flex;align-items:center;justify-content:center;background:#f8fafc;flex-shrink:0;cursor:pointer"
                                                     @click="openIconPicker(cls => { selected.content.icon = cls; isDirty = true })">
                                                    <i :class="selected.content.icon||'fa-solid fa-rocket'" :style="'font-size:24px;color:'+(selected.content.iconColor||'#1967d2')"></i>
                                                </div>
                                                <button class="pb-btn" style="flex:1;justify-content:center;gap:6px;background:#f1f5f9;color:#374151;border:1px solid #e5e7eb"
                                                        @click="openIconPicker(cls => { selected.content.icon = cls; isDirty = true })">
                                                    <i class="fa-solid fa-icons" style="color:#1967d2"></i> انتخاب آیکون
                                                </button>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ آیکون</label>
                                                <div class="pb-color-row">
                                                    <button type="button" class="pb-color-preview" :style="`background:${selected.content.iconColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.iconColor, v=>selected.content.iconColor=v)"></button>
                                                </div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه آیکون</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.iconSize" min="16">
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">پس‌زمینه آیکون</label>
                                                <div class="pb-color-row">
                                                    <button type="button" class="pb-color-preview" :style="`background:${selected.content.iconBg||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.iconBg, v=>selected.content.iconBg=v)"></button>
                                                </div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">گردی پس‌زمینه (%)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.iconBgRadius" min="0" max="100">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">عنوان</label>
                                            <input type="text" class="pb-input" x-model="selected.content.title">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">توضیحات</label>
                                            <textarea class="pb-input" x-model="selected.content.text" rows="3" style="resize:vertical;min-height:60px"></textarea>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">تراز</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active:selected.content.align==='right'}" @click="selected.content.align='right'">راست</button>
                                                <button :class="{active:selected.content.align==='center'}" @click="selected.content.align='center'">مرکز</button>
                                                <button :class="{active:selected.content.align==='left'}" @click="selected.content.align='left'">چپ</button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">لینک</label>
                                            <input type="text" class="pb-input" x-model="selected.content.link" placeholder="https://...">
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Icon List ── -->
                                <template x-if="selected.widget === 'icon-list'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">آیتم‌ها</label>
                                            <template x-for="(item, idx) in selected.content.items" :key="idx">
                                                <div style="display:flex;gap:6px;margin-bottom:6px;align-items:center">
                                                    <button title="انتخاب آیکون"
                                                            style="width:34px;height:34px;border:1px solid #e5e7eb;border-radius:6px;background:#f8fafc;cursor:pointer;flex-shrink:0;display:flex;align-items:center;justify-content:center"
                                                            @click="openIconPicker(cls => { item.icon = cls; isDirty = true })">
                                                        <i :class="item.icon||'fa-solid fa-check'" style="font-size:13px" :style="'color:'+(item.color||'#1967d2')"></i>
                                                    </button>
                                                    <input type="text" class="pb-input" x-model="item.text" placeholder="متن آیتم" style="flex:1">
                                                    <button type="button" class="pb-color-preview" :style="`background:${item.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>item.color, v=>item.color=v)"></button>
                                                    <button @click="selected.content.items.splice(idx,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px;flex-shrink:0">✕</button>
                                                </div>
                                            </template>
                                            <button @click="selected.content.items.push({icon:'fa-solid fa-check',text:'آیتم جدید',color:'#1967d2'})" style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-top:4px">+ افزودن آیتم</button>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه آیکون (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.iconSize" min="10">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه متن (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.textSize" min="10">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">خط جداکننده</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.divider"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Progress Bar ── -->
                                <template x-if="selected.widget === 'progress-bar'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">نوارها</label>
                                            <template x-for="(item, idx) in selected.content.items" :key="idx">
                                                <div style="margin-bottom:10px;padding:10px;background:#f8fafc;border-radius:8px;border:1px solid #e5e7eb">
                                                    <div style="display:flex;gap:6px;margin-bottom:6px">
                                                        <input type="text" class="pb-input" x-model="item.label" placeholder="عنوان" style="flex:2">
                                                        <input type="number" class="pb-input" x-model.number="item.value" min="0" max="100" placeholder="%" style="flex:1">
                                                        <button type="button" class="pb-color-preview" :style="`background:${item.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>item.color, v=>item.color=v)"></button>
                                                        <button @click="selected.content.items.splice(idx,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px">✕</button>
                                                    </div>
                                                    <div style="background:#e5e7eb;border-radius:6px;height:8px"><div :style="'width:'+(item.value||0)+'%;height:100%;background:'+(item.color||'#1967d2')+';border-radius:6px'"></div></div>
                                                </div>
                                            </template>
                                            <button @click="selected.content.items.push({label:'مهارت جدید',value:50,color:'#1967d2'})" style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-top:4px">+ افزودن نوار</button>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">ارتفاع (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.height" min="4" max="50">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">انحنا (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.borderRadius" min="0">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">نمایش درصد</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showPercent"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Testimonial ── -->
                                <template x-if="selected.widget === 'testimonial'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">متن نظر</label>
                                            <textarea class="pb-input" x-model="selected.content.text" rows="4" style="resize:vertical;min-height:80px"></textarea>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">نام</label>
                                                <input type="text" class="pb-input" x-model="selected.content.name">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">سمت / نقش</label>
                                                <input type="text" class="pb-input" x-model="selected.content.role">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">تصویر (آواتار)</label>
                                            <div style="display:flex;gap:6px">
                                                <button type="button"
                                                        @click="openMediaPicker(selected,'avatar')"
                                                        style="flex:1;display:flex;align-items:center;justify-content:center;gap:6px;padding:8px 10px;background:#1967d2;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:Vazirmatn,sans-serif">
                                                    <i class="fa-solid fa-photo-film"></i> انتخاب از رسانه
                                                </button>
                                                <label style="display:flex;align-items:center;justify-content:center;padding:8px 10px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;cursor:pointer;font-size:12px;color:#374151" title="آپلود مستقیم">
                                                    <input type="file" accept="image/*" style="display:none" @change="pbUploadFile($event.target.files[0],'avatar',selected);$event.target.value=''">
                                                    <i class="fa-solid fa-upload" style="font-size:13px"></i>
                                                </label>
                                            </div>
                                            <template x-if="selected.content.avatar">
                                                <div style="display:flex;align-items:center;gap:8px;margin-top:8px">
                                                    <img :src="selected.content.avatar" style="width:48px;height:48px;border-radius:50%;object-fit:cover;border:2px solid #e5e7eb">
                                                    <button @click="selected.content.avatar=''" style="font-size:11px;color:#dc2626;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:3px 8px;cursor:pointer">حذف</button>
                                                </div>
                                            </template>
                                            <input type="text" class="pb-input" x-model="selected.content.avatar" placeholder="یا آدرس URL آواتار" style="margin-top:6px">
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">نمایش ستاره</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showRating"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                        <template x-if="selected.content.showRating">
                                            <div class="pb-field">
                                                <label class="pb-label">امتیاز (۱-۵)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.rating" min="1" max="5">
                                            </div>
                                        </template>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ پس‌زمینه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.bgColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.bgColor, v=>selected.content.bgColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ حاشیه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.borderColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.borderColor, v=>selected.content.borderColor=v)"></button></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Social Icons ── -->
                                <template x-if="selected.widget === 'social-icons'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">شبکه‌ها</label>
                                            <template x-for="(item, idx) in selected.content.items" :key="idx">
                                                <div style="display:flex;gap:6px;margin-bottom:6px;align-items:center">
                                                    <select class="pb-input pb-select" x-model="item.platform" style="flex:1;font-size:11px">
                                                        <option value="instagram">Instagram</option>
                                                        <option value="telegram">Telegram</option>
                                                        <option value="whatsapp">WhatsApp</option>
                                                        <option value="twitter">Twitter/X</option>
                                                        <option value="facebook">Facebook</option>
                                                        <option value="linkedin">LinkedIn</option>
                                                        <option value="youtube">YouTube</option>
                                                        <option value="github">GitHub</option>
                                                    </select>
                                                    <input type="text" class="pb-input" x-model="item.url" placeholder="URL" style="flex:2">
                                                    <button type="button" class="pb-color-preview" :style="`background:${item.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>item.color, v=>item.color=v)"></button>
                                                    <button @click="selected.content.items.splice(idx,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px">✕</button>
                                                </div>
                                            </template>
                                            <button @click="selected.content.items.push({platform:'instagram',url:'#',color:'#e1306c'})" style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-top:4px">+ افزودن شبکه</button>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.size" min="20" max="80">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">فاصله (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.spacing" min="0">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">استایل</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active:selected.content.style==='filled'}" @click="selected.content.style='filled'">پر</button>
                                                <button :class="{active:selected.content.style==='outline'}" @click="selected.content.style='outline'">خطی</button>
                                                <button :class="{active:selected.content.style==='minimal'}" @click="selected.content.style='minimal'">ساده</button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">تراز</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active:selected.content.align==='right'}" @click="selected.content.align='right'">راست</button>
                                                <button :class="{active:selected.content.align==='center'}" @click="selected.content.align='center'">مرکز</button>
                                                <button :class="{active:selected.content.align==='left'}" @click="selected.content.align='left'">چپ</button>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Google Map ── -->
                                <template x-if="selected.widget === 'google-map'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">آدرس Embed URL نقشه</label>
                                            <textarea class="pb-input" x-model="selected.content.embedUrl" rows="3" style="resize:vertical;font-size:11px;font-family:monospace;min-height:60px" placeholder="https://www.google.com/maps/embed?pb=..."></textarea>
                                            <div style="font-size:11px;color:#6b7280;margin-top:4px">از Google Maps گزینه Share → Embed a map را انتخاب کنید</div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">آدرس متنی (برای پیش‌نمایش)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.address" placeholder="مثال: تهران، خیابان ولیعصر">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">ارتفاع (px)</label>
                                            <input type="number" class="pb-input" x-model.number="selected.content.height" min="100" max="800">
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Tabs ── -->
                                <template x-if="selected.widget === 'tabs'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">تب‌ها</label>
                                            <template x-for="(item, idx) in selected.content.items" :key="idx">
                                                <div style="margin-bottom:10px;padding:10px;background:#f8fafc;border-radius:8px;border:1px solid #e5e7eb">
                                                    <div style="display:flex;gap:6px;margin-bottom:6px;align-items:center">
                                                        <input type="text" class="pb-input" x-model="item.label" placeholder="عنوان تب" style="flex:1">
                                                        <button @click="selected.content.items.splice(idx,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px">✕</button>
                                                    </div>
                                                    <textarea class="pb-input" x-model="item.content" rows="3" style="resize:vertical;font-size:12px;min-height:60px" placeholder="محتوای این تب..."></textarea>
                                                </div>
                                            </template>
                                            <button @click="selected.content.items.push({label:'تب جدید',content:''})" style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-top:4px">+ افزودن تب</button>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ تب فعال</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.activeTabBg||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.activeTabBg, v=>selected.content.activeTabBg=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ متن تب فعال</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.activeTabColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.activeTabColor, v=>selected.content.activeTabColor=v)"></button></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Accordion ── -->
                                <template x-if="selected.widget === 'accordion'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">آیتم‌ها</label>
                                            <template x-for="(item, idx) in selected.content.items" :key="idx">
                                                <div style="margin-bottom:10px;padding:10px;background:#f8fafc;border-radius:8px;border:1px solid #e5e7eb">
                                                    <div style="display:flex;gap:6px;margin-bottom:6px;align-items:center">
                                                        <input type="text" class="pb-input" x-model="item.title" placeholder="عنوان آیتم" style="flex:1">
                                                        <button @click="selected.content.items.splice(idx,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px">✕</button>
                                                    </div>
                                                    <textarea class="pb-input" x-model="item.content" rows="3" style="resize:vertical;font-size:12px;min-height:60px" placeholder="محتوا..."></textarea>
                                                </div>
                                            </template>
                                            <button @click="selected.content.items.push({title:'عنوان جدید',content:''})" style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-top:4px">+ افزودن آیتم</button>
                                        </div>
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">اولی باز باشد</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.openFirst"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ هدر</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.headerBg||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.headerBg, v=>selected.content.headerBg=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ حاشیه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.borderColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.borderColor, v=>selected.content.borderColor=v)"></button></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Countdown ── -->
                                <template x-if="selected.widget === 'countdown'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">تاریخ هدف</label>
                                            <input type="date" class="pb-input" x-model="selected.content.targetDate">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">ساعت هدف</label>
                                            <input type="time" class="pb-input" x-model="selected.content.targetTime">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">عنوان (اختیاری)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.title" placeholder="تا رویداد مهم">
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ پس‌زمینه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.bgColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.bgColor, v=>selected.content.bgColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ متن</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.textColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.textColor, v=>selected.content.textColor=v)"></button></div>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه عدد (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.digitSize" min="16">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">انحنا (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.borderRadius" min="0">
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Image Gallery ── -->
                                <template x-if="selected.widget === 'image-gallery'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">تصاویر</label>
                                            <template x-for="(img, idx) in selected.content.images" :key="idx">
                                                <div style="display:flex;gap:6px;margin-bottom:6px;align-items:center">
                                                    <template x-if="img.src">
                                                        <img :src="img.src" style="width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid #e5e7eb">
                                                    </template>
                                                    <input type="text" class="pb-input" x-model="img.src" placeholder="URL تصویر" style="flex:1;font-size:11px">
                                                    <input type="text" class="pb-input" x-model="img.alt" placeholder="alt" style="width:60px;font-size:11px">
                                                    <button @click="selected.content.images.splice(idx,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px">✕</button>
                                                </div>
                                            </template>
                                            <div style="display:flex;gap:6px;margin-top:4px">
                                                <label style="flex:1;display:flex;align-items:center;gap:6px;cursor:pointer;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;padding:8px;justify-content:center">
                                                    <input type="file" accept="image/*" multiple style="display:none" @change="Array.from($event.target.files).forEach(f=>pbUploadFile(f,'gallery-image',selected));$event.target.value=''">
                                                    <i class="fa-solid fa-upload" style="color:#1967d2;font-size:14px"></i>
                                                    <span style="font-size:12px;color:#1967d2">آپلود چندتایی</span>
                                                </label>
                                                <button @click="selected.content.images.push({src:'',alt:''})" style="flex:1;padding:8px;background:#f8fafc;border:1px dashed #94a3b8;border-radius:6px;color:#64748b;font-size:12px;cursor:pointer">+ افزودن URL</button>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">ستون‌ها</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.columns" min="1" max="6">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">فاصله (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.gap" min="0">
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">ارتفاع تصویر (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.imgHeight" min="50">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">انحنا (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.borderRadius" min="0">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">لایت‌باکس</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.lightbox"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- ═══ POSTS GRID ═══ --}}
                                <template x-if="selected.widget === 'posts-grid'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">عنوان بخش (اختیاری)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.title" placeholder="مثال: آخرین مطالب">
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">تعداد مطالب</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.count" min="1" max="24">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">تعداد ستون‌ها</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.columns" min="1" max="6">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">دسته‌بندی</label>
                                            <select class="pb-input" x-model="selected.content.category">
                                                <option value="">— همه دسته‌بندی‌ها —</option>
                                                <template x-for="cat in postCategories" :key="cat.slug">
                                                    <option :value="cat.slug" x-text="cat.name" :selected="selected.content.category === cat.slug"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">مرتب‌سازی</label>
                                            <select class="pb-input" x-model="selected.content.orderBy">
                                                <option value="latest">جدیدترین</option>
                                                <option value="popular">پربازدیدترین</option>
                                                <option value="featured">مطالب ویژه</option>
                                            </select>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">متن دکمه</label>
                                            <input type="text" class="pb-input" x-model="selected.content.btnText" placeholder="بیشتر بخوانید">
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ پس‌زمینه کارت</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.cardBg||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.cardBg, v=>selected.content.cardBg=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">انحنای کارت (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.cardRadius" min="0" max="30">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:10px">
                                            <label class="pb-label" style="margin-bottom:6px">نمایش</label>
                                            <div style="display:flex;flex-direction:column;gap:6px">
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">تصویر</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showImage"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">دسته‌بندی</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showCategory"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">خلاصه</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showExcerpt"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">تاریخ</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showDate"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">نویسنده</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showAuthor"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- ═══ POSTS LIST ═══ --}}
                                <template x-if="selected.widget === 'posts-list'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">تعداد مطالب</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.count" min="1" max="20">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">مرتب‌سازی</label>
                                                <select class="pb-input" x-model="selected.content.orderBy">
                                                    <option value="latest">جدیدترین</option>
                                                    <option value="popular">پربازدیدترین</option>
                                                    <option value="featured">مطالب ویژه</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">دسته‌بندی</label>
                                            <select class="pb-input" x-model="selected.content.category">
                                                <option value="">— همه دسته‌بندی‌ها —</option>
                                                <template x-for="cat in postCategories" :key="cat.slug">
                                                    <option :value="cat.slug" x-text="cat.name" :selected="selected.content.category === cat.slug"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">عرض تصویر (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.imageWidth" min="60" max="300">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">ارتفاع تصویر (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.imgHeight" min="60" max="300">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:10px">
                                            <label class="pb-label" style="margin-bottom:6px">نمایش</label>
                                            <div style="display:flex;flex-direction:column;gap:6px">
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">تصویر</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showImage"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">دسته‌بندی</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showCategory"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">خلاصه</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showExcerpt"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">تاریخ</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showDate"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">نویسنده</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showAuthor"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">خط جدا‌کننده</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.divider"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- ═══ PRODUCTS GRID ═══ --}}
                                <template x-if="selected.widget === 'products-grid'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">عنوان بخش (اختیاری)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.title" placeholder="مثال: محصولات ویژه">
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">تعداد محصول</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.count" min="1" max="24">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">تعداد ستون‌ها</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.columns" min="1" max="6">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">دسته‌بندی (ID — خالی = همه)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.category" placeholder="مثال: 3">
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">مرتب‌سازی</label>
                                            <select class="pb-input" x-model="selected.content.orderBy">
                                                <option value="latest">جدیدترین</option>
                                                <option value="price_asc">قیمت صعودی</option>
                                                <option value="price_desc">قیمت نزولی</option>
                                                <option value="featured">محصولات ویژه</option>
                                            </select>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ پس‌زمینه کارت</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.cardBg||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.cardBg, v=>selected.content.cardBg=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">انحنای کارت (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.cardRadius" min="0" max="30">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:10px">
                                            <label class="pb-label" style="margin-bottom:6px">نمایش</label>
                                            <div style="display:flex;flex-direction:column;gap:6px">
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">تصویر</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showImage"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">قیمت</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showPrice"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">قیمت قبل (خط‌خورده)</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showComparePrice"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">دکمه افزودن به سبد</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showAddToCart"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                {{-- ═══ PRODUCT CATEGORIES ═══ --}}
                                <template x-if="selected.widget === 'product-categories'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">عنوان بخش (اختیاری)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.title" placeholder="مثال: دسته‌بندی‌ها">
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">تعداد دسته‌بندی</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.count" min="1" max="24">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">تعداد ستون‌ها</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.columns" min="1" max="6">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:10px">
                                            <label class="pb-label" style="margin-bottom:6px">نمایش</label>
                                            <div style="display:flex;flex-direction:column;gap:6px">
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">فقط دسته‌های اصلی</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.parentOnly"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">تعداد محصولات</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showCount"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                                <label style="display:flex;justify-content:space-between;align-items:center;cursor:pointer">
                                                    <span style="font-size:12px;color:#374151">آیکون</span>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showIcon"><span class="pb-toggle-slider"></span></label>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                            </div>
                        </template>

                                <!-- ── Image Carousel ── -->
                                <template x-if="selected.widget === 'image-carousel'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">تصاویر</label>
                                            <template x-for="(img, idx) in (selected.content.images||[])" :key="idx">
                                                <div style="display:flex;gap:6px;margin-bottom:6px;align-items:center">
                                                    <img :src="img.src||img" style="width:48px;height:36px;object-fit:cover;border-radius:4px;border:1px solid #e5e7eb;flex-shrink:0;cursor:pointer"
                                                         @click="openMediaPickerWithCallback(url => selected.content.images[idx]={src:url,alt:img.alt||''})">
                                                    <input type="text" class="pb-input" :value="img.src||img" @input="selected.content.images[idx]={src:$event.target.value,alt:''}" placeholder="آدرس تصویر" style="flex:1;font-size:11px">
                                                    <button type="button" @click="openMediaPickerWithCallback(url => selected.content.images[idx]={src:url,alt:img.alt||''})" style="background:#f0f4ff;border:1px solid #c7d2fe;border-radius:6px;padding:4px 7px;color:#1967d2;cursor:pointer;font-size:12px" title="انتخاب از رسانه"><i class="fa-solid fa-photo-film"></i></button>
                                                    <button @click="selected.content.images.splice(idx,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px">✕</button>
                                                </div>
                                            </template>
                                            <div style="display:flex;gap:6px;margin-top:6px">
                                                <button @click="openMediaPicker(selected,'images','image')" style="flex:1;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer">+ افزودن از کتابخانه</button>
                                                <button @click="selected.content.images.push({src:'',alt:''})" style="padding:8px 12px;background:#f8fafc;border:1px dashed #94a3b8;border-radius:6px;color:#64748b;font-size:12px;cursor:pointer">+ URL</button>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">ارتفاع (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.height" min="80" max="900">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">انحنا (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.borderRadius" min="0">
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">برازش تصویر</label>
                                            <select class="pb-input" x-model="selected.content.objectFit">
                                                <option value="cover">cover</option>
                                                <option value="contain">contain</option>
                                                <option value="fill">fill</option>
                                            </select>
                                        </div>
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">پخش خودکار</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.autoplay"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                        <template x-if="selected.content.autoplay">
                                            <div class="pb-field">
                                                <label class="pb-label">فاصله زمانی (ms)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.interval" min="500" step="500">
                                            </div>
                                        </template>
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">نمایش دکمه‌های ناوبری</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showArrows"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">نمایش نقاط راهنما</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showDots"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Toggle ── -->
                                <template x-if="selected.widget === 'toggle'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">آیتم‌ها</label>
                                            <template x-for="(item, idx) in selected.content.items" :key="idx">
                                                <div style="margin-bottom:10px;padding:10px;background:#f8fafc;border-radius:8px;border:1px solid #e5e7eb">
                                                    <div style="display:flex;gap:6px;margin-bottom:6px;align-items:center">
                                                        <input type="text" class="pb-input" x-model="item.title" placeholder="عنوان" style="flex:1">
                                                        <button @click="selected.content.items.splice(idx,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px">✕</button>
                                                    </div>
                                                    <textarea class="pb-input" x-model="item.content" rows="3" style="resize:vertical;font-size:12px;min-height:60px" placeholder="محتوا..."></textarea>
                                                </div>
                                            </template>
                                            <button @click="selected.content.items.push({title:'عنوان جدید',content:'',_open:false})" style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-top:4px">+ افزودن آیتم</button>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ هدر</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.headerBg||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.headerBg, v=>selected.content.headerBg=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ حاشیه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.borderColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.borderColor, v=>selected.content.borderColor=v)"></button></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ── Read More ── -->
                                <template x-if="selected.widget === 'read-more'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">متن پیش‌نمایش</label>
                                            <textarea class="pb-input" x-model="selected.content.previewText" rows="3" style="resize:vertical;font-size:12px;min-height:60px" placeholder="متنی که ابتدا نمایش داده می‌شود..."></textarea>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">متن کامل</label>
                                            <textarea class="pb-input" x-model="selected.content.fullText" rows="4" style="resize:vertical;font-size:12px;min-height:80px" placeholder="متن کامل پس از کلیک..."></textarea>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">متن دکمه «بیشتر»</label>
                                                <input type="text" class="pb-input" x-model="selected.content.btnText">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">متن دکمه «کمتر»</label>
                                                <input type="text" class="pb-input" x-model="selected.content.lessText">
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ دکمه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.btnColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.btnColor, v=>selected.content.btnColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ متن دکمه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.btnTextColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.btnTextColor, v=>selected.content.btnTextColor=v)"></button></div>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه متن (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.fontSize" min="10" max="32">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">تراز دکمه</label>
                                                <select class="pb-input" x-model="selected.content.btnAlign">
                                                    <option value="right">راست</option>
                                                    <option value="center">وسط</option>
                                                    <option value="left">چپ</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ══ FORM ══ -->
                                <template x-if="selected.widget === 'form'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">فیلدهای فرم</label>
                                            <template x-for="(field, idx) in (selected.content.fields||[])" :key="field.id||idx">
                                                <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:8px;padding:10px;margin-bottom:8px">
                                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                                                        <span x-text="field.label" style="font-size:12px;font-weight:600;color:#374151"></span>
                                                        <button @click="selected.content.fields.splice(idx,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:5px;padding:2px 7px;color:#dc2626;font-size:11px;cursor:pointer">حذف</button>
                                                    </div>
                                                    <div class="pb-row" style="gap:6px;margin-bottom:6px">
                                                        <div style="flex:1">
                                                            <label class="pb-label">برچسب</label>
                                                            <input type="text" class="pb-input" x-model="field.label" style="font-size:11px">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">نوع</label>
                                                            <select class="pb-input" x-model="field.type" style="font-size:11px">
                                                                <option value="text">متن</option>
                                                                <option value="email">ایمیل</option>
                                                                <option value="tel">تلفن</option>
                                                                <option value="number">عدد</option>
                                                                <option value="textarea">متن بلند</option>
                                                                <option value="select">لیست انتخابی</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="pb-row" style="gap:6px">
                                                        <div style="flex:1">
                                                            <label class="pb-label">placeholder</label>
                                                            <input type="text" class="pb-input" x-model="field.placeholder" style="font-size:11px">
                                                        </div>
                                                        <div style="flex:1;display:flex;align-items:center;gap:6px;padding-top:18px">
                                                            <label class="pb-toggle"><input type="checkbox" x-model="field.required"><span class="pb-toggle-slider"></span></label>
                                                            <span style="font-size:11px;color:#374151">اجباری</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                            <button @click="selected.content.fields.push({id:'f'+Date.now(),type:'text',label:'فیلد جدید',name:'field_'+Date.now(),placeholder:'',required:false,width:'100'})"
                                                style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-top:4px">
                                                + افزودن فیلد
                                            </button>
                                        </div>
                                        <div class="pb-field" style="margin-top:12px">
                                            <label class="pb-label">متن دکمه ارسال</label>
                                            <input type="text" class="pb-input" x-model="selected.content.submitText">
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ دکمه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.submitBg||'#1967d2'}`" @click.stop="openColorPicker($event, ()=>selected.content.submitBg, v=>selected.content.submitBg=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">تراز دکمه</label>
                                                <select class="pb-input" x-model="selected.content.submitAlign">
                                                    <option value="right">راست</option>
                                                    <option value="center">وسط</option>
                                                    <option value="left">چپ</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:12px">
                                            <label class="pb-label">ایمیل دریافت‌کننده</label>
                                            <input type="email" class="pb-input" x-model="selected.content.toEmail" placeholder="info@example.com">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">موضوع ایمیل</label>
                                            <input type="text" class="pb-input" x-model="selected.content.subject">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">پیام موفقیت</label>
                                            <input type="text" class="pb-input" x-model="selected.content.successMsg">
                                        </div>
                                    </div>
                                </template>

                                <!-- ══ CTA ══ -->
                                <template x-if="selected.widget === 'cta'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">عنوان</label>
                                            <input type="text" class="pb-input" x-model="selected.content.title">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">زیرعنوان</label>
                                            <textarea class="pb-input" x-model="selected.content.subtitle" rows="2" style="resize:vertical;font-size:12px;min-height:50px"></textarea>
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">متن دکمه</label>
                                                <input type="text" class="pb-input" x-model="selected.content.btnText">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">لینک دکمه</label>
                                                <input type="text" class="pb-input" x-model="selected.content.btnUrl" placeholder="https://...">
                                            </div>
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ دکمه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.btnBg||'#1967d2'}`" @click.stop="openColorPicker($event, ()=>selected.content.btnBg, v=>selected.content.btnBg=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">تراز محتوا</label>
                                                <select class="pb-input" x-model="selected.content.align">
                                                    <option value="center">وسط</option>
                                                    <option value="right">راست</option>
                                                    <option value="left">چپ</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:4px">
                                            <label class="pb-label">نوع پس‌زمینه</label>
                                            <select class="pb-input" x-model="selected.content.bgType">
                                                <option value="color">رنگ</option>
                                                <option value="image">تصویر</option>
                                                <option value="gradient">گرادیان</option>
                                            </select>
                                        </div>
                                        <template x-if="selected.content.bgType === 'color'">
                                            <div class="pb-row">
                                                <div style="flex:1">
                                                    <label class="pb-label">رنگ پس‌زمینه</label>
                                                    <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.bgColor||'#1e293b'}`" @click.stop="openColorPicker($event, ()=>selected.content.bgColor, v=>selected.content.bgColor=v)"></button></div>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="selected.content.bgType === 'image'">
                                            <div>
                                                <div class="pb-field">
                                                    <label class="pb-label">تصویر پس‌زمینه</label>
                                                    <div style="display:flex;gap:6px">
                                                        <input type="text" class="pb-input" x-model="selected.content.bgImage" placeholder="آدرس تصویر" style="flex:1">
                                                        <button type="button" @click="openMediaPickerWithCallback(url => selected.content.bgImage=url)" style="background:#f0f4ff;border:1px solid #c7d2fe;border-radius:6px;padding:4px 7px;color:#1967d2;cursor:pointer;font-size:12px"><i class="fa-solid fa-photo-film"></i></button>
                                                    </div>
                                                </div>
                                                <div class="pb-row">
                                                    <div style="flex:1">
                                                        <label class="pb-label">رنگ overlay</label>
                                                        <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.overlayColor||'#000'}`" @click.stop="openColorPicker($event, ()=>selected.content.overlayColor, v=>selected.content.overlayColor=v)"></button></div>
                                                    </div>
                                                    <div style="flex:1">
                                                        <label class="pb-label">شفافیت overlay (<span x-text="selected.content.overlay||0.4"></span>)</label>
                                                        <input type="range" min="0" max="1" step="0.05" x-model="selected.content.overlay" style="width:100%">
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ عنوان</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.titleColor||'#fff'}`" @click.stop="openColorPicker($event, ()=>selected.content.titleColor, v=>selected.content.titleColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ زیرعنوان</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.subtitleColor||'#94a3b8'}`" @click.stop="openColorPicker($event, ()=>selected.content.subtitleColor, v=>selected.content.subtitleColor=v)"></button></div>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه عنوان (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.titleSize" min="16" max="60">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">padding عمودی (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.padding" min="20" max="150">
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ══ PRICE TABLE ══ -->
                                <template x-if="selected.widget === 'price-table'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <template x-for="(plan, pi) in (selected.content.plans||[])" :key="pi">
                                            <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:8px;padding:10px;margin-bottom:10px">
                                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                                                    <span x-text="plan.name" style="font-size:12px;font-weight:600;color:#374151"></span>
                                                    <label style="display:flex;align-items:center;gap:5px;font-size:11px;color:#1967d2;cursor:pointer">
                                                        <input type="checkbox" x-model="plan.featured"> پرطرفدار
                                                    </label>
                                                </div>
                                                <div class="pb-row" style="gap:6px;margin-bottom:6px">
                                                    <div style="flex:1">
                                                        <label class="pb-label">نام پلن</label>
                                                        <input type="text" class="pb-input" x-model="plan.name" style="font-size:11px">
                                                    </div>
                                                    <div style="flex:1">
                                                        <label class="pb-label">قیمت</label>
                                                        <input type="text" class="pb-input" x-model="plan.price" style="font-size:11px">
                                                    </div>
                                                </div>
                                                <div class="pb-row" style="gap:6px;margin-bottom:6px">
                                                    <div style="flex:1">
                                                        <label class="pb-label">متن دکمه</label>
                                                        <input type="text" class="pb-input" x-model="plan.btnText" style="font-size:11px">
                                                    </div>
                                                    <div style="flex:1">
                                                        <label class="pb-label">لینک دکمه</label>
                                                        <input type="text" class="pb-input" x-model="plan.btnUrl" style="font-size:11px" placeholder="#">
                                                    </div>
                                                </div>
                                                <label class="pb-label">ویژگی‌ها</label>
                                                <template x-for="(feat, fi) in (plan.features||[])" :key="fi">
                                                    <div style="display:flex;gap:5px;margin-bottom:4px;align-items:center">
                                                        <label class="pb-toggle" style="flex-shrink:0"><input type="checkbox" x-model="feat.ok"><span class="pb-toggle-slider"></span></label>
                                                        <input type="text" class="pb-input" x-model="feat.text" style="flex:1;font-size:11px">
                                                        <button @click="plan.features.splice(fi,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:4px;padding:2px 6px;color:#dc2626;font-size:11px;cursor:pointer">✕</button>
                                                    </div>
                                                </template>
                                                <button @click="plan.features.push({text:'ویژگی جدید',ok:true})" style="font-size:11px;color:#1967d2;background:none;border:none;cursor:pointer;padding:2px 0">+ افزودن ویژگی</button>
                                            </div>
                                        </template>
                                        <button @click="selected.content.plans.push({name:'پلن جدید',price:'۰',period:'ماهانه',desc:'',features:[{text:'ویژگی ۱',ok:true}],btnText:'شروع کنید',btnUrl:'#',featured:false})"
                                            style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer">
                                            + افزودن پلن
                                        </button>
                                        <div class="pb-row" style="margin-top:10px">
                                            <div style="flex:1">
                                                <label class="pb-label">واحد پول</label>
                                                <input type="text" class="pb-input" x-model="selected.content.currency">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">برچسب ویژه</label>
                                                <input type="text" class="pb-input" x-model="selected.content.featuredLabel">
                                            </div>
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ پلن ویژه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.featuredBg||'#1967d2'}`" @click.stop="openColorPicker($event, ()=>selected.content.featuredBg, v=>selected.content.featuredBg=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ تیک</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.checkColor||'#10b981'}`" @click.stop="openColorPicker($event, ()=>selected.content.checkColor, v=>selected.content.checkColor=v)"></button></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ══ TESTIMONIAL CAROUSEL ══ -->
                                <template x-if="selected.widget === 'testimonial-carousel'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">نظرات</label>
                                            <template x-for="(item, idx) in (selected.content.items||[])" :key="idx">
                                                <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:8px;padding:10px;margin-bottom:8px">
                                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                                                        <span x-text="item.name" style="font-size:12px;font-weight:600;color:#374151"></span>
                                                        <button @click="selected.content.items.splice(idx,1)" style="background:#fef2f2;border:1px solid #fecaca;border-radius:5px;padding:2px 7px;color:#dc2626;font-size:11px;cursor:pointer">حذف</button>
                                                    </div>
                                                    <div class="pb-row" style="gap:6px;margin-bottom:6px">
                                                        <div style="flex:1">
                                                            <label class="pb-label">نام</label>
                                                            <input type="text" class="pb-input" x-model="item.name" style="font-size:11px">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">سمت / نقش</label>
                                                            <input type="text" class="pb-input" x-model="item.role" style="font-size:11px">
                                                        </div>
                                                    </div>
                                                    <div class="pb-field" style="margin-bottom:6px">
                                                        <label class="pb-label">متن نظر</label>
                                                        <textarea class="pb-input" x-model="item.text" rows="3" style="resize:vertical;font-size:11px;min-height:60px"></textarea>
                                                    </div>
                                                    <div class="pb-field">
                                                        <label class="pb-label">امتیاز (<span x-text="item.rating||5"></span> ستاره)</label>
                                                        <input type="range" min="1" max="5" step="1" x-model.number="item.rating" style="width:100%">
                                                    </div>
                                                    <div class="pb-field" style="margin-bottom:0">
                                                        <label class="pb-label">تصویر آواتار (اختیاری)</label>
                                                        <div style="display:flex;gap:6px">
                                                            <input type="text" class="pb-input" x-model="item.avatar" placeholder="آدرس تصویر" style="flex:1;font-size:11px">
                                                            <button type="button" @click="openMediaPickerWithCallback(url => item.avatar=url)" style="background:#f0f4ff;border:1px solid #c7d2fe;border-radius:6px;padding:4px 7px;color:#1967d2;cursor:pointer;font-size:12px"><i class="fa-solid fa-photo-film"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                            <button @click="selected.content.items.push({name:'نام کاربر',role:'مشتری',avatar:'',text:'نظر کاربر را اینجا وارد کنید.',rating:5})"
                                                style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-top:4px">
                                                + افزودن نظر
                                            </button>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1;display:flex;align-items:center;gap:8px">
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.autoplay"><span class="pb-toggle-slider"></span></label>
                                                <span style="font-size:12px;color:#374151">پخش خودکار</span>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">فاصله (ms)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.interval" min="1000" max="10000" step="500">
                                            </div>
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1;display:flex;align-items:center;gap:8px">
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showArrows"><span class="pb-toggle-slider"></span></label>
                                                <span style="font-size:12px;color:#374151">فلش‌ها</span>
                                            </div>
                                            <div style="flex:1;display:flex;align-items:center;gap:8px">
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showDots"><span class="pb-toggle-slider"></span></label>
                                                <span style="font-size:12px;color:#374151">نقطه‌ها</span>
                                            </div>
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ پس‌زمینه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.bgColor||'#f8fafc'}`" @click.stop="openColorPicker($event, ()=>selected.content.bgColor, v=>selected.content.bgColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ ستاره</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.starColor||'#f59e0b'}`" @click.stop="openColorPicker($event, ()=>selected.content.starColor, v=>selected.content.starColor=v)"></button></div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ══ TOC ══ -->
                                <template x-if="selected.widget === 'toc'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-row">
                                            <div style="flex:1;display:flex;align-items:center;gap:8px">
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showTitle"><span class="pb-toggle-slider"></span></label>
                                                <span style="font-size:12px;color:#374151">نمایش عنوان</span>
                                            </div>
                                        </div>
                                        <template x-if="selected.content.showTitle !== false">
                                            <div class="pb-field">
                                                <label class="pb-label">متن عنوان</label>
                                                <input type="text" class="pb-input" x-model="selected.content.title">
                                            </div>
                                        </template>
                                        <div class="pb-field">
                                            <label class="pb-label">سطوح عنوان (انتخاب چندگانه)</label>
                                            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:4px">
                                                <template x-for="lv in ['h2','h3','h4','h5']" :key="lv">
                                                    <label :style="'display:flex;align-items:center;gap:4px;padding:4px 10px;border-radius:6px;cursor:pointer;font-size:12px;border:1px solid '+((selected.content.levels||[]).includes(lv)?'#1967d2':'#e5e7eb')+';background:'+((selected.content.levels||[]).includes(lv)?'#eef2ff':'#f8fafc')">
                                                        <input type="checkbox"
                                                            :checked="(selected.content.levels||[]).includes(lv)"
                                                            @change="selected.content.levels = selected.content.levels||[];
                                                                     $event.target.checked
                                                                       ? (!selected.content.levels.includes(lv) && selected.content.levels.push(lv))
                                                                       : (selected.content.levels = selected.content.levels.filter(l=>l!==lv))"
                                                            style="display:none">
                                                        <span x-text="lv.toUpperCase()"></span>
                                                    </label>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">سبک لیست</label>
                                            <select class="pb-input" x-model="selected.content.style">
                                                <option value="bullets">نقطه‌دار (•)</option>
                                                <option value="numbers">شماره‌دار</option>
                                                <option value="none">بدون علامت</option>
                                            </select>
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1;display:flex;align-items:center;gap:8px">
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.indentH3"><span class="pb-toggle-slider"></span></label>
                                                <span style="font-size:12px;color:#374151">تورفتگی H3</span>
                                            </div>
                                            <div style="flex:1;display:flex;align-items:center;gap:8px">
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.indentH4"><span class="pb-toggle-slider"></span></label>
                                                <span style="font-size:12px;color:#374151">تورفتگی H4</span>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1;display:flex;align-items:center;gap:8px">
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.sticky"><span class="pb-toggle-slider"></span></label>
                                                <span style="font-size:12px;color:#374151">Sticky</span>
                                            </div>
                                            <template x-if="selected.content.sticky">
                                                <div style="flex:1">
                                                    <label class="pb-label">فاصله از بالا (px)</label>
                                                    <input type="number" class="pb-input" x-model.number="selected.content.stickyTop" min="0" max="200">
                                                </div>
                                            </template>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1;display:flex;align-items:center;gap:8px">
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.borderLeft"><span class="pb-toggle-slider"></span></label>
                                                <span style="font-size:12px;color:#374151">خط کناری</span>
                                            </div>
                                            <template x-if="selected.content.borderLeft">
                                                <div style="flex:1">
                                                    <label class="pb-label">رنگ خط</label>
                                                    <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="'background:'+(selected.content.borderColor||'#1967d2')" @click.stop="openColorPicker($event, ()=>selected.content.borderColor, v=>selected.content.borderColor=v)"></button></div>
                                                </div>
                                            </template>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ لینک</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="'background:'+(selected.content.linkColor||'#374151')" @click.stop="openColorPicker($event, ()=>selected.content.linkColor, v=>selected.content.linkColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ فعال</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="'background:'+(selected.content.activeColor||'#1967d2')" @click.stop="openColorPicker($event, ()=>selected.content.activeColor, v=>selected.content.activeColor=v)"></button></div>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ پس‌زمینه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="'background:'+(selected.content.bgColor||'#f8fafc')" @click.stop="openColorPicker($event, ()=>selected.content.bgColor, v=>selected.content.bgColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">padding (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.padding" min="8" max="40">
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- ═══ Header Widgets ═══ -->

                                <!-- site-logo — Elementor parity: an explicit image picker (like
                                     the image widget), auto-synced to the site's real configured
                                     logo (siteLogoUrl) when nothing is explicitly chosen (real
                                     Elementor's Site Logo control defaults to a dynamic "Site
                                     Logo" tag pulling from Customizer/Site Identity), and a
                                     Home/Custom/None link control instead of a free-text field.
                                     No "show site name" text fallback — that's a separate
                                     "Site Title" widget in real Elementor, not part of Site Logo. -->
                                <template x-if="selected.widget === 'site-logo'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <template x-if="selected.content.logoUrl || siteLogoUrl">
                                                <div style="position:relative">
                                                    <img :src="selected.content.logoUrl || siteLogoUrl" style="width:100%;max-height:100px;object-fit:contain;border-radius:8px;border:1px solid #e5e7eb;background:#f8fafc">
                                                    <span x-show="!selected.content.logoUrl" style="position:absolute;bottom:4px;left:4px;background:#1967d2;color:#fff;font-size:10px;padding:2px 6px;border-radius:4px">پیش‌فرض سایت</span>
                                                </div>
                                            </template>
                                            <template x-if="!selected.content.logoUrl && !siteLogoUrl">
                                                <div style="padding:16px;text-align:center;color:#94a3b8;font-size:11px;border:1px dashed #e2e8f0;border-radius:8px">لوگویی برای سایت تنظیم نشده</div>
                                            </template>
                                        </div>
                                        <div class="pb-field" style="display:flex;gap:6px">
                                            <button @click="openMediaPicker(selected,'logoUrl')"
                                                    style="flex:1;display:flex;align-items:center;justify-content:center;gap:6px;padding:8px 10px;background:#1967d2;color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;font-family:Vazirmatn,sans-serif">
                                                <i class="fa-solid fa-photo-film"></i> انتخاب تصویر
                                            </button>
                                            <label style="display:flex;align-items:center;justify-content:center;padding:8px 10px;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;cursor:pointer;font-size:12px;color:#374151;gap:5px"
                                                   title="آپلود مستقیم"
                                                   @dragover.prevent @drop.prevent="pbUploadFile($event.dataTransfer.files[0],'site-logo',selected)">
                                                <input type="file" accept="image/*" style="display:none"
                                                       @change="pbUploadFile($event.target.files[0],'site-logo',selected);$event.target.value=''">
                                                <i class="fa-solid fa-upload" style="font-size:13px"></i>
                                            </label>
                                        </div>
                                        <template x-if="selected.content.logoUrl">
                                            <div class="pb-field">
                                                <button style="width:100%;padding:6px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;color:#dc2626;font-size:12px;cursor:pointer"
                                                        @click="selected.content.logoUrl=''"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> بازگشت به لوگوی پیش‌فرض سایت</button>
                                            </div>
                                        </template>
                                        <div class="pb-field">
                                            <label class="pb-label">متن جایگزین (alt)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.alt">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">عرض لوگو (px)</label>
                                            <input type="number" class="pb-input" x-model.number="selected.content.width" min="20" max="400">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">لینک</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: (selected.content.linkType||'home')==='home'}" @click="selected.content.linkType='home'">خانه</button>
                                                <button :class="{active: selected.content.linkType==='custom'}" @click="selected.content.linkType='custom'">سفارشی</button>
                                                <button :class="{active: selected.content.linkType==='none'}" @click="selected.content.linkType='none'">بدون لینک</button>
                                            </div>
                                        </div>
                                        <template x-if="selected.content.linkType==='custom'">
                                            <div class="pb-field">
                                                <input type="text" class="pb-input" x-model="selected.content.link" placeholder="/">
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <!-- nav-menu -->
                                <template x-if="selected.widget === 'nav-menu'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">slug منو</label>
                                            <input type="text" class="pb-input" x-model="selected.content.menuSlug" placeholder="main-menu">
                                            <p style="font-size:11px;color:#94a3b8;margin-top:4px">slug منو را از بخش منوها کپی کنید</p>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">جهت چیدمان</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: selected.content.direction==='horizontal'}" @click="selected.content.direction='horizontal'">افقی</button>
                                                <button :class="{active: selected.content.direction==='vertical'}" @click="selected.content.direction='vertical'">عمودی</button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">رنگ لینک‌ها</label>
                                            <div class="pb-color-row">
                                                <button type="button" class="pb-color-preview" :style="`background:${selected.content.linkColor||'#1e293b'}`" @click.stop="openColorPicker($event, ()=>selected.content.linkColor, v=>selected.content.linkColor=v)"></button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">رنگ hover</label>
                                            <div class="pb-color-row">
                                                <button type="button" class="pb-color-preview" :style="`background:${selected.content.hoverColor||'#1967d2'}`" @click.stop="openColorPicker($event, ()=>selected.content.hoverColor, v=>selected.content.hoverColor=v)"></button>
                                            </div>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">اندازه فونت (px)</label>
                                            <input type="number" class="pb-input" x-model.number="selected.content.fontSize" min="10" max="28">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">فاصله بین آیتم‌ها (px)</label>
                                            <input type="number" class="pb-input" x-model.number="selected.content.gap" min="0" max="60">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">وزن فونت</label>
                                            <select class="pb-input pb-select" x-model.number="selected.content.fontWeight">
                                                <option :value="400">معمولی</option>
                                                <option :value="500">متوسط</option>
                                                <option :value="600">نیمه‌ضخیم</option>
                                                <option :value="700">ضخیم</option>
                                            </select>
                                        </div>
                                    </div>
                                </template>

                                <!-- search-bar -->
                                <template x-if="selected.widget === 'search-bar'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">placeholder</label>
                                            <input type="text" class="pb-input" x-model="selected.content.placeholder" placeholder="جستجو کنید...">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">آدرس جستجو</label>
                                            <input type="text" class="pb-input" x-model="selected.content.action" placeholder="/search">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">نام پارامتر</label>
                                            <input type="text" class="pb-input" x-model="selected.content.paramName" placeholder="q">
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ پس‌زمینه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.bgColor||'#f1f5f9'}`" @click.stop="openColorPicker($event, ()=>selected.content.bgColor, v=>selected.content.bgColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ آیکون</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.iconColor||'#1967d2'}`" @click.stop="openColorPicker($event, ()=>selected.content.iconColor, v=>selected.content.iconColor=v)"></button></div>
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">عرض (px یا %)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.width" placeholder="100%">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">شعاع گوشه (px)</label>
                                            <input type="number" class="pb-input" x-model.number="selected.content.borderRadius" min="0" max="50">
                                        </div>
                                    </div>
                                </template>

                                <!-- header-cart -->
                                <template x-if="selected.widget === 'header-cart'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">لینک سبد خرید</label>
                                            <input type="text" class="pb-input" x-model="selected.content.cartUrl" placeholder="/cart">
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ آیکون</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.iconColor||'#1e293b'}`" @click.stop="openColorPicker($event, ()=>selected.content.iconColor, v=>selected.content.iconColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ badge</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.badgeColor||'#1967d2'}`" @click.stop="openColorPicker($event, ()=>selected.content.badgeColor, v=>selected.content.badgeColor=v)"></button></div>
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">اندازه آیکون (px)</label>
                                            <input type="number" class="pb-input" x-model.number="selected.content.iconSize" min="16" max="48">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">نمایش متن «سبد خرید»</label>
                                            <div class="pb-row" style="align-items:center;gap:8px;margin:0">
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showLabel"><span class="pb-toggle-slider"></span></label>
                                                <span style="font-size:12px;color:#374151">نمایش متن</span>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <!-- header-button -->
                                <template x-if="selected.widget === 'header-button'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">متن دکمه</label>
                                            <input type="text" class="pb-input" x-model="selected.content.text">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">لینک</label>
                                            <input type="text" class="pb-input" x-model="selected.content.url" placeholder="#">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">هدف</label>
                                            <select class="pb-input pb-select" x-model="selected.content.target">
                                                <option value="_self">همین پنجره</option>
                                                <option value="_blank">پنجره جدید</option>
                                            </select>
                                        </div>
                                        <div class="pb-row">
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ پس‌زمینه</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.bgColor||'#1967d2'}`" @click.stop="openColorPicker($event, ()=>selected.content.bgColor, v=>selected.content.bgColor=v)"></button></div>
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ متن</label>
                                                <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="`background:${selected.content.textColor||'#ffffff'}`" @click.stop="openColorPicker($event, ()=>selected.content.textColor, v=>selected.content.textColor=v)"></button></div>
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">اندازه فونت (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.fontSize" min="10" max="28">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">شعاع گوشه (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.borderRadius" min="0" max="50">
                                            </div>
                                        </div>
                                        <div class="pb-row" style="margin-top:8px">
                                            <div style="flex:1">
                                                <label class="pb-label">padding افقی (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.paddingX" min="0" max="80">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">padding عمودی (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.content.paddingY" min="0" max="40">
                                            </div>
                                        </div>
                                        <div class="pb-field" style="margin-top:8px">
                                            <label class="pb-label">آیکون (FA class)</label>
                                            <input type="text" class="pb-input" x-model="selected.content.icon" placeholder="fa-solid fa-user">
                                        </div>
                                    </div>
                                </template>

                        <!-- ═══ LAYOUT TAB (containers only) ═══ -->
                        <template x-if="activeTab === 'layout' && selected.type !== 'widget'">
                            <div>

                                <!-- SECTION 1: کانتینر -->
                                <div class="pb-accordion-header" @click="toggleSection('container')">
                                    <span>کانتینر</span>
                                    <span x-text="activeSidebarSections.container ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.container">
                                    <div class="pb-accordion-body">

                                        <!-- 2. Stretch Rows -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">ردیف کششی</label>
                                                <label class="pb-toggle-text" :class="{'active': selected.layout.stretchRows}">
                                                    <input type="checkbox" x-model="selected.layout.stretchRows" style="opacity:0;width:0;height:0;position:absolute">
                                                    <span class="pb-toggle-text-slider" x-text="selected.layout.stretchRows ? 'فعال' : 'غیرفعال'"></span>
                                                </label>
                                            </div>
                                        </div>

                                        <!-- 1. Container Type — always a real, switchable dropdown (never
                                             replaced by a static badge), so the user can freely go back and
                                             forth between Flex/Grid. Switching to grid backfills any missing
                                             grid.* fields (via ??=, same idempotent-backfill convention used
                                             for particles) so the "موارد" accordion below (which requires
                                             gridCols != null to render its grid controls) never disappears. -->
                                        <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                            <label class="pb-label" style="margin:0;white-space:nowrap">چیدمان کانتینر</label>
                                            <select class="pb-input pb-select" :value="selected.layout.containerType"
                                                    @change="
                                                        selected.layout.containerType = $event.target.value;
                                                        if ($event.target.value === 'grid') {
                                                            selected.layout.gridCols ??= 3;
                                                            selected.layout.gridRowsCount ??= 2;
                                                            selected.layout.gridRowGap ??= '';
                                                            selected.layout.gridColGap ??= '';
                                                            selected.layout.gridAutoFlow ??= 'row';
                                                            selected.layout.gridJustifyItems ??= 'stretch';
                                                            selected.layout.gridAlignItems ??= 'stretch';
                                                            selected.layout.gridOverviewToggle ??= true;
                                                        }
                                                    "
                                                    style="width:auto;min-width:110px;padding:2px 6px;font-size:12px;height:28px">
                                                <option value="flex">فلکس باکس</option>
                                                <option value="grid">شبکه‌ای</option>
                                            </select>
                                        </div>

                                        <!-- 0. HTML Tag (Elementor-parity) -->
                                        <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                            <label class="pb-label" style="margin:0;white-space:nowrap">تگ HTML</label>
                                            <select class="pb-input pb-select" x-model="selected.layout.htmlTag" style="width:auto;min-width:110px;padding:2px 6px;font-size:12px;height:28px">
                                                <option value="div">div</option>
                                                <option value="section">section</option>
                                                <option value="article">article</option>
                                                <option value="main">main</option>
                                                <option value="header">header</option>
                                                <option value="footer">footer</option>
                                                <option value="aside">aside</option>
                                            </select>
                                        </div>

                                        <!-- 3. Content Width — Elementor-parity: this only constrains/centers
                                             this container's OWN content via max-width, completely independent
                                             of how much space the container itself occupies among its siblings
                                             (that's «عرض» below, layout.width — a separate concern). It used to
                                             wrongly overwrite layout.width itself (e.g. forcing a 25%-wide
                                             column in a 4-column row to a fixed 1200px the instant "boxed" was
                                             picked, wrecking the whole row) — that side effect is gone; boxed
                                             now only ever touches layout.boxedMaxWidth, read by
                                             generateContainerStyle()/childrenAreaStyle() (JS) and
                                             pbContainerStyle()/the .pb-ci block (PHP) to apply max-width+auto
                                             margins, exactly matching real Elementor's Boxed/Full Width. -->
                                        <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                            <label class="pb-label" style="margin:0;white-space:nowrap">عرض محتوا</label>
                                            <select class="pb-input pb-select" x-model="selected.layout.contentWidth" style="width:auto;min-width:110px;padding:2px 6px;font-size:12px;height:28px">
                                                <option value="full">تمام عرض</option>
                                                <option value="boxed">جعبه‌ای</option>
                                            </select>
                                        </div>

                                        <!-- 3b. Boxed max-width — only meaningful (and only shown) when Content
                                             Width is boxed; the actual field every renderer already reads. -->
                                        <template x-if="selected.layout.contentWidth === 'boxed'">
                                            <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                                <label class="pb-label" style="margin:0;white-space:nowrap">حداکثر عرض محتوا (px)</label>
                                                <input type="number" class="pb-input"
                                                       :value="selected.layout.boxedMaxWidth ?? 1140"
                                                       @input="selected.layout.boxedMaxWidth = +$event.target.value"
                                                       min="1"
                                                       style="width:80px;padding:2px 6px;font-size:12px;height:28px">
                                            </div>
                                        </template>

                                        <!-- 4. Width WITH breakpoint switcher -->
                                        <div class="pb-field">
                                            <!-- LINE 1: label + bp-dropdown + unit-dropdown -->
                                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                <div style="display:flex;align-items:center;gap:4px">
                                                    <label class="pb-label" style="margin:0">عرض</label>
                                                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                            <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                        </button>
                                                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <select class="pb-input pb-select"
                                                        :value="getResponsiveField(selected, 'layout.width').unit"
                                                        @change="setResponsiveField(selected, 'layout.width', {value: getResponsiveField(selected, 'layout.width').value, unit: $event.target.value})"
                                                        style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                    <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
                                                </select>
                                            </div>
                                            <!-- LINE 2: slider + number input -->
                                            <div style="display:flex;align-items:center;gap:6px">
                                                <input type="range" class="pb-slider"
                                                       :min="0"
                                                       :max="getResponsiveField(selected, 'layout.width').unit === 'px' ? 2000 : getResponsiveField(selected, 'layout.width').unit === 'em' ? 200 : getResponsiveField(selected, 'layout.width').unit === 'rem' ? 200 : 100"
                                                       :value="getResponsiveField(selected, 'layout.width').value || 0"
                                                       @input="const _w0 = getResponsiveField(selected, 'layout.width').value; setResponsiveField(selected, 'layout.width', {value: +$event.target.value, unit: getResponsiveField(selected, 'layout.width').unit}); if (+$event.target.value !== _w0) selected.layout.flexGrow = false;"
                                                       style="flex:1">
                                                <input type="number" class="pb-input"
                                                       :value="getResponsiveField(selected, 'layout.width').value"
                                                       @input="const _w0 = getResponsiveField(selected, 'layout.width').value; setResponsiveField(selected, 'layout.width', {value: +$event.target.value, unit: getResponsiveField(selected, 'layout.width').unit}); if (+$event.target.value !== _w0) selected.layout.flexGrow = false;"
                                                       min="0"
                                                       style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                                            </div>
                                        </div>

                                        <div class="pb-field">
                                                <!-- LINE 1: label + bp-dropdown + unit-dropdown -->
                                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                    <div style="display:flex;align-items:center;gap:4px">
                                                        <label class="pb-label" style="margin:0">ارتفاع</label>
                                                        <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                            <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                            </button>
                                                            <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <select class="pb-input pb-select"
                                                            :value="getResponsiveField(selected, 'layout.minHeight').unit"
                                                            @change="setResponsiveField(selected, 'layout.minHeight', {value: getResponsiveField(selected, 'layout.minHeight').value, unit: $event.target.value})"
                                                            style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                        <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
                                                    </select>
                                                </div>
                                                <!-- LINE 2: slider + number input -->
                                                <div style="display:flex;align-items:center;gap:6px">
                                                    <input type="range" class="pb-slider"
                                                           :min="0"
                                                           :max="getResponsiveField(selected, 'layout.minHeight').unit === 'vh' ? 100 : 1000"
                                                           :value="getResponsiveField(selected, 'layout.minHeight').value || 0"
                                                           @input="setResponsiveField(selected, 'layout.minHeight', {value: +$event.target.value, unit: getResponsiveField(selected, 'layout.minHeight').unit})"
                                                           style="flex:1">
                                                    <input type="number" class="pb-input"
                                                           :value="getResponsiveField(selected, 'layout.minHeight').value"
                                                           @input="setResponsiveField(selected, 'layout.minHeight', {value: +$event.target.value, unit: getResponsiveField(selected, 'layout.minHeight').unit})"
                                                           min="0"
                                                           style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                                                </div>
                                            </div>


                                    </div>
                                </template>

                                <!-- SECTION 2b: موارد — Grid (only for new grid elements with gridCols) -->
                                <template x-if="selected.layout.containerType === 'grid' && selected.layout.gridCols != null">
                                    <div>
                                        <div class="pb-accordion-header" @click="toggleSection('items')">
                                            <span>موارد</span>
                                            <span x-text="activeSidebarSections.items ? '▲' : '▼'"></span>
                                        </div>
                                        <template x-if="activeSidebarSections.items">
                                            <div class="pb-accordion-body">

                                                <!-- طرح کلی شبکه -->
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">طرح کلی شبکه</label>
                                                        <label class="pb-toggle" style="display:inline-block">
                                                            <input type="checkbox" x-model="selected.layout.gridOverviewToggle">
                                                            <span class="pb-toggle-slider" style="background:#ec4899" :style="selected.layout.gridOverviewToggle ? 'background:#ec4899' : ''"></span>
                                                        </label>
                                                    </div>
                                                </div>

                                                <!-- ستون‌ها -->
                                                <div class="pb-field">
                                                    <label class="pb-label">ستون‌ها</label>
                                                    <div class="pb-row" style="gap:6px;align-items:center">
                                                        <button style="width:28px;height:28px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;cursor:pointer;font-size:16px;flex-shrink:0"
                                                                @click="if(selected.layout.gridCols > 1) selected.layout.gridCols--">−</button>
                                                        <input type="number" class="pb-input" style="text-align:center;flex:1"
                                                               x-model.number="selected.layout.gridCols" min="1" max="12">
                                                        <span style="font-size:11px;color:#6b7280;flex-shrink:0">fr</span>
                                                        <button style="width:28px;height:28px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;cursor:pointer;font-size:16px;flex-shrink:0"
                                                                @click="if(selected.layout.gridCols < 12) selected.layout.gridCols++">+</button>
                                                    </div>
                                                    <input type="range" min="1" max="12" style="width:100%;margin-top:6px"
                                                           x-model.number="selected.layout.gridCols">
                                                </div>

                                                <!-- ردیف‌ها -->
                                                <div class="pb-field">
                                                    <label class="pb-label">ردیف‌ها</label>
                                                    <div class="pb-row" style="gap:6px;align-items:center">
                                                        <button style="width:28px;height:28px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;cursor:pointer;font-size:16px;flex-shrink:0"
                                                                @click="if(selected.layout.gridRowsCount > 1) selected.layout.gridRowsCount--">−</button>
                                                        <input type="number" class="pb-input" style="text-align:center;flex:1"
                                                               x-model.number="selected.layout.gridRowsCount" min="1" max="12">
                                                        <span style="font-size:11px;color:#6b7280;flex-shrink:0">fr</span>
                                                        <button style="width:28px;height:28px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;cursor:pointer;font-size:16px;flex-shrink:0"
                                                                @click="if(selected.layout.gridRowsCount < 12) selected.layout.gridRowsCount++">+</button>
                                                    </div>
                                                    <input type="range" min="1" max="12" style="width:100%;margin-top:6px"
                                                           x-model.number="selected.layout.gridRowsCount">
                                                </div>

                                                <!-- شکاف‌ها -->
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:4px">
                                                        <label class="pb-label" style="margin:0">شکاف‌ها</label>
                                                        <span style="font-size:11px;color:#6b7280">px</span>
                                                    </div>
                                                    <div class="pb-row" style="gap:6px">
                                                        <div style="flex:1">
                                                            <label class="pb-label">ردیف</label>
                                                            <input type="number" class="pb-input"
                                                                   :value="parseInt(selected.layout.gridRowGap) || 0"
                                                                   @input="selected.layout.gridRowGap = $event.target.value + 'px'"
                                                                   min="0">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">ستون</label>
                                                            <input type="number" class="pb-input"
                                                                   :value="parseInt(selected.layout.gridColGap) || 0"
                                                                   @input="selected.layout.gridColGap = $event.target.value + 'px'"
                                                                   min="0">
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- جریان خودکار -->
                                                <div class="pb-field">
                                                    <label class="pb-label">جریان خودکار</label>
                                                    <select class="pb-input pb-select" x-model="selected.layout.gridAutoFlow">
                                                        <option value="row">ردیف</option>
                                                        <option value="column">ستون</option>
                                                        <option value="row dense">ردیف متراکم</option>
                                                        <option value="column dense">ستون متراکم</option>
                                                    </select>
                                                </div>

                                                <!-- تراز کردن موارد (justify-items) -->
                                                <div class="pb-field">
                                                    <label class="pb-label">تراز کردن موارد</label>
                                                    <div class="pb-btn-group pb-btn-group-icons">
                                                        <button :class="{active: selected.layout.gridJustifyItems==='start'}"    @click="selected.layout.gridJustifyItems='start'"    title="شروع">&#9072;</button>
                                                        <button :class="{active: selected.layout.gridJustifyItems==='center'}"   @click="selected.layout.gridJustifyItems='center'"   title="مرکز">&#9108;</button>
                                                        <button :class="{active: selected.layout.gridJustifyItems==='stretch'}"  @click="selected.layout.gridJustifyItems='stretch'"  title="کشش">&#9168;</button>
                                                        <button :class="{active: selected.layout.gridJustifyItems==='end'}"      @click="selected.layout.gridJustifyItems='end'"      title="پایان">&#9073;</button>
                                                    </div>
                                                    <div class="pb-4-grid-labels"><span>شروع</span><span>مرکز</span><span>کشش</span><span>پایان</span></div>
                                                </div>

                                                <!-- تراز موارد (align-items) -->
                                                <div class="pb-field">
                                                    <label class="pb-label">تراز موارد</label>
                                                    <div class="pb-btn-group pb-btn-group-icons">
                                                        <button :class="{active: selected.layout.gridAlignItems==='start'}"    @click="selected.layout.gridAlignItems='start'"    title="بالا">&#8593;</button>
                                                        <button :class="{active: selected.layout.gridAlignItems==='center'}"   @click="selected.layout.gridAlignItems='center'"   title="مرکز">&#8597;</button>
                                                        <button :class="{active: selected.layout.gridAlignItems==='stretch'}"  @click="selected.layout.gridAlignItems='stretch'"  title="کشش">&#9168;</button>
                                                        <button :class="{active: selected.layout.gridAlignItems==='end'}"      @click="selected.layout.gridAlignItems='end'"      title="پایین">&#8595;</button>
                                                    </div>
                                                    <div class="pb-4-grid-labels"><span>بالا</span><span>مرکز</span><span>کشش</span><span>پایین</span></div>
                                                </div>

                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <!-- SECTION 2: موارد — hidden when containerType===grid -->
                                <template x-if="selected.layout.containerType !== 'grid'">
                                    <div>
                                        <div class="pb-accordion-header" @click="toggleSection('items')">
                                            <span>موارد</span>
                                            <span x-text="activeSidebarSections.items ? '▲' : '▼'"></span>
                                        </div>
                                        <template x-if="activeSidebarSections.items">
                                            <div class="pb-accordion-body">

                                                <!-- 1. Direction — responsive (Elementor-parity) -->
                                                <div class="pb-field">
                                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:4px">
                                                        <div style="display:flex;align-items:center;gap:4px">
                                                            <label class="pb-label" style="margin:0">جهت</label>
                                                            <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                                <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                    <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                                </button>
                                                                <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="pb-btn-group pb-btn-group-icons" style="width:auto">
                                                            <button :class="{active: getResponsiveField(selected,'layout.direction')==='row'}" @click="setResponsiveField(selected,'layout.direction','row')" title="ردیف - افقی"><i class="fa-solid fa-arrow-left"></i></button>
                                                            <button :class="{active: getResponsiveField(selected,'layout.direction')==='column'}" @click="setResponsiveField(selected,'layout.direction','column')" title="ستون - عمودی"><i class="fa-solid fa-arrow-down"></i></button>
                                                            <button :class="{active: getResponsiveField(selected,'layout.direction')==='row-reverse'}" @click="setResponsiveField(selected,'layout.direction','row-reverse')" title="سطر - معکوس شده"><i class="fa-solid fa-arrow-right"></i></button>
                                                            <button :class="{active: getResponsiveField(selected,'layout.direction')==='column-reverse'}" @click="setResponsiveField(selected,'layout.direction','column-reverse')" title="ستون - معکوس شده"><i class="fa-solid fa-arrow-up"></i></button>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- 2. Justify — responsive -->
                                                <div class="pb-field">
                                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:4px">
                                                        <div style="display:flex;align-items:center;gap:4px">
                                                            <label class="pb-label" style="margin:0">تراز محتوا</label>
                                                            <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                                <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                    <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                                </button>
                                                                <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="pb-btn-group pb-btn-group-icons" style="width:auto">
                                                            <button :class="{active: getResponsiveField(selected,'layout.justify')==='flex-start'}" @click="setResponsiveField(selected,'layout.justify', getResponsiveField(selected,'layout.justify')==='flex-start' ? null : 'flex-start')" title="شروع"><i class="mdi mdi-arrow-expand-down"></i></button>
                                                            <button :class="{active: getResponsiveField(selected,'layout.justify')==='center'}" @click="setResponsiveField(selected,'layout.justify', getResponsiveField(selected,'layout.justify')==='center' ? null : 'center')" title="مرکز"><i class="mdi mdi-format-horizontal-align-center"></i></button>
                                                            <button :class="{active: getResponsiveField(selected,'layout.justify')==='flex-end'}" @click="setResponsiveField(selected,'layout.justify', getResponsiveField(selected,'layout.justify')==='flex-end' ? null : 'flex-end')" title="پایان"><i class="mdi mdi-arrow-expand-up"></i></button>
                                                            <button :class="{active: getResponsiveField(selected,'layout.justify')==='space-between'}" @click="setResponsiveField(selected,'layout.justify', getResponsiveField(selected,'layout.justify')==='space-between' ? null : 'space-between')" title="فاصله یکسان"><i class="mdi mdi-arrow-expand-vertical"></i></button>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- 3. Align Items — responsive + baseline -->
                                                <div class="pb-field">
                                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:4px">
                                                        <div style="display:flex;align-items:center;gap:4px">
                                                            <label class="pb-label" style="margin:0">تراز المان‌ها</label>
                                                            <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                                <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                    <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                                </button>
                                                                <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="pb-btn-group pb-btn-group-icons" style="width:auto">
                                                            <button :class="{active: getResponsiveField(selected,'layout.align')==='flex-start'}" @click="setResponsiveField(selected,'layout.align', getResponsiveField(selected,'layout.align')==='flex-start' ? null : 'flex-start')" title="شروع"><i class="mdi mdi-arrow-expand-down"></i></button>
                                                            <button :class="{active: getResponsiveField(selected,'layout.align')==='center'}" @click="setResponsiveField(selected,'layout.align', getResponsiveField(selected,'layout.align')==='center' ? null : 'center')" title="مرکز"><i class="mdi mdi-format-vertical-align-center"></i></button>
                                                            <button :class="{active: getResponsiveField(selected,'layout.align')==='flex-end'}" @click="setResponsiveField(selected,'layout.align', getResponsiveField(selected,'layout.align')==='flex-end' ? null : 'flex-end')" title="پایان"><i class="mdi mdi-arrow-expand-up"></i></button>
                                                            <button :class="{active: getResponsiveField(selected,'layout.align')==='stretch'}" @click="setResponsiveField(selected,'layout.align', getResponsiveField(selected,'layout.align')==='stretch' ? null : 'stretch')" title="کشش"><i class="mdi mdi-arrow-expand-horizontal"></i></button>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- 4. Gap — responsive -->
                                                <div class="pb-field">
                                                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                        <div style="display:flex;align-items:center;gap:4px">
                                                            <label class="pb-label" style="margin:0">شکاف‌ها</label>
                                                            <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                                <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                    <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                                </button>
                                                                <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <select class="pb-input pb-select"
                                                                :value="getResponsiveField(selected,'layout.gap').unit"
                                                                @change="setResponsiveField(selected,'layout.gap',{...getResponsiveField(selected,'layout.gap'),unit:$event.target.value})"
                                                                style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                            <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
                                                        </select>
                                                    </div>
                                                    <div style="display:flex;align-items:center;gap:6px">
                                                        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:2px">
                                                            <input type="number" class="pb-input"
                                                                   :value="getResponsiveField(selected,'layout.gap').row"
                                                                   @input="setResponsiveField(selected,'layout.gap',{...getResponsiveField(selected,'layout.gap'),row:+$event.target.value,col:getResponsiveField(selected,'layout.gap').linked?+$event.target.value:getResponsiveField(selected,'layout.gap').col})"
                                                                   min="0"
                                                                   style="width:100%;text-align:center;padding:2px 4px;font-size:12px;height:28px">
                                                            <span style="font-size:10px;color:#9b9b9b">ردیف</span>
                                                        </div>
                                                        <button class="pb-link-btn" :class="{ active: getResponsiveField(selected,'layout.gap').linked }" style="align-self:flex-start;margin-top:1px"
                                                                @click.stop="setResponsiveField(selected,'layout.gap',{...getResponsiveField(selected,'layout.gap'),linked:!getResponsiveField(selected,'layout.gap').linked})"
                                                                :title="linkTooltip(getResponsiveField(selected,'layout.gap').linked)">
                                                            <i class="mdi mdi-vector-link" aria-hidden="true"></i>
                                                        </button>
                                                        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:2px">
                                                            <input type="number" class="pb-input"
                                                                   :value="getResponsiveField(selected,'layout.gap').col"
                                                                   @input="setResponsiveField(selected,'layout.gap',{...getResponsiveField(selected,'layout.gap'),col:+$event.target.value,row:getResponsiveField(selected,'layout.gap').linked?+$event.target.value:getResponsiveField(selected,'layout.gap').row})"
                                                                   min="0"
                                                                   style="width:100%;text-align:center;padding:2px 4px;font-size:12px;height:28px">
                                                            <span style="font-size:10px;color:#9b9b9b">ستون</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="pb-field">
                                                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                        <div style="display:flex;align-items:center;gap:4px">
                                                            <label class="pb-label" style="margin:0">Wrap</label>
                                                            <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                                <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                    <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                                </button>
                                                                <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="pb-btn-group pb-btn-group-icons" style="width:auto">
                                                            <button :class="{active: getResponsiveField(selected,'layout.wrap') === false}" @click="setResponsiveField(selected,'layout.wrap', getResponsiveField(selected,'layout.wrap') === false ? null : false)" title="No Wrap"><i class="mdi mdi-wrap-disabled"></i></button>
                                                            <button :class="{active: getResponsiveField(selected,'layout.wrap') === true}" @click="setResponsiveField(selected,'layout.wrap', getResponsiveField(selected,'layout.wrap') === true ? null : true)" title="Wrap"><i class="mdi mdi-wrap"></i></button>
                                                        </div>
                                                    </div>
                                                    <p style="font-size:11px;color:#9b9b9b;margin:0;line-height:1.5">با انتخاب No Wrap المان های داخل کانتینر در یک خط باقی می مانند و با انتخاب Wrap به چند خط تقسیم می شوند.</p>
                                                    <template x-if="getResponsiveField(selected,'layout.wrap') === true">
                                                        <div class="pb-field" style="margin-top:8px">
                                                            <label class="pb-label">تراز محتوا</label>
                                                            <div class="pb-btn-group pb-btn-group-icons">
                                                                <button :class="{active: getResponsiveField(selected,'layout.alignContent')==='flex-start'}" @click="setResponsiveField(selected,'layout.alignContent', getResponsiveField(selected,'layout.alignContent')==='flex-start' ? null : 'flex-start')" title="از بالا"><i class="mdi mdi-arrow-expand-down"></i></button>
                                                                <button :class="{active: getResponsiveField(selected,'layout.alignContent')==='center'}" @click="setResponsiveField(selected,'layout.alignContent', getResponsiveField(selected,'layout.alignContent')==='center' ? null : 'center')" title="وسط"><i class="mdi mdi-format-horizontal-align-center"></i></button>
                                                                <button :class="{active: getResponsiveField(selected,'layout.alignContent')==='flex-end'}" @click="setResponsiveField(selected,'layout.alignContent', getResponsiveField(selected,'layout.alignContent')==='flex-end' ? null : 'flex-end')" title="از پایین"><i class="mdi mdi-arrow-expand-up"></i></button>
                                                                <button :class="{active: getResponsiveField(selected,'layout.alignContent')==='space-between'}" @click="setResponsiveField(selected,'layout.alignContent', getResponsiveField(selected,'layout.alignContent')==='space-between' ? null : 'space-between')" title="فاصله یکسان"><i class="mdi mdi-arrow-expand-vertical"></i></button>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>

                                            </div>
                                        </template>
                                    </div>
                                </template>

                            </div>
                        </template>

                        <!-- ═══ STYLE TAB ═══ -->
                        <template x-if="activeTab === 'style'">
                            <div>
                                <!-- Heading — Elementor-parity Style tab (Color intentionally
                                     excluded per the user: it stays on the Content tab). Every
                                     field here follows «قانون تک خطی» and is responsive via
                                     getResponsiveField/setResponsiveField. '' means unset (CSS
                                     property omitted, not forced to a real value). -->
                                <template x-if="selected.type === 'widget' && selected.widget === 'heading'">
                                <div>
                                    <div class="pb-accordion-header" @click="toggleSection('headingTypography')">
                                        <span>تایپوگرافی</span>
                                        <span x-text="activeSidebarSections.headingTypography ? '▲' : '▼'"></span>
                                    </div>
                                    <template x-if="activeSidebarSections.headingTypography">
                                        <div class="pb-accordion-body">
                                            <!-- Font Family: first field, plain single-line select (no
                                                 responsive icon — matches real Elementor). Options come
                                                 from FONT_FAMILIES (pagebuilder.js) — a short curated list
                                                 of self-hosted (@fontsource, no CDN) Google fonts plus the
                                                 site's own default (Vazirmatn). -->
                                            <div class="pb-field">
                                                <div style="display:flex;align-items:center;justify-content:space-between">
                                                    <label class="pb-label" style="margin:0">انتخاب فونت</label>
                                                    <select class="pb-input pb-select" style="width:160px" x-model="selected.content.fontFamily">
                                                        <!-- default option is a literal value="" — an Alpine
                                                             :value binding on <option> never writes the value
                                                             attribute when the bound expression is '', so the
                                                             option's value silently falls back to its own text
                                                             content instead of staying empty. Every other font
                                                             has a real non-empty value, so only this one needs
                                                             the workaround. -->
                                                        <option value="" x-text="FONT_FAMILIES[0].label"></option>
                                                        <template x-for="f in FONT_FAMILIES.filter(f => f.value !== '')" :key="f.value">
                                                            <option :value="f.value" x-text="f.label"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                            </div>
                                            <!-- Weight/Transform/Style/Decoration: plain single-line
                                                 dropdowns, no responsive icon — matches real Elementor's
                                                 Typography panel exactly (only the slider-based size
                                                 fields below get a per-breakpoint icon there). Fixed
                                                 140px width on all four so the column reads as aligned,
                                                 not each box sized to its own option text. -->
                                            <div class="pb-field">
                                                <div style="display:flex;align-items:center;justify-content:space-between">
                                                    <label class="pb-label" style="margin:0">وزن فونت</label>
                                                    <select class="pb-input pb-select" style="width:140px" x-model.number="selected.content.fontWeight">
                                                        <option :value="100">نازک (Thin)</option>
                                                        <option :value="300">سبک (Light)</option>
                                                        <option :value="400">معمولی</option>
                                                        <option :value="500">متوسط</option>
                                                        <option :value="600">نیمه‌ضخیم</option>
                                                        <option :value="700">ضخیم</option>
                                                        <option :value="800">خیلی‌ضخیم</option>
                                                        <option :value="900">سیاه</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="pb-field">
                                                <div style="display:flex;align-items:center;justify-content:space-between">
                                                    <label class="pb-label" style="margin:0">تغییر شکل</label>
                                                    <select class="pb-input pb-select" style="width:140px" x-model="selected.content.textTransform">
                                                        <option value="">پیش‌فرض</option>
                                                        <option value="uppercase">بزرگ (UPPERCASE)</option>
                                                        <option value="lowercase">کوچک (lowercase)</option>
                                                        <option value="capitalize">حرف اول بزرگ</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="pb-field">
                                                <div style="display:flex;align-items:center;justify-content:space-between">
                                                    <label class="pb-label" style="margin:0">استایل</label>
                                                    <select class="pb-input pb-select" style="width:140px" x-model="selected.content.fontStyle">
                                                        <option value="">پیش‌فرض</option>
                                                        <option value="italic">کج (Italic)</option>
                                                        <option value="oblique">مورب (Oblique)</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="pb-field">
                                                <div style="display:flex;align-items:center;justify-content:space-between">
                                                    <label class="pb-label" style="margin:0">دکوراسیون</label>
                                                    <select class="pb-input pb-select" style="width:140px" x-model="selected.content.textDecoration">
                                                        <option value="">پیش‌فرض</option>
                                                        <option value="underline">زیرخط</option>
                                                        <option value="overline">روخط</option>
                                                        <option value="line-through">خط‌خورده</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <!-- Size / Line Height / Letter Spacing / Word Spacing: the
                                                 exact 2-line unit+slider+number pattern already used for
                                                 layout.width/layout.minHeight above (LINE 1: label + bp
                                                 icon + unit select; LINE 2: range slider + number box) —
                                                 real Elementor renders these four identically. Values are
                                                 {value,unit} objects; empty value means unset (no CSS
                                                 property emitted) — see readSizeField() in pagebuilder.js. -->
                                            <div class="pb-field">
                                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                    <div style="display:flex;align-items:center;gap:4px">
                                                        <label class="pb-label" style="margin:0">سایز</label>
                                                        <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                            <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                            </button>
                                                            <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <select class="pb-input pb-select"
                                                            :value="getResponsiveField(selected, 'content.fontSize').unit"
                                                            @change="setResponsiveField(selected, 'content.fontSize', {value: getResponsiveField(selected, 'content.fontSize').value, unit: $event.target.value})"
                                                            style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                        <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
                                                    </select>
                                                </div>
                                                <div style="display:flex;align-items:center;gap:6px">
                                                    <input type="range" class="pb-slider" min="0" max="200"
                                                           :value="getResponsiveField(selected, 'content.fontSize').value || 0"
                                                           @input="setResponsiveField(selected, 'content.fontSize', {value: +$event.target.value, unit: getResponsiveField(selected, 'content.fontSize').unit})"
                                                           style="flex:1">
                                                    <input type="number" class="pb-input"
                                                           :value="getResponsiveField(selected, 'content.fontSize').value"
                                                           @input="setResponsiveField(selected, 'content.fontSize', {value: $event.target.value === '' ? '' : +$event.target.value, unit: getResponsiveField(selected, 'content.fontSize').unit})"
                                                           min="0" style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                                                </div>
                                            </div>
                                            <div class="pb-field">
                                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                    <div style="display:flex;align-items:center;gap:4px">
                                                        <label class="pb-label" style="margin:0">ارتفاع خط</label>
                                                        <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                            <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                            </button>
                                                            <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <select class="pb-input pb-select"
                                                            :value="getResponsiveField(selected, 'content.lineHeight').unit"
                                                            @change="setResponsiveField(selected, 'content.lineHeight', {value: getResponsiveField(selected, 'content.lineHeight').value, unit: $event.target.value})"
                                                            style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                        <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
                                                    </select>
                                                </div>
                                                <div style="display:flex;align-items:center;gap:6px">
                                                    <input type="range" class="pb-slider" min="0" :max="getResponsiveField(selected, 'content.lineHeight').unit === 'em' ? 5 : 100"
                                                           :step="getResponsiveField(selected, 'content.lineHeight').unit === 'em' ? 0.1 : 1"
                                                           :value="getResponsiveField(selected, 'content.lineHeight').value || 0"
                                                           @input="setResponsiveField(selected, 'content.lineHeight', {value: +$event.target.value, unit: getResponsiveField(selected, 'content.lineHeight').unit})"
                                                           style="flex:1">
                                                    <input type="number" class="pb-input" step="0.1"
                                                           :value="getResponsiveField(selected, 'content.lineHeight').value"
                                                           @input="setResponsiveField(selected, 'content.lineHeight', {value: $event.target.value === '' ? '' : +$event.target.value, unit: getResponsiveField(selected, 'content.lineHeight').unit})"
                                                           style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                                                </div>
                                            </div>
                                            <div class="pb-field">
                                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                    <div style="display:flex;align-items:center;gap:4px">
                                                        <label class="pb-label" style="margin:0">فاصله حروف</label>
                                                        <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                            <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                            </button>
                                                            <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <select class="pb-input pb-select"
                                                            :value="getResponsiveField(selected, 'content.letterSpacing').unit"
                                                            @change="setResponsiveField(selected, 'content.letterSpacing', {value: getResponsiveField(selected, 'content.letterSpacing').value, unit: $event.target.value})"
                                                            style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                        <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
                                                    </select>
                                                </div>
                                                <div style="display:flex;align-items:center;gap:6px">
                                                    <input type="range" class="pb-slider" min="-20" :max="getResponsiveField(selected, 'content.letterSpacing').unit === 'em' ? 5 : 50"
                                                           :step="getResponsiveField(selected, 'content.letterSpacing').unit === 'em' ? 0.1 : 1"
                                                           :value="getResponsiveField(selected, 'content.letterSpacing').value || 0"
                                                           @input="setResponsiveField(selected, 'content.letterSpacing', {value: +$event.target.value, unit: getResponsiveField(selected, 'content.letterSpacing').unit})"
                                                           style="flex:1">
                                                    <input type="number" class="pb-input" step="0.1"
                                                           :value="getResponsiveField(selected, 'content.letterSpacing').value"
                                                           @input="setResponsiveField(selected, 'content.letterSpacing', {value: $event.target.value === '' ? '' : +$event.target.value, unit: getResponsiveField(selected, 'content.letterSpacing').unit})"
                                                           style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                                                </div>
                                            </div>
                                            <div class="pb-field">
                                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                    <div style="display:flex;align-items:center;gap:4px">
                                                        <label class="pb-label" style="margin:0">فاصله کلمات</label>
                                                        <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                            <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                            </button>
                                                            <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <select class="pb-input pb-select"
                                                            :value="getResponsiveField(selected, 'content.wordSpacing').unit"
                                                            @change="setResponsiveField(selected, 'content.wordSpacing', {value: getResponsiveField(selected, 'content.wordSpacing').value, unit: $event.target.value})"
                                                            style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                        <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
                                                    </select>
                                                </div>
                                                <div style="display:flex;align-items:center;gap:6px">
                                                    <input type="range" class="pb-slider" min="-20" :max="getResponsiveField(selected, 'content.wordSpacing').unit === 'em' ? 5 : 50"
                                                           :step="getResponsiveField(selected, 'content.wordSpacing').unit === 'em' ? 0.1 : 1"
                                                           :value="getResponsiveField(selected, 'content.wordSpacing').value || 0"
                                                           @input="setResponsiveField(selected, 'content.wordSpacing', {value: +$event.target.value, unit: getResponsiveField(selected, 'content.wordSpacing').unit})"
                                                           style="flex:1">
                                                    <input type="number" class="pb-input" step="0.1"
                                                           :value="getResponsiveField(selected, 'content.wordSpacing').value"
                                                           @input="setResponsiveField(selected, 'content.wordSpacing', {value: $event.target.value === '' ? '' : +$event.target.value, unit: getResponsiveField(selected, 'content.wordSpacing').unit})"
                                                           style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                                                </div>
                                            </div>
                                        </div>
                                    </template>

                                    <div class="pb-accordion-header" @click="toggleSection('headingTextShadow')">
                                        <span>سایه متن</span>
                                        <span x-text="activeSidebarSections.headingTextShadow ? '▲' : '▼'"></span>
                                    </div>
                                    <template x-if="activeSidebarSections.headingTextShadow">
                                        <div class="pb-accordion-body">
                                            <div class="pb-field">
                                                <div class="pb-row" style="justify-content:space-between;align-items:center;margin:0">
                                                    <label class="pb-label" style="margin:0">فعال</label>
                                                    <label class="pb-toggle"><input type="checkbox" x-model="selected.content.textShadow.enabled"><span class="pb-toggle-slider"></span></label>
                                                </div>
                                            </div>
                                            <template x-if="selected.content.textShadow.enabled">
                                                <div>
                                                    <div class="pb-field">
                                                        <div style="display:flex;align-items:center;justify-content:space-between">
                                                            <label class="pb-label" style="margin:0">رنگ</label>
                                                            <div class="pb-color-row">
                                                                <button type="button" class="pb-color-preview" :style="`background:${selected.content.textShadow.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.content.textShadow.color, v=>selected.content.textShadow.color=v)"></button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="pb-field">
                                                        <div style="display:flex;align-items:center;justify-content:space-between">
                                                            <label class="pb-label" style="margin:0">تاری (Blur)</label>
                                                            <input type="number" class="pb-input" style="width:auto" min="0" x-model.number="selected.content.textShadow.blur">
                                                        </div>
                                                    </div>
                                                    <div class="pb-field">
                                                        <div style="display:flex;align-items:center;justify-content:space-between">
                                                            <label class="pb-label" style="margin:0">افقی (px)</label>
                                                            <input type="number" class="pb-input" style="width:auto" x-model.number="selected.content.textShadow.offsetX">
                                                        </div>
                                                    </div>
                                                    <div class="pb-field">
                                                        <div style="display:flex;align-items:center;justify-content:space-between">
                                                            <label class="pb-label" style="margin:0">عمودی (px)</label>
                                                            <input type="number" class="pb-input" style="width:auto" x-model.number="selected.content.textShadow.offsetY">
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <div class="pb-field" style="border-top:1px solid #f1f5f9;padding-top:8px">
                                        <div style="display:flex;align-items:center;justify-content:space-between">
                                            <div style="display:flex;align-items:center;gap:4px">
                                                <label class="pb-label" style="margin:0">حالت ترکیب (Blend Mode)</label>
                                                <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                    <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                        <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                    </button>
                                                    <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                        <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                        <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                        <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                    </div>
                                                </div>
                                            </div>
                                            <select class="pb-input pb-select" style="width:auto"
                                                    :value="getResponsiveField(selected, 'content.blendMode') || ''"
                                                    @change="setResponsiveField(selected, 'content.blendMode', $event.target.value)">
                                                <option value="">عادی (Normal)</option>
                                                <option value="multiply">Multiply</option>
                                                <option value="screen">Screen</option>
                                                <option value="overlay">Overlay</option>
                                                <option value="darken">Darken</option>
                                                <option value="lighten">Lighten</option>
                                                <option value="color-dodge">Color Dodge</option>
                                                <option value="color-burn">Color Burn</option>
                                                <option value="hard-light">Hard Light</option>
                                                <option value="soft-light">Soft Light</option>
                                                <option value="difference">Difference</option>
                                                <option value="exclusion">Exclusion</option>
                                                <option value="hue">Hue</option>
                                                <option value="saturation">Saturation</option>
                                                <option value="color">Color</option>
                                                <option value="luminosity">Luminosity</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                </template>

                                <!-- Background / Overlay / Border+Shadow / Shape Divider / Global
                                     Colors (Link Color) — container-only concepts, hidden for the
                                     heading widget per the user's explicit request. Still shared/
                                     visible for containers and any other widget that hasn't gotten
                                     its own curated Style tab yet. -->
                                <template x-if="!(selected.type === 'widget' && selected.widget === 'heading')">
                                <div>
                                <!-- Background -->
                                <div class="pb-accordion-header" @click="toggleSection('background')">
                                    <span>پس‌زمینه</span>
                                    <span x-text="activeSidebarSections.background ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.background">
                                    <div class="pb-accordion-body">
                                        <div class="pb-state-tabs" style="width:100%;margin-bottom:8px">
                                            <button :class="{active: stateTab.background==='normal'}" @click="stateTab.background='normal'">عادی</button>
                                            <button :class="{active: stateTab.background==='hover'}" @click="stateTab.background='hover'">هاور</button>
                                        </div>

                                        <!-- Background Type — 4 buttons -->
                                        <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                            <label class="pb-label" style="margin:0;white-space:nowrap">نوع پس‌زمینه</label>
                                            <div class="pb-btn-group pb-btn-group-icons">
                                                <button :class="{active: (stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type)==='classic'}"
                                                        @click="const cur=(stateTab.background==='hover'?selected.style.backgroundHover:selected.style.background); if(cur.type==='classic'){cur.type=null;cur.color='';}else{cur.type='classic';}"
                                                        title="رنگ ساده"><i class="mdi mdi-palette"></i></button>
                                                <button :class="{active: (stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type)==='gradient'}"
                                                        @click="const cur=(stateTab.background==='hover'?selected.style.backgroundHover:selected.style.background); cur.type = cur.type==='gradient' ? null : 'gradient'"
                                                        title="گرادیان"><i class="mdi mdi-gradient-horizontal"></i></button>
                                                <button :class="{active: (stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type)==='image'}"
                                                        @click="const cur=(stateTab.background==='hover'?selected.style.backgroundHover:selected.style.background); cur.type = cur.type==='image' ? null : 'image'"
                                                        title="تصویر"><i class="mdi mdi-panorama-variant"></i></button>
                                                <button :class="{active: (stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type)==='video'}"
                                                        @click="const cur=(stateTab.background==='hover'?selected.style.backgroundHover:selected.style.background); cur.type = cur.type==='video' ? null : 'video'"
                                                        title="ویدیو"><i class="mdi mdi-video"></i></button>
                                            </div>
                                        </div>

                                        <!-- Classic -->
                                        <template x-if="(stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type) === 'classic'">
                                            <div>
                                                <!-- Color field -->
                                                <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                                    <label class="pb-label" style="margin:0">رنگ</label>
                                                    <div class="pb-color-row" style="gap:4px;align-items:center">
                                                        <button type="button" class="pb-color-preview"
                                                                :style="`background:${stateTab.background==='hover' ? selected.style.backgroundHover.color : selected.style.background.color}`"
                                                                @click.stop="openColorPicker($event, ()=>stateTab.background==='hover'?selected.style.backgroundHover.color:selected.style.background.color, v=>{ stateTab.background==='hover'?selected.style.backgroundHover.color=v:selected.style.background.color=v })"></button>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Gradient -->
                                        <template x-if="(stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type) === 'gradient'">
                                            <div>
                                                <div class="pb-field">
                                                    <label class="pb-label">نوع گرادیان</label>
                                                    <div class="pb-btn-group">
                                                        <button :class="{active: (stateTab.background==='hover' ? selected.style.backgroundHover.gradient.type : selected.style.background.gradient.type)==='linear'}"
                                                                @click="stateTab.background==='hover' ? selected.style.backgroundHover.gradient.type='linear' : selected.style.background.gradient.type='linear'">خطی</button>
                                                        <button :class="{active: (stateTab.background==='hover' ? selected.style.backgroundHover.gradient.type : selected.style.background.gradient.type)==='radial'}"
                                                                @click="stateTab.background==='hover' ? selected.style.backgroundHover.gradient.type='radial' : selected.style.background.gradient.type='radial'">دایره‌ای</button>
                                                    </div>
                                                </div>
                                                <template x-if="(stateTab.background==='hover' ? selected.style.backgroundHover.gradient.type : selected.style.background.gradient.type) === 'linear'">
                                                    <div class="pb-field">
                                                        <label class="pb-label">زاویه: <span x-text="stateTab.background==='hover' ? selected.style.backgroundHover.gradient.angle : selected.style.background.gradient.angle"></span>°</label>
                                                        <input type="range" min="0" max="360" style="width:100%"
                                                               :value="stateTab.background==='hover' ? selected.style.backgroundHover.gradient.angle : selected.style.background.gradient.angle"
                                                               @input="stateTab.background==='hover' ? selected.style.backgroundHover.gradient.angle=+$event.target.value : selected.style.background.gradient.angle=+$event.target.value">
                                                    </div>
                                                </template>
                                                <div class="pb-field">
                                                    <label class="pb-label">رنگ‌های گرادیان</label>
                                                    <template x-for="(stop, idx) in (stateTab.background==='hover' ? selected.style.backgroundHover.gradient.stops : selected.style.background.gradient.stops)" :key="idx">
                                                        <div class="pb-row" style="margin-bottom:6px">
                                                            <button type="button" class="pb-color-preview"
                                                                    :style="`background:${stop.color||'transparent'}`"
                                                                    @click.stop="openColorPicker($event, ()=>stop.color, v=>stop.color=v)"></button>
                                                            <input type="number" class="pb-input" min="0" max="100" style="width:60px"
                                                                   :value="stop.position"
                                                                   @input="stop.position=+$event.target.value">
                                                            <span style="font-size:11px;color:#6b7280">٪</span>
                                                            <button style="padding:2px 8px;border:1px solid #fca5a5;background:#fff5f5;color:#ef4444;border-radius:4px;cursor:pointer;font-size:12px"
                                                                    :disabled="(stateTab.background==='hover' ? selected.style.backgroundHover.gradient.stops : selected.style.background.gradient.stops).length <= 2"
                                                                    @click="(stateTab.background==='hover' ? selected.style.backgroundHover.gradient.stops : selected.style.background.gradient.stops).splice(idx,1)"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                                        </div>
                                                    </template>
                                                    <button style="width:100%;padding:6px;border:1px dashed #1967d2;background:#f5f3ff;color:#1967d2;border-radius:6px;cursor:pointer;font-size:11px;font-family:inherit;margin-top:2px"
                                                            @click="(stateTab.background==='hover' ? selected.style.backgroundHover.gradient.stops : selected.style.background.gradient.stops).push({color:'#cccccc',position:50})">
                                                        + افزودن رنگ
                                                    </button>
                                                </div>
                                                <!-- Live gradient preview bar -->
                                                <div style="width:100%;height:24px;border-radius:4px;border:1px solid #e5e7eb;margin-top:4px"
                                                     :style="'background:' + ((stateTab.background==='hover' ? selected.style.backgroundHover.gradient.type : selected.style.background.gradient.type)==='linear'
                                                         ? 'linear-gradient(' + (stateTab.background==='hover' ? selected.style.backgroundHover.gradient.angle : selected.style.background.gradient.angle) + 'deg, ' + (stateTab.background==='hover' ? selected.style.backgroundHover.gradient.stops : selected.style.background.gradient.stops).map(s=>s.color+\' \'+s.position+\'%\').join(\', \') + ')'
                                                         : 'radial-gradient(circle, ' + (stateTab.background==='hover' ? selected.style.backgroundHover.gradient.stops : selected.style.background.gradient.stops).map(s=>s.color+\' \'+s.position+\'%\').join(\', \') + ')')">
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Image -->
                                        <template x-if="(stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type) === 'image'">
                                            <div>
                                                <!-- Image field -->
                                                <div class="pb-field" style="margin-top:8px">
                                                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                        <label class="pb-label" style="margin:0">تصویر</label>
                                                        <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                            <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                            </button>
                                                            <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div style="border:2px dashed #d5d8dc;border-radius:6px;min-height:80px;display:flex;align-items:center;justify-content:center;cursor:pointer;background:#f9f9f9;position:relative"
                                                         @click.stop="openMediaPickerWithCallback(v => { stateTab.background==='hover' ? selected.style.backgroundHover.image={src:v,position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'} : selected.style.background.image={src:v,position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'}; stateTab.background==='hover' ? selected.style.backgroundHover.type='image' : selected.style.background.type='image' })">
                                                        <template x-if="!(stateTab.background==='hover' ? selected.style.backgroundHover.image?.src : selected.style.background.image?.src)">
                                                            <div style="text-align:center;color:#9b9b9b">
                                                                <i class="mdi mdi-image-plus" style="font-size:24px;display:block;margin-bottom:4px"></i>
                                                                <span style="font-size:11px">کلیک کنید تا تصویر انتخاب کنید</span>
                                                            </div>
                                                        </template>
                                                        <template x-if="stateTab.background==='hover' ? selected.style.backgroundHover.image?.src : selected.style.background.image?.src">
                                                            <div style="width:100%;height:80px;background-size:cover;background-position:center;border-radius:4px;position:relative"
                                                                 :style="`background-image:url('${stateTab.background==='hover' ? selected.style.backgroundHover.image?.src : selected.style.background.image?.src}')`">
                                                                <button @click.stop="stateTab.background==='hover' ? selected.style.backgroundHover.image={src:'',position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'} : selected.style.background.image={src:'',position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'}"
                                                                        style="position:absolute;top:4px;left:4px;background:rgba(0,0,0,0.5);color:white;border:none;border-radius:50%;width:20px;height:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:10px">×</button>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">موقعیت</label>
                                                    <select class="pb-input pb-select"
                                                            :value="stateTab.background==='hover' ? selected.style.backgroundHover.image.position : selected.style.background.image.position"
                                                            @change="stateTab.background==='hover' ? selected.style.backgroundHover.image.position=$event.target.value : selected.style.background.image.position=$event.target.value">
                                                        <option value="center center">مرکز مرکز</option>
                                                        <option value="top left">بالا چپ</option>
                                                        <option value="top center">بالا مرکز</option>
                                                        <option value="top right">بالا راست</option>
                                                        <option value="center left">مرکز چپ</option>
                                                        <option value="center right">مرکز راست</option>
                                                        <option value="bottom left">پایین چپ</option>
                                                        <option value="bottom center">پایین مرکز</option>
                                                        <option value="bottom right">پایین راست</option>
                                                    </select>
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">اندازه</label>
                                                    <select class="pb-input pb-select"
                                                            :value="stateTab.background==='hover' ? selected.style.backgroundHover.image.size : selected.style.background.image.size"
                                                            @change="stateTab.background==='hover' ? selected.style.backgroundHover.image.size=$event.target.value : selected.style.background.image.size=$event.target.value">
                                                        <option value="cover">Cover</option>
                                                        <option value="contain">Contain</option>
                                                        <option value="auto">Auto</option>
                                                    </select>
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">تکرار</label>
                                                    <select class="pb-input pb-select"
                                                            :value="stateTab.background==='hover' ? selected.style.backgroundHover.image.repeat : selected.style.background.image.repeat"
                                                            @change="stateTab.background==='hover' ? selected.style.backgroundHover.image.repeat=$event.target.value : selected.style.background.image.repeat=$event.target.value">
                                                        <option value="no-repeat">بدون تکرار</option>
                                                        <option value="repeat">تکرار</option>
                                                        <option value="repeat-x">تکرار افقی</option>
                                                        <option value="repeat-y">تکرار عمودی</option>
                                                    </select>
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">پیوست</label>
                                                    <select class="pb-input pb-select"
                                                            :value="stateTab.background==='hover' ? selected.style.backgroundHover.image.attachment : selected.style.background.image.attachment"
                                                            @change="stateTab.background==='hover' ? selected.style.backgroundHover.image.attachment=$event.target.value : selected.style.background.image.attachment=$event.target.value">
                                                        <option value="scroll">ثابت (scroll)</option>
                                                        <option value="fixed">چسبان (fixed)</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Video -->
                                        <template x-if="(stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type) === 'video'">
                                            <div>
                                                <div class="pb-field">
                                                    <label class="pb-label">ویدیو (mp4)</label>
                                                    <div style="border:2px dashed #d5d8dc;border-radius:6px;min-height:60px;display:flex;align-items:center;justify-content:center;cursor:pointer;background:#f9f9f9;margin-bottom:6px"
                                                         @click.stop="openMediaPickerWithCallback(v => { stateTab.background==='hover' ? selected.style.backgroundHover.video={...selected.style.backgroundHover.video, url:v} : selected.style.background.video={...selected.style.background.video, url:v} }, 'video')">
                                                        <template x-if="!(stateTab.background==='hover' ? selected.style.backgroundHover.video?.url : selected.style.background.video?.url)">
                                                            <div style="text-align:center;color:#9b9b9b">
                                                                <i class="mdi mdi-video-plus" style="font-size:20px;display:block"></i>
                                                                <span style="font-size:11px">کلیک کنید تا ویدیو انتخاب کنید</span>
                                                            </div>
                                                        </template>
                                                        <template x-if="stateTab.background==='hover' ? selected.style.backgroundHover.video?.url : selected.style.background.video?.url">
                                                            <div style="display:flex;align-items:center;gap:6px;padding:8px">
                                                                <i class="mdi mdi-video" style="font-size:16px;color:#555555"></i>
                                                                <span style="font-size:11px;color:#555555;word-break:break-all" x-text="(stateTab.background==='hover' ? selected.style.backgroundHover.video?.url : selected.style.background.video?.url)?.split('/').pop()"></span>
                                                                <button @click.stop="stateTab.background==='hover' ? selected.style.backgroundHover.video={...selected.style.backgroundHover.video, url:''} : selected.style.background.video={...selected.style.background.video, url:''}"
                                                                        style="margin-right:auto;background:rgba(0,0,0,0.1);border:none;border-radius:50%;width:18px;height:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:10px;color:#555">×</button>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">تصویر جایگزین</label>
                                                    <div style="border:2px dashed #d5d8dc;border-radius:6px;min-height:60px;display:flex;align-items:center;justify-content:center;cursor:pointer;background:#f9f9f9"
                                                         @click.stop="openMediaPickerWithCallback(v => { stateTab.background==='hover' ? selected.style.backgroundHover.video={...selected.style.backgroundHover.video, fallbackImage:v} : selected.style.background.video={...selected.style.background.video, fallbackImage:v} })">
                                                        <template x-if="!(stateTab.background==='hover' ? selected.style.backgroundHover.video?.fallbackImage : selected.style.background.video?.fallbackImage)">
                                                            <div style="text-align:center;color:#9b9b9b">
                                                                <i class="mdi mdi-image-plus" style="font-size:20px;display:block"></i>
                                                                <span style="font-size:11px">تصویر جایگزین انتخاب کنید</span>
                                                            </div>
                                                        </template>
                                                        <template x-if="stateTab.background==='hover' ? selected.style.backgroundHover.video?.fallbackImage : selected.style.background.video?.fallbackImage">
                                                            <div style="width:100%;height:60px;background-size:cover;background-position:center;border-radius:4px;position:relative"
                                                                 :style="`background-image:url('${stateTab.background==='hover' ? selected.style.backgroundHover.video?.fallbackImage : selected.style.background.video?.fallbackImage}')`">
                                                                <button @click.stop="stateTab.background==='hover' ? selected.style.backgroundHover.video={...selected.style.backgroundHover.video, fallbackImage:''} : selected.style.background.video={...selected.style.background.video, fallbackImage:''}"
                                                                        style="position:absolute;top:4px;left:4px;background:rgba(0,0,0,0.5);color:white;border:none;border-radius:50%;width:20px;height:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:10px">×</button>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">پخش در موبایل</label>
                                                        <label class="pb-toggle" style="display:inline-block">
                                                            <input type="checkbox"
                                                                   :checked="stateTab.background==='hover' ? selected.style.backgroundHover.video.playOnMobile : selected.style.background.video.playOnMobile"
                                                                   @change="stateTab.background==='hover' ? selected.style.backgroundHover.video.playOnMobile=$event.target.checked : selected.style.background.video.playOnMobile=$event.target.checked">
                                                            <span class="pb-toggle-slider"></span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                    </div>
                                </template>

                                <!-- Overlay -->
                                <div class="pb-accordion-header" @click="toggleSection('overlay')">
                                    <span>روکش پس‌زمینه</span>
                                    <span x-text="activeSidebarSections.overlay ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.overlay">
                                    <div class="pb-accordion-body">
                                        <!-- Enabled toggle (normal state always) -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">فعال</label>
                                                <label class="pb-toggle" style="display:inline-block">
                                                    <input type="checkbox"
                                                           :checked="stateTab.overlay==='hover' ? selected.style.overlayHover.enabled : selected.style.overlay.enabled"
                                                           @change="stateTab.overlay==='hover' ? selected.style.overlayHover.enabled=$event.target.checked : selected.style.overlay.enabled=$event.target.checked">
                                                    <span class="pb-toggle-slider"></span>
                                                </label>
                                            </div>
                                        </div>
                                        <template x-if="stateTab.overlay==='hover' ? selected.style.overlayHover.enabled : selected.style.overlay.enabled">
                                            <div>
                                                <!-- State Switcher (separate for overlay) -->
                                                <div class="pb-state-tabs">
                                                    <button :class="{active: stateTab.overlay==='normal'}" @click="stateTab.overlay='normal'">عادی</button>
                                                    <button :class="{active: stateTab.overlay==='hover'}" @click="stateTab.overlay='hover'">هاور</button>
                                                </div>
                                                <!-- Overlay Type -->
                                                <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                                    <label class="pb-label" style="margin:0;white-space:nowrap">نوع روکش</label>
                                                    <div class="pb-btn-group pb-btn-group-icons" style="width:auto">
                                                        <button :class="{active: (stateTab.overlay==='hover' ? selected.style.overlayHover.type : selected.style.overlay.type)==='color'}"
                                                                @click="const cur = stateTab.overlay==='hover' ? selected.style.overlayHover : selected.style.overlay; cur.type = cur.type==='color' ? null : 'color'"><i class="mdi mdi-palette"></i></button>
                                                        <button :class="{active: (stateTab.overlay==='hover' ? selected.style.overlayHover.type : selected.style.overlay.type)==='gradient'}"
                                                                @click="const cur = stateTab.overlay==='hover' ? selected.style.overlayHover : selected.style.overlay; cur.type = cur.type==='gradient' ? null : 'gradient'"><i class="mdi mdi-gradient-horizontal"></i></button>
                                                        <button :class="{active: (stateTab.overlay==='hover' ? selected.style.overlayHover.type : selected.style.overlay.type)==='image'}"
                                                                @click="const cur = stateTab.overlay==='hover' ? selected.style.overlayHover : selected.style.overlay; cur.image ??= {src:'',position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'}; cur.type = cur.type==='image' ? null : 'image'"><i class="mdi mdi-panorama-variant"></i></button>
                                                    </div>
                                                </div>
                                                <!-- Color -->
                                                <template x-if="(stateTab.overlay==='hover' ? selected.style.overlayHover.type : selected.style.overlay.type) === 'color'">
                                                    <div class="pb-field">
                                                        <label class="pb-label">رنگ</label>
                                                        <div class="pb-color-row">
                                                            <button type="button" class="pb-color-preview"
                                                                    :style="`background:${stateTab.overlay==='hover'?selected.style.overlayHover.color:selected.style.overlay.color}`"
                                                                    @click.stop="openColorPicker($event, ()=>stateTab.overlay==='hover'?selected.style.overlayHover.color:selected.style.overlay.color, v=>{ stateTab.overlay==='hover'?selected.style.overlayHover.color=v:selected.style.overlay.color=v })"></button>
                                                        </div>
                                                    </div>
                                                </template>
                                                <!-- Gradient -->
                                                <template x-if="(stateTab.overlay==='hover' ? selected.style.overlayHover.type : selected.style.overlay.type) === 'gradient'">
                                                    <div>
                                                        <div class="pb-field">
                                                            <label class="pb-label">نوع گرادیان</label>
                                                            <div class="pb-btn-group">
                                                                <button :class="{active: (stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.type : selected.style.overlay.gradient.type)==='linear'}"
                                                                        @click="stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.type='linear' : selected.style.overlay.gradient.type='linear'">خطی</button>
                                                                <button :class="{active: (stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.type : selected.style.overlay.gradient.type)==='radial'}"
                                                                        @click="stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.type='radial' : selected.style.overlay.gradient.type='radial'">دایره‌ای</button>
                                                            </div>
                                                        </div>
                                                        <template x-for="(stop, idx) in (stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.stops : selected.style.overlay.gradient.stops)" :key="idx">
                                                            <div class="pb-row" style="margin-bottom:6px">
                                                                <button type="button" class="pb-color-preview"
                                                                        :style="`background:${stop.color||'transparent'}`"
                                                                        @click.stop="openColorPicker($event, ()=>stop.color, v=>stop.color=v)"></button>
                                                                <input type="number" class="pb-input" min="0" max="100" style="width:60px"
                                                                       :value="stop.position"
                                                                       @input="stop.position=+$event.target.value">
                                                                <span style="font-size:11px;color:#6b7280">٪</span>
                                                                <button style="padding:2px 8px;border:1px solid #fca5a5;background:#fff5f5;color:#ef4444;border-radius:4px;cursor:pointer;font-size:12px"
                                                                        :disabled="(stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.stops : selected.style.overlay.gradient.stops).length <= 2"
                                                                        @click="(stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.stops : selected.style.overlay.gradient.stops).splice(idx,1)"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                                            </div>
                                                        </template>
                                                        <button style="width:100%;padding:6px;border:1px dashed #1967d2;background:#f5f3ff;color:#1967d2;border-radius:6px;cursor:pointer;font-size:11px;font-family:inherit;margin-top:2px"
                                                                @click="(stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.stops : selected.style.overlay.gradient.stops).push({color:'#000000',position:50})">
                                                            + افزودن رنگ
                                                        </button>
                                                    </div>
                                                </template>
                                                <!-- Image -->
                                                <template x-if="(stateTab.overlay==='hover' ? selected.style.overlayHover.type : selected.style.overlay.type) === 'image'">
                                                    <div>
                                                        <div class="pb-field" style="margin-top:8px">
                                                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                                <label class="pb-label" style="margin:0">تصویر</label>
                                                                <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                                    <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                        <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                                    </button>
                                                                    <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                        <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                        <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                        <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div style="border:2px dashed #d5d8dc;border-radius:6px;min-height:80px;display:flex;align-items:center;justify-content:center;cursor:pointer;background:#f9f9f9;position:relative"
                                                                 @click.stop="openMediaPickerWithCallback(v => { stateTab.overlay==='hover' ? selected.style.overlayHover.image={src:v,position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'} : selected.style.overlay.image={src:v,position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'} })">
                                                                <template x-if="!(stateTab.overlay==='hover' ? selected.style.overlayHover.image?.src : selected.style.overlay.image?.src)">
                                                                    <div style="text-align:center;color:#9b9b9b">
                                                                        <i class="mdi mdi-image-plus" style="font-size:24px;display:block;margin-bottom:4px"></i>
                                                                        <span style="font-size:11px">کلیک کنید تا تصویر انتخاب کنید</span>
                                                                    </div>
                                                                </template>
                                                                <template x-if="stateTab.overlay==='hover' ? selected.style.overlayHover.image?.src : selected.style.overlay.image?.src">
                                                                    <div style="width:100%;height:80px;background-size:cover;background-position:center;border-radius:4px;position:relative"
                                                                         :style="`background-image:url('${stateTab.overlay==='hover' ? selected.style.overlayHover.image?.src : selected.style.overlay.image?.src}')`">
                                                                        <button @click.stop="stateTab.overlay==='hover' ? selected.style.overlayHover.image={src:'',position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'} : selected.style.overlay.image={src:'',position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'}"
                                                                                style="position:absolute;top:4px;left:4px;background:rgba(0,0,0,0.5);color:white;border:none;border-radius:50%;width:20px;height:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:10px">×</button>
                                                                    </div>
                                                                </template>
                                                            </div>
                                                        </div>
                                                        <div class="pb-field">
                                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                                <label class="pb-label" style="margin:0">موقعیت</label>
                                                                <select class="pb-input pb-select" style="width:auto"
                                                                        :value="(stateTab.overlay==='hover' ? selected.style.overlayHover.image?.position : selected.style.overlay.image?.position) || 'center center'"
                                                                        @change="const cur = stateTab.overlay==='hover' ? selected.style.overlayHover : selected.style.overlay; cur.image ??= {src:'',position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'}; cur.image.position = $event.target.value">
                                                                    <option value="center center">مرکز مرکز</option>
                                                                    <option value="top left">بالا چپ</option>
                                                                    <option value="top center">بالا مرکز</option>
                                                                    <option value="top right">بالا راست</option>
                                                                    <option value="center left">مرکز چپ</option>
                                                                    <option value="center right">مرکز راست</option>
                                                                    <option value="bottom left">پایین چپ</option>
                                                                    <option value="bottom center">پایین مرکز</option>
                                                                    <option value="bottom right">پایین راست</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="pb-field">
                                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                                <label class="pb-label" style="margin:0">اندازه</label>
                                                                <select class="pb-input pb-select" style="width:auto"
                                                                        :value="(stateTab.overlay==='hover' ? selected.style.overlayHover.image?.size : selected.style.overlay.image?.size) || 'cover'"
                                                                        @change="const cur = stateTab.overlay==='hover' ? selected.style.overlayHover : selected.style.overlay; cur.image ??= {src:'',position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'}; cur.image.size = $event.target.value">
                                                                    <option value="cover">Cover</option>
                                                                    <option value="contain">Contain</option>
                                                                    <option value="auto">Auto</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="pb-field">
                                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                                <label class="pb-label" style="margin:0">تکرار</label>
                                                                <select class="pb-input pb-select" style="width:auto"
                                                                        :value="(stateTab.overlay==='hover' ? selected.style.overlayHover.image?.repeat : selected.style.overlay.image?.repeat) || 'no-repeat'"
                                                                        @change="const cur = stateTab.overlay==='hover' ? selected.style.overlayHover : selected.style.overlay; cur.image ??= {src:'',position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'}; cur.image.repeat = $event.target.value">
                                                                    <option value="no-repeat">بدون تکرار</option>
                                                                    <option value="repeat">تکرار</option>
                                                                    <option value="repeat-x">تکرار افقی</option>
                                                                    <option value="repeat-y">تکرار عمودی</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="pb-field">
                                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                                <label class="pb-label" style="margin:0">پیوست</label>
                                                                <select class="pb-input pb-select" style="width:auto"
                                                                        :value="(stateTab.overlay==='hover' ? selected.style.overlayHover.image?.attachment : selected.style.overlay.image?.attachment) || 'scroll'"
                                                                        @change="const cur = stateTab.overlay==='hover' ? selected.style.overlayHover : selected.style.overlay; cur.image ??= {src:'',position:'center center',size:'cover',repeat:'no-repeat',attachment:'scroll'}; cur.image.attachment = $event.target.value">
                                                                    <option value="scroll">ثابت (scroll)</option>
                                                                    <option value="fixed">چسبان (fixed)</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </template>
                                                <!-- Opacity Slider -->
                                                <div class="pb-field">
                                                    <label class="pb-label">میزان شفافیت: <span x-text="stateTab.overlay==='hover' ? selected.style.overlayHover.opacity : selected.style.overlay.opacity"></span>٪</label>
                                                    <input type="range" min="0" max="100" style="width:100%"
                                                           :value="stateTab.overlay==='hover' ? selected.style.overlayHover.opacity : selected.style.overlay.opacity"
                                                           @input="stateTab.overlay==='hover' ? selected.style.overlayHover.opacity=+$event.target.value : selected.style.overlay.opacity=+$event.target.value">
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <!-- Border + Shadow (Part A — file 03) -->
                                <div class="pb-accordion-header" @click="toggleSection('border')">
                                    <span>حاشیه</span>
                                    <span x-text="activeSidebarSections.border ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.border">
                                    <div class="pb-accordion-body">

                                        <!-- State Switcher -->
                                        <div class="pb-state-tabs">
                                            <button :class="{active: stateTab.border==='normal'}" @click="stateTab.border='normal'">عادی</button>
                                            <button :class="{active: stateTab.border==='hover'}" @click="stateTab.border='hover'">هاور</button>
                                        </div>

                                        <!-- Border Type -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">نوع حاشیه</label>
                                                <select class="pb-input pb-select" style="width:auto;min-width:130px"
                                                        :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).type"
                                                        @change="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).type=$event.target.value">
                                                    <option value="none">پیش‌فرض</option>
                                                    <option value="solid">توپر</option>
                                                    <option value="dashed">خط‌چین</option>
                                                    <option value="dotted">نقطه‌چین</option>
                                                    <option value="double">دوخطی</option>
                                                    <option value="groove">شیاردار</option>
                                                    <option value="ridge">برجسته</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Color + Width (when type !== none) -->
                                        <template x-if="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).type !== 'none'">
                                            <div>
                                                <div class="pb-field">
                                                    <label class="pb-label">رنگ حاشیه</label>
                                                    <div class="pb-color-row">
                                                        <button type="button" class="pb-color-preview"
                                                                :style="`background:${(stateTab.border==='hover'?selected.style.borderHover:selected.style.border).color||'transparent'}`"
                                                                @click.stop="openColorPicker($event, ()=>(stateTab.border==='hover'?selected.style.borderHover:selected.style.border).color, v=>(stateTab.border==='hover'?selected.style.borderHover:selected.style.border).color=v)"></button>
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:4px">
                                                        <label class="pb-label" style="margin:0">ضخامت</label>
                                                        <button class="pb-link-btn" :class="{ active: (stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked }"
                                                                @click="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked = !(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked"
                                                                :title="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked)"
                                                                :aria-label="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked)">
                                                            <i class="mdi mdi-vector-link" aria-hidden="true"></i>
                                                        </button>
                                                    </div>
                                                    <div class="pb-4-grid">
                                                        <input type="number" class="pb-input" min="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.top"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.width.top=+$event.target.value; if(b.width.linked){b.width.right=b.width.top;b.width.bottom=b.width.top;b.width.left=b.width.top;}">
                                                        <input type="number" class="pb-input" min="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.right"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.width.right=+$event.target.value; if(b.width.linked){b.width.top=b.width.right;b.width.bottom=b.width.right;b.width.left=b.width.right;}">
                                                        <input type="number" class="pb-input" min="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.bottom"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.width.bottom=+$event.target.value; if(b.width.linked){b.width.top=b.width.bottom;b.width.right=b.width.bottom;b.width.left=b.width.bottom;}">
                                                        <input type="number" class="pb-input" min="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.left"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.width.left=+$event.target.value; if(b.width.linked){b.width.top=b.width.left;b.width.right=b.width.left;b.width.bottom=b.width.left;}">
                                                    </div>
                                                    <div class="pb-4-grid-labels"><span>بالا</span><span>راست</span><span>پایین</span><span>چپ</span></div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Border Radius (always visible) -->
                                        <div class="pb-field">
                                            <!-- LINE 1: label + responsive icon + unit select -->
                                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                <div style="display:flex;align-items:center;gap:4px">
                                                    <label class="pb-label" style="margin:0">انحنای حاشیه</label>
                                                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                            <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                        </button>
                                                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <select class="pb-input pb-select"
                                                        :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.unit"
                                                        @change="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.unit=$event.target.value"
                                                        style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                    <option value="px">px</option>
                                                    <option value="%">%</option>
                                                    <option value="em">em</option>
                                                    <option value="rem">rem</option>
                                                    <option value="vw">vw</option>
                                                    <option value="vh">vh</option>
                                                </select>
                                            </div>
                                            <!-- LINE 2: 4 size boxes attached to the link button -->
                                            <div style="display:flex;align-items:flex-start;gap:4px">
                                                <div style="flex:1">
                                                    <div class="pb-4-grid">
                                                        <input type="number" class="pb-input" min="0" placeholder="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.tl"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.tl=$event.target.value===''?'':+$event.target.value; if(b.radius.linked){b.radius.tr=b.radius.tl;b.radius.br=b.radius.tl;b.radius.bl=b.radius.tl;}">
                                                        <input type="number" class="pb-input" min="0" placeholder="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.tr"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.tr=$event.target.value===''?'':+$event.target.value; if(b.radius.linked){b.radius.tl=b.radius.tr;b.radius.br=b.radius.tr;b.radius.bl=b.radius.tr;}">
                                                        <input type="number" class="pb-input" min="0" placeholder="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.br"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.br=$event.target.value===''?'':+$event.target.value; if(b.radius.linked){b.radius.tl=b.radius.br;b.radius.tr=b.radius.br;b.radius.bl=b.radius.br;}">
                                                        <input type="number" class="pb-input" min="0" placeholder="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.bl"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.bl=$event.target.value===''?'':+$event.target.value; if(b.radius.linked){b.radius.tl=b.radius.bl;b.radius.tr=b.radius.bl;b.radius.br=b.radius.bl;}">
                                                    </div>
                                                    <div class="pb-4-grid-labels"><span>بالا‌چپ</span><span>بالا‌راست</span><span>پایین‌راست</span><span>پایین‌چپ</span></div>
                                                </div>
                                                <button class="pb-link-btn" :class="{ active: (stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked }"
                                                        @click="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked = !(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked"
                                                        :title="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked)"
                                                        :aria-label="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked)">
                                                    <i class="mdi mdi-vector-link" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Shadow (nested within Border) -->
                                        <div style="border-top:1px solid #f1f5f9;margin-top:12px;padding-top:12px">
                                            <div class="pb-field">
                                                <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                    <label class="pb-label" style="margin:0;font-weight:600">سایه جعبه</label>
                                                    <label class="pb-toggle" style="display:inline-block">
                                                        <input type="checkbox"
                                                               :checked="stateTab.shadow==='hover' ? selected.style.shadowHover.enabled : selected.style.shadow.enabled"
                                                               @change="stateTab.shadow==='hover' ? selected.style.shadowHover.enabled=$event.target.checked : selected.style.shadow.enabled=$event.target.checked">
                                                        <span class="pb-toggle-slider"></span>
                                                    </label>
                                                </div>
                                            </div>
                                            <template x-if="stateTab.shadow==='hover' ? selected.style.shadowHover.enabled : selected.style.shadow.enabled">
                                                <div>
                                                    <!-- Shadow State Switcher -->
                                                    <div class="pb-state-tabs">
                                                        <button :class="{active: stateTab.shadow==='normal'}" @click="stateTab.shadow='normal'">عادی</button>
                                                        <button :class="{active: stateTab.shadow==='hover'}" @click="stateTab.shadow='hover'">هاور</button>
                                                    </div>
                                                    <!-- X Y Blur Spread -->
                                                    <div class="pb-row">
                                                        <div style="flex:1">
                                                            <label class="pb-label">X</label>
                                                            <input type="number" class="pb-input"
                                                                   :value="stateTab.shadow==='hover' ? selected.style.shadowHover.x : selected.style.shadow.x"
                                                                   @input="stateTab.shadow==='hover' ? selected.style.shadowHover.x=+$event.target.value : selected.style.shadow.x=+$event.target.value">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">Y</label>
                                                            <input type="number" class="pb-input"
                                                                   :value="stateTab.shadow==='hover' ? selected.style.shadowHover.y : selected.style.shadow.y"
                                                                   @input="stateTab.shadow==='hover' ? selected.style.shadowHover.y=+$event.target.value : selected.style.shadow.y=+$event.target.value">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">Blur</label>
                                                            <input type="number" class="pb-input" min="0"
                                                                   :value="stateTab.shadow==='hover' ? selected.style.shadowHover.blur : selected.style.shadow.blur"
                                                                   @input="stateTab.shadow==='hover' ? selected.style.shadowHover.blur=+$event.target.value : selected.style.shadow.blur=+$event.target.value">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">Spread</label>
                                                            <input type="number" class="pb-input"
                                                                   :value="stateTab.shadow==='hover' ? selected.style.shadowHover.spread : selected.style.shadow.spread"
                                                                   @input="stateTab.shadow==='hover' ? selected.style.shadowHover.spread=+$event.target.value : selected.style.shadow.spread=+$event.target.value">
                                                        </div>
                                                    </div>
                                                    <!-- Color (rgba text + swatch) -->
                                                    <div class="pb-field" style="margin-top:8px">
                                                        <label class="pb-label">رنگ سایه</label>
                                                        <div class="pb-color-row">
                                                            <button type="button" class="pb-color-preview"
                                                                    :style="`background:${stateTab.shadow==='hover'?selected.style.shadowHover.color:selected.style.shadow.color}`"
                                                                    @click.stop="openColorPicker($event, ()=>stateTab.shadow==='hover'?selected.style.shadowHover.color:selected.style.shadow.color, v=>{ stateTab.shadow==='hover'?selected.style.shadowHover.color=v:selected.style.shadow.color=v })"></button>
                                                        </div>
                                                    </div>
                                                    <!-- Inset -->
                                                    <div class="pb-field">
                                                        <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                            <label class="pb-label" style="margin:0">Inset</label>
                                                            <label class="pb-toggle" style="display:inline-block">
                                                                <input type="checkbox"
                                                                       :checked="stateTab.shadow==='hover' ? selected.style.shadowHover.inset : selected.style.shadow.inset"
                                                                       @change="stateTab.shadow==='hover' ? selected.style.shadowHover.inset=$event.target.checked : selected.style.shadow.inset=$event.target.checked">
                                                                <span class="pb-toggle-slider"></span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                    </div>
                                </template>

                                <!-- Shape Divider (Part B — file 03) -->
                                <div class="pb-accordion-header" @click="toggleSection('divider')">
                                    <span>جدا کننده</span>
                                    <span x-text="activeSidebarSections.divider ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.divider">
                                    <div class="pb-accordion-body">
                                        <!-- Top/Bottom Switcher -->
                                        <div class="pb-field">
                                            <div class="pb-btn-group">
                                                <button :class="{active: dividerTab==='top'}" @click="dividerTab='top'">بالا</button>
                                                <button :class="{active: dividerTab==='bottom'}" @click="dividerTab='bottom'">پایین</button>
                                            </div>
                                        </div>
                                        <!-- Shape grid -->
                                        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin-bottom:10px">
                                            <template x-for="shapeKey in getShapeDividerKeys()" :key="shapeKey">
                                                <button :style="`padding:7px;border:2px solid ${selected.style.shapeDividers[dividerTab].type===shapeKey ? '#1967d2' : '#cbd5e1'};background:${selected.style.shapeDividers[dividerTab].type===shapeKey ? '#f5f3ff' : '#fff'};border-radius:6px;cursor:pointer;text-align:center;font-family:inherit`"
                                                        :title="getShapeDividerName(shapeKey)"
                                                        @click="selected.style.shapeDividers[dividerTab].type = (selected.style.shapeDividers[dividerTab].type===shapeKey ? 'none' : shapeKey)">
                                                    <template x-if="shapeKey !== 'none'">
                                                        <svg viewBox="0 0 1000 100" preserveAspectRatio="none"
                                                             :style="`width:100%;height:28px;display:block;fill:${selected.style.shapeDividers[dividerTab].type===shapeKey ? '#1967d2' : '#64748b'}`">
                                                            <path :d="getShapePath(shapeKey)"></path>
                                                        </svg>
                                                    </template>
                                                    <template x-if="shapeKey === 'none'">
                                                        <div style="width:100%;height:28px;display:flex;align-items:center;justify-content:center;font-size:11px;color:#64748b">—</div>
                                                    </template>
                                                </button>
                                            </template>
                                        </div>
                                        <!-- Controls when type !== none -->
                                        <template x-if="selected.style.shapeDividers[dividerTab].type !== 'none'">
                                            <div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">رنگ</label>
                                                        <div class="pb-color-row" style="margin:0">
                                                            <button type="button" class="pb-color-preview"
                                                                    :style="`background:${selected.style.shapeDividers[dividerTab].color||'transparent'}`"
                                                                    @click.stop="openColorPicker($event, ()=>selected.style.shapeDividers[dividerTab].color, v=>selected.style.shapeDividers[dividerTab].color=v)"></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="pb-row">
                                                    <div style="flex:1;display:flex;align-items:center;justify-content:space-between;gap:6px">
                                                        <label class="pb-label" style="margin:0;white-space:nowrap">عرض (%)</label>
                                                        <input type="number" class="pb-input" min="100" max="300" style="width:64px"
                                                               :value="selected.style.shapeDividers[dividerTab].width"
                                                               @input="selected.style.shapeDividers[dividerTab].width=+$event.target.value">
                                                    </div>
                                                    <div style="flex:1;display:flex;align-items:center;justify-content:space-between;gap:6px">
                                                        <label class="pb-label" style="margin:0;white-space:nowrap">ارتفاع (px)</label>
                                                        <input type="number" class="pb-input" min="0" style="width:64px"
                                                               :value="selected.style.shapeDividers[dividerTab].height"
                                                               @input="selected.style.shapeDividers[dividerTab].height=+$event.target.value">
                                                    </div>
                                                </div>
                                                <div class="pb-field" style="margin-top:8px">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">وارونگی افقی</label>
                                                        <label class="pb-toggle" style="display:inline-block">
                                                            <input type="checkbox"
                                                                   :checked="selected.style.shapeDividers[dividerTab].flip"
                                                                   @change="selected.style.shapeDividers[dividerTab].flip=$event.target.checked">
                                                            <span class="pb-toggle-slider"></span>
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">نمایش روی محتوا</label>
                                                        <label class="pb-toggle" style="display:inline-block">
                                                            <input type="checkbox"
                                                                   :checked="selected.style.shapeDividers[dividerTab].front"
                                                                   @change="selected.style.shapeDividers[dividerTab].front=$event.target.checked">
                                                            <span class="pb-toggle-slider"></span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <!-- Global Colors / Kit (Part C — file 03) -->
                                <div class="pb-accordion-header" @click="toggleSection('kit')">
                                    <span>رنگ لینک‌ها</span>
                                    <span x-text="activeSidebarSections.kit ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.kit">
                                    <div class="pb-accordion-body">
                                        <!-- Phase 6.6: the container-background color + its "extra layer"
                                             toggle moved to the "پس‌زمینه" (Background) accordion above — they
                                             ARE a background feature, not a "kit" one. Link color stays here:
                                             it's a genuine reusable/consistency color, not background-related. -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">رنگ</label>
                                                <div class="pb-color-row" style="margin:0">
                                                    <button type="button" class="pb-color-preview" :style="`background:${selected.style.globalColors.linkColor||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.style.globalColors.linkColor, v=>selected.style.globalColors.linkColor=v)"></button>
                                                </div>
                                            </div>
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">این رنگ روی تمام تگ‌های &lt;a&gt; داخل این کانتینر اعمال می‌شود.</div>
                                        </div>
                                    </div>
                                </template>
                                </div>
                                </template><!-- /container-only Style sections, hidden for heading -->

                                <!-- Phase 6.7: the Style-tab "فضابندی" (padding/margin) editor that used
                                     to live here has been removed — it was a plain, non-responsive
                                     duplicate of the Advanced tab's "طرح‌بندی پیشرفته" padding/margin
                                     controls (same selected.advanced.padding/margin keys, breakpoint-aware
                                     there via getResponsiveField/setResponsiveField). No data migration
                                     needed: the Advanced tab already reads/writes the exact same keys, so
                                     pages saved while this section existed keep working unchanged. -->
                            </div>
                        </template>

                        <!-- ═══ ADVANCED TAB ═══ -->
                        <template x-if="activeTab === 'advanced'">
                            <div>
                                <div class="pb-accordion-header" @click="toggleSection('layoutAdvanced')">
                                    <span>طرح‌بندی پیشرفته</span>
                                    <span x-text="activeSidebarSections.layoutAdvanced ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.layoutAdvanced">
                                    <div class="pb-accordion-body pb-compact-body">

                                        <!-- 1. Margin with breakpoint switcher — Phase 7.1: restructured onto
                                             the same "4 inputs + link button in one row, shared labels row
                                             below" component the Style tab's border width/radius controls
                                             already use (Phase 4), instead of a per-input inline <label>.
                                             Zero change to the bound values/handlers below. -->
                                        <div class="pb-field">
                                            <!-- LINE 1: label + responsive icon + unit select -->
                                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                <div style="display:flex;align-items:center;gap:4px">
                                                    <label class="pb-label" style="margin:0">حاشیه خارجی (Margin)</label>
                                                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                            <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                        </button>
                                                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <select class="pb-input pb-select"
                                                        :value="getResponsiveField(selected, (selected.type==='widget'?'style.margin':'advanced.margin')).unit"
                                                        @change="setResponsiveField(selected, (selected.type==='widget'?'style.margin':'advanced.margin'), {...getResponsiveField(selected, (selected.type==='widget'?'style.margin':'advanced.margin')), unit: $event.target.value})"
                                                        style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                    <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
                                                </select>
                                            </div>
                                            <!-- LINE 2: 4 boxes attached to the link button -->
                                            <div style="display:flex;align-items:flex-start;gap:4px">
                                                <div style="flex:1">
                                                    <div class="pb-4-grid">
                                                        <input type="number" class="pb-input" :value="dimDisplayValue(selected,'margin','top')" @input="updateSpacingField(selected,(selected.type==='widget'?'style.margin':'advanced.margin'),'top',$event.target.value)">
                                                        <input type="number" class="pb-input" :value="dimDisplayValue(selected,'margin','right')" @input="updateSpacingField(selected,(selected.type==='widget'?'style.margin':'advanced.margin'),'right',$event.target.value)">
                                                        <input type="number" class="pb-input" :value="dimDisplayValue(selected,'margin','bottom')" @input="updateSpacingField(selected,(selected.type==='widget'?'style.margin':'advanced.margin'),'bottom',$event.target.value)">
                                                        <input type="number" class="pb-input" :value="dimDisplayValue(selected,'margin','left')" @input="updateSpacingField(selected,(selected.type==='widget'?'style.margin':'advanced.margin'),'left',$event.target.value)">
                                                    </div>
                                                    <div class="pb-4-grid-labels"><span>بالا</span><span>راست</span><span>پایین</span><span>چپ</span></div>
                                                </div>
                                                <button class="pb-link-btn" :class="{ active: getResponsiveField(selected, (selected.type==='widget'?'style.margin':'advanced.margin')).linked }"
                                                        @click="setResponsiveField(selected, (selected.type==='widget'?'style.margin':'advanced.margin'), {...getResponsiveField(selected, (selected.type==='widget'?'style.margin':'advanced.margin')), linked: !getResponsiveField(selected, (selected.type==='widget'?'style.margin':'advanced.margin')).linked})"
                                                        :title="linkTooltip(getResponsiveField(selected, (selected.type==='widget'?'style.margin':'advanced.margin')).linked)"
                                                        :aria-label="linkTooltip(getResponsiveField(selected, (selected.type==='widget'?'style.margin':'advanced.margin')).linked)">
                                                    <i class="mdi mdi-vector-link" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- 2. Padding with breakpoint switcher (same restructure as Margin above) -->
                                        <div class="pb-field">
                                            <!-- LINE 1: label + responsive icon + unit select -->
                                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                <div style="display:flex;align-items:center;gap:4px">
                                                    <label class="pb-label" style="margin:0">فاصله داخلی (Padding)</label>
                                                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                            <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                        </button>
                                                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <select class="pb-input pb-select"
                                                        :value="getResponsiveField(selected, (selected.type==='widget'?'style.padding':'advanced.padding')).unit"
                                                        @change="setResponsiveField(selected, (selected.type==='widget'?'style.padding':'advanced.padding'), {...getResponsiveField(selected, (selected.type==='widget'?'style.padding':'advanced.padding')), unit: $event.target.value})"
                                                        style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                    <option>px</option><option>%</option><option>em</option><option>rem</option><option>vw</option><option>vh</option>
                                                </select>
                                            </div>
                                            <!-- LINE 2: 4 boxes attached to the link button -->
                                            <div style="display:flex;align-items:flex-start;gap:4px">
                                                <div style="flex:1">
                                                    <div class="pb-4-grid">
                                                        <input type="number" class="pb-input" min="0" :value="dimDisplayValue(selected,'padding','top')" @input="updateSpacingField(selected,(selected.type==='widget'?'style.padding':'advanced.padding'),'top',$event.target.value)">
                                                        <input type="number" class="pb-input" min="0" :value="dimDisplayValue(selected,'padding','right')" @input="updateSpacingField(selected,(selected.type==='widget'?'style.padding':'advanced.padding'),'right',$event.target.value)">
                                                        <input type="number" class="pb-input" min="0" :value="dimDisplayValue(selected,'padding','bottom')" @input="updateSpacingField(selected,(selected.type==='widget'?'style.padding':'advanced.padding'),'bottom',$event.target.value)">
                                                        <input type="number" class="pb-input" min="0" :value="dimDisplayValue(selected,'padding','left')" @input="updateSpacingField(selected,(selected.type==='widget'?'style.padding':'advanced.padding'),'left',$event.target.value)">
                                                    </div>
                                                    <div class="pb-4-grid-labels"><span>بالا</span><span>راست</span><span>پایین</span><span>چپ</span></div>
                                                </div>
                                                <button class="pb-link-btn" :class="{ active: getResponsiveField(selected, (selected.type==='widget'?'style.padding':'advanced.padding')).linked }"
                                                        @click="setResponsiveField(selected, (selected.type==='widget'?'style.padding':'advanced.padding'), {...getResponsiveField(selected, (selected.type==='widget'?'style.padding':'advanced.padding')), linked: !getResponsiveField(selected, (selected.type==='widget'?'style.padding':'advanced.padding')).linked})"
                                                        :title="linkTooltip(getResponsiveField(selected, (selected.type==='widget'?'style.padding':'advanced.padding')).linked)"
                                                        :aria-label="linkTooltip(getResponsiveField(selected, (selected.type==='widget'?'style.padding':'advanced.padding')).linked)">
                                                    <i class="mdi mdi-vector-link" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- 3-7. فیلدهای مخصوص کانتینر — فقط وقتی container انتخاب شده نشان داده می‌شوند -->
                                        <template x-if="selected.type !== 'widget'">
                                            <div>
                                        <!-- 3. Align Self -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <div style="display:flex;align-items:center;gap:4px">
                                                    <label class="pb-label" style="margin:0">موقعیت (Align self)</label>
                                                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                            <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                        </button>
                                                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="pb-btn-group pb-btn-group-icons">
                                                    <button :class="{active: getResponsiveField(selected,'advanced.alignSelf')==='flex-start'}" @click="setResponsiveField(selected,'advanced.alignSelf', getResponsiveField(selected,'advanced.alignSelf')==='flex-start' ? 'auto' : 'flex-start')" title="شروع"><i class="mdi mdi-arrow-expand-down"></i></button>
                                                    <button :class="{active: getResponsiveField(selected,'advanced.alignSelf')==='center'}" @click="setResponsiveField(selected,'advanced.alignSelf', getResponsiveField(selected,'advanced.alignSelf')==='center' ? 'auto' : 'center')" title="مرکز"><i class="mdi mdi-format-vertical-align-center"></i></button>
                                                    <button :class="{active: getResponsiveField(selected,'advanced.alignSelf')==='flex-end'}" @click="setResponsiveField(selected,'advanced.alignSelf', getResponsiveField(selected,'advanced.alignSelf')==='flex-end' ? 'auto' : 'flex-end')" title="پایان"><i class="mdi mdi-arrow-expand-up"></i></button>
                                                    <button :class="{active: getResponsiveField(selected,'advanced.alignSelf')==='stretch'}" @click="setResponsiveField(selected,'advanced.alignSelf', getResponsiveField(selected,'advanced.alignSelf')==='stretch' ? 'auto' : 'stretch')" title="کشش"><i class="mdi mdi-arrow-expand-horizontal"></i></button>
                                                </div>
                                            </div>
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">این کنترل فقط روی این المان تاثیر می‌گذارد.</div>
                                        </div>

                                        <!-- 4. Order -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">ترتیب (Order)</label>
                                                <div class="pb-btn-group pb-btn-group-icons">
                                                    <button :class="{active: getResponsiveField(selected,'advanced.order')===-9999}" @click="setResponsiveField(selected,'advanced.order', getResponsiveField(selected,'advanced.order')===-9999 ? '' : -9999)" title="آغاز"><i class="mdi mdi-arrow-collapse-right"></i></button>
                                                    <button :class="{active: getResponsiveField(selected,'advanced.order')===9999}" @click="setResponsiveField(selected,'advanced.order', getResponsiveField(selected,'advanced.order')===9999 ? '' : 9999)" title="پایان"><i class="mdi mdi-arrow-collapse-left"></i></button>
                                                    <button :class="{active: isCustomOrder(selected)}" @click="setResponsiveField(selected,'advanced.order', isCustomOrder(selected) ? '' : 0)" title="سفارشی"><i class="mdi mdi-arrow-decision-outline"></i></button>
                                                </div>
                                            </div>
                                            <template x-if="isCustomOrder(selected)">
                                                <div class="pb-row" style="justify-content:space-between;align-items:center;margin-top:6px">
                                                    <div style="display:flex;align-items:center;gap:4px">
                                                        <label class="pb-label" style="margin:0">ترتیب سفارشی</label>
                                                        <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                            <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                            </button>
                                                            <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <input type="number" class="pb-input" style="width:64px"
                                                           :value="getResponsiveField(selected,'advanced.order')"
                                                           @input="setResponsiveField(selected,'advanced.order', +$event.target.value)">
                                                </div>
                                            </template>
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">ترتیب نمایش این المان نسبت به سایر فرزندان (flex order).</div>
                                        </div>

                                        <!-- 5. Flex Size -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <div style="display:flex;align-items:center;gap:4px">
                                                    <label class="pb-label" style="margin:0">اندازه (Flex Size)</label>
                                                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                            <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                        </button>
                                                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="pb-btn-group pb-btn-group-icons">
                                                    <button :class="{active: getResponsiveField(selected,'advanced.flexSize')==='none'}" @click="setResponsiveField(selected,'advanced.flexSize', getResponsiveField(selected,'advanced.flexSize')==='none' ? '' : 'none')" title="هیچ"><i class="mdi mdi-close-octagon-outline"></i></button>
                                                    <button :class="{active: getResponsiveField(selected,'advanced.flexSize')==='grow'}" @click="setResponsiveField(selected,'advanced.flexSize', getResponsiveField(selected,'advanced.flexSize')==='grow' ? '' : 'grow')" title="بزرگ"><i class="mdi mdi-arrow-expand-all"></i></button>
                                                    <button :class="{active: getResponsiveField(selected,'advanced.flexSize')==='shrink'}" @click="setResponsiveField(selected,'advanced.flexSize', getResponsiveField(selected,'advanced.flexSize')==='shrink' ? '' : 'shrink')" title="کوچک"><i class="mdi mdi-arrow-collapse-all"></i></button>
                                                    <button :class="{active: getResponsiveField(selected,'advanced.flexSize')==='custom'}" @click="setResponsiveField(selected,'advanced.flexSize', getResponsiveField(selected,'advanced.flexSize')==='custom' ? '' : 'custom')" title="سفارشی"><i class="mdi mdi-arrow-all"></i></button>
                                                </div>
                                            </div>
                                            <template x-if="getResponsiveField(selected,'advanced.flexSize') === 'custom'">
                                                <div style="margin-top:6px">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <div style="display:flex;align-items:center;gap:4px">
                                                            <label class="pb-label" style="margin:0">بزرگ کردن (Flex Grow)</label>
                                                            <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                                <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                    <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                                </button>
                                                                <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <input type="number" class="pb-input" style="width:64px" min="0"
                                                               :value="getResponsiveField(selected,'advanced.flexCustom.grow')"
                                                               @input="setResponsiveField(selected,'advanced.flexCustom.grow', +$event.target.value)">
                                                    </div>
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center;margin-top:6px">
                                                        <div style="display:flex;align-items:center;gap:4px">
                                                            <label class="pb-label" style="margin:0">کوچک کردن (Flex Shrink)</label>
                                                            <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                                <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                                    <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                                </button>
                                                                <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <input type="number" class="pb-input" style="width:64px" min="0"
                                                               :value="getResponsiveField(selected,'advanced.flexCustom.shrink')"
                                                               @input="setResponsiveField(selected,'advanced.flexCustom.shrink', +$event.target.value)">
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- 6. Position -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">جایگاه (Position)</label>
                                                <select class="pb-input pb-select" style="width:auto;min-width:120px" x-model="selected.advanced.position">
                                                    <option value="default">پیش‌فرض</option>
                                                    <option value="absolute">مطلق</option>
                                                    <option value="fixed">ثابت</option>
                                                    <option value="sticky">چسبان</option>
                                                </select>
                                            </div>
                                        </div>
                                        <template x-if="selected.advanced.position === 'sticky'">
                                            <div class="pb-field">
                                                <label class="pb-label">فاصله چسبیدن (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.advanced.stickyOffset" min="0">
                                            </div>
                                        </template>

                                        <!-- 7. Z-Index -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">ایندکس Z (Z-Index)</label>
                                                <input type="number" class="pb-input" style="width:64px" :value="selected.advanced.zIndex === 0 ? '' : selected.advanced.zIndex" @input="selected.advanced.zIndex = $event.target.value === '' ? 0 : parseInt($event.target.value) || 0">
                                            </div>
                                        </div>
                                            </div>
                                        </template><!-- /container-only fields 3-7 -->

                                        <!-- 8. CSS ID -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">شناسه CSS (CSS ID)</label>
                                                <input type="text" class="pb-input" style="width:140px" x-model="selected.advanced.cssId" placeholder="my-section">
                                            </div>
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">فقط حروف لاتین، عدد، خط و زیرخط (بدون فاصله)</div>
                                        </div>

                                        <!-- 9. CSS Classes -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">کلاس‌های CSS</label>
                                                <input type="text" class="pb-input" style="width:140px" x-model="selected.advanced.cssClass" placeholder="class-one class-two">
                                            </div>
                                        </div>

                                        <!-- 10-11. فیلدهای مخصوص کانتینر — Conditional Display و Overflow -->
                                        <template x-if="selected.type !== 'widget'">
                                            <div>
                                        <!-- 10. Conditional Display -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0;font-weight:600">نمایش شرط‌ها</label>
                                                <label class="pb-toggle" style="display:inline-block">
                                                    <input type="checkbox" x-model="selected.advanced.conditionalDisplay.enabled">
                                                    <span class="pb-toggle-slider"></span>
                                                </label>
                                            </div>
                                        </div>
                                        <template x-if="selected.advanced.conditionalDisplay.enabled">
                                            <div style="margin-bottom:12px">
                                                <textarea class="pb-input" rows="4"
                                                          style="resize:vertical;font-family:monospace;font-size:11px;min-height:80px"
                                                          :value="conditionalRulesText(selected)"
                                                          @input="setConditionalRulesText(selected, $event.target.value)"></textarea>
                                                <div x-show="conditionalRulesError" x-text="conditionalRulesError" style="font-size:11px;color:#ef4444;margin-top:4px"></div>
                                                <div style="font-size:11px;color:#9ca3af;margin-top:4px">نمونه: [{"type":"user_logged_in","value":true}] — پردازش این شرط‌ها باید در render.blade.php (فایل ۰۹) انجام شود و فعلاً فقط ذخیره می‌شود.</div>
                                            </div>
                                        </template>

                                        <!-- 11. Overflow -->
                                        <div class="pb-field">
                                            <label class="pb-label">Overflow</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: selected.advanced.overflow==='visible'}" @click="selected.advanced.overflow='visible'">نمایان (visible)</button>
                                                <button :class="{active: selected.advanced.overflow==='hidden'}" @click="selected.advanced.overflow='hidden'">مخفی (hidden)</button>
                                            </div>
                                        </div>
                                            </div>
                                        </template><!-- /container-only fields 10-11 -->

                                    </div>
                                </template>

                                <!-- ── موشن افکت (file 05) — دومین گزینه‌ی تب پیشرفته، درست بعد از «طرح‌بندی
                                     پیشرفته»، طبق درخواست کاربر ── -->
                                <div class="pb-accordion-header" @click="toggleSection('motion')">
                                    <span>موشن افکت</span>
                                    <span x-text="activeSidebarSections.motion ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.motion">
                                    <div class="pb-accordion-body">

                                        <!-- 1. Scroll Parallax -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0;font-weight:600;color:#374151">افکت‌های اسکرول</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.advanced.motionEffects.scroll.enabled"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                            <template x-if="selected.advanced.motionEffects.scroll.enabled">
                                                <div>
                                                    <div class="pb-field">
                                                        <label class="pb-label">جهت</label>
                                                        <div class="pb-btn-group">
                                                            <button :class="{active: selected.advanced.motionEffects.scroll.direction==='vertical'}"   @click="selected.advanced.motionEffects.scroll.direction='vertical'">عمودی</button>
                                                            <button :class="{active: selected.advanced.motionEffects.scroll.direction==='horizontal'}" @click="selected.advanced.motionEffects.scroll.direction='horizontal'">افقی</button>
                                                        </div>
                                                    </div>
                                                    <div class="pb-field">
                                                        <label class="pb-label">سرعت (<span x-text="selected.advanced.motionEffects.scroll.speed"></span>)</label>
                                                        <input type="range" style="width:100%" x-model.number="selected.advanced.motionEffects.scroll.speed" min="1" max="10" step="1">
                                                    </div>
                                                    <div class="pb-row" style="gap:8px">
                                                        <div style="flex:1">
                                                            <label class="pb-label">شروع نما (%)</label>
                                                            <input type="number" class="pb-input" x-model.number="selected.advanced.motionEffects.scroll.viewportStart" min="0" max="100">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">پایان نما (%)</label>
                                                            <input type="number" class="pb-input" x-model.number="selected.advanced.motionEffects.scroll.viewportEnd" min="0" max="100">
                                                        </div>
                                                    </div>
                                                    <div style="font-size:11px;color:#9ca3af;margin-top:4px">درصدی از viewport که افکت در آن فعال است.</div>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- 2. Mouse Track -->
                                        <div class="pb-field" style="border-top:1px solid #f1f5f9;padding-top:8px">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0;font-weight:600;color:#374151">افکت‌های ماوس</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.advanced.motionEffects.mouse.enabled"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                            <template x-if="selected.advanced.motionEffects.mouse.enabled">
                                                <div>
                                                    <div class="pb-field">
                                                        <label class="pb-label">نوع افکت</label>
                                                        <select class="pb-input pb-select" x-model="selected.advanced.motionEffects.mouse.effect">
                                                            <option value="tilt">چرخش سه‌بعدی</option>
                                                            <option value="move">حرکت</option>
                                                            <option value="scale">مقیاس</option>
                                                        </select>
                                                    </div>
                                                    <div class="pb-field">
                                                        <label class="pb-label">سرعت (<span x-text="selected.advanced.motionEffects.mouse.speed"></span>)</label>
                                                        <input type="range" style="width:100%" x-model.number="selected.advanced.motionEffects.mouse.speed" min="1" max="5" step="1">
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- 3. Sticky shortcut -->
                                        <div class="pb-field" style="border-top:1px solid #f1f5f9;padding-top:8px">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0;font-weight:600;color:#374151">چسبان</label>
                                                <select class="pb-input pb-select" style="width:auto" x-model="selected.advanced.motionEffects.sticky">
                                                    <option value="none">هیچ‌کدام</option>
                                                    <option value="top">بالا</option>
                                                    <option value="bottom">پایین</option>
                                                </select>
                                            </div>
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">از 'جایگاه: Sticky' در بخش طرح‌بندی پیشرفته (فایل ۰۴) برای موقعیت دقیق‌تر استفاده کنید — این گزینه یک میانبر سریع است.</div>
                                        </div>

                                        <!-- 4. Entrance Animation -->
                                        <div class="pb-field" style="border-top:1px solid #f1f5f9;padding-top:8px">
                                            <div style="display:flex;align-items:center;justify-content:space-between">
                                                <div style="display:flex;align-items:center;gap:4px">
                                                    <label class="pb-label" style="margin:0;font-weight:600;color:#374151">انیمیشن ورود</label>
                                                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                            <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                        </button>
                                                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <select class="pb-input pb-select" style="width:auto"
                                                        :value="getResponsiveField(selected, 'advanced.motionEffects.entrance.animation')"
                                                        @change="setResponsiveField(selected, 'advanced.motionEffects.entrance.animation', $event.target.value)">
                                                    <option value="none">بدون انیمیشن</option>
                                                    <option value="fadeIn">ظاهر شدن</option>
                                                    <option value="fadeInUp">ظاهر شدن از پایین</option>
                                                    <option value="fadeInDown">ظاهر شدن از بالا</option>
                                                    <option value="fadeInLeft">ظاهر شدن از راست</option>
                                                    <option value="fadeInRight">ظاهر شدن از چپ</option>
                                                    <option value="zoomIn">بزرگ‌نمایی</option>
                                                    <option value="slideInUp">اسلاید از پایین</option>
                                                </select>
                                            </div>
                                            <template x-if="getResponsiveField(selected, 'advanced.motionEffects.entrance.animation') !== 'none'">
                                                <div class="pb-row" style="gap:8px;margin-top:8px">
                                                    <div style="flex:1">
                                                        <label class="pb-label">مدت زمان (ms)</label>
                                                        <input type="number" class="pb-input" x-model.number="selected.advanced.motionEffects.entrance.duration" min="100" step="100">
                                                    </div>
                                                    <div style="flex:1">
                                                        <label class="pb-label">تاخیر (ms)</label>
                                                        <input type="number" class="pb-input" x-model.number="selected.advanced.motionEffects.entrance.delay" min="0" step="100">
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- 5. Block Reveal -->
                                        <div class="pb-field" style="border-top:1px solid #f1f5f9;padding-top:8px">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0;font-weight:600;color:#374151">افکت بلوک آشکار</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.advanced.blockReveal.enabled"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                            <template x-if="selected.advanced.blockReveal.enabled">
                                                <div class="pb-row" style="gap:8px;margin-top:8px">
                                                    <button type="button" class="pb-color-preview" :style="`background:${selected.advanced.blockReveal.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.advanced.blockReveal.color, v=>selected.advanced.blockReveal.color=v)"></button>
                                                    <select class="pb-input pb-select" style="flex:1" x-model="selected.advanced.blockReveal.type">
                                                        <option value="reveal-left">از چپ</option>
                                                        <option value="reveal-right">از راست</option>
                                                        <option value="reveal-top">از بالا</option>
                                                        <option value="reveal-bottom">از پایین</option>
                                                    </select>
                                                </div>
                                            </template>
                                        </div>

                                    </div>
                                </template>

                                <!-- Border + Shadow — 3rd item in the heading widget's Advanced
                                     tab, right after Motion Effects, per the user's explicit
                                     request. Same selected.style.border/.borderHover/.shadow/
                                     .shadowHover bindings as the container Style tab's own
                                     "حاشیه" section (copied verbatim, not reinvented) — those
                                     paths already exist on every widget (see defaultWidget()'s
                                     style object + backfillWidgetFields()), so no new data
                                     namespace was needed. Reuses the same activeSidebarSections
                                     .border / toggleSection('border') state as the container
                                     version; the two are never visible at the same time (Style
                                     tab hides "حاشیه" for heading), so sharing the open/closed
                                     state is harmless and even follows naturally. -->
                                <template x-if="selected.type === 'widget' && selected.widget === 'heading'">
                                <div>
                                <div class="pb-accordion-header" @click="toggleSection('border')">
                                    <span>حاشیه</span>
                                    <span x-text="activeSidebarSections.border ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.border">
                                    <div class="pb-accordion-body">

                                        <!-- State Switcher -->
                                        <div class="pb-state-tabs">
                                            <button :class="{active: stateTab.border==='normal'}" @click="stateTab.border='normal'">عادی</button>
                                            <button :class="{active: stateTab.border==='hover'}" @click="stateTab.border='hover'">هاور</button>
                                        </div>

                                        <!-- Border Type -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">نوع حاشیه</label>
                                                <select class="pb-input pb-select" style="width:auto;min-width:130px"
                                                        :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).type"
                                                        @change="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).type=$event.target.value">
                                                    <option value="none">پیش‌فرض</option>
                                                    <option value="solid">توپر</option>
                                                    <option value="dashed">خط‌چین</option>
                                                    <option value="dotted">نقطه‌چین</option>
                                                    <option value="double">دوخطی</option>
                                                    <option value="groove">شیاردار</option>
                                                    <option value="ridge">برجسته</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Color + Width (when type !== none) -->
                                        <template x-if="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).type !== 'none'">
                                            <div>
                                                <div class="pb-field">
                                                    <label class="pb-label">رنگ حاشیه</label>
                                                    <div class="pb-color-row">
                                                        <button type="button" class="pb-color-preview"
                                                                :style="`background:${(stateTab.border==='hover'?selected.style.borderHover:selected.style.border).color||'transparent'}`"
                                                                @click.stop="openColorPicker($event, ()=>(stateTab.border==='hover'?selected.style.borderHover:selected.style.border).color, v=>(stateTab.border==='hover'?selected.style.borderHover:selected.style.border).color=v)"></button>
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:4px">
                                                        <label class="pb-label" style="margin:0">ضخامت</label>
                                                        <button class="pb-link-btn" :class="{ active: (stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked }"
                                                                @click="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked = !(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked"
                                                                :title="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked)"
                                                                :aria-label="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked)">
                                                            <i class="mdi mdi-vector-link" aria-hidden="true"></i>
                                                        </button>
                                                    </div>
                                                    <div class="pb-4-grid">
                                                        <input type="number" class="pb-input" min="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.top"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.width.top=+$event.target.value; if(b.width.linked){b.width.right=b.width.top;b.width.bottom=b.width.top;b.width.left=b.width.top;}">
                                                        <input type="number" class="pb-input" min="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.right"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.width.right=+$event.target.value; if(b.width.linked){b.width.top=b.width.right;b.width.bottom=b.width.right;b.width.left=b.width.right;}">
                                                        <input type="number" class="pb-input" min="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.bottom"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.width.bottom=+$event.target.value; if(b.width.linked){b.width.top=b.width.bottom;b.width.right=b.width.bottom;b.width.left=b.width.bottom;}">
                                                        <input type="number" class="pb-input" min="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.left"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.width.left=+$event.target.value; if(b.width.linked){b.width.top=b.width.left;b.width.right=b.width.left;b.width.bottom=b.width.left;}">
                                                    </div>
                                                    <div class="pb-4-grid-labels"><span>بالا</span><span>راست</span><span>پایین</span><span>چپ</span></div>
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Border Radius (always visible) -->
                                        <div class="pb-field">
                                            <!-- LINE 1: label + responsive icon + unit select -->
                                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                                <div style="display:flex;align-items:center;gap:4px">
                                                    <label class="pb-label" style="margin:0">انحنای حاشیه</label>
                                                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                                                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                                                            <i :class="activeBreakpoint === 'desktop' ? 'fa-solid fa-desktop' : activeBreakpoint === 'tablet' ? 'fa-solid fa-tablet-screen-button' : 'fa-solid fa-mobile-screen-button'" aria-hidden="true"></i>
                                                        </button>
                                                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                                                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="fa-solid fa-desktop"></i></button>
                                                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="fa-solid fa-tablet-screen-button"></i></button>
                                                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="fa-solid fa-mobile-screen-button"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <select class="pb-input pb-select"
                                                        :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.unit"
                                                        @change="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.unit=$event.target.value"
                                                        style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                                    <option value="px">px</option>
                                                    <option value="%">%</option>
                                                    <option value="em">em</option>
                                                    <option value="rem">rem</option>
                                                    <option value="vw">vw</option>
                                                    <option value="vh">vh</option>
                                                </select>
                                            </div>
                                            <!-- LINE 2: 4 size boxes attached to the link button -->
                                            <div style="display:flex;align-items:flex-start;gap:4px">
                                                <div style="flex:1">
                                                    <div class="pb-4-grid">
                                                        <input type="number" class="pb-input" min="0" placeholder="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.tl"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.tl=$event.target.value===''?'':+$event.target.value; if(b.radius.linked){b.radius.tr=b.radius.tl;b.radius.br=b.radius.tl;b.radius.bl=b.radius.tl;}">
                                                        <input type="number" class="pb-input" min="0" placeholder="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.tr"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.tr=$event.target.value===''?'':+$event.target.value; if(b.radius.linked){b.radius.tl=b.radius.tr;b.radius.br=b.radius.tr;b.radius.bl=b.radius.tr;}">
                                                        <input type="number" class="pb-input" min="0" placeholder="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.br"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.br=$event.target.value===''?'':+$event.target.value; if(b.radius.linked){b.radius.tl=b.radius.br;b.radius.tr=b.radius.br;b.radius.bl=b.radius.br;}">
                                                        <input type="number" class="pb-input" min="0" placeholder="0"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.bl"
                                                               @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.bl=$event.target.value===''?'':+$event.target.value; if(b.radius.linked){b.radius.tl=b.radius.bl;b.radius.tr=b.radius.bl;b.radius.br=b.radius.bl;}">
                                                    </div>
                                                    <div class="pb-4-grid-labels"><span>بالا‌چپ</span><span>بالا‌راست</span><span>پایین‌راست</span><span>پایین‌چپ</span></div>
                                                </div>
                                                <button class="pb-link-btn" :class="{ active: (stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked }"
                                                        @click="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked = !(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked"
                                                        :title="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked)"
                                                        :aria-label="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked)">
                                                    <i class="mdi mdi-vector-link" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Shadow (nested within Border) -->
                                        <div style="border-top:1px solid #f1f5f9;margin-top:12px;padding-top:12px">
                                            <div class="pb-field">
                                                <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                    <label class="pb-label" style="margin:0;font-weight:600">سایه جعبه</label>
                                                    <label class="pb-toggle" style="display:inline-block">
                                                        <input type="checkbox"
                                                               :checked="stateTab.shadow==='hover' ? selected.style.shadowHover.enabled : selected.style.shadow.enabled"
                                                               @change="stateTab.shadow==='hover' ? selected.style.shadowHover.enabled=$event.target.checked : selected.style.shadow.enabled=$event.target.checked">
                                                        <span class="pb-toggle-slider"></span>
                                                    </label>
                                                </div>
                                            </div>
                                            <template x-if="stateTab.shadow==='hover' ? selected.style.shadowHover.enabled : selected.style.shadow.enabled">
                                                <div>
                                                    <!-- Shadow State Switcher -->
                                                    <div class="pb-state-tabs">
                                                        <button :class="{active: stateTab.shadow==='normal'}" @click="stateTab.shadow='normal'">عادی</button>
                                                        <button :class="{active: stateTab.shadow==='hover'}" @click="stateTab.shadow='hover'">هاور</button>
                                                    </div>
                                                    <!-- X Y Blur Spread -->
                                                    <div class="pb-row">
                                                        <div style="flex:1">
                                                            <label class="pb-label">X</label>
                                                            <input type="number" class="pb-input"
                                                                   :value="stateTab.shadow==='hover' ? selected.style.shadowHover.x : selected.style.shadow.x"
                                                                   @input="stateTab.shadow==='hover' ? selected.style.shadowHover.x=+$event.target.value : selected.style.shadow.x=+$event.target.value">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">Y</label>
                                                            <input type="number" class="pb-input"
                                                                   :value="stateTab.shadow==='hover' ? selected.style.shadowHover.y : selected.style.shadow.y"
                                                                   @input="stateTab.shadow==='hover' ? selected.style.shadowHover.y=+$event.target.value : selected.style.shadow.y=+$event.target.value">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">Blur</label>
                                                            <input type="number" class="pb-input" min="0"
                                                                   :value="stateTab.shadow==='hover' ? selected.style.shadowHover.blur : selected.style.shadow.blur"
                                                                   @input="stateTab.shadow==='hover' ? selected.style.shadowHover.blur=+$event.target.value : selected.style.shadow.blur=+$event.target.value">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">Spread</label>
                                                            <input type="number" class="pb-input"
                                                                   :value="stateTab.shadow==='hover' ? selected.style.shadowHover.spread : selected.style.shadow.spread"
                                                                   @input="stateTab.shadow==='hover' ? selected.style.shadowHover.spread=+$event.target.value : selected.style.shadow.spread=+$event.target.value">
                                                        </div>
                                                    </div>
                                                    <!-- Color (rgba text + swatch) -->
                                                    <div class="pb-field" style="margin-top:8px">
                                                        <label class="pb-label">رنگ سایه</label>
                                                        <div class="pb-color-row">
                                                            <button type="button" class="pb-color-preview"
                                                                    :style="`background:${stateTab.shadow==='hover'?selected.style.shadowHover.color:selected.style.shadow.color}`"
                                                                    @click.stop="openColorPicker($event, ()=>stateTab.shadow==='hover'?selected.style.shadowHover.color:selected.style.shadow.color, v=>{ stateTab.shadow==='hover'?selected.style.shadowHover.color=v:selected.style.shadow.color=v })"></button>
                                                        </div>
                                                    </div>
                                                    <!-- Inset -->
                                                    <div class="pb-field">
                                                        <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                            <label class="pb-label" style="margin:0">Inset</label>
                                                            <label class="pb-toggle" style="display:inline-block">
                                                                <input type="checkbox"
                                                                       :checked="stateTab.shadow==='hover' ? selected.style.shadowHover.inset : selected.style.shadow.inset"
                                                                       @change="stateTab.shadow==='hover' ? selected.style.shadowHover.inset=$event.target.checked : selected.style.shadow.inset=$event.target.checked">
                                                                <span class="pb-toggle-slider"></span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                    </div>
                                </template>
                                </div>
                                </template>

                                <template x-if="selected.type !== 'widget'">
                                <div>
                                <div class="pb-accordion-header" @click="toggleSection('transform')">
                                    <span>تبدیل (Transform)</span>
                                    <span x-text="activeSidebarSections.transform ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.transform">
                                    <div class="pb-accordion-body pb-compact-body">
                                        <!-- Warning note -->
                                        <div style="background:#fef3c7;border:1px solid #f59e0b;border-radius:6px;padding:8px 10px;font-size:11px;color:#92400e;margin-bottom:10px"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> استفاده از Transform روی کانتینرهای Sticky یا Fixed می‌تواند نتایج غیرمنتظره ایجاد کند.</div>
                                        <!-- State switcher -->
                                        <div class="pb-state-tabs" style="margin-bottom:12px">
                                            <button :class="{active: stateTab.transform==='normal'}" @click="stateTab.transform='normal'">عادی</button>
                                            <button :class="{active: stateTab.transform==='hover'}" @click="stateTab.transform='hover'">هاور</button>
                                        </div>

                                        <!-- Phase 7.2a: closed-by-default, pencil-icon per-row expand (mirrors
                                             Elementor) — only one row's inputs render at a time; opening a
                                             different row's pencil auto-closes whichever was open, since
                                             transformRowOpen holds a single value, not a set. Nothing here
                                             changes what's stored — same advanced.transform(Hover).* fields,
                                             same bindings, purely how/when the inputs are shown. -->

                                        <!-- چرخش (Rotate) -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">چرخش (Rotate)</label>
                                                <button class="pb-link-btn" :class="{active: transformRowOpen==='rotate'}"
                                                        @click="transformRowOpen = (transformRowOpen==='rotate' ? null : 'rotate')"
                                                        title="ویرایش چرخش" aria-label="ویرایش چرخش">
                                                    <i class="mdi mdi-circle-edit-outline" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <template x-if="transformRowOpen==='rotate'">
                                                <div class="pb-row" style="gap:6px;margin-top:6px">
                                                    <div style="flex:1">
                                                        <label class="pb-label">چرخش (deg)</label>
                                                        <input type="number" class="pb-input"
                                                               :value="stateTab.transform==='hover' ? selected.advanced.transformHover.rotate : selected.advanced.transform.rotate"
                                                               @input="stateTab.transform==='hover' ? (selected.advanced.transformHover.rotate = +$event.target.value) : (selected.advanced.transform.rotate = +$event.target.value)">
                                                    </div>
                                                    <div style="flex:1">
                                                        <label class="pb-label">چرخش X (deg)</label>
                                                        <input type="number" class="pb-input"
                                                               :value="stateTab.transform==='hover' ? selected.advanced.transformHover.rotateX : selected.advanced.transform.rotateX"
                                                               @input="stateTab.transform==='hover' ? (selected.advanced.transformHover.rotateX = +$event.target.value) : (selected.advanced.transform.rotateX = +$event.target.value)">
                                                    </div>
                                                    <div style="flex:1">
                                                        <label class="pb-label">چرخش Y (deg)</label>
                                                        <input type="number" class="pb-input"
                                                               :value="stateTab.transform==='hover' ? selected.advanced.transformHover.rotateY : selected.advanced.transform.rotateY"
                                                               @input="stateTab.transform==='hover' ? (selected.advanced.transformHover.rotateY = +$event.target.value) : (selected.advanced.transform.rotateY = +$event.target.value)">
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- انحراف (Skew) -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">انحراف (Skew)</label>
                                                <button class="pb-link-btn" :class="{active: transformRowOpen==='skew'}"
                                                        @click="transformRowOpen = (transformRowOpen==='skew' ? null : 'skew')"
                                                        title="ویرایش انحراف" aria-label="ویرایش انحراف">
                                                    <i class="mdi mdi-circle-edit-outline" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <template x-if="transformRowOpen==='skew'">
                                                <div class="pb-row" style="gap:6px;margin-top:6px">
                                                    <div style="flex:1">
                                                        <label class="pb-label">انحراف X</label>
                                                        <input type="number" class="pb-input"
                                                               :value="stateTab.transform==='hover' ? selected.advanced.transformHover.skewX : selected.advanced.transform.skewX"
                                                               @input="stateTab.transform==='hover' ? (selected.advanced.transformHover.skewX = +$event.target.value) : (selected.advanced.transform.skewX = +$event.target.value)">
                                                    </div>
                                                    <div style="flex:1">
                                                        <label class="pb-label">انحراف Y</label>
                                                        <input type="number" class="pb-input"
                                                               :value="stateTab.transform==='hover' ? selected.advanced.transformHover.skewY : selected.advanced.transform.skewY"
                                                               @input="stateTab.transform==='hover' ? (selected.advanced.transformHover.skewY = +$event.target.value) : (selected.advanced.transform.skewY = +$event.target.value)">
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- مقیاس (Scale) -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">مقیاس (Scale)</label>
                                                <button class="pb-link-btn" :class="{active: transformRowOpen==='scale'}"
                                                        @click="transformRowOpen = (transformRowOpen==='scale' ? null : 'scale')"
                                                        title="ویرایش مقیاس" aria-label="ویرایش مقیاس">
                                                    <i class="mdi mdi-circle-edit-outline" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <template x-if="transformRowOpen==='scale'">
                                                <div class="pb-row" style="gap:6px;margin-top:6px">
                                                    <div style="flex:1">
                                                        <label class="pb-label">مقیاس X</label>
                                                        <input type="number" class="pb-input" step="0.1"
                                                               :value="stateTab.transform==='hover' ? selected.advanced.transformHover.scaleX : selected.advanced.transform.scaleX"
                                                               @input="stateTab.transform==='hover' ? (selected.advanced.transformHover.scaleX = +$event.target.value) : (selected.advanced.transform.scaleX = +$event.target.value)">
                                                    </div>
                                                    <div style="flex:1">
                                                        <label class="pb-label">مقیاس Y</label>
                                                        <input type="number" class="pb-input" step="0.1"
                                                               :value="stateTab.transform==='hover' ? selected.advanced.transformHover.scaleY : selected.advanced.transform.scaleY"
                                                               @input="stateTab.transform==='hover' ? (selected.advanced.transformHover.scaleY = +$event.target.value) : (selected.advanced.transform.scaleY = +$event.target.value)">
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- افست (Offset / Translate) -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">افست (Offset)</label>
                                                <button class="pb-link-btn" :class="{active: transformRowOpen==='offset'}"
                                                        @click="transformRowOpen = (transformRowOpen==='offset' ? null : 'offset')"
                                                        title="ویرایش افست" aria-label="ویرایش افست">
                                                    <i class="mdi mdi-circle-edit-outline" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <template x-if="transformRowOpen==='offset'">
                                                <div>
                                                    <div class="pb-row" style="gap:6px;margin-top:6px">
                                                        <div style="flex:1">
                                                            <label class="pb-label">افست X (px)</label>
                                                            <input type="number" class="pb-input"
                                                                   :value="stateTab.transform==='hover' ? selected.advanced.transformHover.offsetX : selected.advanced.transform.offsetX"
                                                                   @input="stateTab.transform==='hover' ? (selected.advanced.transformHover.offsetX = +$event.target.value) : (selected.advanced.transform.offsetX = +$event.target.value)">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label">افست Y (px)</label>
                                                            <input type="number" class="pb-input"
                                                                   :value="stateTab.transform==='hover' ? selected.advanced.transformHover.offsetY : selected.advanced.transform.offsetY"
                                                                   @input="stateTab.transform==='hover' ? (selected.advanced.transformHover.offsetY = +$event.target.value) : (selected.advanced.transform.offsetY = +$event.target.value)">
                                                        </div>
                                                    </div>
                                                    <div style="font-size:11px;color:#9ca3af;margin-top:4px">این مقدار معادل translate است — برای جابجایی المان بدون تاثیر بر layout.</div>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- برگردان (Flip) — Phase 7.2b: real icon toggle BUTTONS (not a
                                             checkbox slider), always visible (not behind a pencil — a flip is
                                             a one-click toggle, not a value to dial in, so it stays out of
                                             the collapse pattern above, matching Elementor's own treatment). -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">برگردان (Flip)</label>
                                                <div class="pb-row" style="gap:6px">
                                                    <button class="pb-link-btn"
                                                            :class="{active: stateTab.transform==='hover' ? selected.advanced.transformHover.flipH : selected.advanced.transform.flipH}"
                                                            @click="stateTab.transform==='hover' ? (selected.advanced.transformHover.flipH = !selected.advanced.transformHover.flipH) : (selected.advanced.transform.flipH = !selected.advanced.transform.flipH)"
                                                            title="برگردان افقی" aria-label="برگردان افقی">
                                                        <i class="fa-solid fa-left-right" aria-hidden="true"></i>
                                                    </button>
                                                    <button class="pb-link-btn"
                                                            :class="{active: stateTab.transform==='hover' ? selected.advanced.transformHover.flipV : selected.advanced.transform.flipV}"
                                                            @click="stateTab.transform==='hover' ? (selected.advanced.transformHover.flipV = !selected.advanced.transformHover.flipV) : (selected.advanced.transform.flipV = !selected.advanced.transform.flipV)"
                                                            title="برگردان عمودی" aria-label="برگردان عمودی">
                                                        <i class="fa-solid fa-up-down" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- مدت ترنزیشن — فقط در حالت هاور -->
                                        <template x-if="stateTab.transform === 'hover'">
                                            <div class="pb-field">
                                                <label class="pb-label">مدت زمان ترنزیشن (ms)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.advanced.transformHover.transitionDuration">
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                </div></template><!-- /container-only transform -->

                                <template x-if="selected.type !== 'widget'">
                                <div>
                                <div class="pb-accordion-header" @click="toggleSection('responsive')">
                                    <span>واکنشگرا</span>
                                    <span x-text="activeSidebarSections.responsive ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.responsive">
                                    <div class="pb-accordion-body">
                                        <div class="pb-field pb-row" style="justify-content:space-between;align-items:center">
                                            <label class="pb-label" style="margin:0">مخفی در دسکتاپ</label>
                                            <label class="pb-toggle"><input type="checkbox" x-model="selected.advanced.responsive.hideDesktop"><span class="pb-toggle-slider"></span></label>
                                        </div>
                                        <div class="pb-field pb-row" style="justify-content:space-between;align-items:center">
                                            <label class="pb-label" style="margin:0">مخفی در تبلت</label>
                                            <label class="pb-toggle"><input type="checkbox" x-model="selected.advanced.responsive.hideTablet"><span class="pb-toggle-slider"></span></label>
                                        </div>
                                        <div class="pb-field pb-row" style="justify-content:space-between;align-items:center">
                                            <label class="pb-label" style="margin:0">مخفی در موبایل</label>
                                            <label class="pb-toggle"><input type="checkbox" x-model="selected.advanced.responsive.hideMobile"><span class="pb-toggle-slider"></span></label>
                                        </div>
                                        <!-- Breakpoint live indicator -->
                                        <div style="margin-top:10px;display:flex;align-items:center;gap:6px;font-size:11px;color:#6b7280;flex-wrap:wrap">
                                            <span>نمایش فعلی:</span>
                                            <span :style="'width:10px;height:10px;border-radius:50%;display:inline-block;background:' + (activeBreakpoint==='desktop' ? '#1967d2' : '#d1d5db')"></span><span>دسکتاپ</span>
                                            <span :style="'width:10px;height:10px;border-radius:50%;display:inline-block;background:' + (activeBreakpoint==='tablet' ? '#1967d2' : '#d1d5db')"></span><span>تبلت</span>
                                            <span :style="'width:10px;height:10px;border-radius:50%;display:inline-block;background:' + (activeBreakpoint==='mobile' ? '#1967d2' : '#d1d5db')"></span><span>موبایل</span>
                                        </div>
                                    </div>
                                </template>
                                </div></template><!-- /container-only responsive -->

                                <!-- ── ویژگی‌های دلخواه (Part C — file 06) ── -->
                                <div class="pb-accordion-header" @click="toggleSection('customAttrs')">
                                    <span>ویژگی‌های دلخواه</span>
                                    <span x-text="activeSidebarSections.customAttrs ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.customAttrs">
                                    <div class="pb-accordion-body">
                                        <!-- Phase 7.3: one `key|value` per line (Elementor's own convention) —
                                             the key is used VERBATIM as the rendered attribute name (type
                                             "data-test|hello" to get data-test="hello"; type "aria-hidden|true"
                                             for aria-hidden="true", etc. — nothing is auto-prefixed). No
                                             dynamic-tags trigger icon: none exists in this codebase yet
                                             (confirmed in BUILDER-AUDIT.md), so per the phase's own scoping
                                             rule that's future work, not built here. -->
                                        <div style="font-size:11px;color:#9ca3af;margin-bottom:8px">هر خط یک ویژگی — به فرمت <code style="background:#f3f4f6;padding:1px 4px;border-radius:3px">key|value</code>. کلید عیناً همان‌طور که تایپ می‌شود روی المان HTML اعمال می‌شود. مثال: <code style="background:#f3f4f6;padding:1px 4px;border-radius:3px">data-test|hello</code></div>
                                        <textarea class="pb-input" rows="6"
                                                  style="resize:vertical;font-family:monospace;font-size:11px;min-height:100px"
                                                  :value="customAttributesText(selected)"
                                                  @input="setCustomAttributesText(selected, $event.target.value)"></textarea>
                                    </div>
                                </template>

                                <!-- ── CSS سفارشی (Part D — file 06) ── -->
                                <div class="pb-accordion-header" @click="toggleSection('custom')">
                                    <span>CSS سفارشی</span>
                                    <span x-text="activeSidebarSections.custom ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.custom">
                                    <div class="pb-accordion-body">
                                        <div style="font-size:11px;color:#9ca3af;margin-bottom:6px">از <code style="background:#f3f4f6;padding:1px 4px;border-radius:3px">selector</code> برای هدف قرار دادن این کانتینر استفاده کنید — مثال: <code style="background:#f3f4f6;padding:1px 4px;border-radius:3px">selector { background: red; } selector:hover { ... }</code></div>
                                        <textarea class="pb-input" x-model="selected.advanced.customCss"
                                            rows="6" placeholder="selector { property: value; }"
                                            style="resize:vertical;font-family:monospace;font-size:11px;min-height:120px"></textarea>
                                        <div style="font-size:11px;color:#9ca3af;margin-top:6px"><code style="background:#f3f4f6;padding:1px 4px;border-radius:3px">selector</code> هنگام رندر با <code style="background:#f3f4f6;padding:1px 4px;border-radius:3px" x-text="'[data-container-id=&quot;' + (selected ? selected.id : '') + '&quot;]'"></code> جایگزین می‌شود.</div>
                                    </div>
                                </template>

                                <!-- ── ذرات پس‌زمینه (file 05) ── -->
                                <div class="pb-accordion-header" @click="toggleSection('particles')">
                                    <span>ذرات پس‌زمینه</span>
                                    <span x-text="activeSidebarSections.particles ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.particles">
                                    <div class="pb-accordion-body">
                                        <div class="pb-field pb-row" style="justify-content:space-between;align-items:center">
                                            <label class="pb-label" style="margin:0">فعال</label>
                                            <label class="pb-toggle"><input type="checkbox" x-model="selected.advanced.particles.enabled"><span class="pb-toggle-slider"></span></label>
                                        </div>
                                        <!-- Phase 7.4b/c: backfill fields that don't exist yet on containers
                                             saved before this phase (opacity/sizeMin/sizeMax/shape) — runs
                                             once when this branch mounts; a no-op for any container that
                                             already has them (new containers always do, via defaultContainer()). -->
                                        <template x-if="selected.advanced.particles.enabled">
                                            <div x-init="
                                                selected.advanced.particles.opacity ??= 1;
                                                selected.advanced.particles.sizeMin ??= 2;
                                                selected.advanced.particles.sizeMax ??= 5;
                                                selected.advanced.particles.shape ??= 'circle';
                                            ">
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">رنگ ذرات</label>
                                                        <div class="pb-color-row">
                                                            <button type="button" class="pb-color-preview" :style="`background:${selected.advanced.particles.color||'transparent'}`" @click.stop="openColorPicker($event, ()=>selected.advanced.particles.color, v=>selected.advanced.particles.color=v)"></button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">شکل ذرات</label>
                                                        <select class="pb-input pb-select" style="width:auto" x-model="selected.advanced.particles.shape">
                                                            <option value="circle">دایره</option>
                                                            <option value="square">مربع</option>
                                                            <option value="triangle">مثلث</option>
                                                            <option value="star">ستاره</option>
                                                            <option value="polygon">چندضلعی</option>
                                                            <option value="line">خط</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">اندازه ذرات (px)</label>
                                                        <div class="pb-row" style="gap:6px;flex:0 0 140px">
                                                            <input type="number" class="pb-input" min="1" max="50" step="1" placeholder="حداقل" x-model.number="selected.advanced.particles.sizeMin">
                                                            <input type="number" class="pb-input" min="1" max="50" step="1" placeholder="حداکثر" x-model.number="selected.advanced.particles.sizeMax">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">تراکم</label>
                                                        <input type="number" class="pb-input" style="width:64px" min="20" max="200" step="1" x-model.number="selected.advanced.particles.density">
                                                    </div>
                                                    <input type="range" style="width:100%;margin-top:6px" x-model.number="selected.advanced.particles.density" min="20" max="200" step="1">
                                                </div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">سرعت</label>
                                                        <input type="number" class="pb-input" style="width:64px" min="0.5" max="5" step="0.5" x-model.number="selected.advanced.particles.speed">
                                                    </div>
                                                    <input type="range" style="width:100%;margin-top:6px" x-model.number="selected.advanced.particles.speed" min="0.5" max="5" step="0.5">
                                                </div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">شفافیت</label>
                                                        <input type="number" class="pb-input" style="width:64px" min="0.1" max="1" step="0.05" x-model.number="selected.advanced.particles.opacity">
                                                    </div>
                                                    <input type="range" style="width:100%;margin-top:6px" x-model.number="selected.advanced.particles.opacity" min="0.1" max="1" step="0.05">
                                                </div>
                                                <div style="font-size:11px;color:#9ca3af;margin-top:4px;background:#fef3c7;padding:6px 8px;border-radius:4px">
                                                    این افکت از tsparticles استفاده می‌کند و ممکن است روی موبایل عملکرد را کاهش دهد.
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                            </div>
                        </template>

                    </div><!-- end scrollable -->
                </div>
            </template>

            </div><!-- end edit tab -->
        </div><!-- end left panel -->
    </div><!-- end app -->

    <!-- STRUCTURE CHOOSERS: Popup 2A (flex) / Popup 2B (grid) — still used by the
         toolbar "+" (openContainerChooser()) and the insert-before/after zones
         (openContainerChooserBefore()/After()). The empty-canvas flow no longer
         goes through these — see .pb-empty-canvas's inline dropZoneStep states
         above. Single-instance, dismissible, zero-artifact (nothing hits
         config.containers until a preset is actually picked). -->
    <div class="pb-container-chooser-backdrop" x-show="chooser.open || gridChooser.open" @click="closeAllChoosers()" x-cloak></div>

    <!-- POPUP 2A — Flexbox structure presets -->
    <div class="pb-container-chooser"
         x-show="chooser.open"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click.outside="closeContainerChooser()"
         @keydown.escape.window="closeContainerChooser()"
         x-cloak>
        <div class="pb-chooser-header">
            <button class="pb-chooser-back" @click="backToLayoutTypeChooser()" title="{{ __('builder.back') }}" aria-label="{{ __('builder.back') }}">
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </button>
            <div class="pb-chooser-title">{{ __('builder.choose_structure') }}</div>
            <button class="pb-chooser-close" @click="closeContainerChooser()" title="{{ __('builder.close') }}" aria-label="{{ __('builder.close') }}">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="pb-chooser-direction-toggle">
            <button type="button" :class="{ active: chooser.direction === 'row' }" @click="chooser.direction = 'row'" title="ردیفی (row)" aria-label="ردیفی">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            </button>
            <button type="button" :class="{ active: chooser.direction === 'column' }" @click="chooser.direction = 'column'" title="ستونی (column)" aria-label="ستونی">
                <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
            </button>
        </div>
        <div class="pb-chooser-grid">
            <template x-for="presetId in FLEX_PRESETS" :key="presetId">
                <button class="pb-chooser-preset"
                        :data-preset-id="presetId"
                        @click="chooseStructurePreset(presetId)"
                        x-html="presetThumbnailSvg(presetId)"
                        :title="presetId"
                        :aria-label="presetId"></button>
            </template>
        </div>
    </div>

    <!-- POPUP 2B — Grid structure presets -->
    <div class="pb-container-chooser"
         x-show="gridChooser.open"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click.outside="closeGridChooser()"
         @keydown.escape.window="closeGridChooser()"
         x-cloak>
        <div class="pb-chooser-header">
            <button class="pb-chooser-back" @click="backToLayoutTypeChooserFromGrid()" title="{{ __('builder.back') }}" aria-label="{{ __('builder.back') }}">
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </button>
            <div class="pb-chooser-title">{{ __('builder.choose_structure') }}</div>
            <button class="pb-chooser-close" @click="closeGridChooser()" title="{{ __('builder.close') }}" aria-label="{{ __('builder.close') }}">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="pb-chooser-grid">
            <template x-for="preset in GRID_PRESETS" :key="preset.id">
                <button class="pb-chooser-preset"
                        :data-preset-id="preset.id"
                        @click="chooseGridPreset(preset)"
                        x-html="gridPresetThumbnailSvg(preset)"
                        :title="preset.label"
                        :aria-label="preset.label"></button>
            </template>
        </div>
    </div>

    <!-- CONTEXT MENU -->
    <div class="pb-context-menu"
         x-show="contextMenu.show"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         :style="'top:' + contextMenu.y + 'px;left:' + contextMenu.x + 'px'"
         @keydown.escape.window="contextMenu.show = false"
         x-cloak>
        <div class="pb-context-menu-item" @click="ctxEditContainer()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>ویرایش</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item" @click="ctxInsertBefore()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-circle-arrow-up" aria-hidden="true"></i>افزودن کانتینر قبل</span>
        </div>
        <div class="pb-context-menu-item" @click="ctxInsertAfter()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-circle-arrow-down" aria-hidden="true"></i>افزودن کانتینر بعد</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item" @click="ctxDuplicateContainer()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-clone" aria-hidden="true"></i>تکثیر</span>
            <span class="pb-context-menu-shortcut">Ctrl+D</span>
        </div>
        <div class="pb-context-menu-item" @click="ctxCopyContainer()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-copy" aria-hidden="true"></i>کپی</span>
            <span class="pb-context-menu-shortcut">Ctrl+C</span>
        </div>
        <div class="pb-context-menu-item" :class="{ 'disabled': !_clipboard }" @click="ctxPasteContainer()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-paste" aria-hidden="true"></i>چسباندن</span>
            <span class="pb-context-menu-shortcut">Ctrl+V</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item" @click="ctxCopyStyle()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-palette" aria-hidden="true"></i>کپی استایل</span>
            <span class="pb-context-menu-shortcut">Ctrl+Shift+C</span>
        </div>
        <div class="pb-context-menu-item" :class="{ 'disabled': !_styleClipboard }" @click="ctxPasteStyle()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-brush" aria-hidden="true"></i>چسباندن استایل</span>
            <span class="pb-context-menu-shortcut">Ctrl+Shift+V</span>
        </div>
        <div class="pb-context-menu-item" @click="ctxResetStyle()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i>بازنشانی استایل</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item danger" @click="ctxDeleteContainer()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-trash-can" aria-hidden="true"></i>حذف</span>
            <span class="pb-context-menu-shortcut">⌫</span>
        </div>
    </div>

    <!-- WIDGET CONTEXT MENU -->
    <div class="pb-context-menu"
         x-show="widgetContextMenu.show"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         :style="`left:${widgetContextMenu.x}px; top:${widgetContextMenu.y}px;`"
         @click.outside="widgetContextMenu.show = false"
         @keydown.escape.window="widgetContextMenu.show = false"
         x-cloak>
        <div class="pb-context-menu-item" @click="ctxEditWidget()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>ویرایش المان</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item" @click="ctxDuplicateWidget()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-clone" aria-hidden="true"></i>تکثیر</span>
            <span class="pb-context-menu-shortcut">Ctrl+D</span>
        </div>
        <div class="pb-context-menu-item" @click="ctxCopyWidget()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-copy" aria-hidden="true"></i>کپی</span>
            <span class="pb-context-menu-shortcut">Ctrl+C</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item" @click="ctxCopyWidgetStyle()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-palette" aria-hidden="true"></i>کپی استایل</span>
            <span class="pb-context-menu-shortcut">Ctrl+Shift+C</span>
        </div>
        <div class="pb-context-menu-item" :class="{ 'disabled': !_styleClipboard }" @click="ctxPasteWidgetStyle()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-brush" aria-hidden="true"></i>چسباندن استایل</span>
            <span class="pb-context-menu-shortcut">Ctrl+Shift+V</span>
        </div>
        <div class="pb-context-menu-item" @click="ctxResetWidgetStyle()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i>بازنشانی استایل</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item danger" @click="ctxDeleteWidget()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-trash-can" aria-hidden="true"></i>حذف</span>
            <span class="pb-context-menu-shortcut">⌫</span>
        </div>
    </div>

    <!-- ═══ COLOR PICKER POPUP ═══ -->
    <div class="pb-color-picker"
         x-show="colorPicker.show"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         :style="`left:${colorPicker.x}px; top:${colorPicker.y}px`"
         @mouseup.window="colorPicker.dragging=false"
         @mousemove.window="cpGradientMoveWindow($event)"
         @keydown.escape.window="colorPicker.show=false"
         @click.stop
         x-cloak>

        <!-- Header -->
        <div class="pb-cp-header">
            <span class="pb-cp-title">انتخاب کننده رنگ</span>
            <div class="pb-cp-tools">
                <button type="button" @click="cpEyedropper()" title="eyedropper"><i class="fa-solid fa-eye-dropper"></i></button>
                <button type="button" @click="cpAddSwatch()" title="ذخیره رنگ"><i class="fa-solid fa-plus"></i></button>
                <button type="button" @click="cpReset()" title="بازنشانی"><i class="fa-solid fa-rotate-left"></i></button>
            </div>
        </div>

        <!-- Gradient area -->
        <div class="pb-cp-gradient"
             :style="`background: linear-gradient(to bottom, transparent 0%, #000 100%), linear-gradient(to right, #fff 0%, hsl(${colorPicker.h},100%,50%) 100%)`"
             @mousedown.prevent="cpGradientDown($event)">
            <div class="pb-cp-dot"
                 :style="`left:${colorPicker.s}%; top:${100-colorPicker.v}%`"></div>
        </div>

        <!-- Preview + Sliders -->
        <div class="pb-cp-sliders-row">
            <div class="pb-cp-preview-dot" :style="`background:${cpCurrentHex()}`"></div>
            <div class="pb-cp-sliders">
                <!-- Hue -->
                <div class="pb-cp-slider-wrap pb-cp-hue-wrap">
                    <input type="range" class="pb-cp-slider" min="0" max="360" step="1"
                           :value="colorPicker.h"
                           @input="cpHueChange($event.target.value)">
                </div>
                <!-- Alpha -->
                <div class="pb-cp-slider-wrap" style="position:relative">
                    <div class="pb-cp-alpha-bg"></div>
                    <div class="pb-cp-alpha-fg"
                         :style="`background: linear-gradient(to right, transparent, ${cpCurrentHex().substring(0,7)})`"></div>
                    <input type="range" class="pb-cp-slider" min="0" max="100" step="1"
                           :value="Math.round(colorPicker.a*100)"
                           @input="cpAlphaChange($event.target.value)">
                </div>
            </div>
        </div>

        <!-- Format tabs + Hex input -->
        <div class="pb-cp-format-row">
            <div class="pb-cp-format-tabs">
                <button type="button" :class="{active:colorPicker.format==='hsla'}" @click="colorPicker.format='hsla'">HSLA</button>
                <button type="button" :class="{active:colorPicker.format==='rgba'}" @click="colorPicker.format='rgba'">RGBA</button>
                <button type="button" :class="{active:colorPicker.format==='hex'}" @click="colorPicker.format='hex'">HEXA</button>
            </div>
            <input type="text" class="pb-cp-hex-input"
                   x-model="colorPicker.hexInput"
                   @blur="cpHexInputApply()"
                   @keydown.enter="cpHexInputApply()">
        </div>

        <!-- Swatches -->
        <div class="pb-cp-swatches" x-show="colorPicker.swatches.length>0">
            <template x-for="sw in colorPicker.swatches" :key="sw">
                <div class="pb-cp-swatch"
                     :style="`background:${sw}`"
                     @click="cpApplySwatch(sw)"
                     :title="sw"></div>
            </template>
        </div>
    </div>

    <!-- ═══ MEDIA PICKER MODAL ═══ -->
    <template x-if="mediaPicker.open">
        <div style="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.65)"
             @click.self="closeMediaPicker()" @keydown.escape.window="closeMediaPicker()">
            <div style="background:#fff;border-radius:14px;width:900px;max-width:95vw;height:82vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 25px 60px rgba(0,0,0,.3)">

                <!-- Header -->
                <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e5e7eb;flex-shrink:0">
                    <div style="font-weight:700;font-size:15px;color:#1e293b"
                         x-text="mediaPicker.fileType==='video' ? 'انتخاب ویدیو' : 'انتخاب تصویر'"></div>
                    <button @click="closeMediaPicker()" style="background:none;border:none;cursor:pointer;padding:6px;color:#6b7280;border-radius:6px;line-height:1" title="بستن">
                        <i class="fa-solid fa-xmark" style="font-size:18px"></i>
                    </button>
                </div>

                <!-- Tabs -->
                <div style="display:flex;border-bottom:1px solid #e5e7eb;padding:0 20px;flex-shrink:0">
                    <button @click="mediaPicker.tab='library'"
                            :style="mediaPicker.tab==='library' ? 'border-bottom:2px solid #1967d2;color:#1967d2;font-weight:700' : 'border-bottom:2px solid transparent;color:#6b7280'"
                            style="background:none;border:none;cursor:pointer;padding:10px 16px;font-size:13px;transition:color .15s">
                        <i class="fa-solid fa-images" style="margin-left:6px"></i>کتابخانه رسانه
                    </button>
                    <button @click="mediaPicker.tab='upload'"
                            :style="mediaPicker.tab==='upload' ? 'border-bottom:2px solid #1967d2;color:#1967d2;font-weight:700' : 'border-bottom:2px solid transparent;color:#6b7280'"
                            style="background:none;border:none;cursor:pointer;padding:10px 16px;font-size:13px;transition:color .15s">
                        <i class="fa-solid fa-cloud-arrow-up" style="margin-left:6px"></i>آپلود جدید
                    </button>
                </div>

                <!-- ── TAB: کتابخانه ── -->
                <template x-if="mediaPicker.tab==='library'">
                    <div style="flex:1;display:flex;flex-direction:column;overflow:hidden;padding:16px">
                        <!-- Search -->
                        <div style="margin-bottom:12px;flex-shrink:0">
                            <input type="text" x-model="mediaPicker.search" placeholder="جستجو در نام فایل..."
                                   style="width:100%;padding:8px 12px;border:1px solid #e5e7eb;border-radius:8px;font-size:13px;outline:none;box-sizing:border-box;font-family:Vazirmatn,sans-serif">
                        </div>
                        <!-- Loading -->
                        <template x-if="mediaPicker.loading">
                            <div style="flex:1;display:flex;align-items:center;justify-content:center;color:#94a3b8">
                                <i class="fa-solid fa-spinner fa-spin" style="font-size:28px"></i>
                            </div>
                        </template>
                        <!-- Grid -->
                        <template x-if="!mediaPicker.loading">
                            <div style="flex:1;overflow-y:auto">
                                <template x-if="mediaPicker.files.filter(f=>!mediaPicker.search||f.name.toLowerCase().includes(mediaPicker.search.toLowerCase())).length === 0">
                                    <div style="text-align:center;padding:48px;color:#94a3b8">
                                        <i class="fa-regular fa-image" style="font-size:40px;margin-bottom:12px;display:block"></i>
                                        <div style="font-size:13px">فایلی یافت نشد</div>
                                    </div>
                                </template>
                                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px">
                                    <template x-for="file in mediaPicker.files.filter(f=>!mediaPicker.search||f.name.toLowerCase().includes(mediaPicker.search.toLowerCase()))" :key="file.url">
                                        <div @click="selectMediaFile(file.url)"
                                             style="cursor:pointer;border:2px solid #e5e7eb;border-radius:8px;overflow:hidden;aspect-ratio:1;position:relative;transition:border-color .15s,box-shadow .15s;background:#f1f5f9"
                                             @mouseenter="$el.style.borderColor='#1967d2';$el.style.boxShadow='0 0 0 3px #c7d2fe'"
                                             @mouseleave="$el.style.borderColor='#e5e7eb';$el.style.boxShadow='none'">
                                            <!-- تصویر -->
                                            <template x-if="file.type === 'image'">
                                                <img :src="file.url" :alt="file.name"
                                                     style="width:100%;height:100%;object-fit:cover;display:block">
                                            </template>
                                            <!-- ویدیو -->
                                            <template x-if="file.type === 'video'">
                                                <div style="width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px">
                                                    <i class="fa-solid fa-circle-play" style="font-size:32px;color:#1967d2"></i>
                                                    <div style="font-size:9px;color:#64748b;text-align:center;padding:0 4px;word-break:break-all;line-height:1.3" x-text="file.name"></div>
                                                </div>
                                            </template>
                                            <!-- نام فایل (hover) -->
                                            <div style="position:absolute;bottom:0;left:0;right:0;background:linear-gradient(transparent,rgba(0,0,0,.65));padding:4px 6px">
                                                <div style="font-size:9px;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" x-text="file.name"></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <!-- ── TAB: آپلود ── -->
                <template x-if="mediaPicker.tab==='upload'">
                    <div style="flex:1;display:flex;align-items:center;justify-content:center;padding:32px">
                        <label style="display:flex;flex-direction:column;align-items:center;gap:16px;cursor:pointer;
                                      background:#f8fafc;border:2px dashed #c7d2fe;border-radius:14px;
                                      padding:48px 40px;width:100%;max-width:440px;text-align:center;
                                      transition:border-color .2s,background .2s"
                               @dragover.prevent="$el.style.borderColor='#1967d2';$el.style.background='#eef2ff'"
                               @dragleave="$el.style.borderColor='#c7d2fe';$el.style.background='#f8fafc'"
                               @drop.prevent="pbMediaPickerUpload($event.dataTransfer.files[0]);$el.style.borderColor='#c7d2fe';$el.style.background='#f8fafc'">
                            <input type="file"
                                   :accept="mediaPicker.fileType==='video' ? 'video/*' : 'image/*'"
                                   style="display:none"
                                   @change="pbMediaPickerUpload($event.target.files[0]);$event.target.value=''">
                            <i :class="mediaPicker.fileType==='video' ? 'fa-solid fa-film' : 'fa-solid fa-cloud-arrow-up'"
                               style="font-size:48px;color:#1967d2"></i>
                            <div>
                                <div style="font-size:15px;font-weight:700;color:#374151;margin-bottom:6px">کلیک کنید یا فایل را بکشید</div>
                                <div style="font-size:12px;color:#9ca3af"
                                     x-text="mediaPicker.fileType==='video' ? 'MP4، WEBM، OGG، MOV — حداکثر ۱۰۰ مگابایت' : 'JPG، PNG، GIF، WEBP، SVG — حداکثر ۱۰ مگابایت'"></div>
                            </div>
                            <!-- Progress -->
                            <template x-if="mediaPicker._uploadProgress > 0">
                                <div style="width:100%">
                                    <div style="background:#e5e7eb;border-radius:6px;height:8px;overflow:hidden">
                                        <div style="height:100%;background:#1967d2;border-radius:6px;transition:width .3s"
                                             :style="'width:'+mediaPicker._uploadProgress+'%'"></div>
                                    </div>
                                    <div style="font-size:11px;color:#1967d2;margin-top:6px"
                                         x-text="mediaPicker._uploadProgress < 100 ? 'در حال آپلود...' : 'آپلود شد ✓'"></div>
                                </div>
                            </template>
                        </label>
                    </div>
                </template>

            </div>
        </div>
    </template>
    <!-- /MEDIA PICKER MODAL -->

    <!-- ═══ ICON PICKER MODAL ═══ -->
    <template x-if="iconPicker.open">
        <div style="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.6)"
             @click.self="closeIconPicker()" @keydown.escape.window="closeIconPicker()">
            <div style="background:#fff;border-radius:16px;width:720px;max-width:96vw;height:80vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 24px 64px rgba(0,0,0,.28)">

                <!-- Header -->
                <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #e5e7eb;flex-shrink:0;background:#fff">
                    <div style="font-weight:700;font-size:15px;color:#1e293b;display:flex;align-items:center;gap:8px">
                        <i class="fa-solid fa-icons" style="color:#1967d2;font-size:18px"></i>
                        انتخاب آیکون
                    </div>
                    <button @click="closeIconPicker()" style="background:none;border:none;cursor:pointer;padding:6px;color:#6b7280;border-radius:6px;line-height:1" title="بستن">
                        <i class="fa-solid fa-xmark" style="font-size:18px"></i>
                    </button>
                </div>

                <!-- Search + category filter -->
                <div style="padding:12px 16px;border-bottom:1px solid #f1f5f9;flex-shrink:0;background:#fafafa">
                    <div style="position:relative;margin-bottom:10px">
                        <i class="fa-solid fa-magnifying-glass" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:13px;pointer-events:none"></i>
                        <input type="text" x-model="iconPicker.search"
                               placeholder="جستجوی آیکون (مثال: star, home, user)..."
                               style="width:100%;padding:8px 32px 8px 12px;border:1px solid #e5e7eb;border-radius:8px;font-size:13px;outline:none;direction:rtl;box-sizing:border-box"
                               @keydown.escape.stop="closeIconPicker()">
                    </div>
                    <!-- Category chips -->
                    <div style="display:flex;flex-wrap:wrap;gap:6px">
                        <template x-for="cat in [
                            {id:'all',   label:'همه'},
                            {id:'basic', label:'پایه'},
                            {id:'arrows',label:'فلش‌ها'},
                            {id:'comm',  label:'ارتباط'},
                            {id:'media', label:'رسانه'},
                            {id:'commerce',label:'تجارت'},
                            {id:'people',label:'افراد'},
                            {id:'files', label:'فایل‌ها'},
                            {id:'tech',  label:'تکنولوژی'},
                            {id:'nature',label:'طبیعت'},
                            {id:'health',label:'سلامت'},
                            {id:'brands',label:'برندها'}
                        ]" :key="cat.id">
                            <button :class="iconPicker.category === cat.id ? 'pb-chip-active' : 'pb-chip'"
                                    @click="iconPicker.category = cat.id"
                                    x-text="cat.label"></button>
                        </template>
                    </div>
                </div>

                <!-- Icon grid -->
                <div style="flex:1;overflow-y:auto;padding:12px 16px">
                    <template x-if="filteredIcons().length === 0">
                        <div style="text-align:center;padding:48px 0;color:#94a3b8">
                            <i class="fa-solid fa-magnifying-glass" style="font-size:32px;margin-bottom:12px;display:block;opacity:.4"></i>
                            <div style="font-size:14px">آیکونی یافت نشد</div>
                        </div>
                    </template>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(72px,1fr));gap:4px">
                        <template x-for="ic in filteredIcons()" :key="ic.cls">
                            <button @click="selectIcon(ic.cls)"
                                    :title="ic.cls"
                                    style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;padding:10px 4px;border:1px solid transparent;border-radius:8px;background:transparent;cursor:pointer;transition:all .12s;min-height:64px"
                                    onmouseover="this.style.background='#f1f5f9';this.style.borderColor='#1967d2'"
                                    onmouseout="this.style.background='transparent';this.style.borderColor='transparent'">
                                <i :class="ic.cls" style="font-size:20px;color:#374151"></i>
                                <span style="font-size:9px;color:#94a3b8;text-align:center;line-height:1.2;word-break:break-all;max-width:68px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" x-text="ic.name"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Footer count -->
                <div style="padding:8px 16px;border-top:1px solid #f1f5f9;flex-shrink:0;background:#fafafa;font-size:11px;color:#9ca3af;text-align:center"
                     x-text="filteredIcons().length + ' آیکون'"></div>
            </div>
        </div>
    </template>
    <!-- /ICON PICKER MODAL -->

    <!-- TOAST -->
    <div x-show="toast.show"
         :class="['pb-toast', toast.type]"
         x-text="toast.message"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100">
    </div>

</div><!-- end x-data -->
<script>
function pbSwitchTab(tab) {
    const elPanel = document.getElementById('pb-panel-elements');
    const edPanel = document.getElementById('pb-panel-edit');
    const elTab   = document.getElementById('pb-tab-elements');
    const edTab   = document.getElementById('pb-tab-edit');
    if (elPanel) elPanel.style.display = tab === 'elements' ? 'grid' : 'none';
    if (edPanel) edPanel.style.display = tab === 'edit'     ? 'flex' : 'none';
    if (elTab)   elTab.classList.toggle('active', tab === 'elements');
    if (edTab)   edTab.classList.toggle('active', tab === 'edit');
}
window.pbSwitchTab  = pbSwitchTab;
window.pbOpenEditTab = function() { pbSwitchTab('edit'); };

// Search-as-you-type + collapsible categories (Elementor-style) over the
// static element list. The list is plain hand-written HTML (not an x-for
// loop) on purpose — the project wants to keep adding/removing individual
// widgets a simple manual edit, not a JS-array refactor — so this walks the
// existing DOM directly instead of filtering/toggling a data source.
//
// While a search query is active, collapsed categories are ignored (matches
// still show) — collapsing is a browsing convenience, not something that
// should hide search results. Clearing the query restores each category's
// own collapsed/expanded state.
function pbApplyElementsPanel() {
    const panel = document.getElementById('pb-panel-elements');
    if (!panel) return;
    const searchInput = document.getElementById('pb-element-search');
    const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
    let currentLabel = null;
    let currentCollapsed = false;
    let labelHasMatch = false;
    Array.from(panel.children).forEach(el => {
        if (el.classList.contains('pb-el-section-label')) {
            if (currentLabel) currentLabel.style.display = (!q || labelHasMatch) ? '' : 'none';
            currentLabel = el;
            currentCollapsed = el.classList.contains('pb-collapsed');
            labelHasMatch = false;
            return;
        }
        if (el.classList.contains('pb-element-item')) {
            const nameSpan = el.querySelector('span:last-child');
            const text = nameSpan ? nameSpan.textContent.toLowerCase() : '';
            const match = !q || text.includes(q);
            el.style.display = match && (q || !currentCollapsed) ? '' : 'none';
            if (match) labelHasMatch = true;
        }
    });
    if (currentLabel) currentLabel.style.display = (!q || labelHasMatch) ? '' : 'none';
}
function pbFilterElements(query) {
    pbApplyElementsPanel();
}
function pbToggleSection(labelEl) {
    labelEl.classList.toggle('pb-collapsed');
    pbApplyElementsPanel();
}
window.pbFilterElements = pbFilterElements;
window.pbToggleSection = pbToggleSection;
</script>

<script>
/**
 * Elementor-style hover isolation: فقط عمیق‌ترین container زیر cursor
 * کلاس pb-hovered می‌گیرد. CSS `:hover` حذف شد چون به همه ancestors
 * bubble می‌کرد و overlay‌ها روی هم می‌افتادند.
 */
(function() {
    var canvas = document.getElementById('pb-canvas-wrap');
    if (!canvas) return;

    canvas.addEventListener('mouseover', function(e) {
        // همه pb-hovered فعلی پاک شود
        document.querySelectorAll('.pb-container-wrapper.pb-hovered')
            .forEach(function(el) { el.classList.remove('pb-hovered'); });

        // اگر mouse روی widget است → هیچ container hovered نشود
        if (e.target.closest('.pb-widget-wrapper')) return;

        // عمیق‌ترین container زیر cursor
        var target = e.target.closest('.pb-container-wrapper');
        if (target) target.classList.add('pb-hovered');
    });

    // وقتی mouse از canvas کلاً خارج شد pb-hovered را بردار
    canvas.addEventListener('mouseleave', function() {
        document.querySelectorAll('.pb-container-wrapper.pb-hovered')
            .forEach(function(el) { el.classList.remove('pb-hovered'); });
    });
})();
</script>
</body>
</html>
