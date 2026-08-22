{{-- Recursive partial: renders one container/grid node and its descendants --}}
@php
    $maxDepth = config('builder.max_nesting_depth', 10);
    $n = $nodeVar;
    $parentN = $parentNodeVar ?? null;
    $childVar = 'n' . $depth;
    $childIdxVar = $childVar . 'Idx';
@endphp

<div class="pb-container-wrapper {{ $depth === 0 ? 'pb-depth-0' : 'pb-depth-n' }}"
     :class="{ 'pb-selected': selected && selected.id === {{ $n }}.id, 'pb-empty-self': {{ $n }}.children.length === 0, 'pb-has-children': {{ $n }}.children.some(c => c.type === 'container'), 'pb-stretched': {{ $n }}.layout.stretchRows && {{ $depth }} === 0, 'pb-hide-desktop': {{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideDesktop, 'pb-hide-tablet': {{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideTablet, 'pb-hide-mobile': {{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideMobile }"
     :data-container-id="{{ $n }}.id"
     :data-node-id="{{ $n }}.id"
     {{-- depth>0: sizing lives on the real x-for item wrapper below (childWrapperStyle) —
          this just fills it, so the width/flex-basis math isn't applied twice. --}}
     :style="{{ $depth }} > 0 ? 'width:100%;height:100%' : containerWrapperStyle({{ $n }}, {{ $parentN ?: 'null' }})"
     @click.stop="selectContainer({{ $n }}.id)"
     @contextmenu.stop.prevent="openContextMenu($event, {{ $n }}.id)">

    {{-- Chip: mother (depth-0) containers only — DOM order + / ::: / ×, and
         .pb-container-overlay has direction:ltr so that DOM order IS the
         visual left-to-right order (not reversed by the page's RTL). --}}
    @if($depth === 0)
    <!-- Overlay bar (minimal chip: + add-before, ::: edit/drag, × delete —
         no label, same #64748b color regardless of depth) -->
    <div class="pb-container-overlay">
        <div class="pb-overlay-actions">
            <button class="pb-overlay-btn" @click.stop="openBeforeCanvas({{ $n }}.id)" title="افزودن کانتینر قبل"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
        </div>
        <div class="pb-overlay-sep"></div>
        {{-- Settings handle — click selects + opens the settings panel; it
             also doubles as the SortableJS drag handle (cursor:move, not
             pointer). --}}
        <div class="pb-handle-chip pb-drag-handle"
             role="button" tabindex="0"
             @click.stop="openHandleSettings({{ $n }}.id)"
             @keydown.enter.stop="openHandleSettings({{ $n }}.id)"
             @keydown.space.stop.prevent="openHandleSettings({{ $n }}.id)"
             :title="'ویرایش ' + handleLabel({{ $n }}, {{ $depth }})"
             :aria-label="'ویرایش ' + handleLabel({{ $n }}, {{ $depth }})">
            <i class="fa-solid fa-up-down-left-right" aria-hidden="true"></i>
        </div>
        <div class="pb-overlay-sep"></div>
        <div class="pb-overlay-actions">
            <button class="pb-overlay-btn pb-overlay-danger" @click.stop="deleteContainer({{ $n }}.id)" title="حذف">&#10005;</button>
        </div>
        <template x-if="widgetPickerFor === {{ $n }}.id">
            <div class="pb-widget-picker" @click.stop style="max-height:220px;overflow-y:auto;display:flex;flex-wrap:wrap;gap:4px;padding:8px;background:#1e293b;border-radius:8px">
                <button @click="addWidget({{ $n }}.id, 'heading')">H عنوان</button>
                <button @click="addWidget({{ $n }}.id, 'text')">&#182; متن</button>
                <button @click="addWidget({{ $n }}.id, 'richtext')">&#9998; ویرایشگر</button>
                <button @click="addWidget({{ $n }}.id, 'html')">&#60;/&#62; HTML</button>
                <button @click="addWidget({{ $n }}.id, 'button')">&#9654; دکمه</button>
                <button @click="addWidget({{ $n }}.id, 'image')">&#128247; تصویر</button>
                <button @click="addWidget({{ $n }}.id, 'video')">&#127909; ویدیو</button>
                <button @click="addWidget({{ $n }}.id, 'divider')">&#8212; جداکننده</button>
                <button @click="addWidget({{ $n }}.id, 'spacer')">&#8597; فاصله</button>
                <button @click="addWidget({{ $n }}.id, 'icon')">&#9733; آیکون</button>
                <button @click="addWidget({{ $n }}.id, 'alert')">&#9888; هشدار</button>
                <button @click="addWidget({{ $n }}.id, 'star-rating')">&#11088; ستاره</button>
                <button @click="addWidget({{ $n }}.id, 'counter')">123 شمارنده</button>
                <button @click="addWidget({{ $n }}.id, 'audio')">&#9835; صدا</button>
                <button @click="addWidget({{ $n }}.id, 'image-box')">&#128444; جعبه تصویر</button>
                <button @click="addWidget({{ $n }}.id, 'icon-box')">&#128640; جعبه آیکون</button>
                <button @click="addWidget({{ $n }}.id, 'icon-list')">&#10003; لیست</button>
                <button @click="addWidget({{ $n }}.id, 'progress-bar')">&#9646; پیشرفت</button>
                <button @click="addWidget({{ $n }}.id, 'testimonial')">" نظر</button>
                <button @click="addWidget({{ $n }}.id, 'social-icons')">&#128279; سوشال</button>
                <button @click="addWidget({{ $n }}.id, 'google-map')">&#128205; نقشه</button>
                <button @click="addWidget({{ $n }}.id, 'tabs')">&#128193; تب</button>
                <button @click="addWidget({{ $n }}.id, 'accordion')">&#9776; آکاردئون</button>
                <button @click="addWidget({{ $n }}.id, 'countdown')">&#8987; شمارش</button>
                <button @click="addWidget({{ $n }}.id, 'image-gallery')">&#128444; گالری</button>
                <button @click="addWidget({{ $n }}.id, 'menu-anchor')">&#9875; لنگر</button>
            </div>
        </template>
    </div>
    @endif

    @if($depth > 0)
    {{-- pb-drag-handle: nested containers had zero drag-reorder affordance
         before this — SortableJS is configured with handle:'.pb-drag-handle'
         (see initSortable() in pagebuilder.js), and only the depth-0 chip's
         ::: button ever carried that class. A plain click still opens
         settings same as before (SortableJS only intercepts an actual
         press-and-move, not a stationary click) — same coexistence already
         proven by the depth-0 handle chip above. --}}
    <div class="pb-corner-settings pb-drag-handle"
         @click.stop="openHandleSettings({{ $n }}.id)"
         title="ویرایش / جابجایی کانتینر">
    </div>
    @endif

    <!-- Container inner -->
    <div class="pb-container-inner"
         :style="generateContainerStyle({{ $n }}, activeBreakpoint, 'normal', {{ $depth }})"
         :id="{{ $n }}.advanced.cssId || null"
         :class="{{ $n }}.advanced.cssClass ? {{ $n }}.advanced.cssClass.split(' ') : []"
         x-effect="applyCustomAttrs($el, {{ $n }})">

        <!-- Video background -->
        <template x-if="{{ $n }}.style.background.type === 'video' && {{ $n }}.style.background.video.url">
            <video style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0"
                   autoplay muted loop playsinline
                   :poster="{{ $n }}.style.background.video.fallbackImage || undefined">
                <source :src="{{ $n }}.style.background.video.url" type="video/mp4">
            </video>
        </template>

        <!-- Global colors bg layer -->
        <template x-if="{{ $n }}.style.globalColors && {{ $n }}.style.globalColors.useBgLayer && {{ $n }}.style.globalColors.containerBg">
            <div :style="'position:absolute;inset:0;z-index:-1;background:' + {{ $n }}.style.globalColors.containerBg"></div>
        </template>

        <!-- Overlay layer — positioning AND the enabled/disabled visibility
             both live inside generateOverlayStyle() now (see pagebuilder.js).
             This used to be a separate x-show alongside :style; after
             undo()/redo() replace this.config wholesale, that x-show could
             go stale (BUG-09/10 investigation) and keep the layer visible
             even though .enabled had gone back to false in the actual data
             — folding it into the single :style binding that was already
             confirmed to re-evaluate correctly removes that second,
             independently-tracked reactive dependency entirely. -->
        <div :style="generateOverlayStyle({{ $n }})"></div>

        <!-- Shape dividers -->
        <div x-html="renderShapeDividers({{ $n }})"></div>

        <!-- Block reveal panel -->
        <template x-if="{{ $n }}.advanced.blockReveal && {{ $n }}.advanced.blockReveal.enabled">
            <div :class="'pb-' + {{ $n }}.advanced.blockReveal.type"
                 :style="'background:' + {{ $n }}.advanced.blockReveal.color"></div>
        </template>

        <!-- Particles layer -->
        <template x-if="{{ $n }}.advanced.particles && {{ $n }}.advanced.particles.enabled">
            <div :id="'particles-' + {{ $n }}.id"
                 style="position:absolute;inset:0;z-index:0;pointer-events:none;overflow:hidden"></div>
        </template>

        <!-- Responsive hide overlay -->
        <template x-if="({{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideDesktop && activeBreakpoint === 'desktop') || ({{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideTablet && activeBreakpoint === 'tablet') || ({{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideMobile && activeBreakpoint === 'mobile')">
            <div class="pb-hide-overlay">
                <span class="pb-hide-badge">مخفی در <span x-text="activeBreakpoint === 'desktop' ? 'دسکتاپ' : (activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل')"></span></span>
            </div>
        </template>

        <!-- Children area -->
        <div class="pb-children-area"
             :class="{
                 'empty': {{ $depth === 0 ? 'true' : 'false' }} && {{ $n }}.children.length === 0 && {{ $n }}.layout.containerType !== 'grid' && !!{{ $n }}.structurePickerDismissed,
                 'empty-nested': {{ $depth > 0 ? 'true' : 'false' }} && {{ $n }}.children.length === 0 && {{ $n }}.layout.containerType !== 'grid' && !!{{ $n }}.structurePickerDismissed,
                 'pb-grid-area': {{ $n }}.layout.containerType === 'grid'
             }"
             :style="childrenAreaStyle({{ $n }})"
             :data-parent-id="{{ $n }}.id">

            <!-- Persistent "+" for an empty column — always visible, not
                 hover-gated like the overlay bar's own "+" above. -->
            <div class="pb-col-empty-add"
                 x-show="{{ $n }}.children.length === 0"
                 @click.stop="pbSwitchTab('elements')"
                 x-cloak>
                <button type="button" class="pb-col-add-btn" title="افزودن المان">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                </button>
            </div>

            <!-- Structure Picker: x-if governs DOM existence (unchanged — an
                 empty, undismissed node is always "eligible"), x-show governs
                 which one is actually visible. Single-instance coordination
                 (BUILDER-AUDIT.md defect 1.1): addContainer()/addGrid()/
                 ctxReopenStructure() all claim activeStructurePickerId for
                 the node they just made eligible, so opening a new one
                 always closes whichever other picker was showing. -->
            <template x-if="{{ $n }}.children.length === 0 && !{{ $n }}.structurePickerDismissed">
                <div class="pb-structure-picker" x-show="activeStructurePickerId === {{ $n }}.id" @click.stop>
                    <div class="pb-structure-picker-title">ساختار خود را انتخاب کنید</div>
                    <div class="pb-structure-picker-options">
                        <div class="pb-structure-preset" @click="applyStructurePreset({{ $n }}.id, 0)" title="۲ ستون برابر">
                            <div class="pb-preset-icon"><div class="pb-preset-col"></div><div class="pb-preset-col"></div></div>
                        </div>
                        <div class="pb-structure-preset" @click="applyStructurePreset({{ $n }}.id, 1)" title="۳ ستون برابر">
                            <div class="pb-preset-icon"><div class="pb-preset-col"></div><div class="pb-preset-col"></div><div class="pb-preset-col"></div></div>
                        </div>
                        <div class="pb-structure-preset" @click="applyStructurePreset({{ $n }}.id, 2)" title="۱/۳ + ۲/۳">
                            <div class="pb-preset-icon"><div class="pb-preset-col" style="flex:1"></div><div class="pb-preset-col" style="flex:2"></div></div>
                        </div>
                        <div class="pb-structure-preset" @click="applyStructurePreset({{ $n }}.id, 3)" title="۴ ستون برابر">
                            <div class="pb-preset-icon"><div class="pb-preset-col"></div><div class="pb-preset-col"></div><div class="pb-preset-col"></div><div class="pb-preset-col"></div></div>
                        </div>
                        <div class="pb-structure-preset" @click="applyStructurePreset({{ $n }}.id, 4)" title="۱ ستون تمام عرض">
                            <div class="pb-preset-icon"><div class="pb-preset-col"></div></div>
                        </div>
                        <div class="pb-structure-preset" @click="applyStructurePreset({{ $n }}.id, 5)" title="۲/۳ + ۱/۳">
                            <div class="pb-preset-icon"><div class="pb-preset-col" style="flex:2"></div><div class="pb-preset-col" style="flex:1"></div></div>
                        </div>
                    </div>
                    <button class="pb-structure-picker-skip" @click="{{ $n }}.structurePickerDismissed = true; if (activeStructurePickerId === {{ $n }}.id) activeStructurePickerId = null">رد کردن</button>
                </div>
            </template>

            @if($depth < $maxDepth)
            <template x-for="({{ $childVar }}, {{ $childIdxVar }}) in {{ $n }}.children" :key="{{ $childVar }}.id">
                <template x-if="true">
                    {{-- Real box always (never display:contents): SortableJS reads
                         getBoundingClientRect() on this DIRECT child of .pb-children-area
                         to compute drag geometry, and a display:contents element always
                         reports an all-zero rect — that broke reordering for anything
                         nested one level or more inside another container. --}}
                    <div :data-container-id="{{ $childVar }}.id"
                         :style="childWrapperStyle({{ $n }}, {{ $childVar }}, {{ $childIdxVar }})">

                        <!-- WIDGET -->
                        <template x-if="{{ $childVar }}.type === 'widget'">
                            <div class="pb-widget-wrapper"
                                 :class="{ 'pb-selected': selected && selected.id === {{ $childVar }}.id }"
                                 :data-container-id="{{ $childVar }}.id"
                                 @click.stop="selectContainer({{ $childVar }}.id)"
                                 @contextmenu.stop.prevent="openWidgetContextMenu($event, {{ $childVar }}.id)">
                                {{-- Minimal widget controls (drag-handle, parent-select, duplicate
                                     are still reachable via right-click — openWidgetContextMenu()
                                     above): just an edit pencil top-left and a delete × top-right,
                                     both hover-only, no bar. --}}
                                <div class="pb-widget-edit-btn"
                                     :title="'ویرایش ' + widgetLabel({{ $childVar }})"
                                     @click.stop="selectContainer({{ $childVar }}.id)">
                                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                </div>
                                <div class="pb-widget-delete-btn"
                                     title="حذف"
                                     @click.stop="deleteContainer({{ $childVar }}.id)">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </div>
                                <div class="pb-widget-preview" :style="generateWidgetStyle({{ $childVar }})">
                                    {{-- heading used to have its own hardcoded :style string here,
                                         completely duplicating (and drifting out of sync with)
                                         renderWidgetHTML()'s heading branch in pagebuilder.js — the
                                         Style tab's Typography/Text Shadow/Blend Mode fields had zero
                                         effect on the canvas because this old branch never read any of
                                         them. Routed through renderWidgetHTML() instead so there's a
                                         single source of truth, matching the generic fallback pattern
                                         a few widget types below already use. --}}
                                    <template x-if="{{ $childVar }}.widget === 'heading'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'text'">
                                        <div :style="'font-size:'+({{ $childVar }}.content.fontSize||16)+'px;line-height:'+({{ $childVar }}.content.lineHeight||1.8)+';color:'+({{ $childVar }}.content.color||'#374151')+';text-align:'+({{ $childVar }}.content.align||'right')+';padding:8px;margin:0;white-space:pre-wrap'"
                                             x-text="{{ $childVar }}.content.text || 'متن'"></div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'html'">
                                        <div style="padding:8px" x-html="{{ $childVar }}.content.html || ''"></div>
                                    </template>
                                    {{-- ویرایشگر متن پیشرفته (TinyMCE) — محتوا را مستقیم رندر می‌کند --}}
                                    <template x-if="{{ $childVar }}.widget === 'richtext'">
                                        <div style="padding:8px;direction:rtl;font-family:Vazirmatn,Tahoma,sans-serif;line-height:1.8;font-size:14px"
                                             x-html="{{ $childVar }}.content.html || '<p style=\'color:#94a3b8;text-align:center;padding:12px\'>ویرایشگر متن پیشرفته — محتوا اینجا نمایش می‌یابد</p>'"></div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'button'">
                                        <div :style="'text-align:'+({{ $childVar }}.content.align||'center')+';padding:8px'">
                                            <span :style="'display:inline-block;background:'+({{ $childVar }}.content.bgColor||'#6366f1')+';color:'+({{ $childVar }}.content.textColor||'#fff')+';padding:'+({{ $childVar }}.content.paddingY||12)+'px '+({{ $childVar }}.content.paddingX||24)+'px;border-radius:'+({{ $childVar }}.content.borderRadius||8)+'px;font-size:'+({{ $childVar }}.content.fontSize||14)+'px;font-weight:600'"
                                                  x-text="{{ $childVar }}.content.text || 'دکمه'"></span>
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'image'">
                                        <div :style="'text-align:'+({{ $childVar }}.content.align||'center')+';padding:8px'">
                                            <img x-show="{{ $childVar }}.content.src"
                                                 :src="{{ $childVar }}.content.src || ''"
                                                 :alt="{{ $childVar }}.content.alt || ''"
                                                 :style="'max-width:'+({{ $childVar }}.content.width||'100%')+';height:auto;display:inline-block'+({{ $childVar }}.content.link?';cursor:pointer':'')"
                                                 @click="{{ $childVar }}.content.link && window.open({{ $childVar }}.content.link, {{ $childVar }}.content.linkTarget||'_self')">
                                            <div x-show="!{{ $childVar }}.content.src"
                                                 style="padding:24px;background:#f1f5f9;border:2px dashed #cbd5e1;border-radius:8px;color:#94a3b8;text-align:center">🖼 تصویر را انتخاب کنید</div>
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'video'">
                                        <div :style="'text-align:'+({{ $childVar }}.content.align||'center')+';padding:8px'">
                                            <template x-if="{{ $childVar }}.content.src && {{ $childVar }}.content.type === 'youtube'">
                                                <iframe :src="pbYoutubeEmbed({{ $childVar }}.content.src)"
                                                        :style="'width:'+({{ $childVar }}.content.width||'100%')+';height:315px;border:0;border-radius:6px'"
                                                        allowfullscreen></iframe>
                                            </template>
                                            <template x-if="{{ $childVar }}.content.src && {{ $childVar }}.content.type !== 'youtube'">
                                                <video :src="{{ $childVar }}.content.src"
                                                       :style="'max-width:'+({{ $childVar }}.content.width||'100%')+';height:auto'"
                                                       :autoplay="{{ $childVar }}.content.autoplay"
                                                       :loop="{{ $childVar }}.content.loop"
                                                       :muted="{{ $childVar }}.content.muted || {{ $childVar }}.content.autoplay"
                                                       :controls="{{ $childVar }}.content.controls !== false"></video>
                                            </template>
                                            <template x-if="!{{ $childVar }}.content.src">
                                                <div style="padding:24px;background:#f1f5f9;border:2px dashed #cbd5e1;border-radius:8px;color:#94a3b8;text-align:center">▷ آدرس ویدیو را وارد کنید</div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'divider'">
                                        <div :style="'padding:8px;text-align:'+({{ $childVar }}.content.align||'center')">
                                            <hr :style="'display:inline-block;border:none;border-top:' + ({{ $childVar }}.content.thickness||1) + 'px ' + ({{ $childVar }}.content.style||'solid') + ' ' + ({{ $childVar }}.content.color||'#e5e7eb') + ';width:' + ({{ $childVar }}.content.width||'100%')">
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'spacer'">
                                        <div :style="'height:' + ({{ $childVar }}.content.height||40) + 'px;background:repeating-linear-gradient(45deg,transparent,transparent 5px,rgba(99,102,241,0.05) 5px,rgba(99,102,241,0.05) 10px)'"></div>
                                    </template>

                                    {{-- ── NEW WIDGETS ─────────────────────────────────── --}}

                                    <template x-if="{{ $childVar }}.widget === 'icon'">
                                        <div :style="'text-align:'+({{ $childVar }}.content.align||'center')+';padding:12px'">
                                            <i :class="{{ $childVar }}.content.icon||'fa-solid fa-star'"
                                               :style="'font-size:'+({{ $childVar }}.content.size||48)+'px;color:'+({{ $childVar }}.content.color||'#6366f1')"></i>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'alert'">
                                        <div x-html="renderAlertHTML({{ $childVar }}.content)" style="padding:4px"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'star-rating'">
                                        <div :style="'display:flex;align-items:center;gap:4px;padding:8px;justify-content:'+({{ $childVar }}.content.align==='left'?'flex-start':({{ $childVar }}.content.align==='right'?'flex-end':'center'))">
                                            <template x-for="si in ({{ $childVar }}.content.maxStars||5)" :key="si">
                                                <i :class="si <= ({{ $childVar }}.content.rating||4) ? 'fa-solid fa-star' : 'fa-regular fa-star'"
                                                   :style="'font-size:'+({{ $childVar }}.content.size||24)+'px;color:'+(si<=({{ $childVar }}.content.rating||4)?({{ $childVar }}.content.color||'#f59e0b'):'#d1d5db')"></i>
                                            </template>
                                            <template x-if="{{ $childVar }}.content.label">
                                                <span style="font-size:13px;color:#6b7280" x-text="{{ $childVar }}.content.label"></span>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'counter'">
                                        <div :style="'text-align:'+({{ $childVar }}.content.align||'center')+';padding:12px'">
                                            <div :style="'font-size:'+({{ $childVar }}.content.fontSize||48)+'px;font-weight:700;color:'+({{ $childVar }}.content.color||'#6366f1')"
                                                 x-text="({{ $childVar }}.content.prefix||'')+({{ $childVar }}.content.number||0)+({{ $childVar }}.content.suffix||'')"></div>
                                            <div x-show="{{ $childVar }}.content.title"
                                                 :style="'font-size:'+({{ $childVar }}.content.titleFontSize||16)+'px;color:'+({{ $childVar }}.content.titleColor||'#374151')+';margin-top:6px'"
                                                 x-text="{{ $childVar }}.content.title"></div>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'audio'">
                                        <div style="padding:8px;background:#f8fafc;border-radius:8px;border:1px dashed #e2e8f0;display:flex;align-items:center;gap:10px">
                                            <i class="fa-solid fa-music" style="font-size:24px;color:#6366f1"></i>
                                            <span style="font-size:12px;color:#6b7280" x-text="{{ $childVar }}.content.src ? 'فایل صوتی' : 'آدرس صدا وارد نشده'"></span>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'menu-anchor'">
                                        <div style="padding:4px 8px;background:#fef3c7;border-radius:4px;border:1px dashed #f59e0b;font-size:11px;color:#92400e;display:inline-flex;align-items:center;gap:6px">
                                            <i class="fa-solid fa-anchor"></i>
                                            <span x-text="'لنگر: #' + ({{ $childVar }}.content.anchorId || 'تنظیم نشده')"></span>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'image-box'">
                                        <div :style="'text-align:'+({{ $childVar }}.content.align||'center')+';padding:12px;display:'+(( {{ $childVar }}.content.imgPos==='left'||{{ $childVar }}.content.imgPos==='right')?'flex':'block')+';align-items:center;gap:14px;flex-direction:'+({{ $childVar }}.content.imgPos==='right'?'row-reverse':'row')">
                                            <div :style="{{ $childVar }}.content.imgPos==='left'||{{ $childVar }}.content.imgPos==='right'?'flex-shrink:0':''">
                                                <template x-if="{{ $childVar }}.content.src">
                                                    <img :src="{{ $childVar }}.content.src" :alt="{{ $childVar }}.content.alt||''"
                                                         :style="'max-width:'+({{ $childVar }}.content.imgWidth||'100%')+';border-radius:6px;'+({{ $childVar }}.content.imgPos!=='left'&&{{ $childVar }}.content.imgPos!=='right'?'margin-bottom:10px':'')">
                                                </template>
                                                <template x-if="!{{ $childVar }}.content.src">
                                                    <div :style="'background:#f1f5f9;border:2px dashed #e2e8f0;border-radius:8px;height:80px;display:flex;align-items:center;justify-content:center;'+({{ $childVar }}.content.imgPos!=='left'&&{{ $childVar }}.content.imgPos!=='right'?'margin-bottom:10px':'')">
                                                        <i class="fa-regular fa-image" style="font-size:24px;color:#94a3b8"></i>
                                                    </div>
                                                </template>
                                            </div>
                                            <div>
                                                <div :style="'font-size:'+({{ $childVar }}.content.titleSize||20)+'px;font-weight:700;color:'+({{ $childVar }}.content.titleColor||'#1e293b')"
                                                     x-text="{{ $childVar }}.content.title||'عنوان'"></div>
                                                <div :style="'font-size:'+({{ $childVar }}.content.textSize||14)+'px;color:'+({{ $childVar }}.content.textColor||'#6b7280')+';margin-top:6px'"
                                                     x-text="{{ $childVar }}.content.text||''"></div>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'icon-box'">
                                        <div :style="'text-align:'+({{ $childVar }}.content.align||'center')+';padding:12px'">
                                            <div style="margin-bottom:12px">
                                                <i :class="{{ $childVar }}.content.icon||'fa-solid fa-rocket'"
                                                   :style="'font-size:'+({{ $childVar }}.content.iconSize||40)+'px;color:'+({{ $childVar }}.content.iconColor||'#6366f1')+({{ $childVar }}.content.iconBg?';background:'+({{ $childVar }}.content.iconBg)+';padding:12px;border-radius:'+({{ $childVar }}.content.iconBgRadius||50)+'%':'')"></i>
                                            </div>
                                            <div :style="'font-size:'+({{ $childVar }}.content.titleSize||20)+'px;font-weight:700;color:'+({{ $childVar }}.content.titleColor||'#1e293b')"
                                                 x-text="{{ $childVar }}.content.title||'عنوان'"></div>
                                            <div :style="'font-size:'+({{ $childVar }}.content.textSize||14)+'px;color:'+({{ $childVar }}.content.textColor||'#6b7280')+';margin-top:6px'"
                                                 x-text="{{ $childVar }}.content.text||''"></div>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'icon-list'">
                                        <div style="padding:8px">
                                            <template x-for="(ili, iliIdx) in ({{ $childVar }}.content.items||[])" :key="iliIdx">
                                                <div :style="'display:flex;align-items:center;gap:8px;padding:'+({{ $childVar }}.content.spacing||10)+'px 0'+({{ $childVar }}.content.divider&&iliIdx<{{ $childVar }}.content.items.length-1?';border-bottom:1px solid '+({{ $childVar }}.content.dividerColor||'#e5e7eb'):'')">
                                                    <i :class="ili.icon||'fa-solid fa-check'"
                                                       :style="'color:'+(ili.color||'#6366f1')+';font-size:'+({{ $childVar }}.content.iconSize||16)+'px;min-width:'+({{ $childVar }}.content.iconSize||16)+'px'"></i>
                                                    <span :style="'font-size:'+({{ $childVar }}.content.textSize||14)+'px;color:'+({{ $childVar }}.content.textColor||'#374151')"
                                                          x-text="ili.text||''"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'progress-bar'">
                                        <div style="padding:8px">
                                            <template x-for="(pbi, pbiIdx) in ({{ $childVar }}.content.items||[])" :key="pbiIdx">
                                                <div style="margin-bottom:12px">
                                                    <div style="display:flex;justify-content:space-between;margin-bottom:5px">
                                                        <span :style="'font-size:'+({{ $childVar }}.content.labelSize||13)+'px;color:'+({{ $childVar }}.content.labelColor||'#374151')+';font-weight:600'"
                                                              x-text="pbi.label||''"></span>
                                                        <span x-show="{{ $childVar }}.content.showPercent"
                                                              :style="'font-size:'+({{ $childVar }}.content.labelSize||13)+'px;color:'+(pbi.color||'#6366f1')+';font-weight:600'"
                                                              x-text="(pbi.value||0)+'%'"></span>
                                                    </div>
                                                    <div :style="'background:'+({{ $childVar }}.content.bgColor||'#e5e7eb')+';border-radius:'+({{ $childVar }}.content.borderRadius||6)+'px;height:'+({{ $childVar }}.content.height||12)+'px;overflow:hidden'">
                                                        <div :style="'width:'+(pbi.value||0)+'%;height:100%;background:'+(pbi.color||'#6366f1')+';border-radius:'+({{ $childVar }}.content.borderRadius||6)+'px;transition:width 0.5s'"></div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'testimonial'">
                                        <div :style="'background:'+({{ $childVar }}.content.bgColor||'#f8fafc')+';border:1px solid '+({{ $childVar }}.content.borderColor||'#e2e8f0')+';border-radius:10px;padding:20px;text-align:'+({{ $childVar }}.content.align||'center')">
                                            <div style="font-size:32px;color:#94a3b8;margin-bottom:8px">&#8220;</div>
                                            <p :style="'color:'+({{ $childVar }}.content.textColor||'#374151')+';font-size:15px;line-height:1.7;margin:0 0 12px'"
                                               x-text="{{ $childVar }}.content.text||''"></p>
                                            <template x-if="{{ $childVar }}.content.showRating">
                                                <div style="margin-bottom:10px">
                                                    <template x-for="si in 5" :key="si">
                                                        <i :class="si<=({{ $childVar }}.content.rating||5)?'fa-solid fa-star':'fa-regular fa-star'"
                                                           :style="'color:'+(si<=({{ $childVar }}.content.rating||5)?'#f59e0b':'#d1d5db')+';font-size:14px'"></i>
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="{{ $childVar }}.content.avatar">
                                                <img :src="{{ $childVar }}.content.avatar"
                                                     :alt="{{ $childVar }}.content.name||''"
                                                     style="width:56px;height:56px;border-radius:50%;object-fit:cover;margin:0 auto 8px;display:block;border:2px solid #e5e7eb">
                                            </template>
                                            <div :style="'font-weight:700;color:'+({{ $childVar }}.content.nameColor||'#1e293b')+';font-size:14px'"
                                                 x-text="{{ $childVar }}.content.name||''"></div>
                                            <div :style="'color:'+({{ $childVar }}.content.roleColor||'#6b7280')+';font-size:12px;margin-top:3px'"
                                                 x-text="{{ $childVar }}.content.role||''"></div>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'social-icons'">
                                        <div x-html="renderSocialHTML({{ $childVar }}.content)" style="padding:4px"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'google-map'">
                                        <div :style="'background:#e5e7eb;border-radius:8px;height:160px;display:flex;align-items:center;justify-content:center;overflow:hidden'">
                                            <i class="fa-solid fa-map-location-dot" style="font-size:28px;color:#6b7280;margin-left:10px"></i>
                                            <span :style="'color:#6b7280;font-size:13px'" x-text="{{ $childVar }}.content.address||'نقشه گوگل'"></span>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'tabs'">
                                        <div>
                                            <div style="display:flex;gap:4px;flex-wrap:wrap">
                                                <template x-for="(tabi, tabiIdx) in ({{ $childVar }}.content.items||[])" :key="tabiIdx">
                                                    <div :style="'padding:6px 14px;cursor:pointer;background:'+(tabiIdx===({{ $childVar }}.content.activeTab||0)?({{ $childVar }}.content.activeTabBg||'#6366f1'):({{ $childVar }}.content.tabBg||'#f1f5f9'))+';color:'+(tabiIdx===({{ $childVar }}.content.activeTab||0)?({{ $childVar }}.content.activeTabColor||'#fff'):({{ $childVar }}.content.tabColor||'#374151'))+';border-radius:6px 6px 0 0;font-size:12px;font-weight:'+(tabiIdx===({{ $childVar }}.content.activeTab||0)?700:500)"
                                                         x-text="tabi.label||('تب '+(tabiIdx+1))"
                                                         @click.stop="{{ $childVar }}.content.activeTab=tabiIdx"></div>
                                                </template>
                                            </div>
                                            <div :style="'background:'+({{ $childVar }}.content.contentBg||'#fff')+';border:1px solid '+({{ $childVar }}.content.activeTabBg||'#6366f1')+';border-radius:0 6px 6px 6px;padding:12px;font-size:13px;color:#374151;min-height:50px'"
                                                 x-text="(({{ $childVar }}.content.items||[])[{{ $childVar }}.content.activeTab||0]||{}).content||''"></div>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'accordion'">
                                        <div :style="'border:1px solid '+({{ $childVar }}.content.borderColor||'#e5e7eb')+';border-radius:'+({{ $childVar }}.content.borderRadius||8)+'px;overflow:hidden'">
                                            <template x-for="(acci, acciIdx) in ({{ $childVar }}.content.items||[])" :key="acciIdx">
                                                <div :style="'border-bottom:'+( acciIdx < {{ $childVar }}.content.items.length-1 ? '1px solid '+({{ $childVar }}.content.borderColor||'#e5e7eb') : 'none')">
                                                    <div :style="'background:'+({{ $childVar }}.content.headerBg||'#f8fafc')+';padding:10px 14px;font-size:13px;font-weight:600;color:'+({{ $childVar }}.content.headerColor||'#1e293b')+';cursor:pointer;display:flex;justify-content:space-between;align-items:center'"
                                                         @click.stop="acci._open = !acci._open">
                                                        <span x-text="acci.title||''"></span>
                                                        <i :class="acci._open ? ({{ $childVar }}.content.iconOpen||'fa-solid fa-minus') : ({{ $childVar }}.content.iconClosed||'fa-solid fa-plus')"
                                                           style="font-size:11px;color:#6b7280"></i>
                                                    </div>
                                                    <template x-if="!!acci._open">
                                                        <div :style="'background:'+({{ $childVar }}.content.contentBg||'#fff')+';padding:10px 14px;font-size:12px;color:'+({{ $childVar }}.content.contentColor||'#374151')"
                                                             x-text="acci.content||''"></div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'countdown'">
                                        <div :style="'display:flex;gap:'+({{ $childVar }}.content.gap||12)+'px;justify-content:center;padding:8px;flex-wrap:wrap'">
                                            <template x-for="(cdl, cdlIdx) in ['روز','ساعت','دقیقه','ثانیه']" :key="cdlIdx">
                                                <div :style="'background:'+({{ $childVar }}.content.bgColor||'#6366f1')+';color:'+({{ $childVar }}.content.textColor||'#fff')+';border-radius:'+({{ $childVar }}.content.borderRadius||12)+'px;padding:10px 14px;text-align:center;min-width:60px'">
                                                    <div :style="'font-size:'+({{ $childVar }}.content.digitSize||42)+'px;font-weight:700;line-height:1'">00</div>
                                                    <div :style="'font-size:'+({{ $childVar }}.content.labelSize||12)+'px;color:'+({{ $childVar }}.content.labelColor||'rgba(255,255,255,0.8)')+';margin-top:4px'" x-text="cdl"></div>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'image-gallery'">
                                        <template x-if="{{ $childVar }}.content.images && {{ $childVar }}.content.images.length">
                                            <div :style="'display:grid;grid-template-columns:repeat('+({{ $childVar }}.content.columns||3)+',1fr);gap:'+({{ $childVar }}.content.gap||12)+'px'">
                                                <template x-for="(gimg, gimgIdx) in {{ $childVar }}.content.images" :key="gimgIdx">
                                                    <div :style="'overflow:hidden;border-radius:'+({{ $childVar }}.content.borderRadius||8)+'px;height:'+({{ $childVar }}.content.imgHeight||200)+'px'">
                                                        <img :src="gimg.src||gimg" :alt="gimg.alt||''" style="width:100%;height:100%;object-fit:cover">
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="!{{ $childVar }}.content.images || !{{ $childVar }}.content.images.length">
                                            <div style="background:#f8fafc;border:2px dashed #e2e8f0;border-radius:8px;padding:20px;text-align:center;color:#94a3b8">
                                                <i class="fa-solid fa-images" style="font-size:28px;margin-bottom:8px;display:block"></i>
                                                <div style="font-size:12px">تصاویر هنوز اضافه نشده</div>
                                            </div>
                                        </template>
                                    </template>

                                    <!-- ── Image Carousel ── -->
                                    <template x-if="{{ $childVar }}.widget === 'image-carousel'">
                                        <div :style="'position:relative;border-radius:'+({{ $childVar }}.content.borderRadius||8)+'px;overflow:hidden;height:'+({{ $childVar }}.content.height||300)+'px;background:#f1f5f9'"
                                             x-data="{ _slide: 0, _timer: null, _start() { if({{ $childVar }}.content.autoplay){ this._timer=setInterval(()=>{ this._slide=(this._slide+1)%Math.max(1,({{ $childVar }}.content.images||[]).length); },{{ $childVar }}.content.interval||3000); } }, _stop(){ clearInterval(this._timer); } }"
                                             x-init="_start()" @mouseenter.stop="_stop()" @mouseleave.stop="_start()">
                                            <template x-if="{{ $childVar }}.content.images && {{ $childVar }}.content.images.length">
                                                <div style="position:relative;width:100%;height:100%">
                                                    <template x-for="(cimg, cimgIdx) in {{ $childVar }}.content.images" :key="cimgIdx">
                                                        <img :src="cimg.src||cimg" :alt="cimg.alt||''"
                                                             :style="'position:absolute;inset:0;width:100%;height:100%;object-fit:'+({{ $childVar }}.content.objectFit||'cover')+';transition:opacity .4s;opacity:'+(cimgIdx===_slide?1:0)">
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="!{{ $childVar }}.content.images || !{{ $childVar }}.content.images.length">
                                                <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:#94a3b8">
                                                    <i class="fa-solid fa-film" style="font-size:32px;margin-bottom:8px"></i>
                                                    <div style="font-size:12px">تصاویر هنوز اضافه نشده</div>
                                                </div>
                                            </template>
                                            <!-- Arrows -->
                                            <template x-if="{{ $childVar }}.content.showArrows && {{ $childVar }}.content.images && {{ $childVar }}.content.images.length > 1">
                                                <div>
                                                    <button @click.stop="_slide=(_slide-1+{{ $childVar }}.content.images.length)%{{ $childVar }}.content.images.length" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.4);color:#fff;border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;font-size:14px;display:flex;align-items:center;justify-content:center"><i class="fa-solid fa-chevron-right"></i></button>
                                                    <button @click.stop="_slide=(_slide+1)%{{ $childVar }}.content.images.length" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.4);color:#fff;border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;font-size:14px;display:flex;align-items:center;justify-content:center"><i class="fa-solid fa-chevron-left"></i></button>
                                                </div>
                                            </template>
                                            <!-- Dots -->
                                            <template x-if="{{ $childVar }}.content.showDots && {{ $childVar }}.content.images && {{ $childVar }}.content.images.length > 1">
                                                <div style="position:absolute;bottom:10px;left:50%;transform:translateX(-50%);display:flex;gap:6px">
                                                    <template x-for="(dot, dotIdx) in {{ $childVar }}.content.images" :key="dotIdx">
                                                        <button @click.stop="_slide=dotIdx" :style="'width:8px;height:8px;border-radius:50%;border:none;cursor:pointer;transition:background .2s;background:'+(dotIdx===_slide?'#fff':'rgba(255,255,255,.5)')"></button>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <!-- ── Toggle ── -->
                                    <template x-if="{{ $childVar }}.widget === 'toggle'">
                                        <div :style="'border:1px solid '+({{ $childVar }}.content.borderColor||'#e5e7eb')+';border-radius:'+({{ $childVar }}.content.borderRadius||8)+'px;overflow:hidden'">
                                            <template x-for="(togi, togiIdx) in ({{ $childVar }}.content.items||[])" :key="togiIdx">
                                                <div :style="'border-bottom:'+(togiIdx < {{ $childVar }}.content.items.length-1 ? '1px solid '+({{ $childVar }}.content.borderColor||'#e5e7eb') : 'none')">
                                                    <div :style="'background:'+({{ $childVar }}.content.headerBg||'#f8fafc')+';padding:10px 14px;font-size:13px;font-weight:600;color:'+({{ $childVar }}.content.headerColor||'#1e293b')+';cursor:pointer;display:flex;justify-content:space-between;align-items:center'"
                                                         @click.stop="togi._open = !togi._open">
                                                        <span x-text="togi.title||''"></span>
                                                        <i :class="togi._open ? ({{ $childVar }}.content.iconOpen||'fa-solid fa-minus') : ({{ $childVar }}.content.iconClosed||'fa-solid fa-plus')"
                                                           style="font-size:11px;color:#6b7280"></i>
                                                    </div>
                                                    <template x-if="!!togi._open">
                                                        <div :style="'background:'+({{ $childVar }}.content.contentBg||'#fff')+';padding:10px 14px;font-size:12px;color:'+({{ $childVar }}.content.contentColor||'#374151')"
                                                             x-text="togi.content||''"></div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <!-- ── Read More ── -->
                                    <template x-if="{{ $childVar }}.widget === 'read-more'">
                                        <div x-data="{ _expanded: false }">
                                            <div :style="'font-size:'+({{ $childVar }}.content.fontSize||14)+'px;color:'+({{ $childVar }}.content.textColor||'#374151')+';text-align:'+({{ $childVar }}.content.align||'right')+';margin-bottom:8px;line-height:1.7'"
                                                 x-text="_expanded ? ({{ $childVar }}.content.fullText||'') : ({{ $childVar }}.content.previewText||'')"></div>
                                            <div :style="'text-align:'+({{ $childVar }}.content.btnAlign||'right')">
                                                <button @click.stop="_expanded=!_expanded"
                                                        :style="'background:'+({{ $childVar }}.content.btnColor||'#6366f1')+';color:'+({{ $childVar }}.content.btnTextColor||'#fff')+';border:none;border-radius:6px;padding:7px 18px;font-size:13px;cursor:pointer'"
                                                        x-text="_expanded ? ({{ $childVar }}.content.lessText||'کمتر') : ({{ $childVar }}.content.btnText||'بیشتر بخوانید')"></button>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="['posts-grid','posts-list','products-grid','product-categories'].includes({{ $childVar }}.widget)">
                                        <div x-html="renderWidgetHTML({{ $childVar }})" style="padding:4px"></div>
                                    </template>

                                    <!-- ══ FORM ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'form'">
                                        <div style="font-family:'Vazirmatn',sans-serif;direction:rtl">
                                            <template x-for="field in ({{ $childVar }}.content.fields||[])" :key="field.id">
                                                <div style="margin-bottom:10px">
                                                    <label :style="'display:block;font-size:'+({{ $childVar }}.content.labelSize||14)+'px;color:'+({{ $childVar }}.content.labelColor||'#374151')+';margin-bottom:4px;font-weight:500'" x-text="field.label"></label>
                                                    <template x-if="field.type !== 'textarea'">
                                                        <input :type="field.type||'text'" :placeholder="field.placeholder||''"
                                                            :style="'width:100%;padding:8px 12px;border:1px solid '+({{ $childVar }}.content.inputBorderColor||'#e5e7eb')+';border-radius:'+({{ $childVar }}.content.inputRadius||8)+'px;font-size:'+({{ $childVar }}.content.inputSize||14)+'px;background:'+({{ $childVar }}.content.inputBg||'#fff')+';box-sizing:border-box;font-family:inherit;direction:rtl'" disabled>
                                                    </template>
                                                    <template x-if="field.type === 'textarea'">
                                                        <textarea :placeholder="field.placeholder||''" :rows="field.rows||4" disabled
                                                            :style="'width:100%;padding:8px 12px;border:1px solid '+({{ $childVar }}.content.inputBorderColor||'#e5e7eb')+';border-radius:'+({{ $childVar }}.content.inputRadius||8)+'px;font-size:'+({{ $childVar }}.content.inputSize||14)+'px;background:'+({{ $childVar }}.content.inputBg||'#fff')+';box-sizing:border-box;font-family:inherit;direction:rtl;resize:vertical'"></textarea>
                                                    </template>
                                                </div>
                                            </template>
                                            <div :style="'text-align:'+({{ $childVar }}.content.submitAlign||'right')+';margin-top:8px'">
                                                <button type="button" disabled
                                                    :style="'background:'+({{ $childVar }}.content.submitBg||'#6366f1')+';color:'+({{ $childVar }}.content.submitColor||'#fff')+';border:none;border-radius:6px;padding:10px 24px;font-size:14px;cursor:not-allowed;font-family:inherit'"
                                                    x-text="{{ $childVar }}.content.submitText||'ارسال پیام'"></button>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- ══ CTA ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'cta'">
                                        <div :style="'background:'+({{ $childVar }}.content.bgType==='color' ? ({{ $childVar }}.content.bgColor||'#1e293b') : '#1e293b')+';border-radius:'+({{ $childVar }}.content.borderRadius||12)+'px;padding:'+({{ $childVar }}.content.padding||60)+'px 40px;text-align:'+({{ $childVar }}.content.align||'center')+';position:relative;overflow:hidden'+({{ $childVar }}.content.bgType==='image' && {{ $childVar }}.content.bgImage ? ';background-image:url('+{{ $childVar }}.content.bgImage+');background-size:cover;background-position:center' : '')">
                                            <template x-if="{{ $childVar }}.content.bgType==='image' && {{ $childVar }}.content.bgImage">
                                                <div :style="'position:absolute;inset:0;background:'+({{ $childVar }}.content.overlayColor||'#000')+';opacity:'+({{ $childVar }}.content.overlay||0.4)+';pointer-events:none'"></div>
                                            </template>
                                            <div style="position:relative;z-index:1">
                                                <h2 :style="'color:'+({{ $childVar }}.content.titleColor||'#fff')+';font-size:'+({{ $childVar }}.content.titleSize||30)+'px;font-weight:700;margin:0 0 12px'" x-text="{{ $childVar }}.content.title||'آماده شروع هستید؟'"></h2>
                                                <p :style="'color:'+({{ $childVar }}.content.subtitleColor||'#94a3b8')+';font-size:'+({{ $childVar }}.content.subtitleSize||16)+'px;margin:0 0 24px'" x-text="{{ $childVar }}.content.subtitle||'همین امروز با ما تماس بگیرید.'"></p>
                                                <a href="#" @click.stop
                                                    :style="'display:inline-block;background:'+({{ $childVar }}.content.btnBg||'#6366f1')+';color:'+({{ $childVar }}.content.btnColor||'#fff')+';padding:12px 32px;border-radius:8px;font-size:16px;font-weight:600;text-decoration:none'"
                                                    x-text="{{ $childVar }}.content.btnText||'شروع کنید'"></a>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- ══ PRICE TABLE ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'price-table'">
                                        <div style="display:flex;gap:16px;flex-wrap:wrap;direction:rtl;font-family:'Vazirmatn',sans-serif">
                                            <template x-for="plan in ({{ $childVar }}.content.plans||[])" :key="plan.name">
                                                <div :style="'flex:1;min-width:180px;border:2px solid '+(plan.featured ? ({{ $childVar }}.content.featuredBg||'#6366f1') : ({{ $childVar }}.content.cardBorderColor||'#e5e7eb'))+';border-radius:'+({{ $childVar }}.content.borderRadius||12)+'px;background:'+(plan.featured?({{ $childVar }}.content.featuredBg||'#6366f1'):({{ $childVar }}.content.cardBg||'#fff'))+';padding:20px;position:relative'">
                                                    <template x-if="plan.featured && {{ $childVar }}.content.featuredLabel">
                                                        <div :style="'position:absolute;top:-12px;right:50%;transform:translateX(50%);background:'+({{ $childVar }}.content.featuredBg||'#6366f1')+';color:#fff;font-size:11px;padding:2px 12px;border-radius:20px;white-space:nowrap'" x-text="{{ $childVar }}.content.featuredLabel"></div>
                                                    </template>
                                                    <div :style="'font-size:16px;font-weight:700;color:'+(plan.featured?'#fff':'#1e293b')+';margin-bottom:6px'" x-text="plan.name"></div>
                                                    <div :style="'font-size:26px;font-weight:800;color:'+(plan.featured?'#fff':'#1e293b')+';margin-bottom:4px'">
                                                        <span x-text="plan.price"></span>
                                                        <span :style="'font-size:13px;font-weight:400;color:'+(plan.featured?'rgba(255,255,255,0.7)':'#6b7280')" x-text="' '+{{ $childVar }}.content.currency+' / '+plan.period"></span>
                                                    </div>
                                                    <div style="border-top:1px solid rgba(128,128,128,0.2);margin:12px 0"></div>
                                                    <template x-for="feat in (plan.features||[])" :key="feat.text">
                                                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:7px">
                                                            <span :style="'font-size:13px;color:'+(feat.ok?({{ $childVar }}.content.checkColor||'#10b981'):({{ $childVar }}.content.crossColor||'#ef4444'))" x-text="feat.ok?'✓':'✕'"></span>
                                                            <span :style="'font-size:13px;color:'+(plan.featured?'rgba(255,255,255,0.85)':'#374151')+(feat.ok?'':';opacity:.5')" x-text="feat.text"></span>
                                                        </div>
                                                    </template>
                                                    <a href="#" @click.stop :style="'display:block;margin-top:14px;text-align:center;padding:9px 0;border-radius:7px;font-size:13px;font-weight:600;text-decoration:none;background:'+(plan.featured?'rgba(255,255,255,0.15)':'#6366f1')+';color:#fff;border:'+(plan.featured?'2px solid rgba(255,255,255,0.4)':'none')" x-text="plan.btnText||'شروع کنید'"></a>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <!-- ══ TOC ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'toc'">
                                        <div :style="'background:'+({{ $childVar }}.content.bgColor||'#f8fafc')+';border-radius:'+({{ $childVar }}.content.borderRadius||8)+'px;padding:'+({{ $childVar }}.content.padding||16)+'px;'+({{ $childVar }}.content.borderLeft!==false?'border-right:3px solid '+({{ $childVar }}.content.borderColor||'#6366f1')+';':'')+';font-family:Vazirmatn,sans-serif;direction:rtl'">
                                            <template x-if="{{ $childVar }}.content.showTitle !== false">
                                                <div :style="'font-size:'+({{ $childVar }}.content.titleSize||16)+'px;font-weight:700;color:'+({{ $childVar }}.content.titleColor||'#1e293b')+';margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #e5e7eb'" x-text="{{ $childVar }}.content.title||'فهرست مطالب'"></div>
                                            </template>
                                            <div>
                                                <template x-for="(it,i) in [{t:'مقدمه',l:'h2'},{t:'بخش اول',l:'h2'},{t:'جزئیات',l:'h3'},{t:'بخش دوم',l:'h2'},{t:'نتیجه‌گیری',l:'h2'}]" :key="i">
                                                    <div :style="'padding:5px 8px;'+(it.l==='h3'&&{{ $childVar }}.content.indentH3!==false?'padding-right:22px;':it.l==='h4'&&{{ $childVar }}.content.indentH4!==false?'padding-right:36px;':'')+';font-size:13px;color:'+({{ $childVar }}.content.linkColor||'#374151')+';cursor:pointer'"
                                                        x-text="({{ $childVar }}.content.style==='bullets'?'• ':{{ $childVar }}.content.style==='numbers'?(i+1)+'. ':'')+it.t"></div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- ══ TESTIMONIAL CAROUSEL ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'testimonial-carousel'">
                                        <div x-data="{
                                            _slide: 0,
                                            _timer: null,
                                            _items() { return {{ $childVar }}.content.items||[]; },
                                            _next() { if(this._items().length) this._slide=(this._slide+1)%this._items().length; },
                                            _prev() { if(this._items().length) this._slide=(this._slide-1+this._items().length)%this._items().length; },
                                            _startTimer() { if({{ $childVar }}.content.autoplay){ this._timer=setInterval(()=>this._next(), {{ $childVar }}.content.interval||4000); } },
                                            _stopTimer() { clearInterval(this._timer); }
                                        }" x-init="_startTimer()" @mouseenter="_stopTimer()" @mouseleave="_startTimer()"
                                        :style="'background:'+({{ $childVar }}.content.bgColor||'#f8fafc')+';border-radius:12px;padding:24px;position:relative;direction:rtl;font-family:Vazirmatn,sans-serif'">
                                            <template x-if="_items().length">
                                                <div>
                                                    <div :style="'background:'+({{ $childVar }}.content.cardBg||'#fff')+';border-radius:'+({{ $childVar }}.content.borderRadius||12)+'px;padding:24px;'+({{ $childVar }}.content.cardShadow?'box-shadow:0 4px 20px rgba(0,0,0,.08);':'')+';text-align:right'">
                                                        <template x-if="{{ $childVar }}.content.showRating">
                                                            <div style="margin-bottom:10px">
                                                                <template x-for="s in 5" :key="s">
                                                                    <span :style="'font-size:16px;color:'+(s<=(_items()[_slide].rating||5)?({{ $childVar }}.content.starColor||'#f59e0b'):'#d1d5db')">★</span>
                                                                </template>
                                                            </div>
                                                        </template>
                                                        <p :style="'color:'+({{ $childVar }}.content.textColor||'#374151')+';font-size:14px;line-height:1.7;margin:0 0 14px'" x-text="_items()[_slide].text||''"></p>
                                                        <div style="display:flex;align-items:center;gap:10px">
                                                            <template x-if="{{ $childVar }}.content.showAvatar && _items()[_slide].avatar">
                                                                <img :src="_items()[_slide].avatar" style="width:40px;height:40px;border-radius:50%;object-fit:cover">
                                                            </template>
                                                            <template x-if="{{ $childVar }}.content.showAvatar && !_items()[_slide].avatar">
                                                                <div style="width:40px;height:40px;border-radius:50%;background:#e5e7eb;display:flex;align-items:center;justify-content:center;font-size:14px;color:#9ca3af">👤</div>
                                                            </template>
                                                            <div>
                                                                <div :style="'font-weight:600;font-size:14px;color:'+({{ $childVar }}.content.nameColor||'#1e293b')" x-text="_items()[_slide].name||''"></div>
                                                                <div :style="'font-size:12px;color:'+({{ $childVar }}.content.roleColor||'#6b7280')" x-text="_items()[_slide].role||''"></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px">
                                                        <template x-if="{{ $childVar }}.content.showArrows">
                                                            <button @click.stop="_prev()" style="background:rgba(0,0,0,.07);border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;font-size:14px">‹</button>
                                                        </template>
                                                        <template x-if="{{ $childVar }}.content.showDots">
                                                            <div style="display:flex;gap:6px">
                                                                <template x-for="(it,di) in _items()" :key="di">
                                                                    <button @click.stop="_slide=di" :style="'width:8px;height:8px;border-radius:50%;border:none;cursor:pointer;background:'+(di===_slide?'#6366f1':'#d1d5db')"></button>
                                                                </template>
                                                            </div>
                                                        </template>
                                                        <template x-if="{{ $childVar }}.content.showArrows">
                                                            <button @click.stop="_next()" style="background:rgba(0,0,0,.07);border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;font-size:14px">›</button>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="!_items().length">
                                                <div style="text-align:center;padding:20px;color:#9ca3af;font-size:13px">نظری اضافه نشده</div>
                                            </template>
                                        </div>
                                    </template>

                                    <!-- ══ SITE LOGO ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'site-logo'">
                                        <div style="display:inline-flex;align-items:center;padding:4px">
                                            <template x-if="{{ $childVar }}.content.logoUrl">
                                                <a :href="{{ $childVar }}.content.link||'/'" style="display:inline-block">
                                                    <img :src="{{ $childVar }}.content.logoUrl"
                                                         :alt="{{ $childVar }}.content.alt||'لوگو'"
                                                         :style="'width:'+({{ $childVar }}.content.width||140)+'px;max-height:60px;object-fit:contain'">
                                                </a>
                                            </template>
                                            <template x-if="!{{ $childVar }}.content.logoUrl && {{ $childVar }}.content.showSiteName">
                                                <a :href="{{ $childVar }}.content.link||'/'"
                                                   :style="'font-size:20px;font-weight:700;color:'+({{ $childVar }}.content.siteNameColor||'#1e293b')+';text-decoration:none'"
                                                   x-text="'نام سایت'"></a>
                                            </template>
                                            <template x-if="!{{ $childVar }}.content.logoUrl && !{{ $childVar }}.content.showSiteName">
                                                <div :style="'width:'+({{ $childVar }}.content.width||140)+'px;height:44px;background:#f1f5f9;border:2px dashed #cbd5e1;border-radius:8px;display:flex;align-items:center;justify-content:center;gap:6px'">
                                                    <i class="fa-solid fa-image" style="color:#94a3b8;font-size:18px"></i>
                                                    <span style="font-size:11px;color:#94a3b8">لوگو سایت</span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <!-- ══ NAV MENU ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'nav-menu'">
                                        <nav :style="'display:flex;flex-direction:'+({{ $childVar }}.content.direction==='vertical'?'column':'row')+';gap:'+({{ $childVar }}.content.gap||24)+'px;align-items:center;flex-wrap:wrap;padding:6px'">
                                            <template x-for="(lbl, i) in ['خانه','درباره ما','خدمات','تماس با ما']" :key="i">
                                                <a href="#"
                                                   :style="'color:'+(i===0?'#6366f1':({{ $childVar }}.content.linkColor||'#1e293b'))+';font-size:'+({{ $childVar }}.content.fontSize||14)+'px;font-weight:'+({{ $childVar }}.content.fontWeight||500)+';text-decoration:none;white-space:nowrap'"
                                                   x-text="lbl"></a>
                                            </template>
                                        </nav>
                                    </template>

                                    <!-- ══ SEARCH BAR ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'search-bar'">
                                        <div :style="'display:flex;align-items:center;background:'+({{ $childVar }}.content.bgColor||'#f1f5f9')+';border-radius:'+({{ $childVar }}.content.borderRadius||8)+'px;padding:7px 12px;width:'+({{ $childVar }}.content.width||'180px')+';border:1px solid #e2e8f0;gap:8px'">
                                            <i class="fa-solid fa-magnifying-glass"
                                               :style="'color:'+({{ $childVar }}.content.iconColor||'#6366f1')+';font-size:14px;flex-shrink:0'"></i>
                                            <span :style="'font-size:13px;color:#94a3b8;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis'"
                                                  x-text="{{ $childVar }}.content.placeholder||'جستجو کنید...'"></span>
                                        </div>
                                    </template>

                                    <!-- ══ HEADER CART ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'header-cart'">
                                        <a :href="{{ $childVar }}.content.cartUrl||'/cart'"
                                           style="display:inline-flex;align-items:center;gap:4px;text-decoration:none;position:relative;padding:6px 8px">
                                            <template x-if="{{ $childVar }}.content.showLabel">
                                                <span :style="'font-size:13px;font-weight:500;color:'+({{ $childVar }}.content.iconColor||'#1e293b')">سبد خرید</span>
                                            </template>
                                            <span style="position:relative;display:inline-block">
                                                <i class="fa-solid fa-cart-shopping"
                                                   :style="'font-size:'+({{ $childVar }}.content.iconSize||22)+'px;color:'+({{ $childVar }}.content.iconColor||'#1e293b')"></i>
                                                <span :style="'position:absolute;top:-4px;right:-6px;background:'+({{ $childVar }}.content.badgeColor||'#6366f1')+';color:#fff;border-radius:50%;min-width:16px;height:16px;font-size:10px;display:flex;align-items:center;justify-content:center;font-weight:700'">3</span>
                                            </span>
                                        </a>
                                    </template>

                                    <!-- ══ HEADER BUTTON ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'header-button'">
                                        <a :href="{{ $childVar }}.content.url||'#'"
                                           :target="{{ $childVar }}.content.target||'_self'"
                                           :style="'display:inline-flex;align-items:center;justify-content:center;gap:6px;background:'+({{ $childVar }}.content.bgColor||'#6366f1')+';color:'+({{ $childVar }}.content.textColor||'#fff')+';padding:'+({{ $childVar }}.content.paddingY||10)+'px '+({{ $childVar }}.content.paddingX||20)+'px;border-radius:'+({{ $childVar }}.content.borderRadius||8)+'px;font-size:'+({{ $childVar }}.content.fontSize||14)+'px;font-weight:600;text-decoration:none'">
                                            <template x-if="{{ $childVar }}.content.icon">
                                                <i :class="{{ $childVar }}.content.icon"></i>
                                            </template>
                                            <span x-text="{{ $childVar }}.content.text||'دکمه'"></span>
                                        </a>
                                    </template>

                                </div>
                            </div>
                        </template>

                        <!-- CHILD CONTAINER -->
                        <template x-if="{{ $childVar }}.type !== 'widget'">
                            @include('artmentor::partials.container-node', ['nodeVar' => $childVar, 'depth' => $depth + 1, 'parentNodeVar' => $n])
                        </template>

                        <!-- Resize handle -->
                        <template x-if="{{ $n }}.layout.direction === 'row' && {{ $childVar }}.type !== 'widget' && {{ $childIdxVar }} < {{ $n }}.children.length - 1 && {{ $n }}.children[{{ $childIdxVar }} + 1].type !== 'widget'">
                            <div class="pb-resize-handle"
                                 :data-left-id="{{ $childVar }}.id"
                                 :data-right-id="{{ $n }}.children[{{ $childIdxVar }} + 1].id"
                                 :data-parent-id="{{ $n }}.id">
                            </div>
                        </template>

                    </div>
                </template>
            </template>

            <!-- Grid cell placeholders -->
            <template x-for="i in ({{ $n }}.structurePickerDismissed || {{ $n }}.children.length > 0 ? gridEmptyCells({{ $n }}) : [])" :key="'placeholder-' + {{ $n }}.id + '-' + i">
                <div class="pb-grid-cell-placeholder"
                     @click.stop="selectContainer({{ $n }}.id); $nextTick(() => pbSwitchTab('elements'))">
                    <span>&#65291;</span>
                </div>
            </template>
            @else
            <template x-if="{{ $n }}.children.length > 0">
                <div style="padding:12px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;color:#dc2626;font-size:11px;text-align:center;width:100%">
                    &#9888; حداکثر عمق تودرتو رسیده است ({{ $maxDepth }} سطح)
                </div>
            </template>
            @endif
        </div>
    </div>

</div>
