{{-- Recursive partial: renders one container/grid node and its descendants --}}
@php
    $maxDepth = config('builder.max_nesting_depth', 10);
    $n = $nodeVar;
    $parentN = $parentNodeVar ?? null;
    $childVar = 'n' . $depth;
    $childIdxVar = $childVar . 'Idx';
@endphp

<div class="pb-container-wrapper {{ $depth === 0 ? 'pb-depth-0' : 'pb-depth-n' }}"
     :class="{ 'pb-selected': selected && selected.id === {{ $n }}.id, 'pb-empty-self': {{ $n }}.children.length === 0, 'pb-hide-desktop': {{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideDesktop, 'pb-hide-tablet': {{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideTablet, 'pb-hide-mobile': {{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideMobile }"
     :data-container-id="{{ $n }}.id"
     :data-node-id="{{ $n }}.id"
     :style="containerWrapperStyle({{ $n }}, {{ $parentN ?: 'null' }})"
     @click.stop="selectContainer({{ $n }}.id)"
     @contextmenu.stop.prevent="openContextMenu($event, {{ $n }}.id)">

    <!-- Overlay bar -->
    <div class="pb-container-overlay">
        {{-- Settings handle (Phase 2.2/2.3): the element-type label lives
             inside this chip and the chip only exists on nested
             containers/columns — never on the top-level mother container.
             Click selects + opens the settings panel; it also doubles as
             the SortableJS drag handle (cursor:move, not pointer). --}}
        @if($depth > 0)
        <div class="pb-handle-chip pb-drag-handle"
             role="button" tabindex="0"
             @click.stop="openHandleSettings({{ $n }}.id)"
             @keydown.enter.stop="openHandleSettings({{ $n }}.id)"
             @keydown.space.stop.prevent="openHandleSettings({{ $n }}.id)"
             :title="'ویرایش ' + handleLabel({{ $n }}, {{ $depth }})"
             :aria-label="'ویرایش ' + handleLabel({{ $n }}, {{ $depth }})">
            <i class="fa-solid fa-up-down-left-right" aria-hidden="true"></i>
        </div>
        @else
        <span></span>
        @endif
        <div class="pb-overlay-actions">
            <button class="pb-overlay-btn" @click.stop="addChildContainer({{ $n }}.id)" title="افزودن فرزند">&#8862;</button>
            <button class="pb-overlay-btn" @click.stop="openWidgetPicker({{ $n }}.id)" title="افزودن ویجت" style="background:rgba(217,119,6,0.4)">&#9998;</button>
            <button class="pb-overlay-btn" @click.stop="duplicateContainer({{ $n }}.id)" title="تکثیر">&#9064;</button>
            <button class="pb-overlay-btn pb-overlay-danger" @click.stop="deleteContainer({{ $n }}.id)" title="حذف">&#10005;</button>
        </div>
        <template x-if="widgetPickerFor === {{ $n }}.id">
            <div class="pb-widget-picker" @click.stop>
                <button @click="addWidget({{ $n }}.id, 'heading')">H عنوان</button>
                <button @click="addWidget({{ $n }}.id, 'text')">&#182; متن</button>
                <button @click="addWidget({{ $n }}.id, 'html')">&#9001;/&#9002; HTML</button>
                <button @click="addWidget({{ $n }}.id, 'button')">&#9654; دکمه</button>
            </div>
        </template>
    </div>

    @if($depth > 0)
    <div class="pb-corner-settings"
         @click.stop="openHandleSettings({{ $n }}.id)"
         title="تنظیمات">
        <i class="fa-solid fa-square-caret-up" aria-hidden="true"></i>
    </div>
    @endif

    <!-- Container inner -->
    <div class="pb-container-inner"
         :style="generateContainerStyle({{ $n }}, activeBreakpoint)"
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

        <!-- Overlay layer -->
        <div x-show="{{ $n }}.style.overlay && {{ $n }}.style.overlay.enabled"
             :style="generateOverlayStyle({{ $n }})"
             style="position:absolute;inset:0;pointer-events:none;z-index:1"></div>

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
                    <div style="display:contents">

                        <!-- WIDGET -->
                        <template x-if="{{ $childVar }}.type === 'widget'">
                            <div class="pb-widget-wrapper"
                                 :class="{ 'pb-selected': selected && selected.id === {{ $childVar }}.id }"
                                 :data-container-id="{{ $childVar }}.id"
                                 @click.stop="selectContainer({{ $childVar }}.id)">
                                <div class="pb-widget-overlay">
                                    <div class="pb-overlay-label" style="color:white;font-size:11px" x-text="widgetLabel({{ $childVar }})"></div>
                                    <div class="pb-overlay-actions">
                                        <button class="pb-overlay-btn" @click.stop="duplicateContainer({{ $childVar }}.id)">&#9064;</button>
                                        <button class="pb-overlay-btn" @click.stop="deleteContainer({{ $childVar }}.id)" style="background:rgba(239,68,68,0.3)">&#10005;</button>
                                    </div>
                                </div>
                                <div class="pb-widget-preview" :style="generateWidgetStyle({{ $childVar }})">
                                    <template x-if="{{ $childVar }}.widget === 'heading'">
                                        <div :style="'font-size:'+({{ $childVar }}.content.fontSize||32)+'px;font-weight:'+({{ $childVar }}.content.fontWeight||700)+';color:'+({{ $childVar }}.content.color||'#1e293b')+';text-align:'+({{ $childVar }}.content.align||'right')+';padding:8px;margin:0'"
                                             x-text="{{ $childVar }}.content.text || 'عنوان'"></div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'text'">
                                        <div :style="'font-size:'+({{ $childVar }}.content.fontSize||16)+'px;line-height:'+({{ $childVar }}.content.lineHeight||1.8)+';color:'+({{ $childVar }}.content.color||'#374151')+';text-align:'+({{ $childVar }}.content.align||'right')+';padding:8px;margin:0;white-space:pre-wrap'"
                                             x-text="{{ $childVar }}.content.text || 'متن'"></div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'html'">
                                        <div style="padding:8px" x-html="{{ $childVar }}.content.html || ''"></div>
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
                                </div>
                            </div>
                        </template>

                        <!-- CHILD CONTAINER -->
                        <template x-if="{{ $childVar }}.type !== 'widget'">
                            @include('builder.partials.container-node', ['nodeVar' => $childVar, 'depth' => $depth + 1, 'parentNodeVar' => $n])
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
                     @click.stop="openWidgetPicker({{ $n }}.id)">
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
