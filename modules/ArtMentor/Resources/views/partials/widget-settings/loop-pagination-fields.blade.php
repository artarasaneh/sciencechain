{{--
    ادامه ۱۸۳ — فاز ۳ «صفحه‌گذاری»، Elementor-parity (تأییدشده با ۵
    اسکرین‌شات مرجع کاربر، ۲۰۲۶-۱۰-۲۰: شماره/شماره+قبلی‌بعدی/قبلی‌بعدی/
    روی‌کلیک/اسکرول‌بی‌نهایت). پیش‌فرض: `selected.loopGrid` در scope
    موجوده (از داخل accordion «صفحه‌بندی» صدا زده می‌شه).
--}}
<div class="pb-field">
    <div class="pb-row" style="justify-content:space-between;align-items:center">
        <label class="pb-label" style="margin:0">صفحه‌گذاری</label>
        <select class="pb-input pb-select" style="width:auto" x-model="selected.loopGrid.paginationType">
            <option value="none">هیچکدام</option>
            <option value="numbers">شماره</option>
            <option value="prev-next">قبلی/بعدی</option>
            <option value="numbers-prev-next">شماره+قبلی/بعدی</option>
            <option value="load-more">روی کلیک بارگذاری کنید</option>
            <option value="infinite-scroll">اسکرول بی‌نهایت</option>
        </select>
    </div>
</div>

{{-- حالت‌های شماره‌دار --}}
<template x-if="['numbers','prev-next','numbers-prev-next'].includes(selected.loopGrid.paginationType)">
    <div>
        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">محدودیت صفحه</label>
                <input type="number" class="pb-input" style="width:64px" min="1" x-model.number="selected.loopGrid.pagination.pageLimit">
            </div>
        </div>

        <template x-if="['numbers','numbers-prev-next'].includes(selected.loopGrid.paginationType)">
            <div class="pb-field">
                <div class="pb-row" style="justify-content:space-between;align-items:center">
                    <label class="pb-label" style="margin:0">کوتاه شدن</label>
                    <label class="pb-toggle"><input type="checkbox" x-model="selected.loopGrid.pagination.shorten"><span class="pb-toggle-slider"></span></label>
                </div>
            </div>
        </template>

        <template x-if="['prev-next','numbers-prev-next'].includes(selected.loopGrid.paginationType)">
            <div>
                <div class="pb-field">
                    <div class="pb-row">
                        <label class="pb-label" style="margin:0;flex-shrink:0">برچسب قبلی</label>
                        <input type="text" class="pb-input" style="flex:1" x-model="selected.loopGrid.pagination.prevLabel">
                    </div>
                </div>
                <div class="pb-field">
                    <div class="pb-row">
                        <label class="pb-label" style="margin:0;flex-shrink:0">برچسب بعدی</label>
                        <input type="text" class="pb-input" style="flex:1" x-model="selected.loopGrid.pagination.nextLabel">
                    </div>
                </div>
            </div>
        </template>

        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">ترازبندی</label>
                <div class="pb-btn-group pb-btn-group-icons">
                    <button type="button" :class="{active: selected.loopGrid.pagination.align==='right'}" @click="selected.loopGrid.pagination.align = selected.loopGrid.pagination.align==='right' ? '' : 'right'" title="راست"><i class="mdi mdi-format-align-right"></i></button>
                    <button type="button" :class="{active: selected.loopGrid.pagination.align==='center'}" @click="selected.loopGrid.pagination.align = selected.loopGrid.pagination.align==='center' ? '' : 'center'" title="وسط"><i class="mdi mdi-format-align-center"></i></button>
                    <button type="button" :class="{active: selected.loopGrid.pagination.align==='left'}" @click="selected.loopGrid.pagination.align = selected.loopGrid.pagination.align==='left' ? '' : 'left'" title="چپ"><i class="mdi mdi-format-align-left"></i></button>
                </div>
            </div>
        </div>

        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">نوع بارگذاری</label>
                <select class="pb-input pb-select" style="width:auto" x-model="selected.loopGrid.pagination.loadType">
                    <option value="reload">بارگذاری مجدد صفحه</option>
                    <option value="ajax">بدون بارگذاری مجدد صفحه</option>
                </select>
            </div>
        </div>

        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">صفحه‌بندی فردی</label>
                <label class="pb-toggle"><input type="checkbox" x-model="selected.loopGrid.pagination.perInstance"><span class="pb-toggle-slider"></span></label>
            </div>
            <p style="margin:6px 0 0;font-size:11px;color:#94a3b8">برای چندین ویجت حلقه در یک صفحه، این را روشن کنید تا هر صفحه‌بندی هر کدام جداگانه کنترل شود. توجه: ساختار URL صفحه تأثیر نمی‌گذارد.</p>
        </div>
    </div>
</template>

