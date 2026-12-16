{{--
    ویجت «جدول قیمت» (price-table) — پنل تنظیمات UI، **فقط تب «استایل»**
    (activeTab === 'style' در index.blade.php) — جدا از
    price-table.blade.php (تب «محتوای المان») چون این پروژه دو ناحیه‌ی
    ریشه‌ای کاملاً جدا داره، نه یک ناحیه‌ی مشترک برای هر دو تب.

    🐛 اصلاح ۲۰۲۶-۱۰-۰۳: نسخه‌ی اول همین ۵ آکاردئون به‌اشتباه داخل
    price-table.blade.php (تب محتوا) اضافه شده بود — باعث می‌شد هر
    آکاردئون (سربرگ/قیمت/ویژگی‌ها/پانوشت/روبان) در تب محتوا دوبار دیده
    بشه، و تب استایل واقعی دست‌نخورده بمونه. جزئیات کامل در
    CHANGELOG-ARCHIVE.md.

    طبق قانون ۴.۷ RULES.md — از index.blade.php با یک دایرکتیو include
    ساده صدا زده می‌شه (index.blade.php خودش یک Blade view واقعیه).

    گروه انحصاریِ آکاردئون (قانون ۳.۱) با کلیدهای ptStyleBg/ptStyleHeader/
    ptStylePrice/ptStyleFeatures/ptStyleFooter/ptStyleRibbon — هم‌گروه با
    معادل‌های تب محتوا (ptHeader/ptPrice/...) در ACCORDION_GROUPS پایین
    pagebuilder.js، طبق قانون «فقط یک آکاردئونی در کل پنل، نه فقط داخل
    یک تب». ptStyleBg معادلی در تب محتوا ندارد (فقط ظاهر، بدون محتوا).

    ⚠️ آیکون کره‌زمین (GSE) که در عکس‌های مرجع کنار باکس‌های رنگ/
    تایپوگرافی بود، طبق دستور صریح کاربر به‌کلی حذف شده — این پنل به
    مکانیزم GSE سراسری (openPartStyleEditor) وصل نیست.

    تفسیرِ گزارش‌شده (نه حدس): جفت «رنگ»/«تایپوگرافی» که بلافاصله بعد از
    «فاصله داخلی» و قبل از زیربخش «علامت ارز» در عکس مرجع ظاهر می‌شن، به
    «علامت ارز» نسبت داده شدن (currencyColor/currencyTypography) — نه یک
    زیربخش سراسریِ بی‌نام جدا.
--}}
<template x-if="selected.type === 'widget' && selected.widget === 'price-table'">
    <div>
