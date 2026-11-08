{{--
    ویجت «کارت‌های پشته‌ای» (stacked-cards). «تصویر» هر کارت کد HTML/SVG است؛ CSS آن در «CSS سفارشی»
    همین ویجت (تب پیشرفته، با کلمه‌ی selector).
    پنل تنظیمات (قانون ۴.۷ — فایل مستقل؛ قانون ۲.۱ — همه‌ی فیلدها تک‌خطی). هر تغییر فوراً در
    پیش‌نمایش کانواس (renderWidgetHTML) دیده می‌شود؛ حرکت وابسته به اسکرول فقط روی سایت.
--}}
<template x-if="selected.widget === 'stacked-cards'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        <div class="pb-accordion-header" @click="toggleSection('fxItems')">
            <span>کارت‌ها</span>
            <span x-text="activeSidebarSections.fxItems ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxItems">
            <div class="pb-accordion-body">
                <template x-for="(it, idx) in (selected.content.items||[])" :key="idx">
                    <div style="border:1px solid #e5e7eb;border-radius:8px;padding:8px;margin-bottom:8px">
                        <div class="pb-row" style="justify-content:space-between;align-items:center;margin-bottom:6px">
                            <span class="pb-label" style="margin:0" x-text="'کارت ' + (idx + 1)"></span>
                            <span style="display:flex;gap:4px">
                                <button type="button" @click="selected.content.previewIndex = idx" title="پیش‌نمایش در کانواس" style="background:#f0f4ff;border:1px solid #c7d2fe;border-radius:6px;padding:3px 7px;color:#1967d2;cursor:pointer;font-size:11px"><i class="fa-solid fa-eye"></i></button>
                                <button type="button" @click="if (idx > 0) { const a = selected.content.items; [a[idx-1], a[idx]] = [a[idx], a[idx-1]]; }" title="بالا" style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:6px;padding:3px 7px;cursor:pointer;font-size:11px">▲</button>
                                <button type="button" @click="selected.content.items.splice(idx,1)" title="حذف" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:3px 7px;color:#dc2626;cursor:pointer;font-size:11px">✕</button>
                            </span>
                        </div>
                        <div class="pb-field"><div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px"><label class="pb-label" style="margin:0">عنوان</label><input type="text" class="pb-input" x-model="it.title" style="width:170px"></div></div>
                        <div class="pb-field"><label class="pb-label">بندها (هر خط یک بند)</label><textarea class="pb-input" x-model="it.list" rows="4" style="resize:vertical;min-height:84px"></textarea></div>
                        <div class="pb-field"><label class="pb-label">تصویر (کد HTML/SVG)</label><textarea class="pb-input" x-model="it.visual" rows="4" dir="ltr" style="resize:vertical;min-height:84px;font-family:monospace;font-size:11px"></textarea></div>
                    </div>
                </template>
                <button type="button" @click="selected.content.items.push({title:'عنوان کارت ' + (selected.content.items.length + 1), list:'', visual:''})" style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer">+ افزودن کارت</button>
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxMain')">
            <span>سرتیتر</span>
            <span x-text="activeSidebarSections.fxMain ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxMain">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.title', 'label' => 'عنوان'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.titleTag', 'label' => 'تگ HTML عنوان', 'options' => ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'div' => 'div', 'p' => 'p']])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.titleSize', 'label' => 'اندازه‌ی عنوان (px)', 'min' => 8])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.titleColor', 'label' => 'رنگ عنوان'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.showSteps', 'label' => 'نشانگر مراحل'])
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxLayout')">
            <span>طرح‌بندی</span>
            <span x-text="activeSidebarSections.fxLayout ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxLayout">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.scrollLength', 'label' => 'طول اسکرول (vh)', 'min' => 100])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.topOffset', 'label' => 'فاصله از بالا / سربرگ (px)', 'min' => 0])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.cardMaxWidth', 'label' => 'حداکثر عرض کارت (px)', 'min' => 200])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.cardHeight', 'label' => 'ارتفاع کارت (px)', 'min' => 200])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.cardRadius', 'label' => 'گردی گوشه (px)', 'min' => 0])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.tilt', 'label' => 'کج‌شدن با ماوس'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.sectionGlow', 'label' => 'هاله‌ی پس‌زمینه'])
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxColors')">
            <span>رنگ‌ها</span>
            <span x-text="activeSidebarSections.fxColors ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxColors">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.accentColor', 'label' => 'رنگ تأکید'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.cardColor', 'label' => 'رنگ کارت'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.cardGlow', 'label' => 'هاله‌ی کارت'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.cardTitleColor', 'label' => 'رنگ عنوان کارت'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.cardTextColor', 'label' => 'رنگ متن کارت'])
            </div>
        </template>
    </div>
</template>
