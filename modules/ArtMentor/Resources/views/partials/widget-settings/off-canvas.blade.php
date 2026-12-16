{{--
    ویجت «پنل کناری» (off-canvas؛ Off-Canvas المنتور) — پنل تنظیمات (قانون ۴.۷، ۲.۱؛ ۲۰۲۶-۱۲-۰۹). $tab: content | style.
    برچسب‌ها از پنل فارسی المنتور کاربر (اسکرین‌شات‌های off-canvas-01…09): «طرح‌بندی» (Editing Mode، Off-Canvas Name،
    جایگاه افقی، موقعیت عمودی، عرض، ارتفاع «متناسب با محتوا/دلخواه»، ارتفاع دلخواه)، «تنظیمات» (انیمیشن ورود/خروج،
    مدت زمان انیمیشن، Interactions، تگ HTML)؛ تب استایل «پیش زمینه» (نوع پس‌زمینه، نوع حاشیه، حاشیه گرد، سایه جعبه) و
    «پوشش» (نمایش، نوع پس‌زمینه، رنگ، تصویر ریسپانسیو)، بعد «روکش پس‌زمینه» و «جدا کننده»ی مشترک (RULES.md ۳.۵؛
    «پس‌زمینه»/«حاشیه»ی مشترک را «پیش زمینه» جایگزین کرده — تصمیم کاربر ۲۰۲۶-۱۲-۰۹). برچسب‌هایی که پنل المنتور کاربر انگلیسی نشان می‌داد این‌جا فارسی‌اند: «حالت ویرایش»، «نام پنل
    کناری»، «تعامل‌ها»، «جلوگیری از بسته شدن با کلید Esc»، و نام انیمیشن‌ها.
    رندر: views/widgets/off-canvas.blade.php — پیش‌فرض‌ها: js/widgets/off-canvas.js — منطق: Support\OffCanvas.
--}}
@php
    $fx = 'artmentor::partials.widget-settings.';
    $ocW = '150px'; // دراپ‌داون‌های هم‌ردیف هم‌عرض (قانون ۲.۱)
    $hint = 'margin:6px 0 0;font-size:11px;color:#94a3b8;line-height:1.7';
    $sub = 'margin:10px 0 6px;font-size:12px;font-weight:600;color:#374151';
    $rf = fn (string $k) => "getResponsiveField(selected, 'content.{$k}')";
    $rs = fn (string $k, string $expr) => "setResponsiveField(selected, 'content.{$k}', {$expr})";
