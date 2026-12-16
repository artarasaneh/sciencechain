{{--
    ویجت‌های تودرتو — پنل تنظیمات، تب «محتوا» (قانون ۴.۷؛ ۲۰۲۶-۱۲-۰۸):
      «زبانه‌ها» (tabs)            — زبانه‌ها · چیدمان (جهت، توجیه، تراز عنوان، عرض نوار عمودی، پیمایش افقی، آکاردئونی‌شدن، جای آیکون)
      «آکاردئون» (accordion)      — آیتم‌ها · تنظیمات (حالت پیش‌فرض، حداکثر باز، مدت انیمیشن، تگ عنوان، آیکون‌ها، اسکیمای FAQ)
      «کاروسل» (nested-carousel)  — اسلایدها · تنظیمات (اسلاید در دید، اسلاید در هر حرکت، هم‌ارتفاع) · ناوبری و پخش
    رفتارها از ویجت‌های nested المنتور بازسازی شده‌اند (کد خودمان). رندر: views/widgets/{tabs,accordion,nested-carousel}.blade.php
    — پیش‌فرض‌ها در js/widgets/nested.js. تب استایل: nested-style.blade.php.
--}}
{{-- ══ زبانه‌ها ══ --}}
<template x-if="selected.type === 'widget' && selected.widget === 'tabs'">
    <div>
        <div class="pb-accordion-header" @click="toggleSection('ntItems')">
            <span>زبانه‌ها</span>
            <span x-text="activeSidebarSections.ntItems ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ntItems">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings.nested-items', ['noun' => 'زبانه', 'withIcon' => true])
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0">زبانه‌ی فعال در شروع</label>
                        <select class="pb-input pb-select" style="width:150px"
                                :value="String(selected.content.activeTab || 0)"
                                @change="selected.content.activeTab = +$event.target.value; revealNestedItem(selected, +$event.target.value)">
                            <template x-for="(paneI, paneIdx) in (selected.children || [])" :key="paneI.id">
                                <option :value="String(paneIdx)" x-text="nestedItemTitle(selected, paneIdx)" :selected="paneIdx === (selected.content.activeTab || 0)"></option>
                            </template>
                        </select>
                    </div>
                </div>
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('ntLayout')">
            <span>چیدمان</span>
            <span x-text="activeSidebarSections.ntLayout ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ntLayout">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0">جای عنوان‌ها</label>
                        <div class="pb-btn-group">
                            @foreach ([['top', 'ti ti-layout-navbar', 'بالا'], ['bottom', 'ti ti-layout-bottombar', 'پایین'], ['start', 'ti ti-layout-sidebar-right', 'راست (شروع)'], ['end', 'ti ti-layout-sidebar', 'چپ (پایان)']] as [$v, $ic, $t])
                                <button type="button" :class="{ active: selected.content.position === '{{ $v }}' }" title="{{ $t }}" @click="selected.content.position = '{{ $v }}'"><i class="{{ $ic }}" aria-hidden="true"></i></button>
                            @endforeach
                        </div>
                    </div>
                </div>
                <template x-if="selected.content.position === 'top' || selected.content.position === 'bottom'">
                    <div class="pb-field">
                        <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                            <label class="pb-label" style="margin:0">چینش عنوان‌ها</label>
                            <div class="pb-btn-group">
                                @foreach ([['start', 'ti ti-layout-align-right', 'شروع'], ['center', 'ti ti-layout-align-center', 'وسط'], ['end', 'ti ti-layout-align-left', 'پایان'], ['stretch', 'ti ti-arrows-horizontal', 'کشیده']] as [$v, $ic, $t])
                                    <button type="button" :class="{ active: selected.content.justify === '{{ $v }}' }" title="{{ $t }}" @click="selected.content.justify = '{{ $v }}'"><i class="{{ $ic }}" aria-hidden="true"></i></button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </template>
                <template x-if="selected.content.position === 'start' || selected.content.position === 'end'">
                    @include('artmentor::partials.widget-settings._size_field', ['path' => 'content.navWidth', 'label' => 'عرض نوار عنوان‌ها', 'responsive' => true, 'units' => ['%', 'px'], 'max' => 600])
                </template>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0">تراز متن عنوان</label>
                        <div class="pb-btn-group">
                            @foreach ([['start', 'ti ti-align-right', 'شروع'], ['center', 'ti ti-align-center', 'وسط'], ['end', 'ti ti-align-left', 'پایان']] as [$v, $ic, $t])
                                <button type="button" :class="{ active: selected.content.titleAlign === '{{ $v }}' }" title="{{ $t }}" @click="selected.content.titleAlign = '{{ $v }}'"><i class="{{ $ic }}" aria-hidden="true"></i></button>
                            @endforeach
                        </div>
                    </div>
                </div>
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.iconPosition', 'label' => 'جای آیکون', 'options' => ['start' => 'قبل از عنوان', 'end' => 'بعد از عنوان', 'top' => 'بالای عنوان']])
                <template x-if="selected.content.position === 'top' || selected.content.position === 'bottom'">
                    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.scroll', 'label' => 'پیمایش افقی عنوان‌ها'])
                </template>
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.breakpoint', 'label' => 'آکاردئونی در', 'options' => ['none' => 'هیچ‌وقت', 'mobile' => 'موبایل', 'tablet' => 'تبلت و موبایل']])
            </div>
        </template>
    </div>
</template>

