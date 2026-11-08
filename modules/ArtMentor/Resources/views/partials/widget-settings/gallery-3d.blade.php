{{--
    ویجت «گالری سه‌بعدی» (gallery-3d) — چیدمان «حلقه» یا «پرواز در عمق».
    پنل تنظیمات (قانون ۴.۷ — فایل مستقل؛ قانون ۲.۱ — همه‌ی فیلدها تک‌خطی). هر تغییر فوراً در
    پیش‌نمایش کانواس (renderWidgetHTML) دیده می‌شود؛ حرکت وابسته به اسکرول فقط روی سایت.
--}}
<template x-if="selected.widget === 'gallery-3d'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">
        <div class="pb-accordion-header" @click="toggleSection('fxMain')">
            <span>گالری</span>
            <span x-text="activeSidebarSections.fxMain ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxMain">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.layout', 'label' => 'چیدمان', 'options' => ['ring' => 'حلقه‌ی سه‌بعدی', 'tunnel' => 'پرواز در عمق'], 'width' => '150px'])
                <div class="pb-field">
                    <template x-for="(img, idx) in (selected.content.images||[])" :key="idx">
                        <div style="display:flex;gap:6px;margin-bottom:6px;align-items:center">
                            <img :src="img.src" style="width:48px;height:36px;object-fit:cover;border-radius:4px;border:1px solid #e5e7eb;flex-shrink:0;cursor:pointer" @click="openMediaPickerWithCallback(url => selected.content.images[idx] = {src:url, alt:img.alt||''})">
                            <input type="text" class="pb-input" :value="img.alt" @input="selected.content.images[idx] = {src:img.src, alt:$event.target.value}" placeholder="متن جایگزین" style="flex:1;font-size:11px">
                            <button type="button" @click="if (idx > 0) { const a = selected.content.images; [a[idx-1], a[idx]] = [a[idx], a[idx-1]]; }" title="بالا" style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:6px;padding:4px 7px;cursor:pointer;font-size:11px">▲</button>
                            <button type="button" @click="selected.content.images.splice(idx,1)" title="حذف" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px">✕</button>
                        </div>
                    </template>
                    <button type="button" @click="openMediaPicker(selected,'gallery','image')" style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer">+ افزودن تصویر از کتابخانه</button>
                </div>
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.lightbox', 'label' => 'نمایشگر تمام‌صفحه'])
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxItems')">
            <span>عنوان</span>
            <span x-text="activeSidebarSections.fxItems ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxItems">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.title', 'label' => 'عنوان'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.titleTag', 'label' => 'تگ HTML عنوان', 'options' => ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'div' => 'div', 'p' => 'p']])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.titleSize', 'label' => 'اندازه‌ی عنوان (px)', 'min' => 8])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.titleColor', 'label' => 'رنگ عنوان'])
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxLayout')">
            <span>طرح‌بندی</span>
            <span x-text="activeSidebarSections.fxLayout ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxLayout">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.scrollLength', 'label' => 'طول اسکرول (vh)', 'min' => 0])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.stickyHeight', 'label' => 'ارتفاع ناحیه‌ی چسبان (vh)', 'min' => 30, 'max' => 100])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.stickyMax', 'label' => 'حداکثر ارتفاع چسبان (px، ۰=بدون)', 'min' => 0])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.topOffset', 'label' => 'فاصله از بالا / سربرگ (px)', 'min' => 0])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.itemSize', 'label' => 'اندازه‌ی تصویر (vw)', 'min' => 5, 'max' => 60])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.itemMin', 'label' => 'حداقل اندازه‌ی تصویر (px)', 'min' => 50])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.itemMax', 'label' => 'حداکثر اندازه‌ی تصویر (px)', 'min' => 50])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.radius', 'label' => 'گردی گوشه (px)', 'min' => 0])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.reflection', 'label' => 'انعکاس زیر تصاویر (حلقه)'])
            </div>
        </template>
        <div class="pb-accordion-header" @click="toggleSection('fxColors')">
            <span>رنگ‌ها</span>
            <span x-text="activeSidebarSections.fxColors ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.fxColors">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.glowColor', 'label' => 'هاله‌ی پس‌زمینه (عمق)'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.accentColor', 'label' => 'رنگ تأکید نمایشگر'])
            </div>
        </template>
    </div>
</template>
