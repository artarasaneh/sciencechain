<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ویرایشگر — {{ $page->title }}</title>
    @vite(['resources/js/pagebuilder.js', 'resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/builder-animations.css') }}">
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
        .pb-btn-primary { background: #6366f1; color: white; border-color: #4f46e5; }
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
        .pb-rs-btn.active { background: #6366f1; color: #fff; }
        .pb-rs-close { color: #f87171; }
        .pb-rs-close:hover { color: #fca5a5; }

        /* LAYOUT */
        #pb-app { display: flex; flex-direction: row-reverse; height: 100vh; padding-top: 56px; }
        #pb-canvas-wrap {
            flex: 1; overflow-y: auto; background: #f1f5f9;
            padding: 24px; position: relative;
        }
        #pb-canvas { min-height: calc(100vh - 104px); }
        #pb-left-panel {
            width: 300px; min-width: 300px; background: #ffffff;
            border-right: 1px solid #e2e8f0; overflow: hidden;
            display: flex; flex-direction: column; flex-shrink: 0;
        }
        #pb-panel-tabs {
            display: flex; border-bottom: 2px solid #e2e8f0;
            background: #f8fafc; flex-shrink: 0;
        }
        .pb-panel-tab {
            flex: 1; padding: 12px 8px; font-size: 13px; font-family: inherit;
            background: transparent; border: none; border-bottom: 2px solid transparent;
            margin-bottom: -2px; cursor: pointer; color: #64748b; font-weight: 500;
            transition: all 0.15s;
        }
        .pb-panel-tab.active { color: #6366f1; border-bottom-color: #6366f1; }
        .pb-panel-content {
            flex: 1; overflow-y: auto; display: flex; flex-direction: column;
            gap: 4px; padding: 12px 8px;
        }
        .pb-el-section-label {
            color: #94a3b8; font-size: 10px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.05em;
            padding: 8px 4px 4px; margin-top: 4px;
        }

        /* CONTAINER WRAPPER — Phase 2.1: hierarchy-aware outline. Border
           width/style is reserved at rest (via a transparent/dashed color)
           so hover/selected never shifts layout; only the COLOR ever
           becomes a real, saturated value, and only on hover/selected —
           never permanently (BUILDER-AUDIT.md Phase 2.1). */
        .pb-container-wrapper {
            position: relative; border: 1px solid transparent;
            transition: border-color 0.15s, border-style 0.15s; margin-bottom: 4px;
        }
        /* Mother (top-level, depth 0): solid #ff2084, ONLY on hover/selected. */
        .pb-container-wrapper.pb-depth-0:hover,
        .pb-container-wrapper.pb-depth-0.pb-selected {
            border-color: #ff2084;
        }
        /* Nested (depth > 0): neutral gray, dashed — visible at rest only
           while empty (so an empty drop target stays discoverable without
           hovering), solid gray on hover/selected. Never the mother's
           saturated blue — "distinct parent color vs. gray children". */
        .pb-container-wrapper.pb-depth-n {
            border-style: dashed;
        }
        .pb-container-wrapper.pb-depth-n.pb-empty-self {
            border-color: #9DA5AE;
        }
        .pb-container-wrapper.pb-depth-n:hover,
        .pb-container-wrapper.pb-depth-n.pb-selected {
            border-style: solid; border-color: #9DA5AE;
        }
        .pb-container-inner { position: relative; width: 100%; }
        .pb-container-overlay {
            display: none; position: absolute; top: -2px; left: -2px; right: -2px;
            height: 28px; background: #6366f1; align-items: center;
            justify-content: space-between; padding: 0 8px; z-index: 20; border-radius: 4px 4px 0 0;
        }
        .pb-container-wrapper:hover > .pb-container-overlay,
        .pb-container-wrapper.pb-selected > .pb-container-overlay { display: flex; }
        .pb-overlay-label { color: white; font-size: 11px; font-weight: 500; display: flex; align-items: center; gap: 6px; }
        .pb-overlay-actions { display: flex; gap: 4px; }
        .pb-overlay-btn {
            width: 22px; height: 22px; border: none; border-radius: 4px; cursor: pointer;
            background: rgba(255,255,255,0.2); color: white; font-size: 11px;
            display: flex; align-items: center; justify-content: center; padding: 0;
        }
        .pb-overlay-btn:hover { background: rgba(255,255,255,0.35); }
        .pb-overlay-danger:hover { background: rgba(239,68,68,0.6); }
        /* SETTINGS HANDLE — Phase 2.2/2.3: the element-type label lives here
           now (nowhere else), never rendered on the mother container (see
           container-node.blade.php's depth-gated block). It is a genuinely
           clickable affordance (selects + opens settings) AND the drag
           handle, so per Phase 2.4 it gets cursor:move, not cursor:pointer. */
        .pb-handle-chip {
            display: flex; align-items: center; gap: 5px; height: 20px;
            padding: 0 7px; border-radius: 4px; background: #9DA5AE;
            color: white; font-size: 11px; font-weight: 500; cursor: move;
        }
        .pb-handle-chip i { font-size: 10px; }

        .pb-corner-settings {
            display: none;
            position: absolute;
            top: 0;
            right: 0;
            width: 20px;
            height: 20px;
            background: #6366f1;
            color: white;
            font-size: 10px;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 25;
            border-radius: 0 0 0 4px;
        }
        .pb-container-wrapper:hover > .pb-corner-settings,
        .pb-container-wrapper.pb-selected > .pb-corner-settings {
            display: flex;
        }

        /* DRAG STATES */
        .pb-ghost { opacity: 0.4; background: #e0e7ff !important; border: 2px dashed #6366f1 !important; }
        .pb-chosen { outline: 2px solid #6366f1; }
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
            width: 3px; height: 36px; background: #6366f1; border-radius: 2px; opacity: 0;
            transition: opacity 0.2s;
        }
        .pb-resize-handle:hover::after, .pb-resize-handle.active::after { opacity: 1; }

        /* CHILDREN AREA */
        .pb-children-area {
            display: flex; flex-wrap: wrap; min-height: 40px; width: 100%;
        }
        .pb-children-area.pb-grid-area {
            display: grid;
        }
        .pb-children-area.empty {
            min-height: 60px; border: 2px dashed #cbd5e1; border-radius: 6px;
            align-items: center; justify-content: center; color: #94a3b8;
            font-size: 12px; padding: 20px;
        }
        body.pb-drag-active .pb-children-area.empty { border-color: #6366f1; background: #f5f3ff; }
        .pb-children-area.empty-nested {
            /* No border here (Phase 2.1): the nested column's own
               .pb-container-wrapper (its parent) already shows the
               #9DA5AE dashed empty-hint outline — a second dashed box
               drawn just inside it would double up the same hint. */
            min-height: 60px; border: none; border-radius: 4px; background: transparent;
        }
        body.pb-drag-active .pb-children-area.empty-nested { border: 2px dashed #6366f1; background: #f5f3ff; border-radius: 6px; }
        .pb-grid-cell-placeholder {
            min-height: 60px; border: 2px dashed #cbd5e1; border-radius: 6px;
            display: flex; align-items: center; justify-content: center;
            color: #94a3b8; font-size: 11px; cursor: pointer;
            transition: all 0.15s;
        }
        .pb-grid-cell-placeholder:hover {
            border-color: #818cf8; color: #6366f1; background: #f5f3ff;
        }
        body.pb-drag-active .pb-grid-cell-placeholder { border-color: #6366f1; background: #f5f3ff; }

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
        .pb-structure-preset:hover { border-color: #6366f1; background: #f5f3ff; }
        .pb-preset-icon { display: flex; gap: 2px; height: 100%; }
        .pb-preset-col { flex: 1; border: 1px dashed #94a3b8; background: #f1f5f9; border-radius: 2px; }
        .pb-structure-picker-skip {
            margin-top: 12px; background: none; border: none; color: #94a3b8;
            font-size: 12px; cursor: pointer; font-family: inherit; transition: color 0.15s;
        }
        .pb-structure-picker-skip:hover { color: #6366f1; }

        /* EMPTY CANVAS */
        .pb-empty-canvas {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            height: 400px; border: 3px dashed #cbd5e1; border-radius: 16px;
            color: #94a3b8; cursor: pointer; transition: all 0.2s; text-align: center;
        }
        .pb-empty-canvas:hover { border-color: #818cf8; color: #6366f1; background: #f5f3ff; }
        .pb-empty-canvas .icon { font-size: 48px; margin-bottom: 12px; }
        .pb-empty-canvas h3 { font-size: 18px; font-weight: 600; margin: 0 0 6px; }
        .pb-empty-canvas p { font-size: 13px; margin: 0; }

        /* SIDEBAR STYLES */
        .pb-sidebar-header {
            padding: 14px 16px; border-bottom: 1px solid #e2e8f0;
            font-size: 13px; font-weight: 600; color: #1e293b;
        }
        .pb-sidebar-tabs { display: flex; border-bottom: 1px solid #e2e8f0; }
        .pb-sidebar-tab {
            flex: 1; padding: 10px 8px; text-align: center; font-size: 12px;
            cursor: pointer; color: #64748b; border-bottom: 2px solid transparent;
            transition: all 0.15s; font-family: inherit; background: none;
            border-top: none; border-left: none; border-right: none;
        }
        .pb-sidebar-tab.active { color: #6366f1; border-bottom-color: #6366f1; font-weight: 500; }
        .pb-accordion-header {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px 16px; cursor: pointer; font-size: 13px; font-weight: 500;
            color: #374151; border-bottom: 1px solid #f1f5f9; background: #fafafa;
            user-select: none;
        }
        .pb-accordion-header:hover { background: #f3f4f6; }
        .pb-accordion-body { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; }
        .pb-field { margin-bottom: 12px; }
        .pb-label { display: block; font-size: 11px; color: #6b7280; margin-bottom: 4px; font-weight: 500; }
        .pb-input {
            width: 100%; padding: 6px 10px; border: 1px solid #e5e7eb; border-radius: 6px;
            font-size: 12px; font-family: inherit; outline: none; transition: border-color 0.15s;
            background: white; color: #1e293b;
        }
        .pb-input:focus { border-color: #6366f1; box-shadow: 0 0 0 2px rgba(99,102,241,0.1); }
        /* Phase 4.1: placeholder-only defaults (padding/margin) must read as
           an obvious hint, not a real value — browsers' own default
           placeholder color isn't reliably distinct from .pb-input's own
           dark text color. */
        .pb-input::placeholder { color: #94a3b8; opacity: 1; }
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
        .pb-toggle input:checked + .pb-toggle-slider { background: #6366f1; }
        .pb-toggle input:checked + .pb-toggle-slider::before { transform: translateX(18px); }
        .pb-4-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; }
        /* Phase 4.2: shared link/unlink toggle for every 4-side dimensions
           control (padding, margin, border-width, border-radius). */
        .pb-link-btn {
            width: 26px; height: 26px; flex-shrink: 0; display: flex; align-items: center;
            justify-content: center; padding: 0; border: 1px solid #e5e7eb; border-radius: 4px;
            background: #fff; color: #6b7280; cursor: pointer; font-size: 12px; transition: all 0.15s;
        }
        .pb-link-btn.active { background: #6366f1; color: #fff; border-color: #6366f1; }
        .pb-btn-group { display: flex; border: 1px solid #e5e7eb; border-radius: 6px; overflow: hidden; }
        .pb-btn-group button {
            flex: 1; padding: 6px 4px; border: none; background: white; cursor: pointer;
            font-size: 11px; color: #6b7280; border-right: 1px solid #e5e7eb;
            transition: all 0.15s; font-family: inherit;
        }
        .pb-btn-group button:last-child { border-right: none; }
        .pb-btn-group button.active, .pb-btn-group button:hover { background: #6366f1; color: white; }
        .pb-unit-input { display: flex; }
        .pb-unit-input input { border-radius: 6px 0 0 6px; border-right: none; }
        .pb-unit-input select { border-radius: 0 6px 6px 0; width: auto; min-width: 52px; padding: 6px 4px; font-size: 11px; }
        .pb-color-row { display: flex; gap: 6px; align-items: center; }
        .pb-color-preview { width: 32px; height: 32px; border-radius: 6px; border: 1px solid #e5e7eb; cursor: pointer; flex-shrink: 0; padding: 0; }

        /* 4-GRID LABELS (Part A — file 03) */
        .pb-4-grid-labels { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; font-size: 10px; color: #94a3b8; text-align: center; margin-top: 2px; }

        /* Phase 7.1: compact, consistent 8px vertical rhythm for the
           "طرح‌بندی پیشرفته" (Advanced-tab layout) panel specifically —
           visual/spacing only, replaces the ad hoc 4px/6px/12px margins
           that were scattered across its individual controls before. */
        .pb-compact-body .pb-field { margin-bottom: 8px; }
        .pb-compact-body .pb-field:last-child { margin-bottom: 0; }

        /* STATE TABS (Part A — file 02) */
        .pb-state-tabs { display: flex; gap: 4px; margin-bottom: 10px; }
        .pb-state-tabs button { flex: 1; padding: 6px; border: 1px solid #e5e7eb; background: #fff; border-radius: 6px; font-size: 11px; cursor: pointer; font-family: inherit; }
        .pb-state-tabs button.active { background: #6366f1; color: #fff; border-color: #6366f1; }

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
        .pb-context-menu-item:hover { background: #f0ecff; color: #6366f1; }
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
        .pb-chooser-title { font-size: 13px; font-weight: 600; color: #1e293b; }
        .pb-chooser-back, .pb-chooser-close {
            width: 28px; height: 28px; display: flex; align-items: center; justify-content: center;
            border: none; background: none; color: #6b7280; cursor: pointer; border-radius: 6px;
            font-size: 13px; transition: all 0.15s;
        }
        .pb-chooser-back:hover, .pb-chooser-close:hover { background: #f1f5f9; color: #6366f1; }
        .pb-chooser-grid {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px;
            padding: 16px; max-height: 60vh; overflow-y: auto;
        }
        .pb-chooser-preset {
            border: 2px solid #e2e8f0; border-radius: 8px; background: #fff;
            padding: 8px 4px; cursor: pointer; transition: all 0.15s;
            display: flex; align-items: center; justify-content: center;
        }
        .pb-chooser-preset:hover { border-color: #6366f1; background: #f5f3ff; }
        .pb-chooser-preset svg rect { fill: #D5DADE; }
        .pb-chooser-preset:hover svg rect { fill: #a5b4fc; }

        /* WIDGET WRAPPER */
        .pb-widget-wrapper {
            position: relative; border: 2px dashed transparent;
            transition: border-color 0.15s; width: 100%;
        }
        .pb-widget-wrapper:hover { border-color: #f59e0b; }
        .pb-widget-wrapper.pb-selected { border-color: #d97706 !important; }
        .pb-widget-overlay {
            display: none; position: absolute; top: -2px; left: -2px; right: -2px;
            height: 26px; background: #d97706; align-items: center;
            justify-content: space-between; padding: 0 8px; z-index: 20; border-radius: 4px 4px 0 0;
        }
        .pb-widget-wrapper:hover .pb-widget-overlay,
        .pb-widget-wrapper.pb-selected .pb-widget-overlay { display: flex; }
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
        .pb-add-container-btn:hover { border-color: #818cf8; color: #6366f1; background: #f5f3ff; }

        /* BREAKPOINT SWITCHER (Part A — file 01) */
        .pb-bp-switcher { display:inline-flex; gap:2px; }
        .pb-bp-switcher button { width:22px; height:22px; border:1px solid #e5e7eb; background:#fff; border-radius:4px; cursor:pointer; font-size:11px; padding:0; }
        .pb-bp-switcher button.active { background:#6366f1; border-color:#6366f1; color:#fff; }

        /* RESPONSIVE */
        @media (max-width: 1024px) { #pb-left-panel { width: 260px; min-width: 260px; } }
        @media (max-width: 768px) {
            #pb-app { flex-direction: column; }
            #pb-left-panel { width: 100%; min-width: 100%; height: 50vh; border-right: none; border-top: 1px solid #e2e8f0; }
        }

        /* ELEMENT ITEMS */
        .pb-element-item {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 12px; border-radius: 6px; cursor: grab;
            color: #374151; font-size: 13px; font-family: inherit;
            background: #f1f5f9; border: 1px solid #e2e8f0;
            transition: all 0.15s; user-select: none;
        }
        .pb-element-item:hover { background: #ede9fe; color: #4f46e5; border-color: #6366f1; }
        .pb-element-item:active { cursor: grabbing; }
        .pb-el-icon { font-size: 15px; width: 20px; text-align: center; flex-shrink: 0; }
        .pb-drop-active {
            outline: 2px dashed #6366f1 !important;
            outline-offset: 2px;
            background: rgba(99, 102, 241, 0.06) !important;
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
    </style>
</head>
<body>
<script id="pb-config-data" type="application/json">{!! json_encode($page->config ?? ['version'=>'1.0','containers'=>[]]) !!}</script>
<div x-data="pageBuilder(JSON.parse(document.getElementById('pb-config-data').textContent), {{ $page->id }}, '{{ csrf_token() }}')"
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

            <span x-show="isDirty" style="font-size:11px;color:#facc15;">&#9679; تغییرات ذخیره نشده</span>
        </div>
        <div class="pb-toolbar-right">
            <a href="/page/{{ $page->slug }}" target="_blank" class="pb-btn pb-btn-ghost" style="text-decoration:none">پیش‌نمایش &#8599;</a>
            <button class="pb-btn pb-btn-ghost" @click="save()" :disabled="isSaving">
                <span x-text="isSaving ? 'در حال ذخیره...' : 'ذخیره'"></span>
            </button>
            <button class="pb-btn pb-btn-success" @click="publish()">انتشار</button>
        </div>
    </div>

    <!-- MAIN APP -->
    <div id="pb-app">

        <!-- CANVAS -->
        <div id="pb-canvas-wrap" @click.self="selected = null" :style="canvasWrapStyle()">
            <div id="pb-canvas">

                <!-- Hover + Custom CSS injection (Part A — file 02, Part D — file 06) -->
                <style x-html="config.containers.map(c => generateHoverCSSRecursive(c) + '\n' + generateCustomCSSRecursive(c)).join('\n')"></style>

                <!-- Empty state -->
                <div class="pb-empty-canvas"
                     x-show="config.containers.length === 0"
                     style="cursor:default"
                     @click.self="">
                    <div class="icon">&#65291;</div>
                    <h3>اولین بلوک را اضافه کنید</h3>
                    <div style="display:flex;gap:12px;margin-top:12px">
                        <button class="pb-btn pb-btn-ghost" style="font-size:13px;padding:8px 20px" @click.stop="openContainerChooser()">&#9776; کانتینر</button>
                        <button class="pb-btn pb-btn-ghost" style="font-size:13px;padding:8px 20px" @click.stop="openContainerChooser()">&#9783; شبکه‌ای</button>
                    </div>
                </div>

                <!-- Containers loop -->
                <template x-for="container in config.containers" :key="container.id">
                    @include('builder.partials.container-node', ['nodeVar' => 'container', 'depth' => 0])
                </template>

                <!-- Add container/grid buttons -->
                <div x-show="config.containers.length > 0" style="display:flex;gap:8px;margin-top:8px">
                    <button class="pb-add-container-btn" style="flex:1" @click="openContainerChooser()">
                        &#9776; افزودن کانتینر
                    </button>
                    <button class="pb-add-container-btn" style="flex:1" @click="openContainerChooser()">
                        &#9783; افزودن شبکه‌ای
                    </button>
                </div>

            </div>
        </div>

        <!-- UNIFIED LEFT PANEL -->
        <div id="pb-left-panel">

            <!-- Tab headers -->
            <div id="pb-panel-tabs">
                <button id="pb-tab-elements" class="pb-panel-tab active" onclick="pbSwitchTab('elements')">المان‌ها</button>
                <button id="pb-tab-edit" class="pb-panel-tab" onclick="pbSwitchTab('edit')">ویرایش</button>
            </div>

            <!-- Tab: Elements list -->
            <div id="pb-panel-elements" class="pb-panel-content">
                <div class="pb-el-section-label">طرح‌بندی</div>
                <div class="pb-element-item" draggable="true" data-widget-type="container">
                    <span class="pb-el-icon">⊞</span><span>کانتینر</span>
                </div>

                <div class="pb-el-section-label">المان‌ها</div>
                <div class="pb-element-item" draggable="true" data-widget-type="heading">
                    <span class="pb-el-icon">H</span><span>عنوان</span>
                </div>
                <div class="pb-element-item" draggable="true" data-widget-type="text">
                    <span class="pb-el-icon">¶</span><span>متن</span>
                </div>
                <div class="pb-element-item" draggable="true" data-widget-type="html">
                    <span class="pb-el-icon">&lt;/&gt;</span><span>HTML</span>
                </div>
                <div class="pb-element-item" draggable="true" data-widget-type="button">
                    <span class="pb-el-icon">▶</span><span>دکمه</span>
                </div>
                <div class="pb-element-item" draggable="true" data-widget-type="image">
                    <span class="pb-el-icon">🖼</span><span>تصویر</span>
                </div>
                <div class="pb-element-item" draggable="true" data-widget-type="video">
                    <span class="pb-el-icon">▷</span><span>ویدیو</span>
                </div>
                <div class="pb-element-item" draggable="true" data-widget-type="divider">
                    <span class="pb-el-icon">—</span><span>جداکننده</span>
                </div>
                <div class="pb-element-item" draggable="true" data-widget-type="spacer">
                    <span class="pb-el-icon">↕</span><span>فاصله‌گذار</span>
                </div>
            </div>

            <!-- Tab: Edit panel -->
            <div id="pb-panel-edit" class="pb-panel-content" style="display:none;padding:0;">

            <!-- No selection -->
            <template x-if="!selected">
                <div style="padding:40px 20px;text-align:center;color:#94a3b8">
                    <div style="font-size:40px;margin-bottom:12px">&#128070;</div>
                    <div style="font-size:14px;font-weight:500;color:#64748b">یک کانتینر انتخاب کنید</div>
                    <div style="font-size:12px;margin-top:6px">برای ویرایش روی المان کلیک کنید</div>
                </div>
            </template>

            <!-- Sidebar content -->
            <template x-if="selected">
                <div style="height:100%;display:flex;flex-direction:column">
                    <div class="pb-sidebar-header">
                        <span x-text="selected.type === 'widget' ? 'ویرایش ویجت' : (selected.layout && selected.layout.containerType === 'grid' ? 'ویرایش شبکه‌ای' : 'ویرایش کانتینر')"></span>
                        <span style="float:left;font-size:10px;color:#94a3b8;font-weight:400" x-text="selected.id.substring(0,12)+'...'"></span>
                    </div>

                    <!-- TABS -->
                    <div class="pb-sidebar-tabs">
                        <button class="pb-sidebar-tab" :class="{active: activeTab==='layout'}" @click="activeTab='layout'"
                                x-text="selected.type === 'widget' ? 'محتوا' : 'طرح‌بندی'"></button>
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
                                            <input type="text" class="pb-input" x-model="selected.content.text">
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">تگ HTML</label>
                                            <select class="pb-input pb-select" x-model="selected.content.tag">
                                                <option value="h1">H1</option><option value="h2">H2</option>
                                                <option value="h3">H3</option><option value="h4">H4</option>
                                                <option value="h5">H5</option><option value="h6">H6</option>
                                            </select>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">رنگ متن</label>
                                            <div class="pb-color-row">
                                                <input type="color" class="pb-color-preview" x-model="selected.content.color">
                                                <input type="text" class="pb-input" x-model="selected.content.color">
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
                                                <label class="pb-label">وزن</label>
                                                <select class="pb-input pb-select" x-model.number="selected.content.fontWeight">
                                                    <option :value="400">معمولی</option>
                                                    <option :value="600">نیمه‌ضخیم</option>
                                                    <option :value="700">ضخیم</option>
                                                    <option :value="900">خیلی ضخیم</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <!-- Text -->
                                <template x-if="selected.widget === 'text'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">متن</label>
                                            <textarea class="pb-input" x-model="selected.content.text" rows="5" style="resize:vertical"></textarea>
                                        </div>
                                        <div class="pb-field">
                                            <label class="pb-label">رنگ متن</label>
                                            <div class="pb-color-row">
                                                <input type="color" class="pb-color-preview" x-model="selected.content.color">
                                                <input type="text" class="pb-input" x-model="selected.content.color">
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
                                <!-- HTML -->
                                <template x-if="selected.widget === 'html'">
                                    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
                                        <div class="pb-field">
                                            <label class="pb-label">کد HTML</label>
                                            <textarea class="pb-input" x-model="selected.content.html" rows="10"
                                                style="resize:vertical;font-family:monospace;font-size:11px"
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
                                                <input type="color" x-model="selected.content.bgColor" style="width:100%;height:32px;border-radius:6px;border:1px solid #e5e7eb">
                                            </div>
                                            <div style="flex:1">
                                                <label class="pb-label">رنگ متن</label>
                                                <input type="color" x-model="selected.content.textColor" style="width:100%;height:32px;border-radius:6px;border:1px solid #e5e7eb">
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
                                        <div class="pb-field">
                                            <label class="pb-label">آپلود تصویر</label>
                                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;background:#f8fafc;border:2px dashed #e2e8f0;border-radius:8px;padding:12px;transition:border-color .2s"
                                                   @dragover.prevent="$el.style.borderColor='#6366f1'"
                                                   @dragleave="$el.style.borderColor='#e2e8f0'"
                                                   @drop.prevent="pbUploadFile($event.dataTransfer.files[0], 'image', selected)">
                                                <input type="file" accept="image/*" style="display:none"
                                                       @change="pbUploadFile($event.target.files[0], 'image', selected); $event.target.value=''">
                                                <span style="font-size:22px">🖼</span>
                                                <div>
                                                    <div style="font-size:12px;font-weight:600;color:#374151">انتخاب یا درگ تصویر</div>
                                                    <div style="font-size:10px;color:#9ca3af">JPG, PNG, GIF, WEBP, SVG</div>
                                                </div>
                                            </label>
                                        </div>
                                        <template x-if="selected.content.src">
                                            <div class="pb-field">
                                                <img :src="selected.content.src" style="width:100%;max-height:120px;object-fit:contain;border-radius:6px;border:1px solid #e5e7eb;background:#f8fafc">
                                                <button style="width:100%;margin-top:6px;padding:6px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;color:#dc2626;font-size:12px;cursor:pointer"
                                                        @click="selected.content.src=''">🗑 حذف تصویر</button>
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
                                                    <div style="height:100%;background:#6366f1;transition:width .3s" :style="'width:'+pbUploadProgress+'%'"></div>
                                                </div>
                                                <div style="font-size:11px;color:#6366f1;margin-top:4px;text-align:center" x-text="pbUploadProgress < 100 ? 'در حال آپلود...' : 'آپلود شد ✓'"></div>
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
                                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;background:#f8fafc;border:2px dashed #e2e8f0;border-radius:8px;padding:12px">
                                                    <input type="file" accept="video/*" style="display:none"
                                                           @change="pbUploadFile($event.target.files[0], 'video', selected); $event.target.value=''">
                                                    <span style="font-size:22px">🎬</span>
                                                    <div>
                                                        <div style="font-size:12px;font-weight:600;color:#374151">انتخاب ویدیو</div>
                                                        <div style="font-size:10px;color:#9ca3af">MP4, WEBM, OGG, MOV — حداکثر ۵۰ مگابایت</div>
                                                    </div>
                                                </label>
                                                <template x-if="pbUploadProgress > 0 && pbUploadTarget === selected.id">
                                                    <div style="margin-top:8px">
                                                        <div style="background:#e5e7eb;border-radius:4px;height:6px;overflow:hidden">
                                                            <div style="height:100%;background:#6366f1;transition:width .3s" :style="'width:'+pbUploadProgress+'%'"></div>
                                                        </div>
                                                        <div style="font-size:11px;color:#6366f1;margin-top:4px;text-align:center" x-text="pbUploadProgress < 100 ? 'در حال آپلود...' : 'آپلود شد ✓'"></div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="selected.content.type !== 'upload'">
                                            <div class="pb-field">
                                                <label class="pb-label" x-text="selected.content.type === 'youtube' ? 'آدرس YouTube' : 'آدرس ویدیو (URL)'"></label>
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
                                                <input type="color" class="pb-color-preview" x-model="selected.content.color">
                                                <input type="text" class="pb-input" x-model="selected.content.color">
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
                                            <div style="text-align:center;font-size:11px;color:#6366f1;font-weight:600;margin-top:4px" x-text="(selected.content.height||40) + 'px'"></div>
                                        </div>
                                        <div class="pb-field" style="background:#f8fafc;border-radius:8px;border:1px dashed #6366f1;overflow:hidden;position:relative">
                                            <div :style="'height:'+(selected.content.height||40)+'px;background:repeating-linear-gradient(45deg,transparent,transparent 4px,rgba(99,102,241,.08) 4px,rgba(99,102,241,.08) 8px);display:flex;align-items:center;justify-content:center'">
                                                <span style="font-size:11px;color:#6366f1;background:rgba(255,255,255,.8);padding:2px 8px;border-radius:4px" x-text="(selected.content.height||40)+'px'"></span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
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

                                        <!-- 1. Container Type -->
                                        <template x-if="selected.layout.containerType !== 'grid' || selected.layout.gridCols == null">
                                            <div class="pb-field">
                                                <label class="pb-label">چیدمان کانتینر</label>
                                                <div class="pb-btn-group">
                                                    <button :class="{active: selected.layout.containerType==='flex'}" @click="selected.layout.containerType='flex'">Flexbox</button>
                                                    <button :class="{active: selected.layout.containerType==='grid'}" @click="selected.layout.containerType='grid'">Grid</button>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="selected.layout.containerType === 'grid' && selected.layout.gridCols != null">
                                            <div class="pb-field">
                                                <label class="pb-label">چیدمان کانتینر</label>
                                                <div style="padding:6px 10px;background:#f1f5f9;border-radius:6px;font-size:12px;color:#6366f1;font-weight:500">⊞ CSS Grid</div>
                                            </div>
                                        </template>

                                        <!-- 2. Stretch Rows -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">ردیف کششی</label>
                                                <label class="pb-toggle" style="display:inline-block">
                                                    <input type="checkbox" x-model="selected.layout.stretchRows">
                                                    <span class="pb-toggle-slider"></span>
                                                </label>
                                            </div>
                                        </div>

                                        <!-- 3. Content Width -->
                                        <div class="pb-field">
                                            <label class="pb-label">عرض محتوا</label>
                                            <select class="pb-input pb-select" x-model="selected.layout.contentWidth">
                                                <option value="full">تمام عرض</option>
                                                <option value="boxed">Boxed</option>
                                            </select>
                                        </div>
                                        <template x-if="selected.layout.contentWidth === 'boxed'">
                                            <div class="pb-field">
                                                <label class="pb-label">حداکثر عرض (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.layout.boxedMaxWidth" min="0">
                                            </div>
                                        </template>

                                        <!-- 4. Width WITH breakpoint switcher -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:4px">
                                                <label class="pb-label" style="margin:0">عرض</label>
                                                <div class="pb-bp-switcher">
                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click="activeBreakpoint='desktop'" title="دسکتاپ">&#128421;</button>
                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click="activeBreakpoint='tablet'" title="تبلت">&#128241;</button>
                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click="activeBreakpoint='mobile'" title="موبایل">&#128242;</button>
                                                </div>
                                            </div>
                                            <div class="pb-unit-input">
                                                <input type="number" class="pb-input"
                                                       :value="getResponsiveField(selected, 'layout.width').value"
                                                       @input="setResponsiveField(selected, 'layout.width', {value: +$event.target.value, unit: getResponsiveField(selected, 'layout.width').unit})"
                                                       min="0">
                                                <select class="pb-input pb-select"
                                                        :value="getResponsiveField(selected, 'layout.width').unit"
                                                        @change="setResponsiveField(selected, 'layout.width', {value: getResponsiveField(selected, 'layout.width').value, unit: $event.target.value})">
                                                    <option>%</option><option>px</option><option>vw</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- 5. Min Height WITH breakpoint switcher -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:4px">
                                                <label class="pb-label" style="margin:0">کمترین ارتفاع</label>
                                                <div class="pb-bp-switcher">
                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click="activeBreakpoint='desktop'" title="دسکتاپ">&#128421;</button>
                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click="activeBreakpoint='tablet'" title="تبلت">&#128241;</button>
                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click="activeBreakpoint='mobile'" title="موبایل">&#128242;</button>
                                                </div>
                                            </div>
                                            <div class="pb-unit-input">
                                                <input type="number" class="pb-input"
                                                       :value="getResponsiveField(selected, 'layout.minHeight').value"
                                                       @input="setResponsiveField(selected, 'layout.minHeight', {value: +$event.target.value, unit: getResponsiveField(selected, 'layout.minHeight').unit})"
                                                       min="0">
                                                <select class="pb-input pb-select"
                                                        :value="getResponsiveField(selected, 'layout.minHeight').unit"
                                                        @change="setResponsiveField(selected, 'layout.minHeight', {value: getResponsiveField(selected, 'layout.minHeight').value, unit: $event.target.value})">
                                                    <option>px</option><option>vh</option>
                                                </select>
                                            </div>
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">برای دستیابی به ارتفاع کامل، از 100vh استفاده کنید.</div>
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
                                                    <div class="pb-btn-group">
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
                                                    <div class="pb-btn-group">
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

                                                <!-- 1. Direction 4-button group -->
                                                <div class="pb-field">
                                                    <label class="pb-label">جهت</label>
                                                    <div class="pb-btn-group">
                                                        <button :class="{active: selected.layout.direction==='row'}" @click="selected.layout.direction='row'" title="ردیف"><i class="fa-solid fa-arrow-right"></i></button>
                                                        <button :class="{active: selected.layout.direction==='column'}" @click="selected.layout.direction='column'" title="ستون"><i class="fa-solid fa-arrow-down"></i></button>
                                                        <button :class="{active: selected.layout.direction==='row-reverse'}" @click="selected.layout.direction='row-reverse'" title="معکوس"><i class="fa-solid fa-arrow-left"></i></button>
                                                        <button :class="{active: selected.layout.direction==='column-reverse'}" @click="selected.layout.direction='column-reverse'" title="ستون معکوس"><i class="fa-solid fa-arrow-up"></i></button>
                                                    </div>
                                                </div>

                                                <!-- 2. Justify -->
                                                <div class="pb-field">
                                                    <label class="pb-label">تراز کردن محتوا</label>
                                                    <div class="pb-btn-group">
                                                        <button :class="{active: selected.layout.justify==='flex-start'}" @click="selected.layout.justify='flex-start'" title="شروع"><i class="fa-solid fa-align-left"></i></button>
                                                        <button :class="{active: selected.layout.justify==='center'}" @click="selected.layout.justify='center'" title="مرکز"><i class="fa-solid fa-align-center"></i></button>
                                                        <button :class="{active: selected.layout.justify==='flex-end'}" @click="selected.layout.justify='flex-end'" title="پایان"><i class="fa-solid fa-align-right"></i></button>
                                                        <button :class="{active: selected.layout.justify==='space-between'}" @click="selected.layout.justify='space-between'" title="فاصله بین"><i class="fa-solid fa-arrows-left-right-to-line"></i></button>
                                                        <button :class="{active: selected.layout.justify==='space-around'}" @click="selected.layout.justify='space-around'" title="فاصله اطراف"><i class="fa-solid fa-table-columns"></i></button>
                                                        <button :class="{active: selected.layout.justify==='space-evenly'}" @click="selected.layout.justify='space-evenly'" title="فاصله یکسان"><i class="fa-solid fa-pause"></i></button>
                                                    </div>
                                                </div>

                                                <!-- 3. Align -->
                                                <div class="pb-field">
                                                    <label class="pb-label">تراز موارد</label>
                                                    <div class="pb-btn-group">
                                                        <button :class="{active: selected.layout.align==='flex-start'}" @click="selected.layout.align='flex-start'" title="شروع"><i class="fa-solid fa-arrows-up-to-line"></i></button>
                                                        <button :class="{active: selected.layout.align==='center'}" @click="selected.layout.align='center'" title="مرکز"><i class="fa-solid fa-compress"></i></button>
                                                        <button :class="{active: selected.layout.align==='flex-end'}" @click="selected.layout.align='flex-end'" title="پایان"><i class="fa-solid fa-arrows-down-to-line"></i></button>
                                                        <button :class="{active: selected.layout.align==='stretch'}" @click="selected.layout.align='stretch'" title="کشش"><i class="fa-solid fa-up-down"></i></button>
                                                    </div>
                                                </div>

                                                <!-- 4. Gap with link toggle and unit -->
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:4px">
                                                        <label class="pb-label" style="margin:0">شکاف‌ها</label>
                                                        <select class="pb-input pb-select" x-model="selected.layout.gap.unit" style="width:64px;font-size:11px">
                                                            <option>px</option><option>em</option><option>rem</option><option>%</option>
                                                        </select>
                                                    </div>
                                                    <div class="pb-row" style="gap:6px">
                                                        <div style="flex:1">
                                                            <label class="pb-label">ردیف</label>
                                                            <input type="number" class="pb-input"
                                                                   x-model.number="selected.layout.gap.row"
                                                                   @input="if(selected.layout.gap.linked) selected.layout.gap.col = +$event.target.value"
                                                                   min="0">
                                                        </div>
                                                        <button style="padding:4px 8px;border:1px solid #e5e7eb;border-radius:6px;cursor:pointer;font-size:14px;flex-shrink:0;align-self:flex-end;margin-bottom:1px;transition:all .15s"
                                                                :style="selected.layout.gap.linked ? 'background:#6366f1;color:#fff;border-color:#6366f1' : 'background:#fff'"
                                                                @click="selected.layout.gap.linked = !selected.layout.gap.linked"
                                                                title="اتصال/جدا کردن">&#128279;</button>
                                                        <div style="flex:1">
                                                            <label class="pb-label">ستون</label>
                                                            <input type="number" class="pb-input"
                                                                   x-model.number="selected.layout.gap.col"
                                                                   @input="if(selected.layout.gap.linked) selected.layout.gap.row = +$event.target.value"
                                                                   min="0">
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- 5. Wrap btn-group -->
                                                <div class="pb-field">
                                                    <label class="pb-label">Wrap</label>
                                                    <div class="pb-btn-group">
                                                        <button :class="{active: selected.layout.wrap === true}" @click="selected.layout.wrap = true" title="Wrap"><i class="fa-solid fa-turn-down"></i></button>
                                                        <button :class="{active: selected.layout.wrap === false}" @click="selected.layout.wrap = false" title="No Wrap"><i class="fa-solid fa-minus"></i></button>
                                                    </div>
                                                </div>

                                                <!-- 6. Flex Columns +/- -->
                                                <div class="pb-field">
                                                    <label class="pb-label">ستون‌ها</label>
                                                    <div class="pb-row" style="gap:6px;align-items:center">
                                                        <button style="width:28px;height:28px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;cursor:pointer;font-size:16px;flex-shrink:0"
                                                                @click="removeFlexColumn()"
                                                                :disabled="selected.children.length === 0">−</button>
                                                        <div class="pb-input" style="text-align:center;flex:1;pointer-events:none" x-text="selected.children.length"></div>
                                                        <button style="width:28px;height:28px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;cursor:pointer;font-size:16px;flex-shrink:0"
                                                                @click="addFlexColumn()"
                                                                :disabled="selected.children.length >= 12">+</button>
                                                    </div>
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
                                <!-- Background -->
                                <div class="pb-accordion-header" @click="toggleSection('background')">
                                    <span>پس‌زمینه</span>
                                    <span x-text="activeSidebarSections.background ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.background">
                                    <div class="pb-accordion-body">

                                        <!-- State Switcher (Part A — file 02) -->
                                        <div class="pb-state-tabs">
                                            <button :class="{active: stateTab.background==='normal'}" @click="stateTab.background='normal'">عادی</button>
                                            <button :class="{active: stateTab.background==='hover'}" @click="stateTab.background='hover'">هاور</button>
                                        </div>

                                        <!-- Background Type — 4 buttons -->
                                        <div class="pb-field">
                                            <label class="pb-label">نوع پس‌زمینه</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: (stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type)==='classic'}"
                                                        @click="stateTab.background==='hover' ? selected.style.backgroundHover.type='classic' : selected.style.background.type='classic'"
                                                        title="کلاسیک" aria-label="کلاسیک"><i class="fa-solid fa-paint-roller" aria-hidden="true"></i></button>
                                                <button :class="{active: (stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type)==='gradient'}"
                                                        @click="stateTab.background==='hover' ? selected.style.backgroundHover.type='gradient' : selected.style.background.type='gradient'"
                                                        title="گرادیان" aria-label="گرادیان"><i class="fa-solid fa-sliders" aria-hidden="true"></i></button>
                                                <button :class="{active: (stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type)==='image'}"
                                                        @click="stateTab.background==='hover' ? selected.style.backgroundHover.type='image' : selected.style.background.type='image'"
                                                        title="تصویر" aria-label="تصویر"><i class="fa-regular fa-image" aria-hidden="true"></i></button>
                                                <button :class="{active: (stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type)==='video'}"
                                                        @click="stateTab.background==='hover' ? selected.style.backgroundHover.type='video' : selected.style.background.type='video'"
                                                        title="ویدیو" aria-label="ویدیو"><i class="fa-solid fa-video" aria-hidden="true"></i></button>
                                            </div>
                                        </div>

                                        <!-- Classic -->
                                        <template x-if="(stateTab.background==='hover' ? selected.style.backgroundHover.type : selected.style.background.type) === 'classic'">
                                            <div class="pb-field">
                                                <label class="pb-label">رنگ</label>
                                                <div class="pb-color-row">
                                                    <input type="color" class="pb-color-preview"
                                                           :value="stateTab.background==='hover' ? selected.style.backgroundHover.color : selected.style.background.color"
                                                           @input="stateTab.background==='hover' ? selected.style.backgroundHover.color=$event.target.value : selected.style.background.color=$event.target.value">
                                                    <input type="text" class="pb-input"
                                                           :value="stateTab.background==='hover' ? selected.style.backgroundHover.color : selected.style.background.color"
                                                           @input="stateTab.background==='hover' ? selected.style.backgroundHover.color=$event.target.value : selected.style.background.color=$event.target.value"
                                                           placeholder="#ffffff">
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
                                                            <input type="color" class="pb-color-preview"
                                                                   :value="stop.color"
                                                                   @input="stop.color=$event.target.value">
                                                            <input type="number" class="pb-input" min="0" max="100" style="width:60px"
                                                                   :value="stop.position"
                                                                   @input="stop.position=+$event.target.value">
                                                            <span style="font-size:11px;color:#6b7280">٪</span>
                                                            <button style="padding:2px 8px;border:1px solid #fca5a5;background:#fff5f5;color:#ef4444;border-radius:4px;cursor:pointer;font-size:12px"
                                                                    :disabled="(stateTab.background==='hover' ? selected.style.backgroundHover.gradient.stops : selected.style.background.gradient.stops).length <= 2"
                                                                    @click="(stateTab.background==='hover' ? selected.style.backgroundHover.gradient.stops : selected.style.background.gradient.stops).splice(idx,1)">✕</button>
                                                        </div>
                                                    </template>
                                                    <button style="width:100%;padding:6px;border:1px dashed #6366f1;background:#f5f3ff;color:#6366f1;border-radius:6px;cursor:pointer;font-size:11px;font-family:inherit;margin-top:2px"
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
                                                <div class="pb-field">
                                                    <label class="pb-label">آدرس تصویر</label>
                                                    <input type="text" class="pb-input"
                                                           :value="stateTab.background==='hover' ? selected.style.backgroundHover.image.src : selected.style.background.image.src"
                                                           @input="stateTab.background==='hover' ? selected.style.backgroundHover.image.src=$event.target.value : selected.style.background.image.src=$event.target.value"
                                                           placeholder="https://...">
                                                </div>
                                                <!-- Live thumbnail preview -->
                                                <template x-if="stateTab.background==='hover' ? selected.style.backgroundHover.image.src : selected.style.background.image.src">
                                                    <div :style="'width:100%;height:80px;border-radius:6px;border:1px solid #e5e7eb;background-image:url(\'' + (stateTab.background===\'hover\' ? selected.style.backgroundHover.image.src : selected.style.background.image.src) + '\');background-size:cover;background-position:center;margin-bottom:8px'"></div>
                                                </template>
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
                                                    <label class="pb-label">آدرس ویدیو (mp4)</label>
                                                    <input type="text" class="pb-input"
                                                           :value="stateTab.background==='hover' ? selected.style.backgroundHover.video.url : selected.style.background.video.url"
                                                           @input="stateTab.background==='hover' ? selected.style.backgroundHover.video.url=$event.target.value : selected.style.background.video.url=$event.target.value"
                                                           placeholder="https://.../video.mp4">
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">تصویر جایگزین</label>
                                                    <input type="text" class="pb-input"
                                                           :value="stateTab.background==='hover' ? selected.style.backgroundHover.video.fallbackImage : selected.style.background.video.fallbackImage"
                                                           @input="stateTab.background==='hover' ? selected.style.backgroundHover.video.fallbackImage=$event.target.value : selected.style.background.video.fallbackImage=$event.target.value"
                                                           placeholder="https://...">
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

                                        <!-- Global background layer (Phase 6.6) — moved here from "طرح کیت":
                                             this color + toggle together ARE a background feature (an extra
                                             reusable-color layer behind the container), so they belong in
                                             Background, not Kit. Same underlying selected.style.globalColors.*
                                             keys as before — no data migration, old saved pages still read
                                             correctly. -->
                                        <div style="border-top:1px solid #f1f5f9;margin-top:12px;padding-top:12px">
                                            <div class="pb-field">
                                                <label class="pb-label">رنگ پس‌زمینه سراسری (Global)</label>
                                                <div class="pb-color-row">
                                                    <input type="color" class="pb-color-preview" x-model="selected.style.globalColors.containerBg">
                                                    <input type="text" class="pb-input" x-model="selected.style.globalColors.containerBg" placeholder="#ffffff">
                                                </div>
                                                <div style="font-size:11px;color:#9ca3af;margin-top:4px">این رنگ به صورت global در کل سایت قابل استفاده است (پیاده‌سازی کامل global colors نیاز به جدول جدا در دیتابیس دارد — این فیلد فقط مقدار را در همین کانتینر ذخیره می‌کند).</div>
                                            </div>
                                            <div class="pb-field">
                                                <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                    <label class="pb-label" style="margin:0">لایه پس‌زمینه اضافه</label>
                                                    <label class="pb-toggle" style="display:inline-block">
                                                        <input type="checkbox" x-model="selected.style.globalColors.useBgLayer">
                                                        <span class="pb-toggle-slider"></span>
                                                    </label>
                                                </div>
                                                <div style="font-size:11px;color:#9ca3af;margin-top:4px">فعال‌سازی یک لایه پس‌زمینه اضافه پشت کانتینر (z-index:-1، همان ابعاد کانتینر، رنگ از رنگ پس‌زمینه سراسری بالا)</div>
                                            </div>
                                        </div>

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
                                                <div class="pb-field">
                                                    <label class="pb-label">نوع روکش</label>
                                                    <div class="pb-btn-group">
                                                        <button :class="{active: (stateTab.overlay==='hover' ? selected.style.overlayHover.type : selected.style.overlay.type)==='color'}"
                                                                @click="stateTab.overlay==='hover' ? selected.style.overlayHover.type='color' : selected.style.overlay.type='color'">رنگ</button>
                                                        <button :class="{active: (stateTab.overlay==='hover' ? selected.style.overlayHover.type : selected.style.overlay.type)==='gradient'}"
                                                                @click="stateTab.overlay==='hover' ? selected.style.overlayHover.type='gradient' : selected.style.overlay.type='gradient'">گرادیان</button>
                                                    </div>
                                                </div>
                                                <!-- Color -->
                                                <template x-if="(stateTab.overlay==='hover' ? selected.style.overlayHover.type : selected.style.overlay.type) === 'color'">
                                                    <div class="pb-field">
                                                        <label class="pb-label">رنگ</label>
                                                        <div class="pb-color-row">
                                                            <input type="color" class="pb-color-preview"
                                                                   :value="stateTab.overlay==='hover' ? selected.style.overlayHover.color : selected.style.overlay.color"
                                                                   @input="stateTab.overlay==='hover' ? selected.style.overlayHover.color=$event.target.value : selected.style.overlay.color=$event.target.value">
                                                            <input type="text" class="pb-input"
                                                                   :value="stateTab.overlay==='hover' ? selected.style.overlayHover.color : selected.style.overlay.color"
                                                                   @input="stateTab.overlay==='hover' ? selected.style.overlayHover.color=$event.target.value : selected.style.overlay.color=$event.target.value">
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
                                                                <input type="color" class="pb-color-preview"
                                                                       :value="stop.color"
                                                                       @input="stop.color=$event.target.value">
                                                                <input type="number" class="pb-input" min="0" max="100" style="width:60px"
                                                                       :value="stop.position"
                                                                       @input="stop.position=+$event.target.value">
                                                                <span style="font-size:11px;color:#6b7280">٪</span>
                                                                <button style="padding:2px 8px;border:1px solid #fca5a5;background:#fff5f5;color:#ef4444;border-radius:4px;cursor:pointer;font-size:12px"
                                                                        :disabled="(stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.stops : selected.style.overlay.gradient.stops).length <= 2"
                                                                        @click="(stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.stops : selected.style.overlay.gradient.stops).splice(idx,1)">✕</button>
                                                            </div>
                                                        </template>
                                                        <button style="width:100%;padding:6px;border:1px dashed #6366f1;background:#f5f3ff;color:#6366f1;border-radius:6px;cursor:pointer;font-size:11px;font-family:inherit;margin-top:2px"
                                                                @click="(stateTab.overlay==='hover' ? selected.style.overlayHover.gradient.stops : selected.style.overlay.gradient.stops).push({color:'#000000',position:50})">
                                                            + افزودن رنگ
                                                        </button>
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
                                            <label class="pb-label">نوع حاشیه</label>
                                            <select class="pb-input pb-select"
                                                    :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).type"
                                                    @change="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).type=$event.target.value">
                                                <option value="none">بدون حاشیه</option>
                                                <option value="solid">توپر</option>
                                                <option value="dashed">خط‌چین</option>
                                                <option value="dotted">نقطه‌چین</option>
                                                <option value="double">دوخطی</option>
                                                <option value="groove">شیاردار</option>
                                                <option value="ridge">برجسته</option>
                                            </select>
                                        </div>

                                        <!-- Color + Width (when type !== none) -->
                                        <template x-if="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).type !== 'none'">
                                            <div>
                                                <div class="pb-field">
                                                    <label class="pb-label">رنگ حاشیه</label>
                                                    <div class="pb-color-row">
                                                        <input type="color" class="pb-color-preview"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).color"
                                                               @input="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).color=$event.target.value">
                                                        <input type="text" class="pb-input"
                                                               :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).color"
                                                               @input="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).color=$event.target.value">
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:4px">
                                                        <label class="pb-label" style="margin:0">ضخامت</label>
                                                        <button class="pb-link-btn" :class="{ active: (stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked }"
                                                                @click="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked = !(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked"
                                                                :title="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked)"
                                                                :aria-label="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked)">
                                                            <i :class="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).width.linked ? 'fa-solid fa-link' : 'fa-solid fa-link-slash'" aria-hidden="true"></i>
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
                                            <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:4px">
                                                <label class="pb-label" style="margin:0">انحنای حاشیه</label>
                                                <div class="pb-row" style="gap:4px">
                                                    <select class="pb-input pb-select" style="width:56px;font-size:11px"
                                                            :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.unit"
                                                            @change="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.unit=$event.target.value">
                                                        <option value="px">px</option>
                                                        <option value="%">%</option>
                                                    </select>
                                                    <button class="pb-link-btn" :class="{ active: (stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked }"
                                                            @click="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked = !(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked"
                                                            :title="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked)"
                                                            :aria-label="linkTooltip((stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked)">
                                                        <i :class="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.linked ? 'fa-solid fa-link' : 'fa-solid fa-link-slash'" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="pb-4-grid">
                                                <input type="number" class="pb-input" min="0"
                                                       :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.tl"
                                                       @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.tl=+$event.target.value; if(b.radius.linked){b.radius.tr=b.radius.tl;b.radius.br=b.radius.tl;b.radius.bl=b.radius.tl;}">
                                                <input type="number" class="pb-input" min="0"
                                                       :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.tr"
                                                       @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.tr=+$event.target.value; if(b.radius.linked){b.radius.tl=b.radius.tr;b.radius.br=b.radius.tr;b.radius.bl=b.radius.tr;}">
                                                <input type="number" class="pb-input" min="0"
                                                       :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.br"
                                                       @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.br=+$event.target.value; if(b.radius.linked){b.radius.tl=b.radius.br;b.radius.tr=b.radius.br;b.radius.bl=b.radius.br;}">
                                                <input type="number" class="pb-input" min="0"
                                                       :value="(stateTab.border==='hover' ? selected.style.borderHover : selected.style.border).radius.bl"
                                                       @input="const b=stateTab.border==='hover'?selected.style.borderHover:selected.style.border; b.radius.bl=+$event.target.value; if(b.radius.linked){b.radius.tl=b.radius.bl;b.radius.tr=b.radius.bl;b.radius.br=b.radius.bl;}">
                                            </div>
                                            <div class="pb-4-grid-labels"><span>بالا‌راست</span><span>بالا‌چپ</span><span>پایین‌راست</span><span>پایین‌چپ</span></div>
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
                                                            <input type="color" class="pb-color-preview"
                                                                   :value="stateTab.shadow==='hover' ? selected.style.shadowHover.color : selected.style.shadow.color"
                                                                   @input="stateTab.shadow==='hover' ? selected.style.shadowHover.color=$event.target.value : selected.style.shadow.color=$event.target.value">
                                                            <input type="text" class="pb-input" placeholder="rgba(0,0,0,0.1)"
                                                                   :value="stateTab.shadow==='hover' ? selected.style.shadowHover.color : selected.style.shadow.color"
                                                                   @input="stateTab.shadow==='hover' ? selected.style.shadowHover.color=$event.target.value : selected.style.shadow.color=$event.target.value">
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
                                        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:6px;margin-bottom:10px">
                                            <template x-for="shapeKey in getShapeDividerKeys()" :key="shapeKey">
                                                <button :style="selected.style.shapeDividers[dividerTab].type===shapeKey ? 'border-color:#6366f1;background:#f5f3ff' : 'border-color:#e5e7eb;background:#fff'"
                                                        style="padding:6px;border:2px solid;border-radius:6px;cursor:pointer;text-align:center;font-family:inherit"
                                                        @click="selected.style.shapeDividers[dividerTab].type = (selected.style.shapeDividers[dividerTab].type===shapeKey ? 'none' : shapeKey)">
                                                    <div x-text="shapeKey === 'none' ? 'هیچکدام' : shapeKey" style="font-size:9px;color:#6b7280;margin-bottom:4px;font-family:monospace;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"></div>
                                                    <template x-if="shapeKey !== 'none'">
                                                        <svg viewBox="0 0 1000 100" preserveAspectRatio="none" style="width:100%;height:28px;display:block"
                                                             :style="'fill:' + (selected.style.shapeDividers[dividerTab].type===shapeKey ? '#6366f1' : '#94a3b8')">
                                                            <path :d="getShapePath(shapeKey)"></path>
                                                        </svg>
                                                    </template>
                                                    <template x-if="shapeKey === 'none'">
                                                        <div style="width:100%;height:28px;display:flex;align-items:center;justify-content:center;font-size:11px;color:#94a3b8">—</div>
                                                    </template>
                                                </button>
                                            </template>
                                        </div>
                                        <!-- Controls when type !== none -->
                                        <template x-if="selected.style.shapeDividers[dividerTab].type !== 'none'">
                                            <div>
                                                <div class="pb-field">
                                                    <label class="pb-label">رنگ</label>
                                                    <div class="pb-color-row">
                                                        <input type="color" class="pb-color-preview"
                                                               :value="selected.style.shapeDividers[dividerTab].color"
                                                               @input="selected.style.shapeDividers[dividerTab].color=$event.target.value">
                                                        <input type="text" class="pb-input"
                                                               :value="selected.style.shapeDividers[dividerTab].color"
                                                               @input="selected.style.shapeDividers[dividerTab].color=$event.target.value">
                                                    </div>
                                                </div>
                                                <div class="pb-row">
                                                    <div style="flex:1">
                                                        <label class="pb-label">عرض (%)</label>
                                                        <input type="number" class="pb-input" min="100" max="300"
                                                               :value="selected.style.shapeDividers[dividerTab].width"
                                                               @input="selected.style.shapeDividers[dividerTab].width=+$event.target.value">
                                                    </div>
                                                    <div style="flex:1">
                                                        <label class="pb-label">ارتفاع (px)</label>
                                                        <input type="number" class="pb-input" min="0"
                                                               :value="selected.style.shapeDividers[dividerTab].height"
                                                               @input="selected.style.shapeDividers[dividerTab].height=+$event.target.value">
                                                    </div>
                                                </div>
                                                <div class="pb-field" style="margin-top:8px">
                                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                                        <label class="pb-label" style="margin:0">وارون افقی</label>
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
                                    <span>طرح کیت</span>
                                    <span x-text="activeSidebarSections.kit ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.kit">
                                    <div class="pb-accordion-body">
                                        <!-- Phase 6.6: the container-background color + its "extra layer"
                                             toggle moved to the "پس‌زمینه" (Background) accordion above — they
                                             ARE a background feature, not a "kit" one. Link color stays here:
                                             it's a genuine reusable/consistency color, not background-related. -->
                                        <div class="pb-field">
                                            <label class="pb-label">رنگ لینک‌ها</label>
                                            <div class="pb-color-row">
                                                <input type="color" class="pb-color-preview" x-model="selected.style.globalColors.linkColor">
                                                <input type="text" class="pb-input" x-model="selected.style.globalColors.linkColor" placeholder="#6366f1">
                                            </div>
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">این رنگ روی تمام تگ‌های &lt;a&gt; داخل این کانتینر اعمال می‌شود.</div>
                                        </div>
                                    </div>
                                </template>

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
                                            <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
                                                <label class="pb-label" style="margin:0">حاشیه خارجی (Margin)</label>
                                                <div class="pb-bp-switcher">
                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click="activeBreakpoint='desktop'" title="دسکتاپ">&#128421;</button>
                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click="activeBreakpoint='tablet'" title="تبلت">&#128241;</button>
                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click="activeBreakpoint='mobile'" title="موبایل">&#128242;</button>
                                                </div>
                                            </div>
                                            <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
                                                <select class="pb-input pb-select" style="width:64px;font-size:11px"
                                                        :value="getResponsiveField(selected, 'advanced.margin').unit"
                                                        @change="setResponsiveField(selected, 'advanced.margin', {...getResponsiveField(selected, 'advanced.margin'), unit: $event.target.value})">
                                                    <option>px</option><option>em</option><option>rem</option><option>%</option>
                                                </select>
                                                <button class="pb-link-btn" :class="{ active: getResponsiveField(selected, 'advanced.margin').linked }"
                                                        @click="setResponsiveField(selected, 'advanced.margin', {...getResponsiveField(selected, 'advanced.margin'), linked: !getResponsiveField(selected, 'advanced.margin').linked})"
                                                        :title="linkTooltip(getResponsiveField(selected, 'advanced.margin').linked)"
                                                        :aria-label="linkTooltip(getResponsiveField(selected, 'advanced.margin').linked)">
                                                    <i :class="getResponsiveField(selected, 'advanced.margin').linked ? 'fa-solid fa-link' : 'fa-solid fa-link-slash'" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <div class="pb-4-grid">
                                                <input type="number" class="pb-input" :placeholder="dimPlaceholder('margin','top')" :value="getResponsiveField(selected,'advanced.margin').top" @input="updateSpacingField(selected,'advanced.margin','top',$event.target.value)">
                                                <input type="number" class="pb-input" :placeholder="dimPlaceholder('margin','right')" :value="getResponsiveField(selected,'advanced.margin').right" @input="updateSpacingField(selected,'advanced.margin','right',$event.target.value)">
                                                <input type="number" class="pb-input" :placeholder="dimPlaceholder('margin','bottom')" :value="getResponsiveField(selected,'advanced.margin').bottom" @input="updateSpacingField(selected,'advanced.margin','bottom',$event.target.value)">
                                                <input type="number" class="pb-input" :placeholder="dimPlaceholder('margin','left')" :value="getResponsiveField(selected,'advanced.margin').left" @input="updateSpacingField(selected,'advanced.margin','left',$event.target.value)">
                                            </div>
                                            <div class="pb-4-grid-labels"><span>بالا</span><span>راست</span><span>پایین</span><span>چپ</span></div>
                                        </div>

                                        <!-- 2. Padding with breakpoint switcher (same restructure as Margin above) -->
                                        <div class="pb-field">
                                            <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
                                                <label class="pb-label" style="margin:0">فاصله داخلی (Padding)</label>
                                                <div class="pb-bp-switcher">
                                                    <button :class="{active: activeBreakpoint==='desktop'}" @click="activeBreakpoint='desktop'" title="دسکتاپ">&#128421;</button>
                                                    <button :class="{active: activeBreakpoint==='tablet'}" @click="activeBreakpoint='tablet'" title="تبلت">&#128241;</button>
                                                    <button :class="{active: activeBreakpoint==='mobile'}" @click="activeBreakpoint='mobile'" title="موبایل">&#128242;</button>
                                                </div>
                                            </div>
                                            <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
                                                <select class="pb-input pb-select" style="width:64px;font-size:11px"
                                                        :value="getResponsiveField(selected, 'advanced.padding').unit"
                                                        @change="setResponsiveField(selected, 'advanced.padding', {...getResponsiveField(selected, 'advanced.padding'), unit: $event.target.value})">
                                                    <option>px</option><option>em</option><option>rem</option><option>%</option>
                                                </select>
                                                <button class="pb-link-btn" :class="{ active: getResponsiveField(selected, 'advanced.padding').linked }"
                                                        @click="setResponsiveField(selected, 'advanced.padding', {...getResponsiveField(selected, 'advanced.padding'), linked: !getResponsiveField(selected, 'advanced.padding').linked})"
                                                        :title="linkTooltip(getResponsiveField(selected, 'advanced.padding').linked)"
                                                        :aria-label="linkTooltip(getResponsiveField(selected, 'advanced.padding').linked)">
                                                    <i :class="getResponsiveField(selected, 'advanced.padding').linked ? 'fa-solid fa-link' : 'fa-solid fa-link-slash'" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <div class="pb-4-grid">
                                                <input type="number" class="pb-input" min="0" :placeholder="dimPlaceholder('padding','top')" :value="getResponsiveField(selected,'advanced.padding').top" @input="updateSpacingField(selected,'advanced.padding','top',$event.target.value)">
                                                <input type="number" class="pb-input" min="0" :placeholder="dimPlaceholder('padding','right')" :value="getResponsiveField(selected,'advanced.padding').right" @input="updateSpacingField(selected,'advanced.padding','right',$event.target.value)">
                                                <input type="number" class="pb-input" min="0" :placeholder="dimPlaceholder('padding','bottom')" :value="getResponsiveField(selected,'advanced.padding').bottom" @input="updateSpacingField(selected,'advanced.padding','bottom',$event.target.value)">
                                                <input type="number" class="pb-input" min="0" :placeholder="dimPlaceholder('padding','left')" :value="getResponsiveField(selected,'advanced.padding').left" @input="updateSpacingField(selected,'advanced.padding','left',$event.target.value)">
                                            </div>
                                            <div class="pb-4-grid-labels"><span>بالا</span><span>راست</span><span>پایین</span><span>چپ</span></div>
                                        </div>

                                        <!-- 3. Align Self -->
                                        <div class="pb-field">
                                            <label class="pb-label">Align Self</label>
                                            <select class="pb-input pb-select" x-model="selected.advanced.alignSelf">
                                                <option value="auto">خودکار (auto)</option>
                                                <option value="flex-start">شروع (flex-start)</option>
                                                <option value="center">مرکز (center)</option>
                                                <option value="flex-end">پایان (flex-end)</option>
                                                <option value="stretch">کشش (stretch)</option>
                                            </select>
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">این کنترل فقط روی این المان تاثیر می‌گذارد.</div>
                                        </div>

                                        <!-- 4. Order -->
                                        <div class="pb-field">
                                            <label class="pb-label">ترتیب (Order)</label>
                                            <input type="number" class="pb-input" x-model.number="selected.advanced.order">
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">ترتیب نمایش این المان نسبت به سایر فرزندان (flex order).</div>
                                        </div>

                                        <!-- 5. Flex Size -->
                                        <div class="pb-field">
                                            <label class="pb-label">اندازه (Flex Size)</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: selected.advanced.flexSize==='default'}" @click="selected.advanced.flexSize='default'">پیش‌فرض</button>
                                                <button :class="{active: selected.advanced.flexSize==='grow'}" @click="selected.advanced.flexSize='grow'">رشد</button>
                                                <button :class="{active: selected.advanced.flexSize==='shrink'}" @click="selected.advanced.flexSize='shrink'">کوچک</button>
                                                <button :class="{active: selected.advanced.flexSize==='none'}" @click="selected.advanced.flexSize='none'">ممنوع</button>
                                                <button :class="{active: selected.advanced.flexSize==='custom'}" @click="selected.advanced.flexSize='custom'">دلخواه</button>
                                            </div>
                                        </div>
                                        <template x-if="selected.advanced.flexSize === 'custom'">
                                            <div class="pb-row" style="margin-bottom:12px">
                                                <div style="flex:1"><label class="pb-label">Grow</label><input type="number" class="pb-input" x-model.number="selected.advanced.flexCustom.grow" min="0"></div>
                                                <div style="flex:1"><label class="pb-label">Shrink</label><input type="number" class="pb-input" x-model.number="selected.advanced.flexCustom.shrink" min="0"></div>
                                                <div style="flex:1"><label class="pb-label">Basis</label><input type="text" class="pb-input" x-model="selected.advanced.flexCustom.basis" placeholder="auto"></div>
                                            </div>
                                        </template>

                                        <!-- 6. Position -->
                                        <div class="pb-field">
                                            <label class="pb-label">جایگاه (Position)</label>
                                            <select class="pb-input pb-select" x-model="selected.advanced.position">
                                                <option value="default">پیش‌فرض</option>
                                                <option value="absolute">Absolute</option>
                                                <option value="fixed">Fixed</option>
                                                <option value="sticky">Sticky</option>
                                            </select>
                                        </div>
                                        <template x-if="selected.advanced.position === 'sticky'">
                                            <div class="pb-field">
                                                <label class="pb-label">فاصله چسبیدن (px)</label>
                                                <input type="number" class="pb-input" x-model.number="selected.advanced.stickyOffset" min="0">
                                            </div>
                                        </template>

                                        <!-- 7. Z-Index -->
                                        <div class="pb-field">
                                            <label class="pb-label">ایندکس Z (Z-Index)</label>
                                            <input type="number" class="pb-input" x-model.number="selected.advanced.zIndex">
                                        </div>

                                        <!-- 8. CSS ID -->
                                        <div class="pb-field">
                                            <label class="pb-label">شناسه CSS (CSS ID)</label>
                                            <input type="text" class="pb-input" x-model="selected.advanced.cssId" placeholder="my-section">
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">فقط حروف انگلیسی، اعداد، خط تیره و زیرخط — بدون فاصله.</div>
                                        </div>

                                        <!-- 9. CSS Classes -->
                                        <div class="pb-field">
                                            <label class="pb-label">کلاس‌های CSS</label>
                                            <input type="text" class="pb-input" x-model="selected.advanced.cssClass" placeholder="class-one class-two">
                                        </div>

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
                                                          style="resize:vertical;font-family:monospace;font-size:11px"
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
                                </template>

                                <div class="pb-accordion-header" @click="toggleSection('transform')">
                                    <span>تبدیل (Transform)</span>
                                    <span x-text="activeSidebarSections.transform ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.transform">
                                    <div class="pb-accordion-body pb-compact-body">
                                        <!-- Warning note -->
                                        <div style="background:#fef3c7;border:1px solid #f59e0b;border-radius:6px;padding:8px 10px;font-size:11px;color:#92400e;margin-bottom:10px">⚠ استفاده از Transform روی کانتینرهای Sticky یا Fixed می‌تواند نتایج غیرمنتظره ایجاد کند.</div>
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
                                                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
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
                                                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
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
                                                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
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
                                                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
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
                                            <span :style="'width:10px;height:10px;border-radius:50%;display:inline-block;background:' + (activeBreakpoint==='desktop' ? '#6366f1' : '#d1d5db')"></span><span>دسکتاپ</span>
                                            <span :style="'width:10px;height:10px;border-radius:50%;display:inline-block;background:' + (activeBreakpoint==='tablet' ? '#6366f1' : '#d1d5db')"></span><span>تبلت</span>
                                            <span :style="'width:10px;height:10px;border-radius:50%;display:inline-block;background:' + (activeBreakpoint==='mobile' ? '#6366f1' : '#d1d5db')"></span><span>موبایل</span>
                                        </div>
                                    </div>
                                </template>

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
                                        <textarea class="pb-input" rows="5"
                                                  style="resize:vertical;font-family:monospace;font-size:11px"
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

                                <!-- ── موشن افکت (file 05) ── -->
                                <div class="pb-accordion-header" @click="toggleSection('motion')">
                                    <span>موشن افکت</span>
                                    <span x-text="activeSidebarSections.motion ? '▲' : '▼'"></span>
                                </div>
                                <template x-if="activeSidebarSections.motion">
                                    <div class="pb-accordion-body">

                                        <!-- 1. Scroll Parallax -->
                                        <div class="pb-field">
                                            <label class="pb-label" style="font-weight:600;color:#374151">افکت‌های اسکرول</label>
                                            <div class="pb-field pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">فعال</label>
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
                                            <label class="pb-label" style="font-weight:600;color:#374151">افکت‌های ماوس</label>
                                            <div class="pb-field pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">فعال</label>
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
                                            <label class="pb-label" style="font-weight:600;color:#374151">چسبان</label>
                                            <div class="pb-btn-group">
                                                <button :class="{active: selected.advanced.motionEffects.sticky==='none'}"   @click="selected.advanced.motionEffects.sticky='none'">هیچ‌کدام</button>
                                                <button :class="{active: selected.advanced.motionEffects.sticky==='top'}"    @click="selected.advanced.motionEffects.sticky='top'">بالا</button>
                                                <button :class="{active: selected.advanced.motionEffects.sticky==='bottom'}" @click="selected.advanced.motionEffects.sticky='bottom'">پایین</button>
                                            </div>
                                            <div style="font-size:11px;color:#9ca3af;margin-top:4px">از 'جایگاه: Sticky' در بخش طرح‌بندی پیشرفته (فایل ۰۴) برای موقعیت دقیق‌تر استفاده کنید — این گزینه یک میانبر سریع است.</div>
                                        </div>

                                        <!-- 4. Entrance Animation -->
                                        <div class="pb-field" style="border-top:1px solid #f1f5f9;padding-top:8px">
                                            <label class="pb-label" style="font-weight:600;color:#374151">انیمیشن ورود</label>
                                            <div class="pb-field">
                                                <label class="pb-label">نوع انیمیشن</label>
                                                <select class="pb-input pb-select" x-model="selected.advanced.motionEffects.entrance.animation">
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
                                            <template x-if="selected.advanced.motionEffects.entrance.animation !== 'none'">
                                                <div class="pb-row" style="gap:8px">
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
                                            <label class="pb-label" style="font-weight:600;color:#374151">افکت بلوک آشکار</label>
                                            <div class="pb-field pb-row" style="justify-content:space-between;align-items:center">
                                                <label class="pb-label" style="margin:0">فعال</label>
                                                <label class="pb-toggle"><input type="checkbox" x-model="selected.advanced.blockReveal.enabled"><span class="pb-toggle-slider"></span></label>
                                            </div>
                                            <template x-if="selected.advanced.blockReveal.enabled">
                                                <div>
                                                    <div class="pb-field">
                                                        <label class="pb-label">نوع</label>
                                                        <select class="pb-input pb-select" x-model="selected.advanced.blockReveal.type">
                                                            <option value="reveal-left">از چپ</option>
                                                            <option value="reveal-right">از راست</option>
                                                            <option value="reveal-top">از بالا</option>
                                                            <option value="reveal-bottom">از پایین</option>
                                                        </select>
                                                    </div>
                                                    <div class="pb-field">
                                                        <label class="pb-label">رنگ</label>
                                                        <div class="pb-color-row">
                                                            <input type="color" class="pb-color-preview" x-model="selected.advanced.blockReveal.color">
                                                            <input type="text" class="pb-input" x-model="selected.advanced.blockReveal.color">
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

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
                                                    <label class="pb-label">تراکم (<span x-text="selected.advanced.particles.density"></span>)</label>
                                                    <input type="range" style="width:100%" x-model.number="selected.advanced.particles.density" min="20" max="200" step="1">
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">رنگ ذرات</label>
                                                    <div class="pb-color-row">
                                                        <input type="color" class="pb-color-preview" x-model="selected.advanced.particles.color">
                                                        <input type="text" class="pb-input" x-model="selected.advanced.particles.color">
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">سرعت (<span x-text="selected.advanced.particles.speed"></span>)</label>
                                                    <input type="range" style="width:100%" x-model.number="selected.advanced.particles.speed" min="0.5" max="5" step="0.5">
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">شفافیت (<span x-text="selected.advanced.particles.opacity"></span>)</label>
                                                    <input type="range" style="width:100%" x-model.number="selected.advanced.particles.opacity" min="0.1" max="1" step="0.05">
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">اندازه ذرات (px)</label>
                                                    <div class="pb-row" style="gap:6px">
                                                        <div style="flex:1">
                                                            <label class="pb-label" style="font-size:10px">حداقل</label>
                                                            <input type="number" class="pb-input" min="1" max="50" step="1" x-model.number="selected.advanced.particles.sizeMin">
                                                        </div>
                                                        <div style="flex:1">
                                                            <label class="pb-label" style="font-size:10px">حداکثر</label>
                                                            <input type="number" class="pb-input" min="1" max="50" step="1" x-model.number="selected.advanced.particles.sizeMax">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="pb-field">
                                                    <label class="pb-label">شکل ذرات</label>
                                                    <select class="pb-input pb-select" x-model="selected.advanced.particles.shape">
                                                        <option value="circle">دایره</option>
                                                        <option value="square">مربع</option>
                                                        <option value="triangle">مثلث</option>
                                                        <option value="star">ستاره</option>
                                                        <option value="polygon">چندضلعی</option>
                                                        <option value="line">خط</option>
                                                    </select>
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

    <!-- CONTAINER CHOOSER (Phase 1 — single-instance, dismissible, zero-artifact) -->
    <div class="pb-container-chooser-backdrop" x-show="chooser.open" @click="closeContainerChooser()" x-cloak></div>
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
            <button class="pb-chooser-back" @click="closeContainerChooser()" title="{{ __('builder.back') }}" aria-label="{{ __('builder.back') }}">
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </button>
            <div class="pb-chooser-title">{{ __('builder.choose_structure') }}</div>
            <button class="pb-chooser-close" @click="closeContainerChooser()" title="{{ __('builder.close') }}" aria-label="{{ __('builder.close') }}">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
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
            <span class="pb-context-menu-label"><i class="fa-solid fa-pen" aria-hidden="true"></i>ویرایش کانتینر</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item" @click="ctxDuplicateContainer()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-clone" aria-hidden="true"></i>تکثیر</span>
            <span class="pb-context-menu-shortcut">Ctrl+D</span>
        </div>
        <div class="pb-context-menu-item" @click="ctxAddSiblingContainer()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-plus" aria-hidden="true"></i>افزودن کانتینر جدید</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item" @click="ctxCopyContainer()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-copy" aria-hidden="true"></i>کپی</span>
            <span class="pb-context-menu-shortcut">Ctrl+C</span>
        </div>
        <div class="pb-context-menu-item" :class="{ 'disabled': !_clipboard }" @click="ctxPasteContainer()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-paste" aria-hidden="true"></i>چسباندن</span>
            <span class="pb-context-menu-shortcut">Ctrl+V</span>
        </div>
        <div class="pb-context-menu-item" :class="{ 'disabled': !_clipboard }" @click="ctxPasteStyle()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-brush" aria-hidden="true"></i>چسباندن استایل</span>
            <span class="pb-context-menu-shortcut">Ctrl+Shift+V</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item" @click="ctxReopenStructure()">
            <span class="pb-context-menu-label"><i class="fa-solid fa-table-cells" aria-hidden="true"></i>ساختار</span>
        </div>
        <div class="pb-context-menu-separator"></div>
        <div class="pb-context-menu-item danger" @click="ctxDeleteContainer()">
            <span class="pb-context-menu-label"><i class="fa-regular fa-trash-can" aria-hidden="true"></i>حذف</span>
            <span class="pb-context-menu-shortcut">⌫</span>
        </div>
    </div>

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
    document.getElementById('pb-panel-elements').style.display = tab === 'elements' ? 'flex' : 'none';
    document.getElementById('pb-panel-edit').style.display    = tab === 'edit'     ? 'flex' : 'none';
    document.getElementById('pb-tab-elements').classList.toggle('active', tab === 'elements');
    document.getElementById('pb-tab-edit').classList.toggle('active', tab === 'edit');
}
window.pbOpenEditTab = function() {
    pbSwitchTab('edit');
};
</script>
</body>
</html>
