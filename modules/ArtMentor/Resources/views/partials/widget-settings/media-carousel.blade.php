{{--
    ویجت «کاروسل رسانه» (media-carousel) — پنل تنظیمات (قانون ۴.۷، ۲.۱؛ ۲۰۲۶-۱۲-۰۹). $tab: content | style.
    برچسب‌ها و ترتیب از پنل فارسی المنتور کاربر (Capture29…35 و تب استایل هر سه پوسته)؛ دراپ‌داون‌ها از
    Support\MediaCarousel::labels(). تب محتوا: «اسلایدها»، «گزینه‌های اضافی»؛ تب استایل: «اسلایدها»، «ناوبری»،
    «لایت باکس»، بعد چهار آکاردئون مشترک (RULES.md ۳.۵). برچسب‌هایی که پنل المنتور کاربر انگلیسی نشان می‌داد این‌جا
    فارسی‌اند: «نام اسلایدها» (Slides Name)، «فاصله بین نقطه‌ها» (Space Between Dots)، «سایه» (Shadow).
    «متن جایگزین» و «زیرنویس» هر مورد جای داده‌ی کتابخانه‌ی رسانه‌ی وردپرس‌اند (alt/caption) که این‌جا نیست.
    رندر: views/widgets/media-carousel.blade.php (کلیدهای استایل زیر content.mcStyle) — پیش‌فرض‌ها: js/widgets/media-carousel.js
--}}
@php
    $fx = 'artmentor::partials.widget-settings.';
    $mcL = \Modules\ArtMentor\Support\MediaCarousel::labels();
    $mcW = '150px'; // دراپ‌داون‌های هم‌ردیف هم‌عرض (قانون ۲.۱)
    $sub = 'margin:12px 0 6px;font-size:12px;font-weight:600;color:#374151';
    $fa = "String(%s).replace(/[0-9]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d])";
