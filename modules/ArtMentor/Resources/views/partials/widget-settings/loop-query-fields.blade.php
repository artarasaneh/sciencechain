{{--
    ادامه ۱۸۱ — فیلدهای کوئریِ «شبکه حلقه»/«چرخ و فلک حلقه»، Elementor-
    parity (تأییدشده با ویدیو+اسکرین‌شات‌های مرجع کاربر، ۲۰۲۶-۱۰-۲۰).
    هر دو جا (`index.blade.php` بخش loop-grid و loop-carousel) همین
    partial رو @include می‌کنن — طبق RULES.md ۴.۷ (یک ویجت که واقعاً کار
    می‌شه، پنلش جدا می‌شه) چون این فیلدها بین دو containerType صد در صد
    یکسانن (هر دو از `selected.loopGrid` می‌خونن/می‌نویسن).

    پیش‌فرض: `selected.loopGrid` و `selected` در scope موجودن (این partial
    همیشه از داخل یک `x-if` روی `selected.layout.containerType` صدا زده
    می‌شه). منبع‌های post-categories/product-categories (اختصاصی ArtaCMS،
    به تصمیم صریح کاربر دست‌نخورده‌ن) اینجا هیچ فیلدی نشون نمی‌دن — همون
    includeIds/excludeIds ساده‌ی قبلی (بالای این partial، در خودِ
    index.blade.php) براشون کافیه.
--}}
<template x-if="selected.loopGrid.source === 'manual' || selected.loopGrid.source === 'related'">
    <div class="pb-field">
        <div class="pb-row" style="justify-content:space-between;align-items:center">
            <label class="pb-label" style="margin:0">نوع آیتم</label>
            <select class="pb-input pb-select" style="width:auto" x-model="selected.loopGrid.itemType"
                    @change="selected.loopGrid.manualItems=[]; selected.loopGrid.relatedRefId=null; selected.loopGrid.relatedRefLabel=''; selected.loopGrid.templatePageId=null; selected.loopGrid.templateName=''; fetchLoopTemplates(loopGridTemplateSource(selected.loopGrid), selected)">
                <option value="posts">مطالب</option>
                <option value="products">محصولات</option>
                <option value="projects">پروژه‌ها</option>
                <option value="pages">برگه‌ها</option>
            </select>
        </div>
    </div>
</template>

{{-- انتخاب دستی — چیپ‌پیکر چندتایی آیتم، عیناً الگوی «انتخاب دسته‌بندی‌ها». --}}
<template x-if="selected.loopGrid.source === 'manual'">
    <div class="pb-field" x-data="{ open:false, search:'', options:[] }" @click.outside="open=false">
        <div class="pb-row" style="justify-content:space-between;align-items:flex-start">
            <label class="pb-label" style="margin:0;padding-top:6px;flex-shrink:0">انتخاب آیتم‌ها</label>
            <div style="flex:1;position:relative">
                <div @click="open=true; fetch(loopGridSearchEndpoint(selected.loopGrid) + '?q=' + encodeURIComponent(search)).then(r=>r.json()).then(d=>options=d)"
                     style="min-height:30px;border:1px solid #e5e7eb;border-radius:6px;padding:4px 6px;display:flex;flex-wrap:wrap;gap:4px;align-items:center;cursor:pointer">
                    <template x-for="item in selected.loopGrid.manualItems" :key="item.id">
                        <span style="display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#1967d2;border-radius:4px;padding:2px 6px;font-size:11px">
                            <span x-text="item.label"></span>
                            <button type="button" @click.stop="selected.loopGrid.manualItems = selected.loopGrid.manualItems.filter(i => i.id!==item.id)" style="background:none;border:none;color:#1967d2;cursor:pointer;padding:0;font-size:12px;line-height:1">✕</button>
                        </span>
                    </template>
                    <template x-if="!selected.loopGrid.manualItems.length"><span style="font-size:11px;color:#94a3b8">انتخاب کنید...</span></template>
                </div>
                <div x-show="open" x-cloak @click.stop style="position:absolute;top:34px;right:0;left:0;background:#fff;border:1px solid #e5e7eb;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,.08);z-index:20;max-height:220px;overflow:auto">
                    <input type="text" x-model="search" @input="fetch(loopGridSearchEndpoint(selected.loopGrid) + '?q=' + encodeURIComponent(search)).then(r=>r.json()).then(d=>options=d)" placeholder="جستجو..." class="pb-input" style="margin:6px;width:calc(100% - 12px)">
                    <template x-for="opt in options" :key="opt.id">
                        <div @click="if(!selected.loopGrid.manualItems.some(i=>i.id===opt.id)) selected.loopGrid.manualItems.push({id:opt.id, label:opt.label}); open=false"
                             style="padding:7px 10px;font-size:12px;color:#374151;cursor:pointer">
                            <span x-text="opt.label"></span>
                        </div>
                    </template>
                    <template x-if="!options.length"><div style="padding:10px;text-align:center;color:#94a3b8;font-size:11px">موردی یافت نشد</div></template>
                </div>
            </div>
        </div>
    </div>
