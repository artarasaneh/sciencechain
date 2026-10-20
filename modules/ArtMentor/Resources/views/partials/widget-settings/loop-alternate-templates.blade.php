{{--
    ادامه ۱۸۲ — فاز ۲ «طرح‌بندی» ‹ «الگوی جایگزین» (Alternate Template)،
    Elementor-parity (تأییدشده با اسکرین‌شات مرجع کاربر، ۲۰۲۶-۱۰-۲۰). فقط
    برای loop-grid استفاده می‌شه (loop-carousel این بخش را در پنل واقعی
    نشان نداد). پیش‌فرض: `selected`/`selected.loopGrid`/`loopTemplateOptions`
    در scope موجودن (از داخل تب محتوای «شبکه حلقه» صدا زده می‌شه، بعد از
    fetchLoopTemplates).
--}}
<template x-for="(alt, altIdx) in selected.loopGrid.alternateTemplates" :key="altIdx">
    <div class="pb-field" style="padding:10px;border:1px solid #e5e7eb;border-radius:6px;margin-bottom:8px">
        <div class="pb-row" style="justify-content:space-between;align-items:center">
            <label class="pb-label" style="margin:0" x-text="'الگوی جایگزین ' + (altIdx + 1)"></label>
            <button type="button" @click="selected.loopGrid.alternateTemplates.splice(altIdx, 1)" style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:14px;padding:4px">✕</button>
        </div>

        <div class="pb-field" style="margin-top:6px">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0;flex-shrink:0">یک الگو انتخاب کنید</label>
                <select class="pb-input pb-select" style="width:auto"
                        :value="alt.templatePageId || ''"
                        @change="const _opt = loopTemplateOptions.find(t => String(t.id) === $event.target.value);
                                  alt.templatePageId = _opt ? _opt.id : null;
                                  alt.templateName = _opt ? _opt.title : '';">
                    <option value="">— بدون الگو —</option>
                    <template x-for="t in loopTemplateOptions" :key="t.id">
                        <option :value="t.id" x-text="t.title"></option>
                    </template>
                </select>
            </div>
        </div>

        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">موقعیت در شبکه</label>
                <input type="number" class="pb-input" style="width:64px" min="1" x-model.number="alt.position">
            </div>
            <p style="margin:6px 0 0;font-size:11px;color:#94a3b8">نکته: الگوی جایگزین را یک بار در هر تعداد مورد انتخاب‌شده تکرار کنید.</p>
        </div>

        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">یکبار درخواست کنید</label>
                <label class="pb-toggle"><input type="checkbox" x-model="alt.onceOnly"><span class="pb-toggle-slider"></span></label>
            </div>
        </div>

        <div class="pb-field">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <div style="display:flex;align-items:center;gap:4px">
                    <label class="pb-label" style="margin:0">دهانه ستون</label>
                    <div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
                        <button class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
                            <i :class="activeBreakpoint === 'desktop' ? 'ti ti-device-desktop' : activeBreakpoint === 'tablet' ? 'ti ti-device-ipad-horizontal' : 'ti ti-device-mobile'" aria-hidden="true"></i>
                        </button>
                        <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
                            <button :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="ti ti-device-desktop"></i></button>
                            <button :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="ti ti-device-ipad-horizontal"></i></button>
                            <button :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="ti ti-device-mobile"></i></button>
                        </div>
                    </div>
                </div>
                <input type="number" class="pb-input" style="width:64px"
                       :value="getResponsiveField(alt, 'columnSpan')"
                       @input="setResponsiveField(alt, 'columnSpan', +$event.target.value)"
                       min="1" :max="getResponsiveField(selected, 'layout.gridCols') || 12">
            </div>
            <p style="margin:6px 0 0;font-size:11px;color:#94a3b8">نکته: مورد در تعداد از ستون‌ها قرار می‌گیرد.</p>
        </div>

        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">موقعیت مورد ثابت</label>
                <label class="pb-toggle"><input type="checkbox" x-model="alt.fixedPosition"><span class="pb-toggle-slider"></span></label>
            </div>
        </div>
    </div>
</template>
<button type="button"
        @click="selected.loopGrid.alternateTemplates.push({templatePageId:null, templateName:'', position:1, onceOnly:false, columnSpan:1, columnSpan_tablet:null, columnSpan_mobile:null, fixedPosition:false})"
        style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-top:4px">
    + افزودن مورد
</button>