{{-- روی کلیک بارگذاری کنید / اسکرول بی‌نهایت --}}
<template x-if="['load-more','infinite-scroll'].includes(selected.loopGrid.paginationType)">
    <div>
        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">اسپینر</label>
                <div class="pb-btn-group pb-btn-group-icons">
                    <button type="button" :class="{active: selected.loopGrid.pagination.spinner}" @click="selected.loopGrid.pagination.spinner=true" title="نمایش"><i class="mdi mdi-loading"></i></button>
                    <button type="button" :class="{active: !selected.loopGrid.pagination.spinner}" @click="selected.loopGrid.pagination.spinner=false" title="هیچ‌کدام"><i class="mdi mdi-cancel"></i></button>
                </div>
            </div>
        </div>
        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">ترازبندی</label>
                <div class="pb-btn-group pb-btn-group-icons">
                    <button type="button" :class="{active: selected.loopGrid.pagination.align==='right'}" @click="selected.loopGrid.pagination.align = selected.loopGrid.pagination.align==='right' ? '' : 'right'" title="راست"><i class="mdi mdi-format-align-right"></i></button>
                    <button type="button" :class="{active: selected.loopGrid.pagination.align==='center'}" @click="selected.loopGrid.pagination.align = selected.loopGrid.pagination.align==='center' ? '' : 'center'" title="وسط"><i class="mdi mdi-format-align-center"></i></button>
                    <button type="button" :class="{active: selected.loopGrid.pagination.align==='left'}" @click="selected.loopGrid.pagination.align = selected.loopGrid.pagination.align==='left' ? '' : 'left'" title="چپ"><i class="mdi mdi-format-align-left"></i></button>
                </div>
            </div>
        </div>

        <template x-if="selected.loopGrid.paginationType === 'load-more'">
            <div>
                <div class="pb-field">
                    <div class="pb-row">
                        <label class="pb-label" style="margin:0;flex-shrink:0">متن دکمه</label>
                        <input type="text" class="pb-input" style="flex:1" x-model="selected.loopGrid.pagination.buttonText">
                    </div>
                </div>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">آیکون</label>
                        <div class="pb-btn-group pb-btn-group-icons">
                            <button type="button" :class="{active: selected.loopGrid.pagination.showIcon}" @click="selected.loopGrid.pagination.showIcon=true" title="نمایش"><i class="mdi mdi-reload"></i></button>
                            <button type="button" :class="{active: !selected.loopGrid.pagination.showIcon}" @click="selected.loopGrid.pagination.showIcon=false" title="هیچ‌کدام"><i class="mdi mdi-cancel"></i></button>
                        </div>
                    </div>
                </div>
                <div class="pb-field">
                    <div class="pb-row">
                        <label class="pb-label" style="margin:0;flex-shrink:0">شناسه دکمه</label>
                        <input type="text" class="pb-input" style="flex:1;direction:ltr;text-align:left" x-model="selected.loopGrid.pagination.buttonId">
                    </div>
                    <p style="margin:6px 0 0;font-size:11px;color:#94a3b8">باید در کل صفحه یکتا باشد و فقط شامل حروف/عدد انگلیسی و زیرخط، بدون فاصله.</p>
                </div>
            </div>
        </template>

        <div class="pb-field" style="margin-top:8px;padding-top:8px;border-top:1px solid #e5e7eb">
            <label class="pb-label" style="margin:0 0 6px;display:block">دیگر پیام ارسال نمی‌شود</label>
        </div>
        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">ترازبندی</label>
                <div class="pb-btn-group pb-btn-group-icons">
                    <button type="button" :class="{active: selected.loopGrid.pagination.noMoreAlign==='right'}" @click="selected.loopGrid.pagination.noMoreAlign = selected.loopGrid.pagination.noMoreAlign==='right' ? '' : 'right'" title="راست"><i class="mdi mdi-format-align-right"></i></button>
                    <button type="button" :class="{active: selected.loopGrid.pagination.noMoreAlign==='center'}" @click="selected.loopGrid.pagination.noMoreAlign = selected.loopGrid.pagination.noMoreAlign==='center' ? '' : 'center'" title="وسط"><i class="mdi mdi-format-align-center"></i></button>
                    <button type="button" :class="{active: selected.loopGrid.pagination.noMoreAlign==='left'}" @click="selected.loopGrid.pagination.noMoreAlign = selected.loopGrid.pagination.noMoreAlign==='left' ? '' : 'left'" title="چپ"><i class="mdi mdi-format-align-left"></i></button>
                </div>
            </div>
        </div>
        <div class="pb-field">
            <div class="pb-row" style="justify-content:space-between;align-items:center">
                <label class="pb-label" style="margin:0">پیام‌های سفارشی</label>
                <label class="pb-toggle"><input type="checkbox" x-model="selected.loopGrid.pagination.noMoreCustomEnabled"><span class="pb-toggle-slider"></span></label>
            </div>
        </div>
        <template x-if="selected.loopGrid.pagination.noMoreCustomEnabled">
            <div class="pb-field">
                <div class="pb-row">
                    <label class="pb-label" style="margin:0;flex-shrink:0">متن پیام</label>
                    <input type="text" class="pb-input" style="flex:1" x-model="selected.loopGrid.pagination.noMoreMessage">
                </div>
            </div>
        </template>
    </div>
</template>
