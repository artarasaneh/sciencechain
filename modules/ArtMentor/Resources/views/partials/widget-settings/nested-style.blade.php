{{--
    ویجت‌های تودرتو — پنل تنظیمات، تب «استایل» (قانون ۴.۷؛ ۲۰۲۶-۱۲-۰۸). همه‌ی کلیدها زیر
    content.tabsStyle / content.accStyle / content.carStyle؛ اندازه‌ها ریسپانسیو (key / key_tablet / key_mobile)
    و رندر در views/widgets/{tabs,accordion,nested-carousel}.blade.php با Support\NestedWidgets::sizeRule/boxRule.
    حالت‌ها (عادی/هاور/فعال) با همان .pb-state-tabs پنل (stateTab.*).
--}}
@php
    $col = fn (string $p, string $l) => view('artmentor::partials.widget-settings._color_field', ['path' => $p, 'label' => $l])->render();
@endphp

{{-- ══ تب‌بندی ══ --}}
<template x-if="selected.type === 'widget' && selected.widget === 'tabs'">
    <div>
        <div class="pb-accordion-header" @click="toggleSection('ntStyleTitles')">
            <span>عنوان‌ها</span>
            <span x-text="activeSidebarSections.ntStyleTitles ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ntStyleTitles">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.tabsStyle.gap', 'label' => 'فاصله‌ی عنوان‌ها', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.tabsStyle.distance', 'label' => 'فاصله تا محتوا', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.tabsStyle.titleTypography'])
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.tabsStyle.titlePadding', 'label' => 'فاصله‌ی داخلی'])
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.tabsStyle.titleRadius', 'label' => 'گردی گوشه‌ها'])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.tabsStyle.titleBorderWidth', 'label' => 'ضخامت حاشیه', 'units' => ['px'], 'max' => 10])
                <div class="pb-state-tabs" style="margin-top:8px">
                    <button type="button" :class="{active: (stateTab.ntTitle||'normal')==='normal'}" @click="stateTab.ntTitle='normal'">عادی</button>
                    <button type="button" :class="{active: stateTab.ntTitle==='hover'}" @click="stateTab.ntTitle='hover'">هاور</button>
                    <button type="button" :class="{active: stateTab.ntTitle==='active'}" @click="stateTab.ntTitle='active'">فعال</button>
                </div>
                <template x-if="(stateTab.ntTitle||'normal')==='normal'">
                    <div>{!! $col('content.tabsStyle.titleBg', 'پس‌زمینه') !!}{!! $col('content.tabsStyle.titleColor', 'رنگ متن') !!}{!! $col('content.tabsStyle.titleBorderColor', 'رنگ حاشیه') !!}</div>
                </template>
                <template x-if="stateTab.ntTitle==='hover'">
                    <div>{!! $col('content.tabsStyle.titleBgHover', 'پس‌زمینه') !!}{!! $col('content.tabsStyle.titleColorHover', 'رنگ متن') !!}{!! $col('content.tabsStyle.titleBorderColorHover', 'رنگ حاشیه') !!}</div>
                </template>
                <template x-if="stateTab.ntTitle==='active'">
                    <div>{!! $col('content.tabsStyle.titleBgActive', 'پس‌زمینه') !!}{!! $col('content.tabsStyle.titleColorActive', 'رنگ متن') !!}{!! $col('content.tabsStyle.titleBorderColorActive', 'رنگ حاشیه') !!}</div>
                </template>
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('ntStyleIcon')">
            <span>آیکون</span>
            <span x-text="activeSidebarSections.ntStyleIcon ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ntStyleIcon">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.tabsStyle.iconSize', 'label' => 'اندازه', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.tabsStyle.iconGap', 'label' => 'فاصله تا عنوان', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                {!! $col('content.tabsStyle.iconColor', 'رنگ') !!}
                {!! $col('content.tabsStyle.iconColorHover', 'رنگ هاور') !!}
                {!! $col('content.tabsStyle.iconColorActive', 'رنگ فعال') !!}
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('ntStyleContent')">
            <span>محتوا</span>
            <span x-text="activeSidebarSections.ntStyleContent ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ntStyleContent">
            <div class="pb-accordion-body">
                {!! $col('content.tabsStyle.contentBg', 'پس‌زمینه') !!}
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.tabsStyle.contentBorderWidth', 'label' => 'ضخامت حاشیه', 'units' => ['px'], 'max' => 10])
                {!! $col('content.tabsStyle.contentBorderColor', 'رنگ حاشیه') !!}
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.tabsStyle.contentRadius', 'label' => 'گردی گوشه‌ها'])
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.tabsStyle.contentPadding', 'label' => 'فاصله‌ی داخلی'])
            </div>
        </template>
    </div>
