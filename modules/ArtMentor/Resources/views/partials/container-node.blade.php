{{-- Recursive partial: renders ONE node's full markup (chrome + all widget-type
     branches + its own children-listing x-for). Rendered exactly ONCE, as the
     content of a shared HTML `template` tag (id=pb-node-tpl) in index.blade.php — NOT
     recursively @include'd per nesting level anymore (that caused a severe DOM
     bloat: 27 non-widget nodes-with-children on one real page × ~80KB of
     compiled markup per @include = an 80MB+ live DOM, which stalled Alpine's
     own initialization badly enough that trailing <script> tags never even
     parsed). Real recursion now happens at runtime, in JS: window.pbMountNode()
     (pagebuilder.js) clones #pb-node-tpl's content + calls Alpine.initTree() on
     it, once per actual node, and is invoked from the "CHILD CONTAINER" mount
     point below (search this file for pbMountNode) instead of a Blade @include.

     Because this file compiles ONE single time now (never per-depth), $n/
     $parentN/$childVar/$childIdxVar no longer need depth-suffixed names
     (n0/n1/n2...) to avoid PHP-compile-time collisions across recursion
     levels — they're fixed strings, always emitting the SAME Alpine directive
     text (e.g. "node.widget === 'heading'", "(child, childIdx) in
     node.children"). Alpine's own nested-scope shadowing (a fresh x-data on
     every cloned instance) correctly resolves "node"/"child" to whichever
     level's actual data is closest in the live scope chain — the same way
     nested JS closures shadow an outer variable of the same name. This is why
     $depth itself no longer exists as a PHP variable below: everywhere the
     old code read the PHP-interpolated {{ $depth }} (a compile-time number,
     different at each recursion level), the file now reads a bare JS `depth`
     identifier instead (part of the {node, depth, parentNode} scope that
     Alpine.data('pbNodeScope', ...) hands back for pbMountNode()'s clone). --}}
@php
    $maxDepth = config('builder.max_nesting_depth', 10);
    $n = 'node';
    $parentN = 'parentNode';
    $childVar = 'child';
    $childIdxVar = 'childIdx';
@endphp

<div class="pb-container-wrapper"
     :class="{ 'pb-depth-0': depth === 0, 'pb-depth-n': depth > 0, 'pb-selected': selected && selected.id === {{ $n }}.id, 'pb-empty-self': {{ $n }}.children.length === 0, 'pb-has-children': {{ $n }}.children.some(c => c.type === 'container'), 'pb-stretched': {{ $n }}.layout.stretchRows && depth === 0, 'pb-hide-desktop': {{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideDesktop, 'pb-hide-tablet': {{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideTablet, 'pb-hide-mobile': {{ $n }}.advanced.responsive && {{ $n }}.advanced.responsive.hideMobile }"
     :data-container-id="{{ $n }}.id"
     :data-node-id="{{ $n }}.id"
     {{-- depth>0: sizing lives on the real x-for item wrapper below (childWrapperStyle) —
          this just fills it, so the width/flex-basis math isn't applied twice.

          🐛🔴 ادامه ۱۱۸ — کاربر با اندازه‌گیری دقیق نشون داد فاصله‌ی بالای
          تصویر تا لبه‌ی کانتینرش با فاصله‌ی پایینش برابر نیست (بالا=۰،
          پایین=۱۶px، روی هر ۴ ستون یک ردیف ۴تایی). ریشه: `.pb-container-
          wrapper { margin-bottom: 16px }` (چند خط بالاتر همین فایل) یک
          قانون کاملاً سراسریه، بدون توجه به اینکه این کانتینر یک همسایه‌ی
          افقیه (ستون کنار ستون‌های دیگه‌ی یک ردیف) یا یک بلوک عمودیِ
          پشت‌سرهم. برای همسایه‌های افقی، margin-bottom هیچ نقشی نداره —
          فاصله‌ی واقعی بین ستون‌ها از layout.gap.col میاد، نه از این
          margin — فقط یک فضای خالیِ بی‌دلیل ته جعبه می‌ذاره. برای
          کانتینرهای پشت‌سرهمِ عمودی (parent.layout.direction==='column'،
          یا پیش‌فرض ستونی) این margin دقیقاً همون فاصله‌ی بین بخش‌هاست و
          باید بمونه. رفع: فقط وقتی مادر واقعاً ردیفیه (direction==='row')،
          margin-bottom با ۰ override می‌شه. --}}
     :style="depth > 0 ? ('width:100%;height:100%' + (({{ $parentN }} && {{ $parentN }}.layout && {{ $parentN }}.layout.direction === 'row') ? ';margin-bottom:0' : '')) : containerWrapperStyle({{ $n }}, {{ $parentN }})"
     @click.stop="selectContainer({{ $n }}.id)"
     @contextmenu.stop.prevent="openContextMenu($event, {{ $n }}.id)">

    {{-- Chip: mother (depth-0) containers only — DOM order + / ::: / ×, and
         .pb-container-overlay has direction:ltr so that DOM order IS the
         visual left-to-right order (not reversed by the page's RTL). --}}
    <template x-if="depth === 0">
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
             :title="'ویرایش ' + handleLabel({{ $n }}, depth)"
             :aria-label="'ویرایش ' + handleLabel({{ $n }}, depth)">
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
    </template>

    <template x-if="depth > 0">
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
    </template>

    <!-- Container inner -->
    <div class="pb-container-inner"
         :style="generateContainerStyle({{ $n }}, activeBreakpoint, 'normal', depth)"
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
                 'empty': depth === 0 && {{ $n }}.children.length === 0 && {{ $n }}.layout.containerType !== 'grid' && !!{{ $n }}.structurePickerDismissed,
                 'empty-nested': depth > 0 && {{ $n }}.children.length === 0 && {{ $n }}.layout.containerType !== 'grid' && !!{{ $n }}.structurePickerDismissed,
                 'pb-grid-area': {{ $n }}.layout.containerType === 'grid'
             }"
             :style="childrenAreaStyle({{ $n }})"
             :data-parent-id="{{ $n }}.id">

            {{-- ادامه ۱۷۱ — بازسازی معماری loop-grid: چون `children` این
                 کانتینر همیشه خالیه (قالب دیگه فرزندِ خودش نیست، بلکه یک
                 Page مستقلِ جدا با loopGrid.templatePageId است)، بج/راهنما
                 مستقیم روی خودِ کانتینر loop-grid گیت شده، نه روی فرزندش. --}}
            <template x-if="{{ $n }}.layout.containerType === 'loop-grid' && !{{ $n }}.loopGrid.templatePageId">
                <div style="width:100%;min-height:60px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;padding:20px;color:#94a3b8;cursor:pointer"
                     @click.stop="selectContainer({{ $n }}.id)">
                    <i class="ti ti-template" style="font-size:22px" aria-hidden="true"></i>
                    <span style="font-size:12px;text-align:center;max-width:260px;line-height:1.6">هنوز الگویی برای این شبکه حلقه انتخاب نشده — از پنل تنظیمات سمت راست، «یک الگو ایجاد کنید» یا از الگوهای موجود یکی را انتخاب کنید</span>
                </div>
            </template>
            <template x-if="{{ $n }}.layout.containerType === 'loop-grid' && {{ $n }}.loopGrid.templatePageId">
                <div class="pb-loop-template-badge" title="این الگو روی سایت منتشرشده به‌ازای هر رکورد واقعی (پست/محصول/دسته‌بندی) یک‌بار تکرار می‌شود">
                    <i class="ti ti-repeat" aria-hidden="true"></i>
                    <span x-text="'الگو: ' + ({{ $n }}.loopGrid.templateName || 'بدون نام')"></span>
                    <a href="#" @click.stop.prevent="openLoopTemplateEditor({{ $n }}.loopGrid.templatePageId)"
                       style="pointer-events:auto;color:#fff;text-decoration:underline;margin-inline-start:4px;display:inline-flex;align-items:center;gap:2px">
                        <i class="ti ti-pencil" aria-hidden="true"></i> ویرایش
                    </a>
                </div>
            </template>

            {{-- ادامه ۱۷۳ — canvas-live-parity: به‌جای فقط یک بج، محتوای
                 واقعیِ رندرشده‌ی سرور (دقیقاً همون HTML که سایت منتشرشده با
                 رکوردهای واقعی نشون می‌ده — fetchLoopGridPreview()) مستقیم
                 داخل کانواس تزریق می‌شه. display:contents روی wrapper
                 لازمه چون .pb-children-area والدش display:grid داره — بدون
                 این، خودِ wrapper (نه آیتم‌های واقعی داخلش) تنها آیتم گرید
                 حساب می‌شد و چیدمان ستون‌بندی رو می‌شکست. --}}
            <template x-if="{{ $n }}.layout.containerType === 'loop-grid' && {{ $n }}.loopGrid.templatePageId && loopGridPreviewHtml[{{ $n }}.id] === undefined">
                <div style="grid-column:1/-1;width:100%;padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                    <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                </div>
            </template>
            <template x-if="{{ $n }}.layout.containerType === 'loop-grid' && {{ $n }}.loopGrid.templatePageId && loopGridPreviewHtml[{{ $n }}.id] !== undefined">
                <div x-html="loopGridPreviewHtml[{{ $n }}.id]" style="display:contents"></div>
            </template>

            {{-- چرخ و فلک حلقه — ویجت کاملاً مجزا از شبکه حلقه، همون سه
                 حالت (بدون‌الگو / بج‌الگو+پیش‌نمایش‌واقعی) با نام/آیکون
                 مستقل خودش. برخلاف شبکه‌حلقه، wrapper تزریق‌شده
                 `display:contents` نمی‌گیره — چون خودِ HTML کاروسل
                 (viewport>track>اسلایدها+فلش+نقاط) یک بلوک کاملاً خودمختاره،
                 نه «آیتم‌های grid که باید مستقیم promote بشن». --}}
            <template x-if="{{ $n }}.layout.containerType === 'loop-carousel' && !{{ $n }}.loopGrid.templatePageId">
                <div style="width:100%;min-height:60px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;padding:20px;color:#94a3b8;cursor:pointer"
                     @click.stop="selectContainer({{ $n }}.id)">
                    <i class="ti ti-refresh" style="font-size:22px" aria-hidden="true"></i>
                    <span style="font-size:12px;text-align:center;max-width:260px;line-height:1.6">هنوز الگویی برای این چرخ و فلک حلقه انتخاب نشده — از پنل تنظیمات سمت راست، «یک الگو ایجاد کنید» یا از الگوهای موجود یکی را انتخاب کنید</span>
                </div>
            </template>
            <template x-if="{{ $n }}.layout.containerType === 'loop-carousel' && {{ $n }}.loopGrid.templatePageId">
                <div class="pb-loop-template-badge" title="این الگو روی سایت منتشرشده به‌ازای هر رکورد واقعی به‌صورت اسلاید در یک کاروسل تکرار می‌شود">
                    <i class="ti ti-repeat" aria-hidden="true"></i>
                    <span x-text="'الگو: ' + ({{ $n }}.loopGrid.templateName || 'بدون نام')"></span>
                    <a href="#" @click.stop.prevent="openLoopTemplateEditor({{ $n }}.loopGrid.templatePageId)"
                       style="pointer-events:auto;color:#fff;text-decoration:underline;margin-inline-start:4px;display:inline-flex;align-items:center;gap:2px">
                        <i class="ti ti-pencil" aria-hidden="true"></i> ویرایش
                    </a>
                </div>
            </template>
            <template x-if="{{ $n }}.layout.containerType === 'loop-carousel' && {{ $n }}.loopGrid.templatePageId && loopGridPreviewHtml[{{ $n }}.id] === undefined">
                <div style="width:100%;padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                    <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                </div>
            </template>
            <template x-if="{{ $n }}.layout.containerType === 'loop-carousel' && {{ $n }}.loopGrid.templatePageId && loopGridPreviewHtml[{{ $n }}.id] !== undefined">
                <div x-html="loopGridPreviewHtml[{{ $n }}.id]"></div>
            </template>

            <!-- Persistent "+" for an empty column — always visible, not
                 hover-gated like the overlay bar's own "+" above.
                 ادامه ۱۷۱ — برای loop-grid/loop-carousel عمداً مخفیه: این
                 ناحیه دیگه محلی برای دراپ دستی ویجت/کانتینر نیست، فقط
                 نمایش‌دهنده‌ی empty-state/بج بالاست. -->
            <div class="pb-col-empty-add"
                 x-show="{{ $n }}.children.length === 0 && {{ $n }}.layout.containerType !== 'loop-grid' && {{ $n }}.layout.containerType !== 'loop-carousel'"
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
                 always closes whichever other picker was showing.
                 ادامه ۱۷۱ — برای loop-grid عمداً غیرفعاله (بدون فرزند دستی،
                 انتخاب preset ستون‌بندی اینجا بی‌معنی‌ست). -->
            <template x-if="{{ $n }}.children.length === 0 && !{{ $n }}.structurePickerDismissed && {{ $n }}.layout.containerType !== 'loop-grid' && {{ $n }}.layout.containerType !== 'loop-carousel'">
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

            <template x-if="depth < {{ $maxDepth }}">
            <template x-for="({{ $childVar }}, {{ $childIdxVar }}) in {{ $n }}.children" :key="{{ $childVar }}.id">
                <template x-if="true">
                    {{-- Real box always (never display:contents): SortableJS reads
                         getBoundingClientRect() on this DIRECT child of .pb-children-area
                         to compute drag geometry, and a display:contents element always
                         reports an all-zero rect — that broke reordering for anything
                         nested one level or more inside another container.

                         🐛🔴 pb-sort-item class (۲۰۲۶-۰۸-۲۶، ادامه ۱۱۳) — باگ واقعی
                         پیدا شد با دیتای زنده‌ی کاربر: این <div> همیشه یک
                         data-container-id داشت، ولی هیچ کلاس مشخصی نداشت. برای
                         کانتینرهای تودرتو (نه ویجت)، بلافاصله داخل همین دیو، خودِ
                         .pb-container-wrapper (شامل .pb-corner-settings.pb-drag-handle)
                         هم دوباره همون data-container-id رو تکرار می‌کنه (برای
                         دلایل دیگه‌ای — پیدا کردن راحت با querySelector در جاهای
                         مختلف کد). این یعنی از دیدِ SortableJS، وقتی می‌خواد از
                         روی دستگیره‌ی درگ بفهمه «این دستگیره مال کدوم آیتم قابل
                         جابجاییه»، closest('[data-container-id]') به اولین match
                         (که .pb-container-wrapper داخلیه، نه همین دیو بیرونی) گیر
                         می‌کنه — و چون .pb-container-wrapper خودش فرزند مستقیم
                         .pb-children-area نیست (این دیو بیرونیه که هست)، SortableJS
                         این رو یک آیتم معتبر تشخیص نمی‌ده و onStart هیچ‌وقت فایر
                         نمی‌شه. تأیید مستقیم شد: corner.closest('[data-container-id],
                         .pb-root-fragment') واقعاً .pb-container-wrapper رو
                         برمی‌گردوند، نه این دیو، و isClosestMatchADirectChildOfArea
                         === false بود. رفع: این دیو یک کلاس اختصاصی و بدون‌ابهام
                         (pb-sort-item) گرفت که .pb-container-wrapper هیچ‌وقت نداره؛
                         draggable حالا از این کلاس استفاده می‌کنه، نه از
                         data-container-id مشترک. --}}
                    <div class="pb-sort-item"
                         :data-container-id="{{ $childVar }}.id"
                         :style="childWrapperStyle({{ $n }}, {{ $childVar }}, {{ $childIdxVar }})">

                        <!-- WIDGET -->
                        <template x-if="{{ $childVar }}.type === 'widget'">
                            <div class="pb-widget-wrapper pb-drag-handle"
                                 :class="{ 'pb-selected': selected && selected.id === {{ $childVar }}.id }"
                                 :data-container-id="{{ $childVar }}.id"
                                 {{-- ادامه ۱۳۷ — جدا کننده (position:absolute) هیچ محدودیت
                                      طبیعی‌ای از ارتفاع واقعی این wrapper نداره؛ اگه ارتفاعِ
                                      تنظیم‌شده‌ی جدا کننده از خودِ ویجت (مثلاً یک فاصله‌گذار
                                      کوچیک) بیشتر باشه، بدون این clip می‌زد بیرون. فقط وقتی
                                      واقعاً یک جدا کننده‌ی فعال هست اعمال می‌شه، نه همیشه —
                                      تا سایه/افکت‌های دیگه‌ی ویجت‌های بدون جدا کننده کلیپ نشن. --}}
                                 :style="hasActiveShapeDivider({{ $childVar }}) ? 'overflow:hidden' : ''"
                                 @click.stop="selectContainer({{ $childVar }}.id)"
                                 @contextmenu.stop.prevent="openWidgetContextMenu($event, {{ $childVar }}.id)"
                                 @mouseenter="hoverPreviewId = {{ $childVar }}.id" @mouseleave="hoverPreviewId = null">
                                {{-- 🐛 رفع باگ واقعی (۲۰۲۶-۰۸-۲۶، گزارش کاربر: «شکل ماوس به حالت
                                     ممنوع در میاد») — ویجت‌ها اصلاً هیچ عنصر .pb-drag-handle ای
                                     نداشتن؛ چون initSortable() با handle:'.pb-drag-handle' تنظیم
                                     شده، بدون این کلاس، SortableJS هیچ‌وقت نقطه‌ی شروع معتبری برای
                                     درگ ویجت پیدا نمی‌کرد — گرفتن و کشیدن به مکانیزم native drag
                                     مرورگر می‌افتاد (که هیچ‌کس preventDefault نمی‌کرد) و cursor
                                     «ممنوع» رو نشون می‌داد. کلاس مستقیم روی خودِ .pb-widget-wrapper
                                     اضافه شد (نه یک دکمه‌ی جدا) — دقیقاً همون الگوی کانتینر
                                     (.pb-corner-settings.pb-drag-handle) که @click.stop روی همون
                                     عنصر دارد و بدون تداخل کار می‌کند، چون SortableJS فقط یک
                                     press-and-move واقعی رو درگ حساب می‌کنه، نه یک کلیک ساکن. --}}
                                {{-- Minimal widget controls: just an edit pencil top-left and a
                                     delete × top-right, both hover-only, no bar. --}}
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
                                {{-- ادامه ۱۳۶ — renderShapeDividers() (بخش «جدا کننده» تب استایل)
                                     قبلاً فقط برای کانتینرها صدا زده می‌شد (container-node.blade.php،
                                     چند خط بالاتر همین فایل، برای خودِ کانتینر) — هیچ‌جا برای ویجت‌ها
                                     صدا زده نمی‌شد. یعنی حتی بعد از رفع دیتا (defaultWidget()/backfill)،
                                     تنظیم یک نوع جدا کننده روی ویجت (مثل فاصله‌گذار) همچنان هیچ اثر
                                     بصری‌ای نداشت — چون هیچ‌جا این تابع با خودِ ویجت صدا زده نمی‌شد.
                                     همون تابع (کاملاً عمومی، فقط .style.shapeDividers می‌خونه) این‌جا
                                     هم صدا زده می‌شه؛ .pb-widget-wrapper از قبل position:relative
                                     داره، دقیقاً مثل کانتینر. --}}
                                <div x-html="renderShapeDividers({{ $childVar }})"></div>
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
                                    {{-- text/html/richtext/button below: no ;padding:8px on these
                                         outer divs — audited against every widget case in
                                         _render_functions.blade.php (the published-site renderer) and
                                         confirmed none of these five add their own wrapper padding
                                         (text: bare <p style="...margin:0">, html: raw content with no
                                         wrapper at all, richtext: bare .pb-richtext div, button: bare
                                         text-align div, video: bare text-align div) — the widget's own
                                         real padding already comes from .pb-widget-preview
                                         (generateWidgetStyle()) on both sides. This extra 8px only ever
                                         existed here, in canvas-only hardcoded markup, doubling the real
                                         gap in the editor while the published site was always correct.
                                         Several OTHER widgets (divider, icon, counter, image-box,
                                         icon-box, icon-list, progress-bar, testimonial) were checked too
                                         and their padding here genuinely matches their PHP counterpart —
                                         intentional content-level spacing, not this bug, left alone. --}}
                                    <template x-if="{{ $childVar }}.widget === 'text'">
                                        <div :style="'font-size:'+({{ $childVar }}.content.fontSize||16)+'px;line-height:'+({{ $childVar }}.content.lineHeight||1.8)+';color:'+({{ $childVar }}.content.color||'#374151')+';text-align:'+({{ $childVar }}.content.align||'right')+';margin:0;white-space:pre-wrap'"
                                             x-text="{{ $childVar }}.content.text || 'متن'"></div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'html'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>
                                    {{-- ویرایشگر متن پیشرفته (TinyMCE) — محتوا را مستقیم رندر می‌کند.
                                         class="pb-richtext" (not just a plain div) matters: it's the
                                         same selector generateRichTextContentStyle()'s extraCss (link
                                         color/hover, paragraph spacing, drop cap) targets via
                                         `[data-container-id="ID"] .pb-richtext`, mirroring the real
                                         published-site markup exactly so canvas and live site style
                                         the same element. Base direction/font-family/line-height/
                                         font-size are defaults BEFORE the dynamic part in the same
                                         :style (never a separate static style="" alongside it — that
                                         combination has bitten this codebase before, see the Alpine
                                         notes near the top of index.blade.php), so any real value the
                                         user sets (fontSize, lineHeight, ...) correctly wins by simply
                                         appearing later in the same style string. --}}
                                    <template x-if="{{ $childVar }}.widget === 'richtext'">
                                        <div>
                                            <div class="pb-richtext"
                                                 :style="'direction:rtl;font-family:Vazirmatn,Tahoma,sans-serif;line-height:1.8;font-size:16px;' + generateRichTextContentStyle({{ $childVar }}).wrapperStyle"
                                                 x-html="{{ $childVar }}.content.html || '<p style=\'color:#94a3b8;text-align:center;padding:12px\'>ویرایشگر متن پیشرفته — محتوا اینجا نمایش می‌یابد</p>'"></div>
                                            <template x-if="generateRichTextContentStyle({{ $childVar }}).extraCss">
                                                <div x-html="'<style>' + generateRichTextContentStyle({{ $childVar }}).extraCss + '</style>'"></div>
                                            </template>
                                        </div>
                                    </template>
                                    {{-- ۲۰۲۶-۰۸-۲۳: این یک بلوک هاردکد جدا بود (دقیقاً همون کلاس
                                         باگ «dual-render-path» که برای heading قبلاً مستند و رفع
                                         شده بود) — مسیر جدا از renderWidgetHTML(), یعنی هر تغییری
                                         که روی تراز/کشیده‌شدن دکمه در pagebuilder.js اعمال می‌شد
                                         هیچ‌وقت واقعاً توی کانواس دیده نمی‌شد؛ فقط روی سایت
                                         منتشرشده اثر داشت. با fallback مشترک جایگزین شد. --}}
                                    <template x-if="{{ $childVar }}.widget === 'button'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'image'">
                                        {{-- No ;padding:8px here — this div used to add its own 8px
                                             INSIDE the widget on top of the real widget-level padding
                                             .pb-widget-preview already applies (generateWidgetStyle()),
                                             doubling it to 16px total in canvas only. The published PHP
                                             render (case 'image' in _render_functions.blade.php) never
                                             had this extra layer, so the image sat correctly against the
                                             padding boundary there while floating with double the gap in
                                             the editor — confirmed live: 16px measured in canvas vs the
                                             expected 8px. --}}
                                        <div :style="'text-align:'+({{ $childVar }}.content.align||'center')">
                                            {{-- ادامه ۱۴۵ — تصویر پویا: کانواس هیچ‌وقت به رکورد واقعی
                                                 دسترسی نداره، فقط یک جعبه‌ی placeholder نشون می‌ده (دقیقاً
                                                 همون رفتار خودِ کانواس المنتور برای هر دیتای پویا). تصویر
                                                 واقعی فقط سمت PHP (سایت منتشرشده) جایگزین می‌شه. --}}
                                            <template x-if="{{ $childVar }}.content.dynamicSource === 'image'">
                                                <div style="padding:24px;background:#f1f5f9;border:2px dashed #cbd5e1;border-radius:8px;color:#94a3b8;text-align:center">
                                                    <i class="ti ti-photo" style="font-size:24px;display:block;margin-bottom:6px"></i>
                                                    <span style="font-size:12px">[تصویر آیتم]</span>
                                                </div>
                                            </template>
                                            {{-- cursor:pointer فقط برای نشون‌دادن حالت (linkTo!=='none')؛
                                                 خودِ کلیک واقعی این‌جا هیچ‌وقت واقعاً فایر نمی‌شه چون
                                                 .pb-widget-preview عمداً pointer-events:none داره (تا
                                                 کلیک از این المان رد بشه به .pb-widget-wrapper برای
                                                 انتخاب ویجت) — دقیقاً همون محدودیت شناخته‌شده‌ای که برای
                                                 حاشیه/سایه/پس‌زمینه‌ی ویجت‌ها هم مستند شده. رفتار واقعیِ
                                                 «فایل رسانه = لایت‌باکس» / «آدرس سفارشی = باز شدن لینک»
                                                 فقط روی سایت منتشرشده (که این محدودیت رو نداره) واقعاً
                                                 اجرا می‌شه — pbImageCaptionText/case 'image' در
                                                 _render_functions.blade.php + اسکریپت لایت‌باکس در
                                                 render.blade.php. --}}
                                            <img x-show="{{ $childVar }}.content.src && {{ $childVar }}.content.dynamicSource !== 'image'"
                                                 :src="{{ $childVar }}.content.src || ''"
                                                 :alt="{{ $childVar }}.content.alt || ''"
                                                 :style="'max-width:'+({{ $childVar }}.content.width||'100%')+';height:auto;display:inline-block'+({{ $childVar }}.content.linkTo!=='none'?';cursor:pointer':'')">
                                            {{-- زیرنویس — همیشه زیر خودِ عکس، داخل همون کانتینر (نه یک
                                                 محل جدا) طبق درخواست صریح کاربر (2026-08-25).
                                                 imageCaptionText() منطق «پیوست کپشن = نام فایل» /
                                                 «کپشن دلخواه = content.caption» رو یک‌جا نگه می‌داره،
                                                 آینه‌ی دقیق pbImageCaptionText() سمت PHP. --}}
                                            <template x-if="imageCaptionText({{ $childVar }})">
                                                <div style="font-size:13px;color:#6b7280;margin-top:6px" x-text="imageCaptionText({{ $childVar }})"></div>
                                            </template>
                                            <div x-show="!{{ $childVar }}.content.src && {{ $childVar }}.content.dynamicSource !== 'image'"
                                                 style="padding:24px;background:#f1f5f9;border:2px dashed #cbd5e1;border-radius:8px;color:#94a3b8;text-align:center">🖼 تصویر را انتخاب کنید</div>
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'video'">
                                        {{-- wrapper خودش هم به همون max-width محدود می‌شه (نه فقط خودِ
                                             ویدیو) — قبلاً wrapper همیشه عرض کامل ردیف می‌موند (فقط
                                             text-align روی خودِ ویدیوی داخلش اثر داشت)، یعنی لایه‌ی پوشش
                                             (overlay، که با inset:0 دقیقاً اندازه‌ی همین wrapper رو
                                             می‌گیره) وقتی «عرض» کم می‌شد فقط از ارتفاع (تبعیت از ویدیوی
                                             کوچک‌شده) جمع می‌شد، نه از عرض — آینه‌ی دقیق رندرر PHP. --}}
                                        <div :style="'position:relative;max-width:'+({{ $childVar }}.content.width||100)+'%;'+({{ $childVar }}.content.align==='center'?'margin-inline:auto':({{ $childVar }}.content.align==='left'?'margin-inline-start:auto':''))">
                                            {{-- pointer-events:auto — این ویجت خاص، طبق درخواست صریح کاربر
                                                 (2026-08-25)، باید داخل خودِ کانواس هم واقعاً قابل‌پخش باشه؛
                                                 .pb-widget-preview یک لایه بالاتر عمداً pointer-events:none
                                                 داره (برای اولویت‌دادن به انتخاب ویجت با کلیک)، اما CSS
                                                 اجازه می‌ده یک فرزند مشخص دوباره auto رو صریح بخواد، بدون
                                                 اینکه اون قانون سراسری برای بقیه‌ی ویجت‌ها دست بخوره. --}}
                                            {{-- نسبت ابعاد ویدئو (تب استایل، content.aspectRatio، فرمت
                                                 "16:9") — اولویت با نسبت انتخاب‌شده است، نه نسبت واقعی
                                                 فایل/YouTube، ولی بدون دفرمه‌شدن (اصلاح‌شده، 2026-08-25):
                                                 object-fit:cover — اگه بخشی از ویدیو داخل کادر جا نشه،
                                                 همون برش می‌خوره و دیده نمی‌شه، نه اینکه کشیده/دفرمه بشه. --}}
                                            <template x-if="{{ $childVar }}.content.src && {{ $childVar }}.content.type === 'youtube'">
                                                <iframe :src="pbYoutubeEmbed({{ $childVar }}.content.src)"
                                                        :style="'display:block;width:100%;aspect-ratio:'+(({{ $childVar }}.content.aspectRatio||'16:9').replace(':','/'))+';border:0;border-radius:6px;pointer-events:auto'"
                                                        allowfullscreen></iframe>
                                            </template>
                                            <template x-if="{{ $childVar }}.content.src && {{ $childVar }}.content.type !== 'youtube'">
                                                <video :src="{{ $childVar }}.content.src"
                                                       :poster="{{ $childVar }}.content.poster || ''"
                                                       :style="'display:block;width:100%;aspect-ratio:'+(({{ $childVar }}.content.aspectRatio||'16:9').replace(':','/'))+';object-fit:cover;background:#000;pointer-events:auto'"
                                                       :autoplay="{{ $childVar }}.content.autoplay"
                                                       :loop="{{ $childVar }}.content.loop"
                                                       :muted="{{ $childVar }}.content.muted || {{ $childVar }}.content.autoplay"
                                                       :controls="{{ $childVar }}.content.controls !== false"></video>
                                            </template>
                                            <template x-if="!{{ $childVar }}.content.src">
                                                <div style="padding:24px;background:#f1f5f9;border:2px dashed #cbd5e1;border-radius:8px;color:#94a3b8;text-align:center">▷ آدرس ویدیو را وارد کنید</div>
                                            </template>
                                            {{-- پوشش روی تصویر (Image Overlay) — طبق سورس واقعی Widget_Video
                                                 المنتور. کلیک روی خودِ پوشش (pbPlayVideoOverlay) پخش واقعی
                                                 رو شروع می‌کنه و خودِ پوشش رو (فقط برای همین session
                                                 ویرایشگر، بدون ذخیره در دیتا) مخفی می‌کنه — آینه‌ی دقیق
                                                 رندرر PHP/render.blade.php. --}}
                                            {{-- آیکون پخش نباید به انتخاب «تصویر پوشش» وابسته باشه —
                                                 این دو مستقل از همدیگه‌ان (کاربر می‌تونه فقط آیکون رو
                                                 بخواد، بدون هیچ تصویر کاوری). --}}
                                            <template x-if="{{ $childVar }}.content.src && {{ $childVar }}.content.overlayEnabled && ({{ $childVar }}.content.overlayImage || {{ $childVar }}.content.showPlayIcon) && !videoOverlayDismissed[{{ $childVar }}.id]">
                                                <div :style="'position:absolute;inset:0;cursor:pointer;pointer-events:auto;' + ({{ $childVar }}.content.overlayImage ? ('background-image:url(\'' + {{ $childVar }}.content.overlayImage + '\');background-size:cover;background-position:center;') : '') + 'display:flex;align-items:center;justify-content:center'"
                                                     @click="pbPlayVideoOverlay($event, {{ $childVar }})"
                                                     x-html="videoPlayIconHtml({{ $childVar }})"></div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'divider'">
                                        <div :style="'padding:8px;text-align:'+({{ $childVar }}.content.align||'center')">
                                            <hr :style="'display:inline-block;border:none;border-top:' + ({{ $childVar }}.content.thickness||1) + 'px ' + ({{ $childVar }}.content.style||'solid') + ' ' + ({{ $childVar }}.content.color||'#e5e7eb') + ';width:' + ({{ $childVar }}.content.width||'100%')">
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'spacer'">
                                        <div :style="'height:' + spacerHeightCss({{ $childVar }}) + ';background:repeating-linear-gradient(45deg,transparent,transparent 5px,rgba(99,102,241,0.05) 5px,rgba(99,102,241,0.05) 10px)'"></div>
                                    </template>

                                    {{-- ── NEW WIDGETS ─────────────────────────────────── --}}

                                    {{-- بازسازی ۲۰۲۶-۰۸-۲۶: بلوک هاردکد جدای قدیمی (دقیقاً همون
                                         کلاس باگ dual-render-path که برای heading/button/... قبلاً
                                         رفع شده بود) حذف شد — الان از fallback مشترک
                                         renderWidgetHTML() استفاده می‌کنه، تا هر تغییری در منطق
                                         رندر آیکون (JS) خودکار در کانواس هم دیده بشه. --}}
                                    <template x-if="{{ $childVar }}.widget === 'icon'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'alert'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'star-rating'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'counter'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'audio'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'menu-anchor'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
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
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'icon-list'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'progress-bar'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'testimonial'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'social-icons'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    {{-- ادامه ۱۴۱ — قبلاً یک بلوک placeholder کاملاً جدا و
                                         هاردکد بود (همون کلاس باگ dual-render-path که برای
                                         چند ویجت دیگه قبلاً این‌جا رفع شده)؛ الان مستقیم از
                                         renderWidgetHTML() که واقعاً iframe نقشه رو می‌سازه
                                         استفاده می‌کنه، دقیقاً مثل social-icons بالاش. --}}
                                    <template x-if="{{ $childVar }}.widget === 'google-map'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    {{-- ادامه ۱۴۴ — ویجت گالری، تازه‌ساز، عمداً از همون اول
                                         delegate به renderWidgetHTML() (نه یک بلوک هاردکد جدا)
                                         تا دیگه هیچ‌وقت باگ dual-render-path (مثل نقشه گوگل/
                                         قبلی‌ها) تکرار نشه. --}}
                                    <template x-if="{{ $childVar }}.widget === 'gallery'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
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
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <template x-if="{{ $childVar }}.widget === 'image-gallery'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ── Image Carousel — بازطراحی ۲۰۲۶-۰۹-۱۹ (ترک واقعی چندعکسی، نه crossfade تک‌عکسی) ── -->
                                    <template x-if="{{ $childVar }}.widget === 'image-carousel'">
                                        <div style="position:relative"
                                             x-data="{
                                                 _slide: 0, _timer: null,
                                                 _imgs() { return {{ $childVar }}.content.images || []; },
                                                 _spv() { var n=this._imgs().length||1; return Math.max(1, Math.min(n, {{ $childVar }}.content.slidesPerView||3)); },
                                                 _visible() { var imgs=this._imgs(), n=imgs.length; if(!n) return []; var spv=this._spv(), out=[]; for(var i=0;i<spv;i++){ out.push(imgs[(this._slide+i)%n]); } return out; },
                                                 _next() { var n=this._imgs().length; if(n) this._slide=(this._slide+1)%n; },
                                                 _prev() { var n=this._imgs().length; if(n) this._slide=(this._slide-1+n)%n; },
                                                 _start() { if({{ $childVar }}.content.autoplay){ this._timer=setInterval(()=>this._next(), {{ $childVar }}.content.autoplaySpeed||3000); } },
                                                 _stop() { clearInterval(this._timer); }
                                             }"
                                             x-init="_start()" @mouseenter.stop="if({{ $childVar }}.content.pauseOnHover) _stop()" @mouseleave.stop="_start()">
                                            <template x-if="_imgs().length">
                                                <div :style="'display:flex;direction:ltr;gap:'+({{ $childVar }}.content.gap||16)+'px;overflow:hidden'">
                                                    <template x-for="(cimg, cimgIdx) in _visible()" :key="cimgIdx">
                                                        <img :src="cimg.src||cimg" :alt="cimg.alt||''"
                                                             :style="'flex:0 0 calc((100% - '+(({{ $childVar }}.content.gap||16)*(_spv()-1))+'px)/'+_spv()+');height:'+({{ $childVar }}.content.height||220)+'px;object-fit:'+({{ $childVar }}.content.objectFit||'cover')+';border-radius:'+({{ $childVar }}.content.borderRadius||8)+'px;display:block'">
                                                    </template>
                                                </div>
                                            </template>
                                            <template x-if="!_imgs().length">
                                                <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:180px;color:#94a3b8;background:#f1f5f9;border-radius:8px">
                                                    <i class="ti ti-carousel-horizontal" style="font-size:32px;margin-bottom:8px"></i>
                                                    <div style="font-size:12px">تصاویر هنوز اضافه نشده</div>
                                                </div>
                                            </template>
                                            <!-- Arrows -->
                                            <template x-if="{{ $childVar }}.content.showArrows && _imgs().length > 1">
                                                <div>
                                                    <button @click.stop="_prev()" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.4);color:#fff;border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;font-size:14px;display:flex;align-items:center;justify-content:center"><i class="fa-solid fa-chevron-right"></i></button>
                                                    <button @click.stop="_next()" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.4);color:#fff;border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;font-size:14px;display:flex;align-items:center;justify-content:center"><i class="fa-solid fa-chevron-left"></i></button>
                                                </div>
                                            </template>
                                            <!-- Dots -->
                                            <template x-if="{{ $childVar }}.content.showDots && _imgs().length > 1">
                                                <div style="position:absolute;bottom:10px;left:50%;transform:translateX(-50%);display:flex;gap:6px">
                                                    <template x-for="(dot, dotIdx) in _imgs()" :key="dotIdx">
                                                        <button @click.stop="_slide=dotIdx" :style="'width:8px;height:8px;border-radius:50%;border:none;cursor:pointer;transition:background .2s;background:'+(dotIdx===_slide?'#fff':'rgba(255,255,255,.5)')"></button>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <!-- ── Slides (اسلاید) ── -->
                                    <template x-if="{{ $childVar }}.widget === 'slides'">
                                        <div x-data="{
                                                _i: 0, _timer: null, _stopped: false,
                                                _sl() { return ({{ $childVar }}.content.slides || [])[this._i] || {}; },
                                                _nav(kind) { var n=({{ $childVar }}.content.navigation)||'arrows-dots'; return n==='arrows-dots' || n===kind; },
                                                _interact() { if ({{ $childVar }}.content.pauseOnInteraction && this._timer) { clearInterval(this._timer); this._timer=null; this._stopped=true; } },
                                            }"
                                             x-init="_timer = {{ $childVar }}.content.autoplay ? setInterval(() => { var n=({{ $childVar }}.content.slides||[]).length; if(n) _i=(_i+1)%n; }, {{ $childVar }}.content.autoplaySpeed||5000) : null"
                                             @mouseenter.stop="if({{ $childVar }}.content.pauseOnHover && _timer) clearInterval(_timer)"
                                             @mouseleave.stop="if({{ $childVar }}.content.autoplay && !({{ $childVar }}.content.pauseOnInteraction && _stopped)) _timer = setInterval(() => { var n=({{ $childVar }}.content.slides||[]).length; if(n) _i=(_i+1)%n; }, {{ $childVar }}.content.autoplaySpeed||5000)"
                                             :style="'position:relative;overflow:hidden;height:'+(({{ $childVar }}.content.height && {{ $childVar }}.content.height.unit==='px')?Math.min(900,{{ $childVar }}.content.height.value||420):420)+'px;background:#111'">
                                            <template x-if="({{ $childVar }}.content.slides||[]).length === 0">
                                                <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:#94a3b8">
                                                    <i class="ti ti-slideshow" style="font-size:32px;margin-bottom:8px"></i>
                                                    <div style="font-size:12px">اسلایدی هنوز اضافه نشده</div>
                                                </div>
                                            </template>
                                            <template x-if="({{ $childVar }}.content.slides||[]).length > 0">
                                                <div :style="'position:absolute;inset:0;transition:opacity .5s;background-color:'+(_sl().backgroundColor||'#1967d2')+(_sl().backgroundImage ? ';background-image:url(\''+_sl().backgroundImage+'\');background-size:cover;background-position:center' : '')">
                                                    <div :style="'position:relative;z-index:2;height:100%;display:flex;flex-direction:column;padding:32px;'
                                                        +'align-items:'+(_sl().customStyle ? ({right:'flex-end',center:'center',left:'flex-start'}[_sl().hAlign]||'center') : 'center')+';'
                                                        +'justify-content:'+(_sl().customStyle ? ({top:'flex-start',middle:'center',bottom:'flex-end'}[_sl().vAlign]||'center') : 'center')+';'
                                                        +'text-align:'+(_sl().customStyle ? (_sl().textAlign||'center') : 'center')+';'
                                                        +'color:'+((_sl().customStyle && _sl().contentColor) ? _sl().contentColor : '#fff')+';'
                                                        +((_sl().customStyle && _sl().textShadow && _sl().textShadow.enabled) ? ('--pb-sl-shadow:'+(_sl().textShadow.offsetX||0)+'px '+(_sl().textShadow.offsetY||0)+'px '+(_sl().textShadow.blur||0)+'px '+_sl().textShadow.color+';') : '')">
                                                        <div :style="'font-size:30px;font-weight:800;margin-bottom:14px;max-width:70%;line-height:1.3;text-shadow:var(--pb-sl-shadow,none)'" x-text="_sl().title" x-show="_sl().title"></div>
                                                        <div :style="'font-size:14px;margin-bottom:14px;max-width:60%;line-height:1.7;text-shadow:var(--pb-sl-shadow,none)'" x-text="_sl().description" x-show="_sl().description"></div>
                                                        <a href="#" @click.prevent x-show="_sl().buttonText" x-text="_sl().buttonText"
                                                            style="padding:9px 22px;border:none;border-radius:6px;font-size:13px;cursor:pointer;background:#1967d2;color:#fff;text-decoration:none;display:inline-block;text-shadow:var(--pb-sl-shadow,none)"></a>
                                                    </div>
                                                </div>
                                            </template>
                                            <!-- Arrows -->
                                            <!-- pointer-events:auto لازمه چون .pb-widget-preview یک لایه
                                                 بالاتر عمداً pointer-events:none داره (اولویت با انتخاب
                                                 ویجت با کلیک) — دقیقاً همون قانون مستندشده‌ی ویجت ویدیو
                                                 بالاتر؛ بدون این override، پیکان/نقطه‌ها دیده می‌شن ولی
                                                 کلیک روشون هیچ‌وقت واقعاً فایر نمی‌شه، فقط ویجت رو انتخاب
                                                 می‌کنه. -->
                                            <template x-if="_nav('arrows') && ({{ $childVar }}.content.slides||[]).length > 1">
                                                <div style="pointer-events:none">
                                                    <button @click.stop="_interact(); var n=({{ $childVar }}.content.slides||[]).length; _i=(_i-1+n)%n" style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.2);color:#fff;border:none;border-radius:50%;width:36px;height:36px;cursor:pointer;font-size:14px;display:flex;align-items:center;justify-content:center;z-index:3;pointer-events:auto"><i class="fa-solid fa-chevron-right"></i></button>
                                                    <button @click.stop="_interact(); var n=({{ $childVar }}.content.slides||[]).length; _i=(_i+1)%n" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.2);color:#fff;border:none;border-radius:50%;width:36px;height:36px;cursor:pointer;font-size:14px;display:flex;align-items:center;justify-content:center;z-index:3;pointer-events:auto"><i class="fa-solid fa-chevron-left"></i></button>
                                                </div>
                                            </template>
                                            <!-- Dots -->
                                            <template x-if="_nav('dots') && ({{ $childVar }}.content.slides||[]).length > 1">
                                                <div style="position:absolute;bottom:14px;left:50%;transform:translateX(-50%);display:flex;gap:7px;z-index:3;pointer-events:none">
                                                    <template x-for="(dot, di) in ({{ $childVar }}.content.slides||[])" :key="di">
                                                        <button @click.stop="_interact(); _i=di" :style="'width:9px;height:9px;border-radius:50%;border:none;cursor:pointer;transition:background .2s;pointer-events:auto;background:'+(di===_i?'#fff':'rgba(255,255,255,.4)')"></button>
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

                                    <template x-if="['product-categories','toc','nav-menu'].includes({{ $childVar }}.widget)">
                                        <div x-html="renderWidgetHTML({{ $childVar }})" style="padding:4px"></div>
                                    </template>

                                    {{-- ادامه ۱۷۸ — ویجت «محصولات» طبق قانون canvas-live-parity
                                         دیگه از placeholder جدا نیست: HTMLِ واقعیِ رندرشده‌ی سرور
                                         (همون تابعی که سایت منتشرشده استفاده می‌کنه،
                                         pbRenderProductsGridInner()، از طریق fetchProductsPreview())
                                         مستقیم تزریق می‌شه — نام/عکس/قیمت واقعی محصولات، دقیقاً
                                         همون چیزی که کاربر روی سایت واقعی می‌بینه. --}}
                                    <template x-if="{{ $childVar }}.widget === 'products' && productsPreviewHtml[{{ $childVar }}.id] === undefined">
                                        <div style="padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                                            <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'products' && productsPreviewHtml[{{ $childVar }}.id] !== undefined">
                                        <div x-html="productsPreviewHtml[{{ $childVar }}.id]" style="padding:4px"></div>
                                    </template>

                                    {{-- ادامه ۱۸۰ — همون canvas-live-parity، این‌بار برای ویجت
                                         مستقل «محصولات حرفه‌ای». --}}
                                    <template x-if="{{ $childVar }}.widget === 'products-pro' && productsProPreviewHtml[{{ $childVar }}.id] === undefined">
                                        <div style="padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                                            <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'products-pro' && productsProPreviewHtml[{{ $childVar }}.id] !== undefined">
                                        <div x-html="productsProPreviewHtml[{{ $childVar }}.id]" style="padding:4px"></div>
                                    </template>

                                    {{-- همون canvas-live-parity، این‌بار برای ویجت مستقل
                                         «دسته‌های محصولات». --}}
                                    <template x-if="{{ $childVar }}.widget === 'product-categories' && productCategoriesPreviewHtml[{{ $childVar }}.id] === undefined">
                                        <div style="padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                                            <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'product-categories' && productCategoriesPreviewHtml[{{ $childVar }}.id] !== undefined">
                                        <div x-html="productCategoriesPreviewHtml[{{ $childVar }}.id]" style="padding:4px"></div>
                                    </template>

                                    {{-- ۲۰۲۶-۱۰-۱۸ — همون canvas-live-parity، این‌بار برای ویجت «شبکه مطالب». --}}
                                    <template x-if="{{ $childVar }}.widget === 'posts-grid' && postsGridPreviewHtml[{{ $childVar }}.id] === undefined">
                                        <div style="padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                                            <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'posts-grid' && postsGridPreviewHtml[{{ $childVar }}.id] !== undefined">
                                        <div x-html="postsGridPreviewHtml[{{ $childVar }}.id]" style="padding:4px"></div>
                                    </template>

                                    {{-- ۲۰۲۶-۱۰-۱۸ — همون canvas-live-parity، این‌بار برای ویجت «لیست مطالب». --}}
                                    <template x-if="{{ $childVar }}.widget === 'posts-list' && postsListPreviewHtml[{{ $childVar }}.id] === undefined">
                                        <div style="padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                                            <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'posts-list' && postsListPreviewHtml[{{ $childVar }}.id] !== undefined">
                                        <div x-html="postsListPreviewHtml[{{ $childVar }}.id]" style="padding:4px"></div>
                                    </template>

                                    {{-- ۲۰۲۶-۱۰-۲۰ — همون canvas-live-parity، این‌بار برای ویجت مستقل «نوشته‌ها». --}}
                                    <template x-if="{{ $childVar }}.widget === 'posts' && postsPreviewHtml[{{ $childVar }}.id] === undefined">
                                        <div style="padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                                            <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'posts' && postsPreviewHtml[{{ $childVar }}.id] !== undefined">
                                        <div x-html="postsPreviewHtml[{{ $childVar }}.id]" style="padding:4px"></div>
                                    </template>

                                    {{-- ۲۰۲۶-۱۲-۰۸ — «نمونه کار» (portfolio): همان canvas-live-parity؛ HTML از همان view سایت
                                         می‌آید و pagebuilder.js بعدش window.pbPortfolioInit را صدا می‌زند (فیلتر/Masonry). --}}
                                    <template x-if="{{ $childVar }}.widget === 'portfolio' && portfolioPreviewHtml[{{ $childVar }}.id] === undefined">
                                        <div style="padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                                            <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'portfolio' && portfolioPreviewHtml[{{ $childVar }}.id] !== undefined">
                                        <div x-html="portfolioPreviewHtml[{{ $childVar }}.id]"></div>
                                    </template>

                                    {{-- ۲۰۲۶-۱۰-۱۸ — همون canvas-live-parity، این‌بار برای ویجت مستقل «شبکه محصولات». --}}
                                    <template x-if="{{ $childVar }}.widget === 'products-grid' && productsGridWidgetPreviewHtml[{{ $childVar }}.id] === undefined">
                                        <div style="padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                                            <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'products-grid' && productsGridWidgetPreviewHtml[{{ $childVar }}.id] !== undefined">
                                        <div x-html="productsGridWidgetPreviewHtml[{{ $childVar }}.id]" style="padding:4px"></div>
                                    </template>

                                    <!-- ══ ADD TO CART ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'add-to-cart'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    {{-- ══ CART MENU (سبد خرید منو) — canvas-live-parity، عیناً
                                         الگوی محصولات‌حرفه‌ای؛ دیتای واقعی سبد فقط سمت PHP در
                                         دسترسه، پس کانواس هم مجبور به fetch واقعیه. --}}
                                    <template x-if="{{ $childVar }}.widget === 'cart-menu' && cartMenuPreviewHtml[{{ $childVar }}.id] === undefined">
                                        <div style="padding:30px;text-align:center;color:#94a3b8;font-size:12px">
                                            <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i> در حال بارگذاری پیش‌نمایش...
                                        </div>
                                    </template>
                                    <template x-if="{{ $childVar }}.widget === 'cart-menu' && cartMenuPreviewHtml[{{ $childVar }}.id] !== undefined">
                                        <div x-html="cartMenuPreviewHtml[{{ $childVar }}.id]" style="padding:4px"></div>
                                    </template>

                                    <!-- ══ FORM ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'form'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ══ LOGIN (ورود) ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'login'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ══ CTA ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'cta'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ══ PRICE TABLE ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'price-table'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ══ جلوه‌های تعاملی (scroll-sequence / gallery-3d / stacked-cards / dot-globe) ══ -->
                                    <template x-if="['scroll-sequence','gallery-3d','stacked-cards','dot-globe','back-to-top','post-content','reading-progress','comments','aparat-video','breadcrumb','post-meta','language-switcher'].includes({{ $childVar }}.widget)">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ══ TESTIMONIAL CAROUSEL ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'testimonial-carousel'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ══ SITE LOGO ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'site-logo'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ══ SEARCH BAR ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'search-bar'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ══ HEADER CART ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'header-cart'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ══ HEADER BUTTON ══ -->
                                    <template x-if="{{ $childVar }}.widget === 'header-button'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                    <!-- ══ SHOP PAGES (صفحه‌های فروشگاه) ══ — بدون نیاز به
                                         preview-fetch جدا (بر خلاف products-pro/product-categories/
                                         cart-menu): «محصول تکی» فقط از دیتای همون لحظه‌ی انتخاب
                                         (id/label/slug، سمت کلاینت) استفاده می‌کنه، منبع
                                         واقعی/زنده فقط توی PHP renderer است. -->
                                    <template x-if="{{ $childVar }}.widget === 'shop-pages'">
                                        <div x-html="renderWidgetHTML({{ $childVar }})"></div>
                                    </template>

                                </div>
                            </div>
                        </template>

                        {{-- CHILD CONTAINER — recursion now happens at runtime via
                             window.pbMountNode() (pagebuilder.js), which clones
                             #pb-node-tpl's content (this whole file, rendered once)
                             and calls Alpine.initTree() on the clone. Replaces the
                             old self-@`include` recursion that caused the DOM-bloat
                             bug — see the big comment at the top of this file for
                             the full story. --}}
                        <template x-if="{{ $childVar }}.type !== 'widget'">
                            {{-- 🐛🔴 باگ واقعی — این دیوِ mount هیچ استایلی نداشت، پس
                                 به‌عنوان فرزند یک flex-item (.pb-sort-item، از
                                 childWrapperStyle) با پیش‌فرض flex:0 1 auto فقط به
                                 اندازه‌ی محتوای خودش (نه عرض واقعی والد) جمع می‌شد —
                                 و چون فرزند داخلیش (.pb-container-wrapper) عرضش رو
                                 با width:100% نسبت به همین دیو حساب می‌کنه، یک عرض
                                 واقعی/غیرمبهم لازم داشت، نه auto. نتیجه: نقطه‌چین
                                 قرمز فقط چند پیکسل (اندازه‌ی محتوای داخلی، مثلاً
                                 آیکون گوشه) دیده می‌شد، نه عرض واقعی کانتینر —
                                 دقیقاً همون «فقط یه ذره از کانتینر» که کاربر گزارش
                                 داد. flex:1 (هم‌راستا با الگوی flex-grow:1;
                                 flex-shrink:1;flex-basis:0 که بقیه‌ی جاهای پروژه
                                 برای پرکردن کامل یک flex-item استفاده می‌کنن) این
                                 ابهام رو حذف می‌کنه. --}}
                            <div class="pb-children-mount" style="flex:1;min-width:0;min-height:0" x-init="window.pbMountNode($el, {{ $childVar }}, depth + 1, {{ $n }})"></div>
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
            </template>

            <!-- Grid cell placeholders -->
            <template x-if="depth < {{ $maxDepth }}">
            <template x-for="i in ({{ $n }}.structurePickerDismissed || {{ $n }}.children.length > 0 ? gridEmptyCells({{ $n }}) : [])" :key="'placeholder-' + {{ $n }}.id + '-' + i">
                <div class="pb-grid-cell-placeholder"
                     @click.stop="selectContainer({{ $n }}.id); $nextTick(() => pbSwitchTab('elements'))">
                    <span>&#65291;</span>
                </div>
            </template>
            </template>
            <template x-if="depth >= {{ $maxDepth }}">
            <template x-if="{{ $n }}.children.length > 0">
                <div style="padding:12px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;color:#dc2626;font-size:11px;text-align:center;width:100%">
                    &#9888; حداکثر عمق تودرتو رسیده است ({{ $maxDepth }} سطح)
                </div>
            </template>
            </template>
        </div>

        {{-- ادامه ۱۸۳ — صفحه‌بندی «شبکه حلقه»: باید بعد از بسته‌شدن
             .pb-children-area (که نقش .pb-ci واقعی رو داره، display:grid)
             بیاد، نه یک آیتم دیگه‌ی همون grid — دقیقاً مثل سایت منتشرشده
             (renderContainer()، بعد از </div> خود .pb-ci). --}}
        <template x-if="{{ $n }}.layout.containerType === 'loop-grid' && loopGridPaginationHtml[{{ $n }}.id]">
            <div x-html="loopGridPaginationHtml[{{ $n }}.id]"></div>
        </template>
    </div>

</div>