@if(($part ?? 'own') === 'background')
        {{-- ۲۰۲۶-۱۲-۰۹ — تصمیم کاربر («مال خود کارت بمونه»): این «پس‌زمینه»ی خودِ کارت جای «پس‌زمینه»ی مشترک
             تب استایل می‌نشیند (همان قاعده‌ی «حاشیه»ی دکمه، RULES.md ۳.۵) — از index.blade.php با
             ['part' => 'background'] درست در جای آکاردئون مشترک include می‌شود؛ مشترکِ wrapper برای
             جدول قیمت پنهان است (styleKitShows). بقیه‌ی آکاردئون‌ها (part = own) بالای تب می‌مانند. --}}

        <!-- ══ استایل › پس‌زمینه ══ -->
        {{-- ظاهر کلی خودِ کارت (بیرون از ۴ زیربخش محتوایی) — قبلاً کاملاً
             hardcode بود (پس‌زمینه‌ی سفید + فاصله‌ی داخلی ۲۴px ثابت، بدون
             هیچ فیلدی)؛ طبق گزارش کاربر (۲۰۲۶-۱۰-۰۳) اضافه شد، اسمش
             «کارت» بود. طبق دستور صریح بعدی کاربر («همین کار رو منتقل
             کن به پس‌زمینه و ... تغییری در این کار خودت نده»)، اسم
             آکاردئون به «پس‌زمینه» تغییر کرد و «فاصله داخلی» عیناً
             دست‌نخورده موند؛ فقط فیلد رنگ از یک رنگ ساده (string) به
             همون شیء غنیِ رنگ/گرادیانت (bgDefault()/backfillBg()/bgCss())
             که از قبل برای buttonBg همین ویجت استفاده می‌شد ارتقا یافت —
             طبق درخواست کاربر که «پس‌زمینه گزینه‌های دیگه‌ای هم مثل
             گرادیانت دارد، آن‌ها رو هم اضافه کن». بدون حالت هاور (کاربر
             فقط گرادیانت رو مثال زد؛ مکانیزم هاور پس‌زمینه در این ویجت
             — دکمه/buttonBgHover — از قبل هیچ رندر واقعی‌ای نداره، پس
             یک فیلد هاور تازه‌ی دیگه این‌جا فقط یک مورد بی‌اثر دیگه
             اضافه می‌کرد). --}}
        <div class="pb-accordion-header" @click="toggleSection('ptStyleBg')">
            <span>پس‌زمینه</span>
            <span x-text="activeSidebarSections.ptStyleBg ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptStyleBg">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <label class="pb-label" style="margin:0">نوع پس‌زمینه</label>
                        <div class="pb-btn-group pb-btn-group-icons">
                            <button type="button" :class="{active: selected.content.style.card.bg.type==='color'}" @click="selected.content.style.card.bg.type='color'" title="رنگ ساده"><i class="mdi mdi-palette"></i></button>
                            <button type="button" :class="{active: selected.content.style.card.bg.type==='gradient'}" @click="selected.content.style.card.bg.type='gradient'" title="گرادیانت"><i class="mdi mdi-gradient-horizontal"></i></button>
                        </div>
                    </div>
                </div>

                <template x-if="selected.content.style.card.bg.type === 'color'">
                    <div class="pb-field">
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <label class="pb-label" style="margin:0">رنگ</label>
                            <div class="pb-color-row" style="margin:0">
                                <button type="button" class="pb-color-preview"
                                        :style="selected.content.style.card.bg.color ? `background-color:${selected.content.style.card.bg.color};background-image:none` : 'background-color:transparent'"
                                        @click.stop="openColorPicker($event, ()=>selected.content.style.card.bg.color, v=>selected.content.style.card.bg.color=v)"></button>
                            </div>
                        </div>
                    </div>
                </template>

                <template x-if="selected.content.style.card.bg.type === 'gradient'">
                    <div>
                        <div class="pb-field">
                            <label class="pb-label">نوع گرادیان</label>
                            <div class="pb-btn-group">
                                <button type="button" :class="{active: selected.content.style.card.bg.gradient.type==='linear'}" @click="selected.content.style.card.bg.gradient.type='linear'">خطی</button>
                                <button type="button" :class="{active: selected.content.style.card.bg.gradient.type==='radial'}" @click="selected.content.style.card.bg.gradient.type='radial'">دایره‌ای</button>
                            </div>
                        </div>
                        <template x-if="selected.content.style.card.bg.gradient.type === 'linear'">
                            <div class="pb-field">
                                <label class="pb-label">زاویه: <span x-text="selected.content.style.card.bg.gradient.angle"></span>°</label>
                                <input type="range" min="0" max="360" style="width:100%"
                                       :value="selected.content.style.card.bg.gradient.angle"
                                       @input="selected.content.style.card.bg.gradient.angle=+$event.target.value">
                            </div>
                        </template>
                        <div class="pb-field">
                            <label class="pb-label">رنگ‌های گرادیان</label>
                            <template x-for="(stop, idx) in selected.content.style.card.bg.gradient.stops" :key="idx">
                                <div class="pb-row" style="margin-bottom:6px">
                                    <button type="button" class="pb-color-preview" :style="(stop.color ? `background-color:${stop.color};background-image:none` : 'background-color:transparent')" @click.stop="openColorPicker($event, ()=>stop.color, v=>stop.color=v)"></button>
                                    <input type="number" class="pb-input" min="0" max="100" style="width:60px" :value="stop.position" @input="stop.position=+$event.target.value">
                                    <span style="font-size:11px;color:#6b7280">٪</span>
                                    <button type="button" @click="selected.content.style.card.bg.gradient.stops.splice(idx,1)" :disabled="selected.content.style.card.bg.gradient.stops.length<=2" style="padding:2px 8px;border:1px solid #fca5a5;background:#fff5f5;color:#ef4444;border-radius:4px;cursor:pointer;font-size:12px">✕</button>
                                </div>
                            </template>
                            <button type="button" @click="selected.content.style.card.bg.gradient.stops.push({color:'#1967d2',position:50})" style="font-size:11px;color:#1967d2;background:none;border:none;cursor:pointer;padding:2px 0">+ افزودن توقف رنگ</button>
                        </div>
                    </div>
                </template>

                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.style.card.padding', 'label' => 'فاصله داخلی'])
            </div>
        </template>