</template>

{{-- ══ آکاردئون ══ --}}
<template x-if="selected.type === 'widget' && selected.widget === 'accordion'">
    <div>
        <div class="pb-accordion-header" @click="toggleSection('naStyleItems')">
            <span>آیتم‌ها</span>
            <span x-text="activeSidebarSections.naStyleItems ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.naStyleItems">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.accStyle.itemGap', 'label' => 'فاصله‌ی آیتم‌ها', 'units' => ['px', 'em', 'rem']])
                <p style="margin:-2px 0 8px;font-size:11px;color:#94a3b8;line-height:1.7">صفر: یک قاب دور همه‌ی آیتم‌ها با خط جداکننده؛ بیشتر از صفر: هر آیتم قاب خودش.</p>
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.accStyle.borderWidth', 'label' => 'ضخامت حاشیه', 'units' => ['px'], 'max' => 10])
                {!! $col('content.accStyle.borderColor', 'رنگ حاشیه') !!}
                {!! $col('content.accStyle.borderColorActive', 'رنگ حاشیه‌ی آیتم باز') !!}
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.accStyle.radius', 'label' => 'گردی گوشه‌ها'])
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('naStyleHeader')">
            <span>عنوان</span>
            <span x-text="activeSidebarSections.naStyleHeader ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.naStyleHeader">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.accStyle.titleTypography'])
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.accStyle.headerPadding', 'label' => 'فاصله‌ی داخلی'])
                <div class="pb-state-tabs" style="margin-top:8px">
                    <button type="button" :class="{active: (stateTab.naHeader||'normal')==='normal'}" @click="stateTab.naHeader='normal'">عادی</button>
                    <button type="button" :class="{active: stateTab.naHeader==='hover'}" @click="stateTab.naHeader='hover'">هاور</button>
                    <button type="button" :class="{active: stateTab.naHeader==='active'}" @click="stateTab.naHeader='active'">باز</button>
                </div>
                <template x-if="(stateTab.naHeader||'normal')==='normal'">
                    <div>{!! $col('content.accStyle.headerBg', 'پس‌زمینه') !!}{!! $col('content.accStyle.headerColor', 'رنگ متن') !!}</div>
                </template>
                <template x-if="stateTab.naHeader==='hover'">
                    <div>{!! $col('content.accStyle.headerBgHover', 'پس‌زمینه') !!}{!! $col('content.accStyle.headerColorHover', 'رنگ متن') !!}</div>
                </template>
                <template x-if="stateTab.naHeader==='active'">
                    <div>{!! $col('content.accStyle.headerBgActive', 'پس‌زمینه') !!}{!! $col('content.accStyle.headerColorActive', 'رنگ متن') !!}</div>
                </template>
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('naStyleIcon')">
            <span>آیکون</span>
            <span x-text="activeSidebarSections.naStyleIcon ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.naStyleIcon">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.accStyle.iconSize', 'label' => 'اندازه', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.accStyle.iconGap', 'label' => 'فاصله تا عنوان', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                {!! $col('content.accStyle.iconColor', 'رنگ') !!}
                {!! $col('content.accStyle.iconColorActive', 'رنگ آیتم باز') !!}
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('naStyleContent')">
            <span>محتوا</span>
            <span x-text="activeSidebarSections.naStyleContent ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.naStyleContent">
            <div class="pb-accordion-body">
                {!! $col('content.accStyle.contentBg', 'پس‌زمینه') !!}
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.accStyle.contentPadding', 'label' => 'فاصله‌ی داخلی'])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.accStyle.distance', 'label' => 'فاصله از عنوان', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
            </div>
        </template>
    </div>