{{-- ══ آکاردئون ══ --}}
<template x-if="selected.type === 'widget' && selected.widget === 'accordion'">
    <div>
        <div class="pb-accordion-header" @click="toggleSection('naItems')">
            <span>آیتم‌ها</span>
            <span x-text="activeSidebarSections.naItems ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.naItems">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings.nested-items', ['noun' => 'آیتم', 'withIcon' => true])
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('naSettings')">
            <span>تنظیمات</span>
            <span x-text="activeSidebarSections.naSettings ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.naSettings">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.defaultState', 'label' => 'در شروع', 'options' => ['first' => 'آیتم اول باز', 'collapsed' => 'همه بسته']])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.maxExpanded', 'label' => 'آیتم‌های باز هم‌زمان', 'options' => ['one' => 'فقط یکی', 'multiple' => 'چندتا']])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.duration', 'label' => 'مدت انیمیشن (میلی‌ثانیه)', 'min' => 0, 'max' => 3000, 'step' => 50, 'width' => '80px'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.titleTag', 'label' => 'تگ HTML عنوان', 'options' => ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'span' => 'span', 'p' => 'p']])
                @foreach ([['iconClosed', 'آیکون بسته'], ['iconOpen', 'آیکون باز']] as [$k, $l])
                    <div class="pb-field">
                        <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                            <label class="pb-label" style="margin:0">{{ $l }}</label>
                            <span style="display:flex;align-items:center;gap:4px">
                                <button type="button" class="pb-nested-icon-btn" title="انتخاب آیکون" @click="openIconPicker(cls => { selected.content.{{ $k }} = cls; isDirty = true })">
                                    <i :class="selected.content.{{ $k }} || 'ti ti-photo-plus'" aria-hidden="true"></i>
                                </button>
                                <template x-if="selected.content.{{ $k }}">
                                    <button type="button" class="pb-nested-item__btn" title="بدون آیکون" @click="selected.content.{{ $k }} = ''; isDirty = true"><i class="ti ti-x" aria-hidden="true"></i></button>
                                </template>
                            </span>
                        </div>
                    </div>
                @endforeach
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.iconPosition', 'label' => 'جای آیکون', 'options' => ['end' => 'انتهای عنوان', 'start' => 'ابتدای عنوان']])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.faqSchema', 'label' => 'اسکیمای سؤالات متداول (FAQ)'])
            </div>
        </template>
    </div>
</template>

{{-- ══ کاروسل ══ --}}
<template x-if="selected.type === 'widget' && selected.widget === 'nested-carousel'">
    <div>
        <div class="pb-accordion-header" @click="toggleSection('ncItems')">
            <span>اسلایدها</span>
            <span x-text="activeSidebarSections.ncItems ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ncItems">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings.nested-items', ['noun' => 'اسلاید', 'withIcon' => false])
                <p style="margin:6px 0 0;font-size:11px;color:#94a3b8;line-height:1.7">عنوان اسلاید فقط برای شناختن آن در ویرایشگر است و روی سایت نمایش داده نمی‌شود.</p>
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('ncSettings')">
            <span>تنظیمات</span>
            <span x-text="activeSidebarSections.ncSettings ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ncSettings">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <div style="display:flex;align-items:center;gap:4px">
                            <label class="pb-label" style="margin:0">اسلاید در دید</label>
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
                        <select class="pb-input pb-select" style="width:80px"
                                :value="String(getResponsiveField(selected, 'content.slidesPerView'))"
                                @change="setResponsiveField(selected, 'content.slidesPerView', +$event.target.value)">
                            @for ($i = 1; $i <= 6; $i++)<option value="{{ $i }}">{{ $i }}</option>@endfor
                        </select>
                    </div>
                </div>
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.slidesToScroll', 'label' => 'اسلاید در هر حرکت', 'min' => 1, 'max' => 6, 'width' => '80px'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.equalHeight', 'label' => 'ارتفاع برابر اسلایدها'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.ariaLabel', 'label' => 'نام کاروسل (صفحه‌خوان)', 'placeholder' => 'اسلایدها'])
            </div>
        </template>

        <div class="pb-accordion-header" @click="toggleSection('ncNav')">
            <span>ناوبری و پخش</span>
            <span x-text="activeSidebarSections.ncNav ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ncNav">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.arrows', 'label' => 'فلش‌ها'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.pagination', 'label' => 'صفحه‌شمار', 'options' => ['dots' => 'نقطه‌ها', 'fraction' => 'کسری (۲ / ۵)', 'progress' => 'نوار پیشرفت', 'none' => 'هیچ']])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.autoplay', 'label' => 'پخش خودکار'])
                <template x-if="selected.content.autoplay">
                    <div>
                        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.autoplaySpeed', 'label' => 'فاصله‌ی پخش (میلی‌ثانیه)', 'min' => 1000, 'max' => 20000, 'step' => 500, 'width' => '80px'])
                        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.pauseOnHover', 'label' => 'مکث با رفتن موس روی آن'])
                        @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.pauseOnInteraction', 'label' => 'توقف با تعامل کاربر'])
                    </div>
                </template>
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'content.infinite', 'label' => 'بی‌پایان (بعد از آخری، اولی)'])
                @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'content.speed', 'label' => 'سرعت انتقال (میلی‌ثانیه)', 'min' => 0, 'max' => 5000, 'step' => 50, 'width' => '80px'])
            </div>
        </template>
    </div>
</template>