@endphp
<template x-if="selected.type === 'widget' && selected.widget === 'media-carousel'">
@if ($tab === 'content')
    <div x-data="{ openSlide: null }">
        {{-- ══ اسلایدها ══ --}}
        @include($fx . '_product_acc', ['key' => 'mcSlides', 'title' => 'اسلایدها'])
        <template x-if="activeSidebarSections.mcSlides">
            <div class="pb-accordion-body">
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.skin', 'label' => 'پوسته', 'width' => $mcW, 'options' => $mcL['skin']])
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0" title="نام کاروسل برای صفحه‌خوان‌ها">نام اسلایدها</label>
                        <input type="text" class="pb-input" style="width:{{ $mcW }};flex:none" dir="auto" placeholder="اسلایدها" x-model="selected.content.mcName">
                    </div>
                </div>

                {{-- «اسلایدها»: فهرست «مورد #n»؛ باز کردن یک مورد همان اسلاید را در کانواس نشان می‌دهد --}}
                <label class="pb-label">اسلایدها</label>
                <div class="pb-field pb-nested-items">
                    <template x-for="(it, i) in (selected.content.slides || [])" :key="it._id || ('mc' + i)">
                        <div class="pb-nested-item" :class="{ 'is-open': openSlide === it._id }">
                            <div class="pb-nested-item__row" role="button" tabindex="0"
                                 :aria-expanded="openSlide === it._id ? 'true' : 'false'"
                                 @click="openSlide = openSlide === it._id ? null : it._id; if (openSlide) showMediaSlide(selected, i)"
                                 @keydown.enter.prevent="openSlide = openSlide === it._id ? null : it._id; if (openSlide) showMediaSlide(selected, i)">
                                <i class="pb-nested-item__icon ti" :class="it.type === 'video' ? 'ti-video' : 'ti-photo'" aria-hidden="true"></i>
                                <span class="pb-nested-item__title" x-text="'مورد #' + {{ sprintf($fa, 'i + 1') }}"></span>
                                <span class="pb-nested-item__actions" @click.stop>
                                    <button type="button" class="pb-nested-item__btn" title="بالا" :disabled="i === 0" @click="moveMediaSlide(selected, i, -1)"><i class="ti ti-chevron-up" aria-hidden="true"></i></button>
                                    <button type="button" class="pb-nested-item__btn" title="پایین" :disabled="i === selected.content.slides.length - 1" @click="moveMediaSlide(selected, i, 1)"><i class="ti ti-chevron-down" aria-hidden="true"></i></button>
                                    <button type="button" class="pb-nested-item__btn" title="تکثیر" @click="duplicateMediaSlide(selected, i)"><i class="ti ti-copy" aria-hidden="true"></i></button>
                                    <button type="button" class="pb-nested-item__btn pb-nested-item__btn--danger" title="حذف" @click="removeMediaSlide(selected, i)"><i class="ti ti-trash" aria-hidden="true"></i></button>
                                </span>
                            </div>
                            <template x-if="openSlide === it._id">
                                <div class="pb-nested-item__body">
                                    <div class="pb-field" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                        <label class="pb-label" style="margin:0">تایپ کردن</label>
                                        <div class="pb-btn-group pb-btn-group-icons">
                                            <button type="button" :class="{ active: it.type !== 'video' }" title="تصویر" @click="it.type = 'image'"><i class="ti ti-photo" aria-hidden="true"></i></button>
                                            <button type="button" :class="{ active: it.type === 'video' }" title="ویدیو" @click="it.type = 'video'"><i class="ti ti-video" aria-hidden="true"></i></button>
                                        </div>
                                    </div>
                                    <div class="pb-field">
                                        <label class="pb-label">تصویر</label>
                                        <button type="button" class="pb-mc-media" title="انتخاب تصویر"
                                                :style="it.src ? `background-image:url('${it.src}')` : ''"
                                                @click="openMediaPickerWithCallback((url) => { it.src = url; isDirty = true })">
                                            <template x-if="!it.src"><i class="ti ti-photo-plus" aria-hidden="true"></i></template>
                                            <template x-if="it.src">
                                                <span class="pb-mc-media__del" title="حذف تصویر" @click.stop="it.src = ''; isDirty = true"><i class="ti ti-trash" aria-hidden="true"></i></span>
                                            </template>
                                        </button>
                                    </div>
                                    <template x-if="it.type === 'video'">
                                        <p class="pb-mc-help">بدون تصویر، تصویر ویدیوی یوتیوب خودکار نشان داده می‌شود.</p>
                                    </template>
                                    @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.slides[i].alt', 'label' => 'متن جایگزین', 'width' => $mcW])
                                    @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.slides[i].caption', 'label' => 'زیرنویس', 'width' => $mcW])
                                    <template x-if="it.type !== 'video'">
                                        <div>
                                            @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.slides[i].linkType', 'label' => 'پیوند', 'width' => $mcW, 'options' => $mcL['link']])
                                            <template x-if="it.linkType === 'custom'">
                                                <div>
                                                    @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.slides[i].link', 'label' => 'آدرس', 'placeholder' => 'https://your-link.com', 'width' => $mcW])
                                                    @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.slides[i].newTab', 'label' => 'باز شدن در پنجره جدید'])
                                                    @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.slides[i].nofollow', 'label' => 'افزودن nofollow'])
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="it.type === 'video'">
                                        <div class="pb-field">
                                            <label class="pb-label">پیوند ویدیو</label>
                                            <input type="text" class="pb-input" dir="ltr" spellcheck="false" placeholder="پیوند ویدیو خود را وارد کنید" x-model="it.video">
                                            <p class="pb-mc-help" style="margin-top:6px">لینک یوتیوب، ویمیو، آپارات یا فایل ویدیو</p>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                    <button type="button" class="pb-nested-add" @click="const s = addMediaSlide(selected); openSlide = s._id; showMediaSlide(selected, selected.content.slides.length - 1)">
                        <i class="ti ti-plus" aria-hidden="true"></i><span>افزودن مورد</span>
                    </button>
                </div>

                <template x-if="selected.content.skin !== 'coverflow'">
                    @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.effect', 'label' => 'جلوه', 'width' => $mcW, 'options' => $mcL['effect']])
                </template>
                {{-- چند اسلاید در هر مشاهده فقط با جلوه‌ی «اسلاید» معنا دارد (محو/مکعب همیشه یکی) --}}
                <template x-if="selected.content.skin === 'coverflow' || (selected.content.skin === 'carousel' && (selected.content.effect || 'slide') === 'slide')">
                    <div>
                        @foreach (['slidesPerView' => 'اسلایدها در هر مشاهده', 'slidesToScroll' => 'اسلایدها جهت پیمایش'] as $k => $l)
                            <div class="pb-field">
                                <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                    <div style="display:flex;align-items:center;gap:4px;min-width:0">
                                        <label class="pb-label" style="margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="{{ $l }}">{{ $l }}</label>
                                        @include($fx . '_bp_switch')
                                    </div>
                                    <select class="pb-input" style="width:{{ $mcW }};flex:none"
                                            :value="String(getResponsiveField(selected, 'content.{{ $k }}') ?? '')"
                                            @change="setResponsiveField(selected, 'content.{{ $k }}', $event.target.value)">
                                        @foreach ($mcL['count'] as $v => $o)<option value="{{ $v }}">{{ $o }}</option>@endforeach
                                    </select>
                                </div>
                            </div>
                        @endforeach
                        <p class="pb-mc-help">مشخص کنید چه تعداد اسلاید در هر چرخش اسکرول شوند.</p>
                    </div>
                </template>
                @include($fx . '_size_field', ['path' => 'content.height', 'label' => 'ارتفاع', 'responsive' => true, 'units' => ['px', 'vh'], 'max' => 1000])
                <template x-if="selected.content.skin !== 'slideshow'">
                    @include($fx . '_size_field', ['path' => 'content.width', 'label' => 'عرض', 'responsive' => true, 'units' => ['%', 'px']])
                </template>

                {{-- نمایش اسلاید ‹ «تصاویر بند انگشتی‌ها» --}}
                <template x-if="selected.content.skin === 'slideshow'">
                    <div>
                        <div style="{{ $sub }}">تصاویر بند انگشتی‌ها</div>
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                <div style="display:flex;align-items:center;gap:4px;min-width:0">
                                    <label class="pb-label" style="margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="اسلایدها در هر مشاهده">اسلایدها در هر مشاهده</label>
                                    @include($fx . '_bp_switch')
                                </div>
                                <select class="pb-input" style="width:{{ $mcW }};flex:none"
                                        :value="String(getResponsiveField(selected, 'content.thumbsPerView') ?? '')"
                                        @change="setResponsiveField(selected, 'content.thumbsPerView', $event.target.value)">
                                    @foreach ($mcL['count'] as $v => $o)<option value="{{ $v }}">{{ $o }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.thumbsRatio', 'label' => 'نسبت', 'width' => $mcW, 'options' => $mcL['ratio']])
                        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.thumbsCentered', 'label' => 'اسلایدهای مرکز شده'])
                    </div>
                </template>
            </div>
        </template>

        {{-- ══ گزینه‌های اضافی ══ --}}
        @include($fx . '_product_acc', ['key' => 'mcOptions', 'title' => 'گزینه‌های اضافی'])
        <template x-if="activeSidebarSections.mcOptions">
            <div class="pb-accordion-body">
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.arrows', 'label' => 'پیکان‌ها'])
                <template x-if="selected.content.skin !== 'slideshow'">
                    @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.pagination', 'label' => 'صفحه‌گذاری', 'width' => $mcW, 'options' => $mcL['pagination']])
                </template>
                @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.speed', 'label' => 'مدت انتقال', 'min' => 0, 'step' => 50, 'placeholder' => '500', 'width' => '90px'])
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.autoplay', 'label' => 'پخش خودکار'])
                <template x-if="selected.content.autoplay">
                    @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.autoplaySpeed', 'label' => 'سرعت پخش خودکار', 'min' => 300, 'step' => 100, 'placeholder' => '5000', 'width' => '90px'])
                </template>
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.loop', 'label' => 'حلقه بی نهایت'])
                <template x-if="selected.content.autoplay">
                    <div>
                        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.pauseOnHover', 'label' => 'توقف به محض بردن موس'])
                        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.pauseOnInteraction', 'label' => 'مکث در تعامل'])
                    </div>
                </template>
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.overlay', 'label' => 'پوشش', 'width' => $mcW, 'options' => $mcL['overlay']])
                <template x-if="selected.content.overlay === 'icon'">
                    @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.overlayIcon', 'label' => 'آیکون', 'width' => $mcW, 'options' => $mcL['overlayIcon']])
                </template>
                <template x-if="selected.content.overlay">
                    @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.overlayAnimation', 'label' => 'انیمیشن', 'width' => $mcW, 'options' => $mcL['overlayAnimation']])
                </template>
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.imageSize', 'label' => 'رزولوشن تصویر', 'width' => $mcW, 'options' => $mcL['imageSize']])
                <template x-if="selected.content.imageSize === 'custom'">
                    @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.imageWidth', 'label' => 'عرض تصویر (px)', 'min' => 50, 'step' => 10, 'placeholder' => '800', 'width' => '90px'])
                </template>
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.imageFit', 'label' => 'تناسب تصویر', 'width' => $mcW, 'options' => $mcL['fit']])
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.lazyLoad', 'label' => 'لیزی لود'])
            </div>
        </template>
    </div>
@else
    <div x-data="{ shOpen: false }">
        {{-- ══ اسلایدها ══ --}}
        @include($fx . '_product_acc', ['key' => 'mcStyleSlides', 'title' => 'اسلایدها'])
        <template x-if="activeSidebarSections.mcStyleSlides">
            <div class="pb-accordion-body">
                @include($fx . '_size_field', ['path' => 'content.mcStyle.spaceBetween', 'label' => 'فاصله بینابینی', 'responsive' => true, 'units' => ['px'], 'max' => 100])
                @include($fx . '_color_field', ['path' => 'content.mcStyle.slideBg', 'label' => 'رنگ پس زمینه'])
                @include($fx . '_spacing_field', ['path' => 'content.mcStyle.slideBorderWidth', 'label' => 'عرض کادر', 'units' => ['px', 'em']])
                @include($fx . '_size_field', ['path' => 'content.mcStyle.slideRadius', 'label' => 'حاشیه گرد', 'units' => ['px', '%']])
                @include($fx . '_color_field', ['path' => 'content.mcStyle.slideBorderColor', 'label' => 'رنگ کادر دور'])
                @include($fx . '_spacing_field', ['path' => 'content.mcStyle.slidePadding', 'label' => 'فاصله داخلی', 'units' => ['px', 'em', '%']])
            </div>
        </template>

        {{-- ══ ناوبری ══ --}}
        @include($fx . '_product_acc', ['key' => 'mcStyleNav', 'title' => 'ناوبری'])
        <template x-if="activeSidebarSections.mcStyleNav">
            <div class="pb-accordion-body">
                <div style="{{ $sub }}">پیکان‌ها</div>
                @include($fx . '_size_field', ['path' => 'content.mcStyle.arrowsSize', 'label' => 'اندازه', 'responsive' => true, 'units' => ['px'], 'max' => 80])
                @include($fx . '_color_field', ['path' => 'content.mcStyle.arrowsColor', 'label' => 'رنگ'])
                <template x-if="selected.content.skin !== 'slideshow'">
                    <div>
                        <div style="{{ $sub }}">صفحه‌گذاری</div>
                        @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.mcStyle.paginationPosition', 'label' => 'موقعیت', 'width' => $mcW, 'options' => $mcL['position']])
                        @include($fx . '_size_field', ['path' => 'content.mcStyle.dotsSpace', 'label' => 'فاصله بین نقطه‌ها', 'responsive' => true, 'units' => ['px'], 'max' => 50])
                        @include($fx . '_size_field', ['path' => 'content.mcStyle.dotsSize', 'label' => 'اندازه', 'responsive' => true, 'units' => ['px'], 'max' => 40])
                        @include($fx . '_color_field', ['path' => 'content.mcStyle.dotsColor', 'label' => 'رنگ'])
                        @include($fx . '_color_field', ['path' => 'content.mcStyle.dotsActive', 'label' => 'رنگ فعال'])
                    </div>
                </template>
                <div style="{{ $sub }}">آیکون پخش</div>
                @include($fx . '_color_field', ['path' => 'content.mcStyle.playColor', 'label' => 'رنگ'])
                @include($fx . '_size_field', ['path' => 'content.mcStyle.playSize', 'label' => 'اندازه', 'responsive' => true, 'units' => ['px'], 'max' => 200])
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0">سایه</label>
                        <span style="display:flex;align-items:center;gap:4px">
                            <template x-if="selected.content.mcStyle.playShadow.enabled">
                                <button type="button" class="pb-nested-item__btn" title="بدون سایه" @click="selected.content.mcStyle.playShadow.enabled = false; shOpen = false"><i class="ti ti-rotate" aria-hidden="true"></i></button>
                            </template>
                            <button type="button" class="pb-link-action__btn" :class="{ 'is-set': selected.content.mcStyle.playShadow.enabled }" title="ویرایش سایه" @click="shOpen = !shOpen; if (shOpen) selected.content.mcStyle.playShadow.enabled = true"><i class="ti ti-pencil" aria-hidden="true"></i></button>
                        </span>
                    </div>
                </div>
                <div x-show="shOpen" x-cloak class="pb-oc-pop">
                    @include($fx . '_color_field', ['path' => 'content.mcStyle.playShadow.color', 'label' => 'رنگ'])
                    @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.mcStyle.playShadow.x', 'label' => 'افقی', 'min' => -100, 'max' => 100, 'step' => 1, 'width' => '80px'])
                    @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.mcStyle.playShadow.y', 'label' => 'عمودی', 'min' => -100, 'max' => 100, 'step' => 1, 'width' => '80px'])
                    @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.mcStyle.playShadow.blur', 'label' => 'محو شدن', 'min' => 0, 'max' => 100, 'step' => 1, 'width' => '80px'])
                </div>
            </div>
        </template>

        {{-- ══ لایت باکس ══ --}}
        @include($fx . '_product_acc', ['key' => 'mcStyleLightbox', 'title' => 'لایت باکس'])
        <template x-if="activeSidebarSections.mcStyleLightbox">
            <div class="pb-accordion-body">
                @include($fx . '_color_field', ['path' => 'content.mcStyle.lbColor', 'label' => 'رنگ'])
                @include($fx . '_color_field', ['path' => 'content.mcStyle.lbUi', 'label' => 'رنگ رابط کاربری'])
                @include($fx . '_color_field', ['path' => 'content.mcStyle.lbUiHover', 'label' => 'رنگ هاور رابط کاربری'])
                @include($fx . '_size_field', ['path' => 'content.mcStyle.lbVideoWidth', 'label' => 'عرض ویدیو', 'units' => ['%']])
            </div>
        </template>
    </div>
@endif
</template>