</template>

{{-- ══ کاروسل ══ --}}
<template x-if="selected.type === 'widget' && selected.widget === 'nested-carousel'">
    <div>
        <div class="pb-accordion-header" @click="toggleSection('ncStyleSlides')">
            <span>اسلایدها</span>
            <span x-text="activeSidebarSections.ncStyleSlides ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ncStyleSlides">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.carStyle.gap', 'label' => 'فاصله‌ی اسلایدها', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                <p style="margin:-2px 0 0;font-size:11px;color:#94a3b8;line-height:1.7">پس‌زمینه، حاشیه و فاصله‌ی داخلی هر اسلاید را از تنظیمات کانتینر همان اسلاید بدهید.</p>
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('ncStyleArrows')">
            <span>فلش‌ها</span>
            <span x-text="activeSidebarSections.ncStyleArrows ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ncStyleArrows">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.carStyle.arrowPosition', 'label' => 'جای فلش‌ها', 'options' => ['inside' => 'روی اسلایدها', 'outside' => 'بیرون از اسلایدها']])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.carStyle.arrowSize', 'label' => 'اندازه‌ی دکمه', 'units' => ['px'], 'max' => 120])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.carStyle.arrowIconSize', 'label' => 'اندازه‌ی آیکون', 'responsive' => true, 'units' => ['px', 'em', 'rem'], 'max' => 60])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.carStyle.arrowOffset', 'label' => 'فاصله از لبه', 'units' => ['px', 'em', 'rem']])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.carStyle.arrowBorderWidth', 'label' => 'ضخامت حاشیه', 'units' => ['px'], 'max' => 10])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.carStyle.arrowRadius', 'label' => 'گردی', 'units' => ['%', 'px']])
                <div class="pb-state-tabs" style="margin-top:8px">
                    <button type="button" :class="{active: (stateTab.ncArrow||'normal')==='normal'}" @click="stateTab.ncArrow='normal'">عادی</button>
                    <button type="button" :class="{active: stateTab.ncArrow==='hover'}" @click="stateTab.ncArrow='hover'">هاور</button>
                </div>
                <template x-if="(stateTab.ncArrow||'normal')==='normal'">
                    <div>{!! $col('content.carStyle.arrowColor', 'رنگ آیکون') !!}{!! $col('content.carStyle.arrowBg', 'پس‌زمینه') !!}{!! $col('content.carStyle.arrowBorderColor', 'رنگ حاشیه') !!}</div>
                </template>
                <template x-if="stateTab.ncArrow==='hover'">
                    <div>{!! $col('content.carStyle.arrowColorHover', 'رنگ آیکون') !!}{!! $col('content.carStyle.arrowBgHover', 'پس‌زمینه') !!}</div>
                </template>
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('ncStylePagination')">
            <span>صفحه‌شمار</span>
            <span x-text="activeSidebarSections.ncStylePagination ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ncStylePagination">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.carStyle.paginationSpacing', 'label' => 'فاصله از اسلایدها', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.carStyle.dotSize', 'label' => 'اندازه‌ی نقطه', 'responsive' => true, 'units' => ['px'], 'max' => 30])
                @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.carStyle.dotGap', 'label' => 'فاصله‌ی نقطه‌ها', 'responsive' => true, 'units' => ['px'], 'max' => 40])
                {!! $col('content.carStyle.dotColor', 'رنگ نقطه') !!}
                {!! $col('content.carStyle.dotColorActive', 'رنگ نقطه/نوار فعال') !!}
                {!! $col('content.carStyle.progressTrack', 'رنگ زمینه‌ی نوار پیشرفت') !!}
                {!! $col('content.carStyle.fractionColor', 'رنگ کسر') !!}
            </div>
        </template>
    </div>
</template>