@endphp
<template x-if="selected.type === 'widget' && selected.widget === 'off-canvas'">
@if ($tab === 'content')
    <div>
        {{-- ══ طرح‌بندی ══ --}}
        @include($fx . '_product_acc', ['key' => 'ocLayout', 'title' => 'طرح‌بندی'])
        <template x-if="activeSidebarSections.ocLayout">
            <div class="pb-accordion-body">
                <div class="pb-oc-note">
                    برای باز کردن پنل کناری، کنار فیلد لینک یک دکمه، تصویر یا آیکون روی <i class="ti ti-bolt" aria-hidden="true"></i> بزنید و
                    «باز/بسته کردن پنل کناری» را انتخاب کنید (یا لینک را <bdi dir="ltr" x-text="'#' + (selected.content.ocName || ('offcanvas-' + selected.id))"></bdi> بگذارید؛ در فهرست‌های «منو» هم همین).
                </div>

                {{-- Editing Mode المنتور: پنل در کانواس باز (قابل ویرایش) یا بسته — حالت ویرایشگر، ذخیره نمی‌شود --}}
                <template x-if="canvasV2">
                    <div class="pb-field">
                        <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                            <label class="pb-label" style="margin:0">حالت ویرایش</label>
                            <label class="pb-toggle"><input type="checkbox" :checked="offCanvasEditing" @change="setOffCanvasEditing($event.target.checked)"><span class="pb-toggle-slider"></span></label>
                        </div>
                    </div>
                </template>

                {{-- Off-Canvas Name = همان لینک ‎#نام‎ --}}
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0">نام پنل کناری</label>
                        <input type="text" class="pb-input" dir="ltr" spellcheck="false" autocomplete="off" placeholder="offcanvas-1"
                               style="width:{{ $ocW }};flex:none;text-align:left;font-family:ui-monospace,Menlo,Consolas,monospace"
                               :value="selected.content.ocName"
                               @input="setOffCanvasName(selected, $event.target.value); $event.target.value = selected.content.ocName">
                    </div>
                    <template x-if="offCanvasNameTaken(selected)">
                        <p style="{{ $hint }};color:#dc2626">پنل کناری یا پاپ‌آپ دیگری در همین برگه همین نام را دارد؛ لینک فقط یکی از آن‌ها را باز می‌کند.</p>
                    </template>
                </div>

                {{-- جایگاه افقی / موقعیت عمودی — ریسپانسیو، سه دکمه‌ی آیکونی (همیشه یکی فعال) --}}
                @foreach ([['hPos', 'جایگاه افقی', [['right', 'راست', 'ti-layout-align-right'], ['center', 'وسط', 'ti-layout-align-center'], ['left', 'چپ', 'ti-layout-align-left']], 'right'],
                           ['vPos', 'موقعیت عمودی', [['top', 'بالا', 'ti-layout-align-top'], ['center', 'وسط', 'ti-layout-align-middle'], ['bottom', 'پایین', 'ti-layout-align-bottom']], 'top']] as [$pk, $pl, $pbtns, $pdef])
                    <div class="pb-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <div style="display:flex;align-items:center;gap:4px">
                                <label class="pb-label" style="margin:0">{{ $pl }}</label>
                                @include($fx . '_bp_switch')
                            </div>
                            <div class="pb-btn-group pb-btn-group-icons">
                                @foreach ($pbtns as [$pv, $pt, $pi])
                                    <button type="button" :class="{active: ({{ $rf($pk) }} || '{{ $pdef }}') === '{{ $pv }}'}" @click="{{ $rs($pk, "'" . $pv . "'") }}" title="{{ $pt }}"><i class="ti {{ $pi }}" aria-hidden="true"></i></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach

                @include($fx . '_size_field', ['path' => 'content.width', 'label' => 'عرض', 'responsive' => true, 'units' => ['px', '%', 'vw'], 'max' => 1600])

                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <div style="display:flex;align-items:center;gap:4px">
                            <label class="pb-label" style="margin:0">ارتفاع</label>
                            @include($fx . '_bp_switch')
                        </div>
                        <select class="pb-input" style="width:{{ $ocW }};flex:none" :value="{{ $rf('heightMode') }} || 'custom'" @change="{{ $rs('heightMode', '$event.target.value') }}">
                            <option value="fit">متناسب با محتوا</option>
                            <option value="custom">دلخواه</option>
                        </select>
                    </div>
                </div>
                <template x-if="({{ $rf('heightMode') }} || 'custom') === 'custom'">
                    <div>
                        @include($fx . '_size_field', ['path' => 'content.height', 'label' => 'ارتفاع دلخواه', 'responsive' => true, 'units' => ['vh', 'px', '%'], 'max' => 1600])
                    </div>
                </template>
            </div>
        </template>

        {{-- ══ تنظیمات ══ --}}
        @include($fx . '_product_acc', ['key' => 'ocSettings', 'title' => 'تنظیمات'])
        <template x-if="activeSidebarSections.ocSettings">
            <div class="pb-accordion-body">
                <p style="{{ $sub }};margin-top:0">انیمیشن</p>
                @foreach ([['entrance', 'ورود', \Modules\ArtMentor\Support\OffCanvas::entranceOptions()], ['exit', 'خروج', \Modules\ArtMentor\Support\OffCanvas::exitOptions()]] as [$ak, $al, $ag])
                    <div class="pb-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <div style="display:flex;align-items:center;gap:4px">
                                <label class="pb-label" style="margin:0">{{ $al }}</label>
                                @include($fx . '_bp_switch')
                            </div>
                            <select class="pb-input" style="width:{{ $ocW }};flex:none" :value="{{ $rf($ak) }} ?? ''" @change="{{ $rs($ak, '$event.target.value') }}">
                                <option value="">پیش‌فرض</option>
                                <option value="none">هیچ</option>
                                @foreach ($ag as $gl => $gitems)
                                    <optgroup label="{{ $gl }}">
                                        @foreach ($gitems as $gv => $gt)<option value="{{ $gv }}">{{ $gt }}</option>@endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endforeach
                <template x-if="!['', 'none'].includes({{ $rf('entrance') }} ?? '') || !['', 'none'].includes({{ $rf('exit') }} ?? '')">
                    <div>
                        @include($fx . '_size_field', ['path' => 'content.duration', 'label' => 'مدت زمان انیمیشن', 'responsive' => true, 'units' => ['s']])
                    </div>
                </template>
                <p style="{{ $hint }}">«پیش‌فرض» ورود = بدون جلوه؛ «پیش‌فرض» خروج = برعکسِ همان ورود.</p>

                <p style="{{ $sub }};border-top:1px solid #f1f5f9;padding-top:10px">تعامل‌ها</p>
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.preventOverlayClose', 'label' => 'جلوگیری از بسته شدن روی روکش'])
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.preventEscClose', 'label' => 'جلوگیری از بسته شدن با کلید Esc'])
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.disableScroll', 'label' => 'غیرفعال کردن اسکرول صفحه'])

                <div style="border-top:1px solid #f1f5f9;margin-top:6px;padding-top:6px">
                    @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.htmlTag', 'label' => 'تگ HTML', 'width' => $ocW, 'options' => ['div' => 'div', 'main' => 'main', 'article' => 'article', 'header' => 'header', 'footer' => 'footer', 'section' => 'section', 'aside' => 'aside', 'nav' => 'nav']])
                </div>
            </div>
        </template>
    </div>
@else
    <div>
        {{-- ══ پیش زمینه (خودِ پنل) — عیناً بخش «پیش زمینه»ی تب استایل المنتور کاربر (off-canvas-06/07): نوع پس‌زمینه،
             نوع حاشیه، حاشیه گرد، سایه جعبه. داده همان widget.style (background/border/shadow) آکاردئون‌های مشترک
             است و به تصمیم کاربر جای «پس‌زمینه» و «حاشیه»ی مشترک را می‌گیرد (styleKitShows). گوشه‌ها ریسپانسیو
             (border.radius / radius_tablet / radius_mobile). رندر: views/widgets/off-canvas.blade.php ‹ OC::panelCss. ══ --}}
        @include($fx . '_product_acc', ['key' => 'ocStyleBox', 'title' => 'پیش زمینه'])
        <template x-if="activeSidebarSections.ocStyleBox">
            <div class="pb-accordion-body">
                <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                    <label class="pb-label" style="margin:0;white-space:nowrap">نوع پس‌زمینه</label>
                    <div class="pb-btn-group pb-btn-group-icons">
                        <button type="button" :class="{active: selected.style.background.type === 'classic'}" title="کلاسیک"
                                @click="const b = selected.style.background; if (b.type === 'classic') { b.type = null; b.color = ''; b.image.src = ''; } else { b.type = 'classic'; }"><i class="ti ti-brush" aria-hidden="true"></i></button>
                        <button type="button" :class="{active: selected.style.background.type === 'gradient'}" title="گرادیان"
                                @click="selected.style.background.type = selected.style.background.type === 'gradient' ? null : 'gradient'"><i class="ti ti-circle-half-2" aria-hidden="true"></i></button>
                    </div>
                </div>
                <template x-if="selected.style.background.type === 'classic'">
                    <div>
                        @include($fx . '_color_field', ['path' => 'style.background.color', 'label' => 'رنگ'])
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                <label class="pb-label" style="margin:0">تصویر</label>
                                <span style="display:flex;align-items:center;gap:4px">
                                    <button type="button" class="pb-oc-thumb" title="انتخاب تصویر"
                                            :style="selected.style.background.image.src ? `background-image:url('${selected.style.background.image.src}')` : ''"
                                            @click="openMediaPickerWithCallback(url => { selected.style.background.image.src = url; isDirty = true })">
                                        <template x-if="!selected.style.background.image.src"><i class="ti ti-photo-plus" aria-hidden="true"></i></template>
                                    </button>
                                    <template x-if="selected.style.background.image.src">
                                        <button type="button" class="pb-nested-item__btn" title="حذف تصویر" @click="selected.style.background.image.src = ''; isDirty = true"><i class="ti ti-trash" aria-hidden="true"></i></button>
                                    </template>
                                </span>
                            </div>
                        </div>
                        <template x-if="selected.style.background.image.src">
                            <div>
                                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'style.background.image.position', 'label' => 'موقعیت', 'width' => $ocW, 'options' => ['center center' => 'وسط', 'top center' => 'بالا', 'bottom center' => 'پایین', 'center right' => 'راست', 'center left' => 'چپ', 'top right' => 'بالا راست', 'top left' => 'بالا چپ', 'bottom right' => 'پایین راست', 'bottom left' => 'پایین چپ']])
                                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'style.background.image.size', 'label' => 'اندازه', 'width' => $ocW, 'options' => ['cover' => 'پوشاندن', 'contain' => 'جا شدن', 'auto' => 'اصلی']])
                                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'style.background.image.repeat', 'label' => 'تکرار', 'width' => $ocW, 'options' => ['no-repeat' => 'بدون تکرار', 'repeat' => 'تکرار', 'repeat-x' => 'تکرار افقی', 'repeat-y' => 'تکرار عمودی']])
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="selected.style.background.type === 'gradient'">
                    <div>
                        @include($fx . '_color_field', ['path' => 'style.background.gradient.stops[0].color', 'label' => 'رنگ'])
                        @include($fx . '_fx_row', ['type' => 'number', 'path' => 'style.background.gradient.stops[0].position', 'label' => 'مکان (٪)', 'min' => 0, 'max' => 100, 'step' => 1, 'width' => '80px'])
                        @include($fx . '_color_field', ['path' => 'style.background.gradient.stops[1].color', 'label' => 'رنگ دوم'])
                        @include($fx . '_fx_row', ['type' => 'number', 'path' => 'style.background.gradient.stops[1].position', 'label' => 'مکان (٪)', 'min' => 0, 'max' => 100, 'step' => 1, 'width' => '80px'])
                        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'style.background.gradient.type', 'label' => 'نوع', 'width' => $ocW, 'options' => ['linear' => 'خطی', 'radial' => 'دایره‌ای']])
                        <template x-if="(selected.style.background.gradient.type || 'linear') === 'linear'">
                            @include($fx . '_fx_row', ['type' => 'number', 'path' => 'style.background.gradient.angle', 'label' => 'زاویه (درجه)', 'min' => 0, 'max' => 360, 'step' => 1, 'width' => '80px'])
                        </template>
                    </div>
                </template>

                <div style="border-top:1px solid #f1f5f9;margin-top:6px;padding-top:6px">
                    @include($fx . '_fx_row', ['type' => 'select', 'path' => 'style.border.type', 'label' => 'نوع حاشیه', 'width' => $ocW, 'options' => ['none' => 'پیش‌فرض', 'hidden' => 'هیچ', 'solid' => 'یکپارچه', 'double' => 'دوبل', 'dotted' => 'نقطه‌ای', 'dashed' => 'خط‌فاصله‌دار', 'groove' => 'شیاردار']])
                </div>
                <template x-if="['solid', 'double', 'dotted', 'dashed', 'groove'].includes(selected.style.border.type)">
                    <div>
                        @include($fx . '_spacing_field', ['path' => 'style.border.width', 'label' => 'عرض حاشیه', 'units' => ['px', 'em', 'rem', 'vw']])
                        @include($fx . '_color_field', ['path' => 'style.border.color', 'label' => 'رنگ حاشیه'])
                    </div>
                </template>
                @include($fx . '_spacing_field', ['path' => 'style.border.radius', 'label' => 'حاشیه گرد', 'keys' => ['tl', 'tr', 'br', 'bl']])

                {{-- «سایه جعبه»: مداد ⇒ سایه روشن و تنظیماتش زیر همان خط (معادل پنجره‌ی شناور المنتور)؛ ⟲ ⇒ بدون سایه --}}
                <div x-data="{ shOpen: false }" style="border-top:1px solid #f1f5f9;margin-top:6px;padding-top:6px">
                    <div class="pb-field">
                        <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                            <label class="pb-label" style="margin:0">سایه جعبه</label>
                            <span style="display:flex;align-items:center;gap:4px">
                                <template x-if="selected.style.shadow.enabled">
                                    <button type="button" class="pb-nested-item__btn" title="بدون سایه" @click="selected.style.shadow.enabled = false; shOpen = false"><i class="ti ti-rotate" aria-hidden="true"></i></button>
                                </template>
                                <button type="button" class="pb-link-action__btn" :class="{ 'is-set': selected.style.shadow.enabled }" title="ویرایش سایه جعبه" @click="shOpen = !shOpen; if (shOpen) selected.style.shadow.enabled = true"><i class="ti ti-pencil" aria-hidden="true"></i></button>
                            </span>
                        </div>
                    </div>
                    <div x-show="shOpen" x-cloak class="pb-oc-pop">
                        @include($fx . '_color_field', ['path' => 'style.shadow.color', 'label' => 'رنگ'])
                        @include($fx . '_fx_row', ['type' => 'number', 'path' => 'style.shadow.x', 'label' => 'افقی', 'min' => -100, 'max' => 100, 'step' => 1, 'width' => '80px'])
                        @include($fx . '_fx_row', ['type' => 'number', 'path' => 'style.shadow.y', 'label' => 'عمودی', 'min' => -100, 'max' => 100, 'step' => 1, 'width' => '80px'])
                        @include($fx . '_fx_row', ['type' => 'number', 'path' => 'style.shadow.blur', 'label' => 'محو شدن', 'min' => 0, 'max' => 100, 'step' => 1, 'width' => '80px'])
                        @include($fx . '_fx_row', ['type' => 'number', 'path' => 'style.shadow.spread', 'label' => 'گسترش', 'min' => -100, 'max' => 100, 'step' => 1, 'width' => '80px'])
                        <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                            <label class="pb-label" style="margin:0">موقعیت</label>
                            <div class="pb-btn-group">
                                <button type="button" :class="{active: !selected.style.shadow.inset}" @click="selected.style.shadow.inset = false; selected.style.shadow.enabled = true">بیرونی</button>
                                <button type="button" :class="{active: !!selected.style.shadow.inset}" @click="selected.style.shadow.inset = true; selected.style.shadow.enabled = true">داخلی</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- ══ پوشش (لایه‌ی روی صفحه پشت پنل) ══ --}}
        @include($fx . '_product_acc', ['key' => 'ocStyleOverlay', 'title' => 'پوشش'])
        <template x-if="activeSidebarSections.ocStyleOverlay">
            <div class="pb-accordion-body">
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.ocStyle.overlay', 'label' => 'پوشش'])
                <template x-if="selected.content.ocStyle.overlay !== false">
                    <div>
                        <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                            <label class="pb-label" style="margin:0;white-space:nowrap">نوع پس‌زمینه</label>
                            <div class="pb-btn-group pb-btn-group-icons">
                                <button type="button" :class="{active: (selected.content.ocStyle.overlayType || 'classic') === 'classic'}" @click="selected.content.ocStyle.overlayType = 'classic'" title="کلاسیک"><i class="ti ti-brush" aria-hidden="true"></i></button>
                                <button type="button" :class="{active: selected.content.ocStyle.overlayType === 'gradient'}" @click="selected.content.ocStyle.overlayType = 'gradient'" title="گرادیان"><i class="ti ti-circle-half-2" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <template x-if="(selected.content.ocStyle.overlayType || 'classic') === 'classic'">
                            <div>
                                @include($fx . '_color_field', ['path' => 'content.ocStyle.overlayColor', 'label' => 'رنگ'])
                                {{-- «تصویر» ریسپانسیو مثل المنتور: src / src_tablet / src_mobile (خالی ⇒ تصویر نقطه‌ی بزرگ‌تر) --}}
                                <div class="pb-field">
                                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                        <div style="display:flex;align-items:center;gap:4px">
                                            <label class="pb-label" style="margin:0">تصویر</label>
                                            @include($fx . '_bp_switch')
                                        </div>
                                        <span style="display:flex;align-items:center;gap:4px">
                                            <button type="button" class="pb-oc-thumb" title="انتخاب تصویر"
                                                    :style="getResponsiveField(selected, 'content.ocStyle.overlayImage.src') ? `background-image:url('${getResponsiveField(selected, 'content.ocStyle.overlayImage.src')}')` : ''"
                                                    @click="openMediaPickerWithCallback(url => { setResponsiveField(selected, 'content.ocStyle.overlayImage.src', url); isDirty = true })">
                                                <template x-if="!getResponsiveField(selected, 'content.ocStyle.overlayImage.src')"><i class="ti ti-photo-plus" aria-hidden="true"></i></template>
                                            </button>
                                            <template x-if="getResponsiveField(selected, 'content.ocStyle.overlayImage.src')">
                                                <button type="button" class="pb-nested-item__btn" title="حذف تصویر" @click="setResponsiveField(selected, 'content.ocStyle.overlayImage.src', activeBreakpoint === 'desktop' ? '' : null); isDirty = true"><i class="ti ti-trash" aria-hidden="true"></i></button>
                                            </template>
                                        </span>
                                    </div>
                                </div>
                                <template x-if="selected.content.ocStyle.overlayImage.src || selected.content.ocStyle.overlayImage.src_tablet || selected.content.ocStyle.overlayImage.src_mobile">
                                    <div>
                                        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.ocStyle.overlayImage.position', 'label' => 'موقعیت', 'width' => $ocW, 'options' => ['center center' => 'وسط', 'top center' => 'بالا', 'bottom center' => 'پایین', 'center right' => 'راست', 'center left' => 'چپ', 'top right' => 'بالا راست', 'top left' => 'بالا چپ', 'bottom right' => 'پایین راست', 'bottom left' => 'پایین چپ']])
                                        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.ocStyle.overlayImage.size', 'label' => 'اندازه', 'width' => $ocW, 'options' => ['cover' => 'پوشاندن', 'contain' => 'جا شدن', 'auto' => 'اصلی']])
                                        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.ocStyle.overlayImage.repeat', 'label' => 'تکرار', 'width' => $ocW, 'options' => ['no-repeat' => 'بدون تکرار', 'repeat' => 'تکرار', 'repeat-x' => 'تکرار افقی', 'repeat-y' => 'تکرار عمودی']])
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="selected.content.ocStyle.overlayType === 'gradient'">
                            <div>
                                @include($fx . '_color_field', ['path' => 'content.ocStyle.overlayGradient.color', 'label' => 'رنگ'])
                                @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.ocStyle.overlayGradient.location', 'label' => 'مکان (٪)', 'min' => 0, 'max' => 100, 'step' => 1, 'width' => '80px'])
                                @include($fx . '_color_field', ['path' => 'content.ocStyle.overlayGradient.color2', 'label' => 'رنگ دوم'])
                                @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.ocStyle.overlayGradient.location2', 'label' => 'مکان (٪)', 'min' => 0, 'max' => 100, 'step' => 1, 'width' => '80px'])
                                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.ocStyle.overlayGradient.type', 'label' => 'نوع', 'width' => $ocW, 'options' => ['linear' => 'خطی', 'radial' => 'دایره‌ای']])
                                <template x-if="(selected.content.ocStyle.overlayGradient.type || 'linear') === 'linear'">
                                    @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.ocStyle.overlayGradient.angle', 'label' => 'زاویه (درجه)', 'min' => 0, 'max' => 360, 'step' => 1, 'width' => '80px'])
                                </template>
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="selected.content.ocStyle.overlay === false">
                    <p style="{{ $hint }}">پوشش پنهان است؛ کلیک بیرون از پنل همچنان آن را می‌بندد (مگر «جلوگیری از بسته شدن روی روکش» در تب محتوا).</p>
                </template>
            </div>
        </template>
    </div>
@endif
</template>
