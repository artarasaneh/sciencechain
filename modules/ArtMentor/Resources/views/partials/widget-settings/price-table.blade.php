{{--
    ویجت «جدول قیمت» (price-table) — پنل تنظیمات UI (تب محتوا).

    طبق قانون ۴.۷ RULES.md، اولین ویجت آرت‌منتور که پنل تنظیماتش از
    index.blade.php مونولیتیک جدا شده — از اونجا با یک دایرکتیو include
    ساده صدا زده می‌شه (index.blade.php خودش یک Blade view واقعیه، پس این
    دایرکتیو این‌جا برخلاف رندرر PHP بدون مشکل کار می‌کنه).

    بازطراحی کامل ۲۰۲۶-۰۹-۲۹: ۵ آکاردئون سراسری («سربرگ»/«قیمت»/
    «ویژگی‌ها»/«پانوشت»/«روبان») طبق عکس‌های مرجع کاربر — تب استایل این
    ویجت هنوز طراحی نشده («در مرحله بعدی» طبق گفته‌ی کاربر).

    گروه انحصاریِ آکاردئون (قانون ۳.۱) با کلیدهای ptHeader/ptPrice/
    ptFeatures/ptFooter/ptRibbon در ACCORDION_GROUPS پایین pagebuilder.js
    ثبت شده.
--}}
<template x-if="selected.widget === 'price-table'">
    <div class="pb-accordion-body" style="border-top:1px solid #f1f5f9">

        {{-- ══ سربرگ ══ --}}
        <div class="pb-accordion-header" @click="toggleSection('ptHeader')">
            <span>سربرگ</span>
            <span x-text="activeSidebarSections.ptHeader ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptHeader">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <label class="pb-label">عنوان</label>
                    <input type="text" class="pb-input" x-model="selected.content.header.title" placeholder="عنوان خود را وارد کنید">
                </div>
                <div class="pb-field">
                    <label class="pb-label">توضیحات</label>
                    <textarea class="pb-input" x-model="selected.content.header.description" rows="2" style="resize:vertical;min-height:50px" placeholder="توضیح خود را وارد کنید"></textarea>
                </div>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">عنوان تگ HTML</label>
                        <select class="pb-input" x-model="selected.content.header.titleTag" style="width:120px">
                            <option value="h2">H2</option>
                            <option value="h3">H3</option>
                            <option value="h4">H4</option>
                            <option value="h5">H5</option>
                            <option value="h6">H6</option>
                        </select>
                    </div>
                </div>
            </div>
        </template>

        {{-- ══ قیمت ══ --}}
        <div class="pb-accordion-header" @click="toggleSection('ptPrice')">
            <span>قیمت</span>
            <span x-text="activeSidebarSections.ptPrice ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptPrice">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <label class="pb-label">علامت ارز</label>
                    <input type="text" class="pb-input" x-model="selected.content.price.currencySymbol">
                </div>
                <div class="pb-field">
                    <label class="pb-label">قیمت</label>
                    <input type="text" class="pb-input" x-model="selected.content.price.price">
                </div>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">حراج</label>
                        <label class="pb-toggle"><input type="checkbox" x-model="selected.content.price.onSale"><span class="pb-toggle-slider"></span></label>
                    </div>
                </div>
                <template x-if="selected.content.price.onSale">
                    <div class="pb-field">
                        <label class="pb-label">قیمت قبلی (اصلی)</label>
                        <input type="text" class="pb-input" x-model="selected.content.price.originalPrice">
                    </div>
                </template>
                <div class="pb-field">
                    <label class="pb-label">دوره زمانی</label>
                    <input type="text" class="pb-input" x-model="selected.content.price.period">
                </div>
            </div>
        </template>

        {{-- ══ ویژگی‌ها ══ --}}
        <div class="pb-accordion-header" @click="toggleSection('ptFeatures')">
            <span>ویژگی‌ها</span>
            <span x-text="activeSidebarSections.ptFeatures ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptFeatures">
            <div class="pb-accordion-body">
                <template x-for="(feat, fi) in (selected.content.features||[])" :key="fi">
                    <div style="background:#f8fafc;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:8px;overflow:hidden">
                        {{-- هدر آکاردئون — کلیک روش باز/بسته می‌کنه (فقط یکی هم‌زمان باز) --}}
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;cursor:pointer;background:#eef2f7"
                             @click="selected.content.features.forEach((f,i)=> f._open = (i===fi ? !f._open : false))">
                            <span style="font-size:12px;font-weight:600;color:#374151" x-text="feat.text || ('ویژگی ' + (fi+1))"></span>
                            <div style="display:flex;align-items:center;gap:10px">
                                <button type="button" @click.stop="var copy=JSON.parse(JSON.stringify(feat)); copy._open=false; selected.content.features.splice(fi+1,0,copy)" title="کپی" style="background:none;border:none;color:#64748b;cursor:pointer;font-size:13px;padding:0"><i class="ti ti-copy"></i></button>
                                <button type="button" @click.stop="selected.content.features.splice(fi,1)" title="حذف" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:15px;padding:0">✕</button>
                            </div>
                        </div>
                        <template x-if="feat._open">
                            <div style="padding:10px">
                                <div class="pb-field">
                                    <label class="pb-label">متن</label>
                                    <input type="text" class="pb-input" x-model="feat.text" style="font-size:11px">
                                </div>
                                <div class="pb-field">
                                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                                        <label class="pb-label" style="margin:0">وضعیت</label>
                                        <label class="pb-toggle"><input type="checkbox" x-model="feat.ok"><span class="pb-toggle-slider"></span></label>
                                    </div>
                                </div>
                                <div class="pb-row" style="gap:6px;margin-top:6px">
                                    <div style="flex:1">
                                        <label class="pb-label">آیکون</label>
                                        <button type="button" title="انتخاب آیکون"
                                                style="width:100%;height:32px;border:1px solid #e5e7eb;border-radius:6px;background:#f8fafc;cursor:pointer;display:flex;align-items:center;justify-content:center"
                                                @click="openIconPicker(cls => { feat.icon = cls; isDirty = true })">
                                            <i :class="feat.icon || 'fa-regular fa-circle'" :style="'font-size:14px;color:'+(feat.iconColor||'#94a3b8')"></i>
                                        </button>
                                    </div>
                                    <div style="flex:1">
                                        <label class="pb-label">رنگ آیکون</label>
                                        <div class="pb-color-row" style="margin:0"><button type="button" class="pb-color-preview" :style="feat.iconColor ? `background-color:${feat.iconColor};background-image:none` : 'background-color:transparent'" @click.stop="openColorPicker($event, ()=>feat.iconColor, v=>feat.iconColor=v)"></button></div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
                <button type="button" @click="selected.content.features.forEach(f=>f._open=false); selected.content.features.push({text:'ویژگی جدید',ok:true,icon:'',iconColor:'',_open:true})"
                    style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer">
                    + افزودن ویژگی
                </button>
            </div>
        </template>

        {{-- ══ پانوشت ══ --}}
        <div class="pb-accordion-header" @click="toggleSection('ptFooter')">
            <span>پانوشت</span>
            <span x-text="activeSidebarSections.ptFooter ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptFooter">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <label class="pb-label">متن دکمه</label>
                    <input type="text" class="pb-input" x-model="selected.content.footer.buttonText" placeholder="اینجا کلیک کنید">
                </div>
                <template x-if="selected.content.footer.buttonText">
                    <div>
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                <label class="pb-label" style="margin:0">پیوند</label>
                                <input type="text" class="pb-input" x-model="selected.content.footer.link" style="width:150px" placeholder="#">
                            </div>
                        </div>
                        <div class="pb-field">
                            <label class="pb-label">اطلاعات اضافی</label>
                            <textarea class="pb-input" x-model="selected.content.footer.extraInfo" rows="2" style="resize:vertical;min-height:50px"></textarea>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        {{-- ══ روبان ══ --}}
        <div class="pb-accordion-header" @click="toggleSection('ptRibbon')">
            <span>روبان</span>
            <span x-text="activeSidebarSections.ptRibbon ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.ptRibbon">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">نمایش</label>
                        <label class="pb-toggle"><input type="checkbox" x-model="selected.content.ribbon.show"><span class="pb-toggle-slider"></span></label>
                    </div>
                </div>
                <template x-if="selected.content.ribbon.show">
                    <div>
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                <label class="pb-label" style="margin:0">عنوان</label>
                                <input type="text" class="pb-input" x-model="selected.content.ribbon.title" style="width:150px">
                            </div>
                        </div>
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center">
                                <label class="pb-label" style="margin:0">موقعیت</label>
                                <div class="pb-btn-group pb-btn-group-icons">
                                    <button type="button" :class="{active: selected.content.ribbon.position==='right'}" @click="selected.content.ribbon.position='right'" title="راست"><i class="fa-solid fa-align-right"></i></button>
                                    <button type="button" :class="{active: selected.content.ribbon.position==='left'}" @click="selected.content.ribbon.position='left'" title="چپ"><i class="fa-solid fa-align-left"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        {{--
            ══════════════ تب استایل — ۵ آکاردئون طبق عکس‌های مرجع ══════════════
            کلید‌های ptStyleHeader/ptStylePrice/ptStyleFeatures/ptStyleFooter/
            ptStyleRibbon در همون گروه ACCORDION_GROUPS با ptHeader/ptPrice/...
            ثبت شدن — «فقط یک آکاردئونی در کل پنل» سراسریه، نه فقط تب محتوا.

            ⚠️ آیکون کره‌زمین (GSE) که در عکس‌های مرجع کنار باکس‌های رنگ/
            تایپوگرافی بود، طبق دستور صریح کاربر به‌کلی حذف شده — این
            پنل به مکانیزم GSE سراسری (openPartStyleEditor) وصل نیست.

            تفسیرِ گزارش‌شده (نه حدس): جفت «رنگ»/«تایپوگرافی» که بلافاصله
            بعد از «فاصله داخلی» و قبل از زیربخش «علامت ارز» در عکس مرجع
            ظاهر می‌شن، به «علامت ارز» نسبت داده شدن (currencyColor/
            currencyTypography) — نه یک زیربخش سراسریِ بی‌نام جدا.
        --}}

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

                <div style="font-size:12px;font-weight:600;color:#374151;margin:14px 0 8px">علامت ارز</div>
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
                <div class="pb-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <label class="pb-label" style="margin:0">فاصله</label>
                        <select class="pb-input pb-select pb-unit-select" x-model="selected.content.style.ribbon.spacing.unit" style="width:auto;padding:2px 4px;font-size:11px;height:24px">
                            <option>px</option>
                        </select>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px">
                        <input type="range" class="pb-slider" min="-100" max="50" :value="selected.content.style.ribbon.spacing.value || 0" @input="selected.content.style.ribbon.spacing.value = +$event.target.value" style="flex:1">
                        <input type="number" class="pb-input" :value="selected.content.style.ribbon.spacing.value" @input="selected.content.style.ribbon.spacing.value = $event.target.value === '' ? '' : +$event.target.value" style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                    </div>
                </div>
                @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.style.ribbon.textColor', 'label' => 'رنگ متن'])
                @include('artmentor::partials.widget-settings._typography_field', ['path' => 'content.style.ribbon.typography'])

                {{-- سایه جعبه — pencil-toggle، عیناً الگوی اثبات‌شده‌ی سایه (فعال
                     + X/Y/Blur/Spread/رنگ) — روی content.style.ribbon.shadow
                     خودِ این ویجت (نه widget.style.shadow مشترک که برای تب
                     «پیشرفته»ی کل ویجت استفاده می‌شه — دو مفهوم متفاوتن؛
                     یکی سایه‌ی خودِ روبان، یکی سایه‌ی کل کارت، طبق قانون ۴.۶
                     «دو subKey برای دو مفهوم هم‌نام»). بدون حالت هاور (طبق
                     عکس مرجع فقط یک پنسیل، بدون تب نرمال/هاور). -->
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

    </div>
</template>