</template>

{{-- مرتبط — یک آیتم مرجع (تک‌انتخابی). --}}
<template x-if="selected.loopGrid.source === 'related'">
    <div class="pb-field" x-data="{ open:false, search:'', options:[] }" @click.outside="open=false">
        <div class="pb-row" style="justify-content:space-between;align-items:flex-start">
            <label class="pb-label" style="margin:0;padding-top:6px;flex-shrink:0">آیتم مرجع</label>
            <div style="flex:1;position:relative">
                <div @click="open=true; fetch(loopGridSearchEndpoint(selected.loopGrid) + '?q=' + encodeURIComponent(search)).then(r=>r.json()).then(d=>options=d)"
                     style="min-height:30px;border:1px solid #e5e7eb;border-radius:6px;padding:4px 6px;display:flex;align-items:center;cursor:pointer">
                    <template x-if="selected.loopGrid.relatedRefId">
                        <span style="display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#1967d2;border-radius:4px;padding:2px 6px;font-size:11px">
                            <span x-text="selected.loopGrid.relatedRefLabel"></span>
                            <button type="button" @click.stop="selected.loopGrid.relatedRefId=null; selected.loopGrid.relatedRefLabel=''" style="background:none;border:none;color:#1967d2;cursor:pointer;padding:0;font-size:12px;line-height:1">✕</button>
                        </span>
                    </template>
                    <template x-if="!selected.loopGrid.relatedRefId"><span style="font-size:11px;color:#94a3b8">انتخاب کنید...</span></template>
                </div>
                <div x-show="open" x-cloak @click.stop style="position:absolute;top:34px;right:0;left:0;background:#fff;border:1px solid #e5e7eb;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,.08);z-index:20;max-height:220px;overflow:auto">
                    <input type="text" x-model="search" @input="fetch(loopGridSearchEndpoint(selected.loopGrid) + '?q=' + encodeURIComponent(search)).then(r=>r.json()).then(d=>options=d)" placeholder="جستجو..." class="pb-input" style="margin:6px;width:calc(100% - 12px)">
                    <template x-for="opt in options" :key="opt.id">
                        <div @click="selected.loopGrid.relatedRefId=opt.id; selected.loopGrid.relatedRefLabel=opt.label; open=false"
                             style="padding:7px 10px;font-size:12px;color:#374151;cursor:pointer">
                            <span x-text="opt.label"></span>
                        </div>
                    </template>
                    <template x-if="!options.length"><div style="padding:10px;text-align:center;color:#94a3b8;font-size:11px">موردی یافت نشد</div></template>
                </div>
            </div>
        </div>
    </div>
</template>

{{-- شامل/محروم + «شامل بر اساس» — فقط برای منابعی که تاکسونومی/نویسنده
     واقعی دارن (posts/products/projects/current_query). برگه Honest Gap
     است (نه تاکسونومی دارد نه نویسنده، چک‌شده با Schema). --}}
