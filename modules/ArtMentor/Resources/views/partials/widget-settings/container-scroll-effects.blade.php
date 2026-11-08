{{--
    کانتینر ‹ پیشرفته ‹ «افکت‌های حرکتی» — جلوه‌های اسکرولی عمومی (۲۰۲۶-۱۱-۰۷، تصمیم کاربر):
      - پس‌زمینه بعد از اسکرول (scrollBg): بعد از X پیکسل اسکرول صفحه، رنگ + مات‌شدگی پشت (مثل سربرگ شیشه‌ای).
      - خط پیشرفت اسکرول (scrollProgress): خط عمودی کنار کانتینر که با عبور از وسط صفحه پر می‌شود.
      - متغیر اسکرول (scrollVar): متغیر CSS ‏--pb-scroll (‎-1…1، فاصله‌ی مرکز المان از مرکز صفحه) برای
        پارالاکس دلخواه در «CSS سفارشی».
      - فعال در وسط صفحه (centerClass): کلاس pb-is-current وقتی کانتینر از خط وسط صفحه رد می‌شود.
    رندر سایت: pbContainerScrollFxAttrs() در _render_functions.blade.php؛ runtime: widget-runtime/scripts.blade.php.
    در کانواس ویرایشگر فقط ذخیره می‌شوند (اسکرول صفحه‌ی کانواس معنا ندارد) — اثر روی سایت.
--}}
<template x-if="selected.advanced && selected.advanced.motionEffects && selected.advanced.motionEffects.scrollBg">
    <div>
        <div class="pb-field" style="border-top:1px solid #f1f5f9;padding-top:8px">
            @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'advanced.motionEffects.scrollBg.enabled', 'label' => 'پس‌زمینه بعد از اسکرول'])
            <template x-if="selected.advanced.motionEffects.scrollBg.enabled">
                <div>
                    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'advanced.motionEffects.scrollBg.offset', 'label' => 'بعد از اسکرول (px)', 'min' => 0])
                    @include('artmentor::partials.widget-settings._color_field', ['path' => 'advanced.motionEffects.scrollBg.color', 'label' => 'رنگ پس‌زمینه'])
                    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'advanced.motionEffects.scrollBg.blur', 'label' => 'مات‌شدگی پشت (px)', 'min' => 0])
                </div>
            </template>
        </div>
        <div class="pb-field" style="border-top:1px solid #f1f5f9;padding-top:8px">
            @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'advanced.motionEffects.scrollProgress.enabled', 'label' => 'خط پیشرفت اسکرول'])
            <template x-if="selected.advanced.motionEffects.scrollProgress.enabled">
                <div>
                    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'advanced.motionEffects.scrollProgress.side', 'label' => 'سمت', 'options' => ['right' => 'راست', 'left' => 'چپ']])
                    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'advanced.motionEffects.scrollProgress.offset', 'label' => 'فاصله از لبه (px)'])
                    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'number', 'path' => 'advanced.motionEffects.scrollProgress.width', 'label' => 'ضخامت (px)', 'min' => 1])
                    @include('artmentor::partials.widget-settings._color_field', ['path' => 'advanced.motionEffects.scrollProgress.color', 'label' => 'رنگ خط'])
                    @include('artmentor::partials.widget-settings._color_field', ['path' => 'advanced.motionEffects.scrollProgress.trackColor', 'label' => 'رنگ مسیر'])
                </div>
            </template>
        </div>
        <div class="pb-field" style="border-top:1px solid #f1f5f9;padding-top:8px">
            @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'advanced.motionEffects.scrollVar.enabled', 'label' => 'متغیر اسکرول (‎--pb-scroll)'])
            @include('artmentor::partials.widget-settings._fx_row', ['type' => 'toggle', 'path' => 'advanced.motionEffects.centerClass.enabled', 'label' => 'فعال در وسط صفحه (pb-is-current)'])
        </div>
    </div>
</template>
