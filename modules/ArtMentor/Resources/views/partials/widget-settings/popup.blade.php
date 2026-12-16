{{--
    ویجت «پاپ‌آپ» (popup) — پنل تنظیمات (قانون ۴.۷، ۲.۱؛ ۲۰۲۶-۱۲-۰۹). $tab: content | style.
    برچسب‌ها از پنل ویجت پاپ‌آپ XTRA که کاربر فرستاد: «شناسه واحد»، «حالت نمایش»، «نمایش پاپ‌آپ پس از مدت زمان مشخص»،
    «… پس از اسکرول ٪ …»، «آیکون بستن»؛ تب استایل: «طرح» + «پاپ‌آپ» + «آیکون بستن» (در XTRA دو تای آخر دکمه‌ی ویرایشگر
    استایل داخل «طرح»اند؛ این‌جا آکاردئون خودشان، RULES.md ۳.۵). «روکش پس زمینه»ی XTRA (لایه‌ی تیره‌ی روی صفحه) این‌جا
    «روکش صفحه» است، چون «روکش پس‌زمینه» نام یکی از چهار آکاردئون مشترک است (روکشِ روی پس‌زمینه‌ی خودِ کادر).
    «نوع محتوا» و ویرایشگر متن XTRA عمداً نیست: محتوای پاپ‌آپ یک کانتینر واقعی است (هر المانی داخلش می‌رود).
    رندر: views/widgets/popup.blade.php (کلیدهای استایل زیر content.popupStyle). پیش‌فرض‌ها: js/widgets/popup.js
--}}
@php
    $fx = 'artmentor::partials.widget-settings.';
    $ppW = '150px'; // دراپ‌داون‌های هم‌ردیف هم‌عرض (قانون ۲.۱)
    $ppIdW = '190px'; // «شناسه واحد» و «حالت نمایش» (گزینه‌های بلند پنل XTRA) هم‌عرض
    $hint = 'margin:6px 0 0;font-size:11px;color:#94a3b8;line-height:1.7';
