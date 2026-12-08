{{-- انتخاب‌گر ساختار کانتینر خالی (کد قفل‌شده — فقط جابه‌جا شد، ۲۰۲۶-۱۲-۰۸، بدون هیچ تغییری).
     از دو جا include می‌شود: container-node.blade.php (کانواس قدیمی، داخل خودِ کانتینر) و
     index.blade.php (کانواس نسخه‌ی ۲، شناور روی کادر همان کانتینر در iframe). $n = نام
     متغیر Alpine گره. --}}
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
