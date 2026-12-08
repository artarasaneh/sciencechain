{{--
    ویجت «نمونه کار» (portfolio) — پنل تنظیمات، فقط تب «محتوا» (قانون ۴.۷).
    مرجع: اسکرین‌شات‌های پنل Portfolio المنتور فارسیِ کاربر (۲۰۲۶-۱۲-۰۸، عکس 01 تا 04):
      طرح بندی: ستون‌ها (ریسپانسیو) · پست‌ها در هر صفحه · رزولوشن تصویر · پازلی · نسبت مورد · نمایش عنوان · عنوان تگ HTML
      کوئری:    منبع · مشمول/محروم کردن · شامل براساس · تاریخ · مرتب سازی بر اساس · ترتیب · نادیده گرفتن نوشته‌های چسبان · شناسه کوئری
      نوار فیلتر: نمایش (+ تاکسونومی وقتی روشن است)
    شرط‌ها عیناً شرط‌های کنترل‌های المنتور: «پازلی» فقط وقتی ستون‌ها ≠ ۱، «نسبت مورد» فقط وقتی پازلی خاموش،
    «عنوان تگ HTML» فقط وقتی «نمایش عنوان» روشن، «طبقه‌بندی» فقط وقتی «نمایش» نوار فیلتر روشن.
    رندر: views/widgets/portfolio.blade.php · پنل استایل: portfolio-style.blade.php · کوئری: portfolio-query.blade.php
--}}
<template x-if="selected.type === 'widget' && selected.widget === 'portfolio'">
    <div>
        {{-- ── طرح بندی ── --}}
        <div class="pb-accordion-header" @click="toggleSection('pfLayout')">
            <span>طرح بندی</span>
            <span x-text="activeSidebarSections.pfLayout ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.pfLayout">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <div style="display:flex;align-items:center;gap:4px">
                            <label class="pb-label" style="margin:0">ستون‌ها</label>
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
                        <select class="pb-input pb-select" style="width:150px"
                                :value="String(getResponsiveField(selected, 'content.columns'))"
                                @change="setResponsiveField(selected, 'content.columns', +$event.target.value)">
                            <option value="1">1</option><option value="2">2</option><option value="3">3</option>
                            <option value="4">4</option><option value="5">5</option><option value="6">6</option>
                        </select>
                    </div>
                </div>
                <div class="pb-field" style="margin-top:8px">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">پست‌ها در هر صفحه</label>
                        <input type="number" class="pb-input" style="width:64px" min="1" max="100" x-model.number="selected.content.postsPerPage">
                    </div>
                </div>
                {{-- این پروژه اندازه‌های وردپرسی ندارد؛ هر گزینه به نزدیک‌ترین نسخه‌ی WebP ساخته‌شده
                     (۴۸۰/۷۶۸/۱۲۰۰ — App\Support\ResponsiveImage) به‌عنوان src وصل می‌شود و srcset مثل
                     وردپرس کنارش می‌ماند. تصویر مثل المنتور همیشه تمام‌عرض آیتم است. --}}
                <div class="pb-field" style="margin-top:8px">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">رزولوشن تصویر</label>
                        <select class="pb-input pb-select" style="width:150px" x-model="selected.content.imageResolution">
                            <option value="thumbnail">Thumbnail - 150 x 150</option>
                            <option value="medium">Medium - 300 x 300</option>
                            <option value="medium_large">Medium Large - 768 x 0</option>
                            <option value="large">Large - 1024 x 1024</option>
                            <option value="1536x1536">1536x1536 - 1536 x 1536</option>
                            <option value="2048x2048">2048x2048 - 2048 x 2048</option>
                            <option value="full">Full</option>
                        </select>
                    </div>
                </div>
                <template x-if="String(selected.content.columns) !== '1'">
                    <div class="pb-field" style="margin-top:8px">
                        <div class="pb-row" style="justify-content:space-between;align-items:center">
                            <label class="pb-label" style="margin:0">پازلی</label>
                            <label class="pb-toggle"><input type="checkbox" x-model="selected.content.masonry"><span class="pb-toggle-slider"></span></label>
                        </div>
                    </div>
                </template>
                <template x-if="!selected.content.masonry">
                    <div class="pb-field" style="margin-top:8px">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                            <label class="pb-label" style="margin:0">نسبت مورد</label>
                        </div>
                        <div style="display:flex;align-items:center;gap:6px">
                            <input type="range" class="pb-slider" min="0.1" max="2" step="0.01" style="flex:1"
                                   :value="selected.content.itemRatio"
                                   @input="selected.content.itemRatio = +$event.target.value">
                            <input type="number" class="pb-input" min="0.1" max="2" step="0.01"
                                   :value="selected.content.itemRatio"
                                   @input="selected.content.itemRatio = $event.target.value === '' ? 0.66 : +$event.target.value"
                                   style="width:56px;padding:2px 4px;font-size:11px;height:24px">
                        </div>
                    </div>
                </template>
                <div class="pb-field" style="margin-top:8px">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">نمایش عنوان</label>
                        <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showTitle"><span class="pb-toggle-slider"></span></label>
                    </div>
                </div>
                <template x-if="selected.content.showTitle">
                    <div class="pb-field" style="margin-top:8px">
                        <div class="pb-row" style="justify-content:space-between;align-items:center">
                            <label class="pb-label" style="margin:0">عنوان تگ HTML</label>
                            <select class="pb-input pb-select" style="width:150px" x-model="selected.content.titleTag">
                                <option value="h1">H1</option><option value="h2">H2</option><option value="h3">H3</option>
                                <option value="h4">H4</option><option value="h5">H5</option><option value="h6">H6</option>
                                <option value="div">div</option><option value="span">span</option><option value="p">p</option>
                            </select>
                        </div>
                    </div>
                </template>
            </div>
        </template>

        {{-- ── کوئری ── --}}
        <div class="pb-accordion-header" @click="toggleSection('pfQuery')">
            <span>کوئری</span>
            <span x-text="activeSidebarSections.pfQuery ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.pfQuery">
            <div class="pb-accordion-body">
                @include('artmentor::partials.widget-settings.portfolio-query')
            </div>
        </template>

        {{-- ── نوار فیلتر ── --}}
        <div class="pb-accordion-header" @click="toggleSection('pfFilter')">
            <span>نوار فیلتر</span>
            <span x-text="activeSidebarSections.pfFilter ? '▲' : '▼'"></span>
        </div>
        <template x-if="activeSidebarSections.pfFilter">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">نمایش</label>
                        <label class="pb-toggle"><input type="checkbox" x-model="selected.content.showFilterBar" @change="if ($event.target.checked) portfolioSyncTaxonomy(selected.content)"><span class="pb-toggle-slider"></span></label>
                    </div>
                </div>
                {{-- عکس 07: «طبقه بندی». لیبل بالا/کنترل پایینِ عکس طبق قانون تک‌خطی (۲.۱) یک‌خطی شد.
                     «ساختار» (post format وردپرس) معادل ندارد ⇒ حذف (قانون ۴.۵).
                     ۲۰۲۶-۱۲-۰۸ (گزارش کاربر «نوار فیلتر کاری انجام نمی‌دهد»): در المنتور بدون انتخاب طبقه‌بندی، یا
                     با طبقه‌بندیِ نوع دیگر، نوار اصلاً ساخته نمی‌شود و کاربر نمی‌فهمد چرا. اینجا فقط طبقه‌بندی‌های
                     همان منبع پیشنهاد می‌شوند و با روشن کردن «نمایش» یا عوض کردن منبع، اولینشان خودکار انتخاب
                     می‌شود (رندر هم برای داده‌ی قدیمیِ خالی همین پیش‌فرض را می‌گیرد). --}}
                <template x-if="selected.content.showFilterBar">
                    <div>
                        <template x-if="portfolioTaxonomyOptions(selected.content).length">
                            <div class="pb-field" style="margin-top:8px">
                                <div class="pb-row" style="justify-content:space-between;align-items:center">
                                    <label class="pb-label" style="margin:0">طبقه‌بندی</label>
                                    <select class="pb-input pb-select" style="width:150px" x-model="selected.content.taxonomy">
                                        <template x-for="opt in portfolioTaxonomyOptions(selected.content)" :key="opt[0]">
                                            <option :value="opt[0]" x-text="opt[1]" :selected="selected.content.taxonomy === opt[0]"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>
                        </template>
                        <template x-if="!portfolioTaxonomyOptions(selected.content).length">
                            <p style="margin:6px 0 0;font-size:11px;color:#94a3b8">برگه‌ها دسته یا برچسب ندارند؛ برای نوار فیلتر منبع را نوشته‌ها، پروژه‌ها یا محصولات بگذارید.</p>
                        </template>
                        <p style="margin:6px 0 0;font-size:11px;color:#94a3b8">بالای آیتم‌ها یک دکمه برای هر دسته‌ی موجود در همین آیتم‌ها می‌آید؛ کلیک روی هر دکمه فقط آیتم‌های همان دسته را نشان می‌دهد.</p>
                    </div>
                </template>
            </div>
        </template>
    </div>
</template>