@endphp
<template x-if="selected.type === 'widget' && selected.widget === 'popup'">
@if ($tab === 'content')
    <div>
        @include($fx . '_product_acc', ['key' => 'popupMain', 'title' => 'پاپ‌آپ'])
        <template x-if="activeSidebarSections.popupMain">
            <div class="pb-accordion-body">
                {{-- شناسه واحد: لینک ‎#شناسه یا کلاس هم‌نام، پاپ‌آپ را باز می‌کند --}}
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0">شناسه واحد</label>
                        <input type="text" class="pb-input" dir="ltr" spellcheck="false" autocomplete="off" placeholder="popup-1"
                               style="width:{{ $ppIdW }};flex:none;text-align:left;font-family:ui-monospace,Menlo,Consolas,monospace"
                               :value="selected.content.popupId"
                               @input="setPopupId(selected, $event.target.value); $event.target.value = selected.content.popupId">
                    </div>
                    <template x-if="popupIdTaken(selected)">
                        <p style="{{ $hint }};color:#dc2626">پاپ‌آپ دیگری در همین برگه همین شناسه را دارد؛ لینک فقط یکی از آن‌ها را باز می‌کند.</p>
                    </template>
                    <p style="{{ $hint }}">
                        برای باز کردن، لینک یک دکمه یا منو را <bdi dir="ltr" x-text="'#' + (selected.content.popupId || ('popup-' + selected.id))"></bdi> بگذارید
                        (یا کلاس <bdi dir="ltr" x-text="selected.content.popupId || ('popup-' + selected.id)"></bdi> را به آن بدهید). لینک <bdi dir="ltr">#close-popup</bdi> داخل پاپ‌آپ آن را می‌بندد.
                    </p>
                </div>

                {{-- «حالت نمایش؟» با همان پنج گزینه‌ی پنل XTRA (عکس کاربر ۲۰۲۶-۱۲-۰۹)؛ زمان/اسکرول تریگرهای جدای همیشه‌فعال --}}
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.mode', 'label' => 'حالت نمایش', 'width' => $ppIdW, 'options' => ['' => 'انتخاب', 'open-once' => 'یکبار به محض باز شدن صفحه باز شود', 'open-always' => 'همیشه به محض باز شدن صفحه باز شود', 'load-once' => 'یکبار به محض کامل لود شدن صفحه باز شود', 'load-always' => 'همیشه به محض کامل لود شدن صفحه باز شود']])
                @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.delay', 'label' => 'نمایش پاپ‌آپ پس از مدت زمان مشخص', 'min' => 0, 'max' => 3600, 'step' => 0.5, 'width' => '80px', 'placeholder' => 'ثانیه'])
                @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.scroll', 'label' => 'نمایش پاپ‌آپ پس از اسکرول ٪ مشخصی از صفحه', 'min' => 0, 'max' => 100, 'step' => 1, 'width' => '80px', 'placeholder' => '٪'])
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.exitIntent', 'label' => 'نمایش هنگام ترک صفحه'])
                <p style="{{ $hint }}">«انتخاب» = خودکار باز نمی‌شود؛ «یکبار» = یک بار در هر بازدید از سایت. زمان، اسکرول و ترک صفحه جدا کار می‌کنند و اولی که برسد بازش می‌کند. در ویرایشگر خودکار باز نمی‌شود.</p>

                {{-- آیکون بستن: انتخاب آیکون یا «بدون آیکون» (بدون دکمه‌ی بستن) --}}
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0">آیکون بستن</label>
                        <span style="display:flex;align-items:center;gap:4px">
                            <button type="button" class="pb-nested-icon-btn" title="انتخاب آیکون" @click="openIconPicker(cls => { selected.content.closeIcon = cls; isDirty = true })">
                                <i :class="selected.content.closeIcon || 'ti ti-photo-plus'" aria-hidden="true"></i>
                            </button>
                            <template x-if="selected.content.closeIcon">
                                <button type="button" class="pb-nested-item__btn" title="بدون آیکون (بدون دکمه‌ی بستن)" @click="selected.content.closeIcon = ''; isDirty = true"><i class="ti ti-ban" aria-hidden="true"></i></button>
                            </template>
                        </span>
                    </div>
                </div>
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.overlayClose', 'label' => 'بستن با کلیک بیرون از پاپ‌آپ'])
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.escClose', 'label' => 'بستن با کلید Esc'])
                <template x-if="!selected.content.closeIcon && selected.content.overlayClose === false && selected.content.escClose === false">
                    <p style="{{ $hint }};color:#dc2626">هیچ راهی برای بستن این پاپ‌آپ نمانده؛ یک دکمه با لینک <bdi dir="ltr">#close-popup</bdi> داخلش بگذارید.</p>
                </template>
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.scrollLock', 'label' => 'جلوگیری از اسکرول صفحه'])
            </div>
        </template>
    </div>
@else
    <div>
        {{-- ══ طرح ══ --}}
        @include($fx . '_product_acc', ['key' => 'popupStyleLayout', 'title' => 'طرح'])
        <template x-if="activeSidebarSections.popupStyleLayout">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.popupStyle.backdrop', 'label' => 'روکش صفحه'])
                @include($fx . '_size_field', ['path' => 'content.popupStyle.blur', 'label' => 'تاری روکش', 'units' => ['px'], 'max' => 20])
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.popupStyle.position', 'label' => 'جایگاه', 'width' => $ppW, 'options' => ['center' => 'وسط', 'top' => 'بالا', 'bottom' => 'پایین', 'right' => 'راست', 'left' => 'چپ', 'top-right' => 'بالا راست', 'top-left' => 'بالا چپ', 'bottom-right' => 'پایین راست', 'bottom-left' => 'پایین چپ']])
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.popupStyle.animation', 'label' => 'انیمیشن ورود', 'width' => $ppW, 'options' => ['zoom' => 'بزرگ شدن', 'fade' => 'محو شدن', 'from-bottom' => 'از پایین', 'from-top' => 'از بالا', 'from-right' => 'از راست', 'from-left' => 'از چپ', 'none' => 'بدون انیمیشن']])
                <template x-if="selected.content.popupStyle.animation !== 'none'">
                    @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.popupStyle.duration', 'label' => 'مدت انیمیشن (میلی‌ثانیه)', 'min' => 0, 'max' => 3000, 'step' => 50, 'width' => '80px'])
                </template>
            </div>
        </template>

        {{-- ══ پاپ‌آپ (کادر) ══ --}}
        @include($fx . '_product_acc', ['key' => 'popupStyleBox', 'title' => 'پاپ‌آپ'])
        <template x-if="activeSidebarSections.popupStyleBox">
            <div class="pb-accordion-body">
                @include($fx . '_size_field', ['path' => 'content.popupStyle.width', 'label' => 'عرض', 'responsive' => true, 'units' => ['px', '%', 'vw'], 'max' => 1400])
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.popupStyle.heightMode', 'label' => 'ارتفاع', 'width' => $ppW, 'options' => ['auto' => 'متناسب با محتوا', 'full' => 'تمام صفحه', 'custom' => 'سفارشی']])
                <template x-if="selected.content.popupStyle.heightMode === 'custom'">
                    @include($fx . '_size_field', ['path' => 'content.popupStyle.height', 'label' => 'ارتفاع سفارشی', 'responsive' => true, 'units' => ['px', 'vh'], 'max' => 1200])
                </template>
                @include($fx . '_spacing_field', ['path' => 'content.popupStyle.padding', 'label' => 'فاصله‌ی داخلی'])
                @include($fx . '_size_field', ['path' => 'content.popupStyle.edge', 'label' => 'فاصله از لبه‌ی صفحه', 'responsive' => true, 'units' => ['px', 'vw', 'vh'], 'max' => 200])
                <p style="{{ $hint }}">پس‌زمینه، حاشیه، گردی گوشه‌ها و سایه‌ی کادر: آکاردئون‌های «پس‌زمینه» و «حاشیه» پایین همین تب.</p>
            </div>
        </template>

        {{-- ══ آیکون بستن ══ --}}
        @include($fx . '_product_acc', ['key' => 'popupStyleClose', 'title' => 'آیکون بستن'])
        <template x-if="activeSidebarSections.popupStyleClose">
            <div class="pb-accordion-body">
                <template x-if="!selected.content.closeIcon">
                    <p style="{{ $hint }};margin:0 0 8px">آیکون بستن در تب محتوا خاموش است؛ این تنظیمات وقتی آیکونی انتخاب شود اثر دارند.</p>
                </template>
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.popupStyle.closePosition', 'label' => 'جایگاه', 'width' => $ppW, 'options' => ['in-left' => 'داخل، گوشه‌ی چپ', 'in-right' => 'داخل، گوشه‌ی راست', 'out-left' => 'بیرون، گوشه‌ی چپ', 'out-right' => 'بیرون، گوشه‌ی راست']])
                @include($fx . '_size_field', ['path' => 'content.popupStyle.closeIconSize', 'label' => 'اندازه‌ی آیکون', 'responsive' => true, 'units' => ['px', 'em', 'rem'], 'max' => 60])
                @include($fx . '_size_field', ['path' => 'content.popupStyle.closeSize', 'label' => 'اندازه‌ی دکمه', 'responsive' => true, 'units' => ['px', 'em', 'rem'], 'max' => 100])
                @include($fx . '_size_field', ['path' => 'content.popupStyle.closeTop', 'label' => 'فاصله از بالا', 'responsive' => true, 'units' => ['px', 'em', 'rem'], 'max' => 100])
                @include($fx . '_size_field', ['path' => 'content.popupStyle.closeSide', 'label' => 'فاصله از کنار', 'responsive' => true, 'units' => ['px', 'em', 'rem'], 'max' => 100])
                @include($fx . '_size_field', ['path' => 'content.popupStyle.closeRadius', 'label' => 'گردی گوشه‌ها', 'units' => ['%', 'px']])
                <div class="pb-state-tabs" style="margin-top:8px">
                    <button type="button" :class="{active: (stateTab.popupClose||'normal')==='normal'}" @click="stateTab.popupClose='normal'">عادی</button>
                    <button type="button" :class="{active: stateTab.popupClose==='hover'}" @click="stateTab.popupClose='hover'">هاور</button>
                </div>
                <template x-if="(stateTab.popupClose||'normal')==='normal'">
                    <div>
                        @include($fx . '_color_field', ['path' => 'content.popupStyle.closeColor', 'label' => 'رنگ آیکون'])
                        @include($fx . '_color_field', ['path' => 'content.popupStyle.closeBg', 'label' => 'پس‌زمینه'])
                    </div>
                </template>
                <template x-if="stateTab.popupClose==='hover'">
                    <div>
                        @include($fx . '_color_field', ['path' => 'content.popupStyle.closeColorHover', 'label' => 'رنگ آیکون'])
                        @include($fx . '_color_field', ['path' => 'content.popupStyle.closeBgHover', 'label' => 'پس‌زمینه'])
                    </div>
                </template>
            </div>
        </template>
    </div>
@endif
</template>