@else
        <!-- ══ استایل › سربرگ ══ -->
        <div class="pb-accordion-header" @click="toggleSection('ptStyleHeader')">
            <span>سربرگ</span>
            <span x-text="activeSidebarSections.ptStyleHeader ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptStyleHeader">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.header.bg', 'label' => 'رنگ پس‌زمینه'])
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.style.header.padding', 'label' => 'فاصله داخلی'])

                <div style="font-size:12px;font-weight:600;color:#374151;margin:14px 0 8px">عنوان</div>
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.header.titleColor', 'label' => 'رنگ'])
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.style.header.titleTypography'])

                <div style="font-size:12px;font-weight:600;color:#374151;margin:14px 0 8px">عنوان ساب</div>
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.header.descriptionColor', 'label' => 'رنگ'])
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.style.header.descriptionTypography'])
            </div>
        </template>

        <!-- ══ استایل › قیمت ══ -->
        <div class="pb-accordion-header" @click="toggleSection('ptStylePrice')">
            <span>قیمت</span>
            <span x-text="activeSidebarSections.ptStylePrice ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptStylePrice">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.price.bg', 'label' => 'رنگ پس‌زمینه'])
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.style.price.padding', 'label' => 'فاصله داخلی'])

                <div style="font-size:12px;font-weight:600;color:#374151;margin:14px 0 8px">تنظیمات قیمت</div>
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.price.currencyColor', 'label' => 'رنگ'])
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.style.price.currencyTypography'])
                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <label class="pb-label" style="margin:0">اندازه</label>
                        <select class="pb-input pb-select pb-unit-select" x-model="selected.content.style.price.currencySize.unit" style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                            <option>px</option><option>%</option><option>em</option>
                        </select>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <input type="range" class="pb-slider" min="0" max="100" :value="selected.content.style.price.currencySize.value || 0" @input="selected.content.style.price.currencySize.value = +$event.target.value" style="flex:1">
                        <input type="number" class="pb-input" :value="selected.content.style.price.currencySize.value" @input="selected.content.style.price.currencySize.value = $event.target.value === '' ? '' : +$event.target.value" style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                    </div>
                </div>
                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <label class="pb-label" style="margin:0">فاصله</label>
                        <select class="pb-input pb-select pb-unit-select" x-model="selected.content.style.price.currencyGap.unit" style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                            <option>px</option><option>%</option><option>em</option>
                        </select>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <input type="range" class="pb-slider" min="0" max="40" :value="selected.content.style.price.currencyGap.value || 0" @input="selected.content.style.price.currencyGap.value = +$event.target.value" style="flex:1">
                        <input type="number" class="pb-input" :value="selected.content.style.price.currencyGap.value" @input="selected.content.style.price.currencyGap.value = $event.target.value === '' ? '' : +$event.target.value" style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                    </div>
                </div>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">موقعیت</label>
                        <div class="pb-btn-group pb-btn-group-icons">
                            <button type="button" :class="{active: selected.content.style.price.currencyPosition==='before'}" @click="selected.content.style.price.currencyPosition='before'" title="قبل از قیمت"><i class="fa-solid fa-align-right"></i></button>
                            <button type="button" :class="{active: selected.content.style.price.currencyPosition==='after'}" @click="selected.content.style.price.currencyPosition='after'" title="بعد از قیمت"><i class="fa-solid fa-align-left"></i></button>
                        </div>
                    </div>
                </div>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">موقعیت عمودی</label>
                        <div class="pb-btn-group pb-btn-group-icons">
                            <button type="button" :class="{active: selected.content.style.price.currencyVAlign==='bottom'}" @click="selected.content.style.price.currencyVAlign='bottom'" title="پایین"><i class="mdi mdi-align-vertical-bottom"></i></button>
                            <button type="button" :class="{active: selected.content.style.price.currencyVAlign==='middle'}" @click="selected.content.style.price.currencyVAlign='middle'" title="وسط"><i class="mdi mdi-align-vertical-center"></i></button>
                            <button type="button" :class="{active: selected.content.style.price.currencyVAlign==='top'}" @click="selected.content.style.price.currencyVAlign='top'" title="بالا"><i class="mdi mdi-align-vertical-top"></i></button>
                        </div>
                    </div>
                </div>

                <div style="font-size:12px;font-weight:600;color:#374151;margin:14px 0 8px">قسمت جزئی</div>
                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <label class="pb-label" style="margin:0">اندازه</label>
                        <select class="pb-input pb-select pb-unit-select" x-model="selected.content.style.price.fractionSize.unit" style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                            <option>px</option><option>%</option><option>em</option>
                        </select>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <input type="range" class="pb-slider" min="0" max="100" :value="selected.content.style.price.fractionSize.value || 0" @input="selected.content.style.price.fractionSize.value = +$event.target.value" style="flex:1">
                        <input type="number" class="pb-input" :value="selected.content.style.price.fractionSize.value" @input="selected.content.style.price.fractionSize.value = $event.target.value === '' ? '' : +$event.target.value" style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                    </div>
                </div>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">موقعیت عمودی</label>
                        <div class="pb-btn-group pb-btn-group-icons">
                            <button type="button" :class="{active: selected.content.style.price.fractionVAlign==='bottom'}" @click="selected.content.style.price.fractionVAlign='bottom'" title="پایین"><i class="mdi mdi-align-vertical-bottom"></i></button>
                            <button type="button" :class="{active: selected.content.style.price.fractionVAlign==='middle'}" @click="selected.content.style.price.fractionVAlign='middle'" title="وسط"><i class="mdi mdi-align-vertical-center"></i></button>
                            <button type="button" :class="{active: selected.content.style.price.fractionVAlign==='top'}" @click="selected.content.style.price.fractionVAlign='top'" title="بالا"><i class="mdi mdi-align-vertical-top"></i></button>
                        </div>
                    </div>
                </div>

                <div style="font-size:12px;font-weight:600;color:#374151;margin:14px 0 8px">قیمت اصلی</div>
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.price.priceColor', 'label' => 'رنگ'])
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.style.price.priceTypography'])
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">موقعیت عمودی</label>
                        <div class="pb-btn-group pb-btn-group-icons">
                            <button type="button" :class="{active: selected.content.style.price.priceVAlign==='bottom'}" @click="selected.content.style.price.priceVAlign='bottom'" title="پایین"><i class="mdi mdi-align-vertical-bottom"></i></button>
                            <button type="button" :class="{active: selected.content.style.price.priceVAlign==='middle'}" @click="selected.content.style.price.priceVAlign='middle'" title="وسط"><i class="mdi mdi-align-vertical-center"></i></button>
                            <button type="button" :class="{active: selected.content.style.price.priceVAlign==='top'}" @click="selected.content.style.price.priceVAlign='top'" title="بالا"><i class="mdi mdi-align-vertical-top"></i></button>
                        </div>
                    </div>
                </div>

                <div style="font-size:12px;font-weight:600;color:#374151;margin:14px 0 8px">دوره زمانی</div>
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.price.periodColor', 'label' => 'رنگ'])
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.style.price.periodTypography'])
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">موقعیت</label>
                        <select class="pb-input pb-select" style="width:120px" x-model="selected.content.style.price.periodPosition">
                            <option value="below">پایین</option>
                            <option value="inline">کنار</option>
                        </select>
                    </div>
                </div>
            </div>
        </template>

        <!-- ══ استایل › ویژگی‌ها ══ -->
        <div class="pb-accordion-header" @click="toggleSection('ptStyleFeatures')">
            <span>ویژگی‌ها</span>
            <span x-text="activeSidebarSections.ptStyleFeatures ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptStyleFeatures">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.features.bg', 'label' => 'رنگ پس‌زمینه'])
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.style.features.padding', 'label' => 'فاصله داخلی'])
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.features.textColor', 'label' => 'رنگ'])
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.style.features.textTypography'])
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">ترازبندی</label>
                        <div class="pb-btn-group pb-btn-group-icons">
                            <button type="button" :class="{active: selected.content.style.features.align==='right'}" @click="selected.content.style.features.align = selected.content.style.features.align==='right' ? '' : 'right'" title="راست"><i class="fa-solid fa-align-right"></i></button>
                            <button type="button" :class="{active: selected.content.style.features.align==='center'}" @click="selected.content.style.features.align = selected.content.style.features.align==='center' ? '' : 'center'" title="وسط"><i class="fa-solid fa-align-center"></i></button>
                            <button type="button" :class="{active: selected.content.style.features.align==='left'}" @click="selected.content.style.features.align = selected.content.style.features.align==='left' ? '' : 'left'" title="چپ"><i class="fa-solid fa-align-left"></i></button>
                        </div>
                    </div>
                </div>
                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <label class="pb-label" style="margin:0">عرض</label>
                        <select class="pb-input pb-select pb-unit-select" x-model="selected.content.style.features.width.unit" style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                            <option>%</option><option>px</option>
                        </select>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <input type="range" class="pb-slider" min="0" :max="selected.content.style.features.width.unit==='%' ? 100 : 800" :value="selected.content.style.features.width.value || 0" @input="selected.content.style.features.width.value = +$event.target.value" style="flex:1">
                        <input type="number" class="pb-input" :value="selected.content.style.features.width.value" @input="selected.content.style.features.width.value = $event.target.value === '' ? '' : +$event.target.value" style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                    </div>
                </div>

                <div class="pb-field" style="margin-top:14px">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0;font-weight:600">تقسیم کننده</label>
                        <label class="pb-toggle"><input type="checkbox" x-model="selected.content.style.features.dividerEnabled"><span class="pb-toggle-slider"></span></label>
                    </div>
                </div>
                {{-- طبق دستور صریح کاربر: اگه تقسیم‌کننده غیرفعاله، هیچ‌کدوم از فیلدهای زیر نشون داده نمی‌شن --}}
                <template x-if="selected.content.style.features.dividerEnabled">
                    <div>
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                <label class="pb-label" style="margin:0">استایل</label>
                                <select class="pb-input pb-select" style="width:120px" x-model="selected.content.style.features.dividerStyle">
                                    <option value="solid">ساده</option>
                                    <option value="double">دو برابر</option>
                                    <option value="dotted">نقطه‌چین</option>
                                </select>
                            </div>
                        </div>
                        @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.features.dividerColor', 'label' => 'رنگ'])
                        <div class="pb-field">
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                <label class="pb-label" style="margin:0">وزن</label>
                                <select class="pb-input pb-select pb-unit-select" x-model="selected.content.style.features.dividerWeight.unit" style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                    <option>px</option>
                                </select>
                            </div>
                            <div style="display:flex;align-items:center;gap:6px">
                                <input type="range" class="pb-slider" min="0" max="20" :value="selected.content.style.features.dividerWeight.value || 0" @input="selected.content.style.features.dividerWeight.value = +$event.target.value" style="flex:1">
                                <input type="number" class="pb-input" :value="selected.content.style.features.dividerWeight.value" @input="selected.content.style.features.dividerWeight.value = $event.target.value === '' ? '' : +$event.target.value" style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                            </div>
                        </div>
                        <div class="pb-field">
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                <label class="pb-label" style="margin:0">عرض</label>
                                <select class="pb-input pb-select pb-unit-select" x-model="selected.content.style.features.dividerWidth.unit" style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                    <option>%</option><option>px</option>
                                </select>
                            </div>
                            <div style="display:flex;align-items:center;gap:6px">
                                <input type="range" class="pb-slider" min="0" :max="selected.content.style.features.dividerWidth.unit==='%' ? 100 : 800" :value="selected.content.style.features.dividerWidth.value || 0" @input="selected.content.style.features.dividerWidth.value = +$event.target.value" style="flex:1">
                                <input type="number" class="pb-input" :value="selected.content.style.features.dividerWidth.value" @input="selected.content.style.features.dividerWidth.value = $event.target.value === '' ? '' : +$event.target.value" style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                            </div>
                        </div>
                        <div class="pb-field">
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                <label class="pb-label" style="margin:0">فاصله</label>
                                <select class="pb-input pb-select pb-unit-select" x-model="selected.content.style.features.dividerSpacing.unit" style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                                    <option>px</option>
                                </select>
                            </div>
                            <div style="display:flex;align-items:center;gap:6px">
                                <input type="range" class="pb-slider" min="0" max="60" :value="selected.content.style.features.dividerSpacing.value || 0" @input="selected.content.style.features.dividerSpacing.value = +$event.target.value" style="flex:1">
                                <input type="number" class="pb-input" :value="selected.content.style.features.dividerSpacing.value" @input="selected.content.style.features.dividerSpacing.value = $event.target.value === '' ? '' : +$event.target.value" style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        <!-- ══ استایل › پانوشت ══ -->
        <div class="pb-accordion-header" @click="toggleSection('ptStyleFooter')">
            <span>پانوشت</span>
            <span x-text="activeSidebarSections.ptStyleFooter ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptStyleFooter">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.footer.bg', 'label' => 'رنگ پس‌زمینه'])
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.style.footer.padding', 'label' => 'فاصله داخلی'])

                <div style="font-size:12px;font-weight:600;color:#374151;margin:14px 0 8px">دکمه</div>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">اندازه</label>
                        <select class="pb-input pb-select" style="width:120px" x-model="selected.content.style.footer.buttonSize">
                            <option value="xs">خیلی کوچک</option>
                            <option value="sm">کوچک</option>
                            <option value="md">متوسط</option>
                            <option value="lg">بزرگ</option>
                            <option value="xl">خیلی بزرگ</option>
                        </select>
                    </div>
                </div>
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.style.footer.buttonTypography'])

                <div class="pb-state-tabs" style="margin-top:8px">
                    <button type="button" :class="{active: (stateTab.ptFooterButton||'normal')==='normal'}" @click="stateTab.ptFooterButton='normal'">نرمال</button>
                    <button type="button" :class="{active: stateTab.ptFooterButton==='hover'}" @click="stateTab.ptFooterButton='hover'">هاور</button>
                </div>

                <div class="pb-field" style="margin-top:8px">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">رنگ متن</label>
                        <button type="button" class="pb-color-preview"
                                :style="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonTextColorHover : selected.content.style.footer.buttonTextColor) ? `background-color:${stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonTextColorHover : selected.content.style.footer.buttonTextColor};background-image:none` : 'background-color:transparent'"
                                @click.stop="openColorPicker($event, ()=>stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonTextColorHover : selected.content.style.footer.buttonTextColor, v=>{ stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonTextColorHover=v : selected.content.style.footer.buttonTextColor=v })"></button>
                    </div>
                </div>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">نوع پس‌زمینه</label>
                        <div class="pb-btn-group pb-btn-group-icons">
                            <button type="button" :class="{active: (stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover.type : selected.content.style.footer.buttonBg.type)==='color'}"
                                    @click="stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover.type='color' : selected.content.style.footer.buttonBg.type='color'" title="رنگ ساده"><i class="mdi mdi-palette"></i></button>
                            <button type="button" :class="{active: (stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover.type : selected.content.style.footer.buttonBg.type)==='gradient'}"
                                    @click="stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover.type='gradient' : selected.content.style.footer.buttonBg.type='gradient'" title="گرادیان"><i class="mdi mdi-gradient-horizontal"></i></button>
                        </div>
                    </div>
                </div>
                <template x-if="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover.type : selected.content.style.footer.buttonBg.type) === 'color'">
                    <div class="pb-field">
                        <div class="pb-row" style="justify-content:space-between;align-items:center">
                            <label class="pb-label" style="margin:0">رنگ</label>
                            <button type="button" class="pb-color-preview"
                                    :style="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover.color : selected.content.style.footer.buttonBg.color) ? `background-color:${stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover.color : selected.content.style.footer.buttonBg.color};background-image:none` : 'background-color:transparent'"
                                    @click.stop="openColorPicker($event, ()=>stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover.color : selected.content.style.footer.buttonBg.color, v=>{ stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover.color=v : selected.content.style.footer.buttonBg.color=v })"></button>
                        </div>
                    </div>
                </template>
                <template x-if="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover.type : selected.content.style.footer.buttonBg.type) === 'gradient'">
                    <div>
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                <label class="pb-label" style="margin:0">زاویه</label>
                                <input type="range" min="0" max="360" style="flex:1;margin:0 8px"
                                       :value="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover : selected.content.style.footer.buttonBg).gradient.angle"
                                       @input="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover : selected.content.style.footer.buttonBg).gradient.angle = +$event.target.value">
                                <span style="font-size:11px;color:#6b7280;width:36px;text-align:left" x-text="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover : selected.content.style.footer.buttonBg).gradient.angle + '°'"></span>
                            </div>
                        </div>
                        <template x-for="(stop, sIdx) in (stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover : selected.content.style.footer.buttonBg).gradient.stops" :key="sIdx">
                            <div class="pb-row" style="gap:6px;margin-bottom:6px;align-items:center">
                                <button type="button" class="pb-color-preview" :style="`background-color:${stop.color};background-image:none`" @click.stop="openColorPicker($event, ()=>stop.color, v=>stop.color=v)"></button>
                                <input type="number" class="pb-input" min="0" max="100" :value="stop.position" @input="stop.position = +$event.target.value" style="width:56px">
                                <button type="button" @click="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover : selected.content.style.footer.buttonBg).gradient.stops.splice(sIdx,1)" :disabled="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover : selected.content.style.footer.buttonBg).gradient.stops.length<=2" style="background:#fef2f2;border:1px solid #fecaca;border-radius:4px;padding:2px 6px;color:#dc2626;font-size:11px;cursor:pointer">✕</button>
                            </div>
                        </template>
                        <button type="button" @click="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBgHover : selected.content.style.footer.buttonBg).gradient.stops.push({color:'#1967d2',position:50})" style="font-size:11px;color:#1967d2;background:none;border:none;cursor:pointer;padding:2px 0">+ افزودن توقف رنگ</button>
                    </div>
                </template>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">نوع حاشیه</label>
                        <select class="pb-input pb-select" style="width:auto;min-width:130px"
                                :value="stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover.type : selected.content.style.footer.buttonBorder.type"
                                @change="stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover.type=$event.target.value : selected.content.style.footer.buttonBorder.type=$event.target.value">
                            <option value="">پیش‌فرض</option>
                            <option value="none">هیچ</option>
                            <option value="solid">یکپارچه</option>
                            <option value="double">دوبل</option>
                            <option value="dotted">نقطه‌ای</option>
                            <option value="dashed">خط‌فاصله‌دار</option>
                            <option value="groove">شیار</option>
                        </select>
                    </div>
                </div>
                <template x-if="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover.type : selected.content.style.footer.buttonBorder.type) !== '' && (stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover.type : selected.content.style.footer.buttonBorder.type) !== 'none'">
                    <div>
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                <label class="pb-label" style="margin:0">رنگ حاشیه</label>
                                <button type="button" class="pb-color-preview"
                                        :style="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover.color : selected.content.style.footer.buttonBorder.color) ? `background-color:${stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover.color : selected.content.style.footer.buttonBorder.color};background-image:none` : 'background-color:transparent'"
                                        @click.stop="openColorPicker($event, ()=>stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover.color : selected.content.style.footer.buttonBorder.color, v=>{ stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover.color=v : selected.content.style.footer.buttonBorder.color=v })"></button>
                            </div>
                        </div>
                        <div class="pb-field">
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                                <label class="pb-label" style="margin:0">عرض حاشیه</label>
                            </div>
                            <div style="display:flex;align-items:center;gap:6px">
                                <div class="pb-4-grid" style="flex:1">
                                    @foreach ([['بالا','top'],['راست','right'],['پایین','bottom'],['چپ','left']] as [$sideLabel, $sideKey])
                                        <input type="number" class="pb-input" title="{{ $sideLabel }}"
                                               :value="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover : selected.content.style.footer.buttonBorder).width.{{ $sideKey }}"
                                               @input="const bw=(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover : selected.content.style.footer.buttonBorder).width; const v=$event.target.value===''?'':+$event.target.value; bw.{{ $sideKey }}=v; if(bw.linked){bw.top=v;bw.right=v;bw.bottom=v;bw.left=v;}">
                                    @endforeach
                                </div>
                                <button type="button" class="pb-link-btn" :class="{active: (stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover : selected.content.style.footer.buttonBorder).width.linked}"
                                        @click="const bw=(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover : selected.content.style.footer.buttonBorder).width; bw.linked=!bw.linked">
                                    <i class="mdi mdi-vector-link" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="pb-4-grid-labels"><span>بالا</span><span>راست</span><span>پایین</span><span>چپ</span></div>
                        </div>
                    </div>
                </template>
                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <label class="pb-label" style="margin:0">حاشیه گرد</label>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <div class="pb-4-grid" style="flex:1">
                            @foreach ([['بالا-راست','tr'],['بالا-چپ','tl'],['پایین-راست','br'],['پایین-چپ','bl']] as [$cornerLabel, $cornerKey])
                                <input type="number" class="pb-input" title="{{ $cornerLabel }}"
                                       :value="(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover : selected.content.style.footer.buttonBorder).radius.{{ $cornerKey }}"
                                       @input="const br=(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover : selected.content.style.footer.buttonBorder).radius; const v=$event.target.value===''?'':+$event.target.value; br.{{ $cornerKey }}=v; if(br.linked){br.tl=v;br.tr=v;br.br=v;br.bl=v;}">
                            @endforeach
                        </div>
                        <button type="button" class="pb-link-btn" :class="{active: (stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover : selected.content.style.footer.buttonBorder).radius.linked}"
                                @click="const br=(stateTab.ptFooterButton==='hover' ? selected.content.style.footer.buttonBorderHover : selected.content.style.footer.buttonBorder).radius; br.linked=!br.linked">
                            <i class="mdi mdi-vector-link" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="pb-4-grid-labels"><span>بالا-راست</span><span>بالا-چپ</span><span>پایین-راست</span><span>پایین-چپ</span></div>
                </div>
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.style.footer.buttonTextPadding', 'label' => 'فاصله داخلی متن'])

                <div style="font-size:12px;font-weight:600;color:#374151;margin:14px 0 8px">اطلاعات اضافی</div>
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.footer.extraInfoColor', 'label' => 'رنگ'])
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.style.footer.extraInfoTypography'])
                @include('artmentor::partials.widget-settings._spacing_field', ['path' => 'content.style.footer.extraInfoMargin', 'label' => 'حاشیه'])
            </div>
        </template>

        <!-- ══ استایل › روبان ══ -->
        <div class="pb-accordion-header" @click="toggleSection('ptStyleRibbon')">
            <span>روبان</span>
            <span x-text="activeSidebarSections.ptStyleRibbon ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptStyleRibbon">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.ribbon.bg', 'label' => 'رنگ پس‌زمینه'])
                {{-- «فاصله» = اندازه‌ی ناحیه‌ی گوشه‌ای که روبان می‌پوشونه؛ طول
                     واقعیِ روبان به‌صورت نسبی از همین مقدار محاسبه می‌شه
                     (renderHTML در price-table.js + price-table.blade.php)
                     تا در هر مقداری از دو طرف به کارت چسبیده بمونه. --}}
                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <label class="pb-label" style="margin:0">فاصله</label>
                        <select class="pb-input pb-select pb-unit-select" x-model="selected.content.style.ribbon.spacing.unit" style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                            <option>px</option>
                        </select>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <input type="range" class="pb-slider" min="30" max="150" :value="selected.content.style.ribbon.spacing.value || 0" @input="selected.content.style.ribbon.spacing.value = +$event.target.value" style="flex:1">
                        <input type="number" class="pb-input" :value="selected.content.style.ribbon.spacing.value" @input="selected.content.style.ribbon.spacing.value = $event.target.value === '' ? '' : +$event.target.value" style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                    </div>
                </div>
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.ribbon.textColor', 'label' => 'رنگ متن'])
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.style.ribbon.typography'])
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">تراز متن</label>
                        <div class="pb-btn-group pb-btn-group-icons">
                            <button type="button" :class="{active: selected.content.style.ribbon.textAlign==='right'}" @click="selected.content.style.ribbon.textAlign='right'" title="راست‌چین"><i class="fa-solid fa-align-right"></i></button>
                            <button type="button" :class="{active: selected.content.style.ribbon.textAlign==='center'}" @click="selected.content.style.ribbon.textAlign='center'" title="وسط‌چین"><i class="fa-solid fa-align-center"></i></button>
                            <button type="button" :class="{active: selected.content.style.ribbon.textAlign==='left'}" @click="selected.content.style.ribbon.textAlign='left'" title="چپ‌چین"><i class="fa-solid fa-align-left"></i></button>
                        </div>
                    </div>
                </div>

                {{-- سایه جعبه — pencil-toggle، عیناً الگوی اثبات‌شده‌ی سایه (فعال
                     + X/Y/Blur/Spread/رنگ) — روی content.style.ribbon.shadow
                     خودِ این ویجت (نه widget.style.shadow مشترک که برای تب
                     «پیشرفته»ی کل ویجت استفاده می‌شه — دو مفهوم متفاوتن؛
                     یکی سایه‌ی خودِ روبان، یکی سایه‌ی کل کارت، طبق قانون ۴.۶
                     «دو subKey برای دو مفهوم هم‌نام»). بدون حالت هاور (طبق
                     عکس مرجع فقط یک پنسیل، بدون تب نرمال/هاور). --}}
                <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;margin-top:8px">
                    <label class="pb-label" style="margin:0">سایه جعبه</label>
                    <button type="button" class="pb-link-btn" :class="{active: selected.content.style.ribbon.shadow._open}"
                            @click="selected.content.style.ribbon.shadow._open = !selected.content.style.ribbon.shadow._open" title="ویرایش سایه جعبه">
                        <i class="mdi mdi-circle-edit-outline" aria-hidden="true"></i>
                    </button>
                </div>
                <template x-if="selected.content.style.ribbon.shadow._open">
                    <div style="margin-top:8px;padding:10px;background:#f8fafc;border-radius:6px">
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                <label class="pb-label" style="margin:0">فعال</label>
                                <label class="pb-toggle" style="display:inline-block">
                                    <input type="checkbox" x-model="selected.content.style.ribbon.shadow.enabled">
                                    <span class="pb-toggle-slider"></span>
                                </label>
                            </div>
                        </div>
                        <template x-if="selected.content.style.ribbon.shadow.enabled">
                            <div>
                                <div class="pb-row" style="margin-top:8px">
                                    <div style="flex:1">
                                        <label class="pb-label">X</label>
                                        <input type="number" class="pb-input" :value="selected.content.style.ribbon.shadow.x" @input="selected.content.style.ribbon.shadow.x = $event.target.value===''?'':+$event.target.value">
                                    </div>
                                    <div style="flex:1">
                                        <label class="pb-label">Y</label>
                                        <input type="number" class="pb-input" :value="selected.content.style.ribbon.shadow.y" @input="selected.content.style.ribbon.shadow.y = $event.target.value===''?'':+$event.target.value">
                                    </div>
                                    <div style="flex:1">
                                        <label class="pb-label">Blur</label>
                                        <input type="number" class="pb-input" min="0" :value="selected.content.style.ribbon.shadow.blur" @input="selected.content.style.ribbon.shadow.blur = $event.target.value===''?'':+$event.target.value">
                                    </div>
                                    <div style="flex:1">
                                        <label class="pb-label">Spread</label>
                                        <input type="number" class="pb-input" :value="selected.content.style.ribbon.shadow.spread" @input="selected.content.style.ribbon.shadow.spread = $event.target.value===''?'':+$event.target.value">
                                    </div>
                                </div>
                                <div class="pb-field" style="margin-top:8px">
                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                        <label class="pb-label" style="margin:0">رنگ سایه</label>
                                        <button type="button" class="pb-color-preview" :style="`background:${selected.content.style.ribbon.shadow.color}`" @click.stop="openColorPicker($event, ()=>selected.content.style.ribbon.shadow.color, v=>selected.content.style.ribbon.shadow.color=v)"></button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </template>

@endif
    </div>
</template>
