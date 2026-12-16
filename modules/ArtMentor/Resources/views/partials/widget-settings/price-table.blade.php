{{--
    ویجت «جدول قیمت» (price-table) — پنل تنظیمات UI، **فقط تب «محتوای
    المان»** (activeTab === 'layout' در index.blade.php).

    طبق قانون ۴.۷ RULES.md، اولین ویجت آرت‌منتور که پنل تنظیماتش از
    index.blade.php مونولیتیک جدا شده — از اونجا با یک دایرکتیو include
    ساده صدا زده می‌شه (index.blade.php خودش یک Blade view واقعیه، پس این
    دایرکتیو این‌جا برخلاف رندرر PHP بدون مشکل کار می‌کنه).

    بازطراحی کامل ۲۰۲۶-۰۹-۲۹: ۵ آکاردئون سراسری («سربرگ»/«قیمت»/
    «ویژگی‌ها»/«پانوشت»/«روبان») طبق عکس‌های مرجع کاربر.

    ⚠️ تب استایلِ همین ویجت (همین ۵ اسم آکاردئون، محتوای کاملاً متفاوت) در
    یک فایل کاملاً جدا زندگی می‌کنه — `price-table-style.blade.php` — چون
    پنل تنظیمات این پروژه دو ناحیه‌ی ریشه‌ای کاملاً جدا داره
    (`activeTab === 'layout'` در مقابل `activeTab === 'style'`، هرکدوم یک
    `@include` جدا در index.blade.php)، نه یک ناحیه‌ی مشترک. **هیچ‌وقت
    محتوای تب استایل رو این‌جا اضافه نکن** — دقیقاً همین اشتباه یک‌بار رخ
    داد (۲۰۲۶-۱۰-۰۳، جزئیات در CHANGELOG-ARCHIVE.md).

    گروه انحصاریِ آکاردئون (قانون ۳.۱) با کلیدهای ptHeader/ptPrice/
    ptFeatures/ptFooter/ptRibbon در ACCORDION_GROUPS پایین pagebuilder.js
    ثبت شده (هم‌گروه با معادل‌های ptStyleX تب استایل — طبق قانون «فقط یک
    آکاردئونی در کل پنل، نه فقط داخل یک تب»).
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
                                <button type="button" @click.stop="const copy=JSON.parse(JSON.stringify(feat)); copy._open=false; selected.content.features.splice(fi+1,0,copy)" title="کپی" style="background:none;border:none;color:#64748b;cursor:pointer;font-size:13px;padding:0"><i class="ti ti-copy"></i></button>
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
    </div>
</template>