<template x-if="['posts','products','projects','current_query'].includes(selected.loopGrid.source)">
    <div>
        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">شامل بر اساس</label>
                <div class="pb-btn-group" style="width:150px">
                    <button type="button" title="محروم کردن" style="min-width:0" :class="{active: selected.loopGrid.includeExclude==='exclude'}" @click="selected.loopGrid.includeExclude='exclude'"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;display:block">محروم کردن</span></button>
                    <button type="button" title="مشمول" style="min-width:0" :class="{active: (selected.loopGrid.includeExclude||'include')==='include'}" @click="selected.loopGrid.includeExclude='include'"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;display:block">مشمول</span></button>
                </div>
            </div>
        </div>

        <template x-for="(crit, idx) in selected.loopGrid.includeBy" :key="idx">
            <div class="pb-field" x-data="{ open:false, search:'', options:[] }" @click.outside="open=false" style="padding:10px;border:1px solid #e5e7eb;border-radius:6px;margin-bottom:8px">
                <div class="pb-row" style="justify-content:space-between;align-items:center">
                    <select class="pb-input pb-select" style="width:auto" x-model="crit.type" @change="crit.items=[]; options=[]; open=false">
                        <option value="term">شرط</option>
                        <option value="author">نویسنده</option>
                    </select>
                    <button type="button" @click="selected.loopGrid.includeBy.splice(idx,1)" style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:14px;padding:4px">✕</button>
                </div>
                <div style="position:relative;margin-top:6px">
                    <div @click="open=true; if(!options.length) fetch(loopGridCriterionEndpoint(selected.loopGrid, crit.type)).then(r=>r.json()).then(d=>options=d)"
                         style="min-height:30px;border:1px solid #e5e7eb;border-radius:6px;padding:4px 6px;display:flex;flex-wrap:wrap;gap:4px;align-items:center;cursor:pointer">
                        <template x-for="item in crit.items" :key="item.id">
                            <span style="display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#1967d2;border-radius:4px;padding:2px 6px;font-size:11px">
                                <span x-text="item.label"></span>
                                <button type="button" @click.stop="crit.items = crit.items.filter(i => i.id!==item.id)" style="background:none;border:none;color:#1967d2;cursor:pointer;padding:0;font-size:12px;line-height:1">✕</button>
                            </span>
                        </template>
                        <template x-if="!crit.items.length"><span style="font-size:11px;color:#94a3b8">انتخاب کنید...</span></template>
                    </div>
                    <div x-show="open" x-cloak @click.stop style="position:absolute;top:34px;right:0;left:0;background:#fff;border:1px solid #e5e7eb;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,.08);z-index:20;max-height:220px;overflow:auto">
                        <input type="text" x-model="search" placeholder="جستجو..." class="pb-input" style="margin:6px;width:calc(100% - 12px)">
                        <template x-for="opt in options.filter(o => !search || o.label.includes(search))" :key="(opt.type||'')+'-'+opt.id">
                            <div @click="if(!crit.items.some(i=>i.id===opt.id)) crit.items.push({id:opt.id, label:opt.label}); open=false"
                                 style="padding:7px 10px;font-size:12px;color:#374151;cursor:pointer;display:flex;justify-content:space-between">
                                <span x-text="opt.label"></span>
                                <template x-if="opt.type"><span style="color:#94a3b8;font-size:10px" x-text="opt.type==='category'?'دسته':'برچسب'"></span></template>
                            </div>
                        </template>
                        <template x-if="!options.filter(o => !search || o.label.includes(search)).length"><div style="padding:10px;text-align:center;color:#94a3b8;font-size:11px">موردی یافت نشد</div></template>
                    </div>
                </div>
            </div>
        </template>
        <button type="button" @click="selected.loopGrid.includeBy.push({type:'term', items:[]})"
                style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-bottom:8px">
            + افزودن معیار
        </button>
    </div>
</template>

{{-- تاریخ — ۷ گزینه‌ی تأییدشده‌ی کاربر از پنل واقعی المنتور. برای
     منبع «انتخاب دستی» نشون داده نمی‌شه (Elementor واقعی هم در حالت
     انتخاب دستی کنترل‌های کوئری رو کنار می‌ذاره). --}}
<template x-if="selected.loopGrid.source !== 'manual'">
    <div>
        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">تاریخ</label>
                <select class="pb-input pb-select" style="width:auto" x-model="selected.loopGrid.dateFilter">
                    <option value="all">همه</option>
                    <option value="last-day">روز گذشته</option>
                    <option value="last-week">هفته گذشته</option>
                    <option value="last-month">ماه گذشته</option>
                    <option value="last-3-months">سه ماه گذشته</option>
                    <option value="last-year">سال گذشته</option>
                    <option value="custom">دلخواه</option>
                </select>
            </div>
        </div>
        <template x-if="selected.loopGrid.dateFilter === 'custom'">
            <div>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">از تاریخ</label>
                        <input type="date" class="pb-input" style="width:auto" x-model="selected.loopGrid.dateFrom">
                    </div>
                </div>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">تا تاریخ</label>
                        <input type="date" class="pb-input" style="width:auto" x-model="selected.loopGrid.dateTo">
                    </div>
                </div>
            </div>
        </template>

        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">مرتب‌سازی بر اساس</label>
                <select class="pb-input pb-select" style="width:auto" x-model="selected.loopGrid.orderBy">
                    <option value="date">تاریخ</option>
                    <option value="title">عنوان</option>
                    <option value="random">تصادفی</option>
                    <template x-if="['projects','pages'].includes(loopGridTemplateSource(selected.loopGrid))">
                        <option value="menu_order">ترتیب منو</option>
                    </template>
                    <option value="modified">آخرین ویرایش</option>
                    <template x-if="loopGridTemplateSource(selected.loopGrid) === 'posts'">
                        <option value="comment_count">شمارش دیدگاه</option>
                    </template>
                </select>
            </div>
        </div>
        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">ترتیب</label>
                <select class="pb-input pb-select" style="width:auto" x-model="selected.loopGrid.order">
                    <option value="desc">نزولی</option>
                    <option value="asc">صعودی</option>
                </select>
            </div>
        </div>
    </div>
</template>

{{-- شناسه‌ی کوئری — فقط ذخیره می‌شه (RULES.md ۴.۵: بدون افزونه‌ی فیلتری
     روی سایت، همین الان هم خودِ المنتور بدون رفتار اجراییه — پس فیک
     نیست، دقیقاً عین رفتار واقعی). --}}
<div class="pb-field">
    <div class="pb-row" style="justify-content:space-between;align-items:center">
        <label class="pb-label" style="margin:0">شناسه کوئری</label>
        <input type="text" class="pb-input" style="flex:1;direction:ltr;text-align:left" x-model="selected.loopGrid.queryId" placeholder="my-query">
    </div>
</div>
