{{--
    فهرست آیتم‌های ویجت تودرتو (تب‌ها / آیتم‌های آکاردئون / اسلایدها) — مشترک بین هر سه (۲۰۲۶-۱۲-۰۸).
    هر آیتم = یک کانتینر پنل در selected.children؛ عنوان و آیکون روی همان پنل (nestedItem). محتوای هر آیتم
    در خودِ کانواس ساخته می‌شود (کشیدن هر المانی به داخل پنل)، نه اینجا.
    کلیک روی ردیف: باز/بسته شدن فیلدهایش + نمایش همان تب/آیتم/اسلاید در کانواس (revealNestedItem).
    عملیات: بالا/پایین، تکثیر (با همه‌ی محتوا)، حذف — js: pagebuilder.js ‹ *NestedItem.

    ورودی‌ها: $noun («تب» / «آیتم» / «اسلاید»)، $withIcon (آیکون کنار عنوان؛ اسلاید ندارد)، $mega (ویجت «منو»، ۲۰۲۶-۱۲-۰۹:
    به ترتیب پنل المنتور کاربر «عنوان، پیوند، محتوای کشویی، آیکون، شناسه CSS» — Support\MegaMenuWidget)
--}}
<div class="pb-field pb-nested-items" x-data="{ openItem: null }">
    <template x-for="(paneI, paneIdx) in (selected.children || [])" :key="paneI.id">
        <div class="pb-nested-item" :class="{ 'is-open': openItem === paneI.id }">
            <div class="pb-nested-item__row" role="button" tabindex="0"
                 :aria-expanded="openItem === paneI.id ? 'true' : 'false'"
                 @click="openItem = openItem === paneI.id ? null : paneI.id; revealNestedItem(selected, paneIdx)"
                 @keydown.enter.prevent="openItem = openItem === paneI.id ? null : paneI.id; revealNestedItem(selected, paneIdx)">
                @if ($withIcon)
                    <i class="pb-nested-item__icon" :class="(paneI.nestedItem && paneI.nestedItem.icon) || 'ti ti-point'" aria-hidden="true"></i>
                @endif
                <span class="pb-nested-item__title" x-text="nestedItemTitle(selected, paneIdx)" :title="nestedItemTitle(selected, paneIdx)"></span>
                <span class="pb-nested-item__actions" @click.stop>
                    <button type="button" class="pb-nested-item__btn" title="بالا" :disabled="paneIdx === 0" @click="moveNestedItem(selected, paneIdx, -1)"><i class="ti ti-chevron-up" aria-hidden="true"></i></button>
                    <button type="button" class="pb-nested-item__btn" title="پایین" :disabled="paneIdx === selected.children.length - 1" @click="moveNestedItem(selected, paneIdx, 1)"><i class="ti ti-chevron-down" aria-hidden="true"></i></button>
                    <button type="button" class="pb-nested-item__btn" title="تکثیر" @click="duplicateNestedItem(selected, paneIdx)"><i class="ti ti-copy" aria-hidden="true"></i></button>
                    <button type="button" class="pb-nested-item__btn pb-nested-item__btn--danger" title="حذف" @click="removeNestedItem(selected, paneIdx)"><i class="ti ti-trash" aria-hidden="true"></i></button>
                </span>
            </div>
            <template x-if="openItem === paneI.id">
                <div class="pb-nested-item__body">
                    <div class="pb-field">
                        <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                            <label class="pb-label" style="margin:0">عنوان</label>
                            <input type="text" class="pb-input" style="width:170px" dir="auto"
                                   :placeholder="nestedItemTitle(selected, paneIdx)"
                                   :value="paneI.nestedItem ? paneI.nestedItem.title : ''"
                                   @input="paneI.nestedItem = { ...(paneI.nestedItem || { icon: '' }), title: $event.target.value }; isDirty = true">
                        </div>
                    </div>
                    @if (!empty($mega))
                        {{-- پیوند (+ ⚙ پنجره‌ی جدید/نوفالو، ⚡ عملیات) و «محتوای کشویی» --}}
                        <div class="pb-field" x-data="{ mmLinkOpts: false }">
                            <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                <label class="pb-label" style="margin:0;flex-shrink:0">پیوند</label>
                                <span style="display:flex;align-items:center;gap:4px">
                                    <span style="display:flex;width:170px">
                                        <input type="text" class="pb-input" dir="ltr" style="flex:1;min-width:0;border-radius:6px 0 0 6px;border-left:none;text-align:left"
                                               placeholder="https://..." x-model="paneI.nestedItem.url" @input="isDirty = true">
                                        <button type="button" @click="mmLinkOpts = !mmLinkOpts" title="تنظیمات لینک"
                                                :style="(mmLinkOpts ? 'background:#1967d2;color:#fff;' : 'background:#f9f9f9;color:#555555;') + 'width:28px;flex-shrink:0;border:1px solid #d5d8dc;border-radius:0 6px 6px 0;display:flex;align-items:center;justify-content:center;cursor:pointer'">
                                            <i class="mdi mdi-cog-outline" aria-hidden="true"></i>
                                        </button>
                                    </span>
                                    @include('artmentor::partials.widget-settings._link_action', ['path' => 'children[paneIdx].nestedItem.url'])
                                </span>
                            </div>
                            @include('artmentor::partials.widget-settings._link_action', ['path' => 'children[paneIdx].nestedItem.url', 'part' => 'note'])
                            <div x-show="mmLinkOpts" x-cloak style="margin-top:8px;padding:10px;background:#f8fafc;border:1px solid #e5e7eb;border-radius:6px;display:flex;flex-direction:column;gap:8px">
                                <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer">
                                    <input type="checkbox" :checked="paneI.nestedItem.target === '_blank'" @change="paneI.nestedItem.target = $event.target.checked ? '_blank' : '_self'; isDirty = true">
                                    باز کردن در پنجره جدید
                                </label>
                                <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer">
                                    <input type="checkbox" x-model="paneI.nestedItem.nofollow" @change="isDirty = true">
                                    افزودن نوفالو
                                </label>
                            </div>
                        </div>
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                <label class="pb-label" style="margin:0">محتوای کشویی</label>
                                <label class="pb-toggle"><input type="checkbox" :checked="!!paneI.nestedItem.dropdown"
                                       @change="paneI.nestedItem.dropdown = $event.target.checked; isDirty = true; $nextTick(() => revealNestedItem(selected, paneIdx))"><span class="pb-toggle-slider"></span></label>
                            </div>
                            <p style="margin:6px 0 0;font-size:11px;color:#94a3b8;line-height:1.7">روی مورد منو کلیک کنید تا محتوای کشویی آن را ویرایش کنید.</p>
                        </div>
                    @endif
                    @if ($withIcon)
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                <label class="pb-label" style="margin:0">آیکون</label>
                                <span style="display:flex;align-items:center;gap:4px">
                                    <button type="button" class="pb-nested-icon-btn" title="انتخاب آیکون"
                                            @click="openIconPicker(cls => { paneI.nestedItem = { ...(paneI.nestedItem || { title: '' }), icon: cls }; isDirty = true })">
                                        <i :class="(paneI.nestedItem && paneI.nestedItem.icon) || 'ti ti-photo-plus'" aria-hidden="true"></i>
                                    </button>
                                    <template x-if="paneI.nestedItem && paneI.nestedItem.icon">
                                        <button type="button" class="pb-nested-item__btn" title="بدون آیکون"
                                                @click="paneI.nestedItem = { ...paneI.nestedItem, icon: '' }; isDirty = true"><i class="ti ti-x" aria-hidden="true"></i></button>
                                    </template>
                                </span>
                            </div>
                        </div>
                    @endif
                    @if (!empty($mega))
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                <label class="pb-label" style="margin:0">شناسه CSS</label>
                                <input type="text" class="pb-input" dir="ltr" spellcheck="false" style="width:170px;flex:none;text-align:left;font-family:ui-monospace,Menlo,Consolas,monospace"
                                       x-model="paneI.nestedItem.cssId" @input="isDirty = true">
                            </div>
                        </div>
                    @endif
                </div>
            </template>
        </div>
    </template>
    <button type="button" class="pb-nested-add" @click="addNestedItem(selected)">
        <i class="ti ti-plus" aria-hidden="true"></i><span>افزودن {{ $noun }}</span>
    </button>
</div>
