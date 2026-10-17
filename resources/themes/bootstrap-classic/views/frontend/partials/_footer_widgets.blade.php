{{-- «پاورقی ‹ ابزارک‌ها» — مارک‌آپ سمت سایت (طبق قانون ۴.۱۰ RULES.md).
     فهرست کامل فایل‌های این بخش: بالای
     resources/views/admin/themes/bootstrap-customizer/footer-widgets.blade.php
     منطق محاسبه‌ای (ذرات/عرض ستون‌ها) از App\Support\FooterWidgetsLayout.
     ⚠️ تورفتگی خط اول عمداً صفره: PhpEngine::evaluatePath() خروجی هر partial
     را ltrim می‌کند، پس هر تورفتگی اینجا حذف می‌شود — تورفتگی واقعی خط اول
     از نقطه‌ی @include در _footer.blade.php می‌آید. خطوط بعدی دقیقاً همون
     تورفتگی قبلی (HTML بایت‌به‌بایت یکسان). --}}
        @php
                $bsPtOn = \App\Support\FooterWidgetsLayout::particlesEnabled();
                $bsPtCfg = \App\Support\FooterWidgetsLayout::particlesConfig();
            @endphp
<div id="bsFwParticles" class="bs-fw-particles" data-cfg='@json($bsPtCfg)' @if(! $bsPtOn) hidden @endif></div>
        <div class="container bs-fw-container position-relative">
            @php
                // «ستون‌ها» (تصمیم کاربر ۲۰۲۶-۱۰-۱۷): با الگو ⇒ خونه‌ها به ترتیب zone، خالی جاش رو نگه می‌داره، اضافه نمایش داده نمی‌شه
                // (App\Support\FooterWidgetsLayout::slots)؛ مدیر DOM کامل برای پیش‌نمایش زنده؛ «~ انتخاب ~» برای بازدیدکننده همون قبلی
                $bsFwSlotCount = \App\Support\FooterWidgetsLayout::slotCount();
                $bsFwFull = auth()->check() && auth()->user()->hasAnyRole(['admin', 'super-admin']);
                $bsFooterColumns = $bsFwSlotCount > 0 || $bsFwFull
                    ? collect(\App\Support\FooterWidgetsLayout::slots($bsFwSlotCount, $bsFwFull))
                    : app(\App\Services\WidgetManager::class)->getFooterColumns();
                $bsFwHasAny = $bsFooterColumns->contains(fn ($c) => $c['widgets']->isNotEmpty());
                // «پاورقی ‹ ابزارک‌ها ‹ ستون‌ها»: عرض درصدی هر ستون در دسکتاپ (خالی = چهار ستون مساوی قبلی)
                $bsFwCss = \App\Support\FooterWidgetsLayout::columnsCssRule();
                // «عمومی ‹ برچسب‌های سئو و عنوان ‹ عنوان ابزارک‌های فوتر»
                $bsFwTitleTag = \App\Support\SeoLabels::widgetTitleTag('footer');
            @endphp
            <style id="bsFooterColsCss">@if($bsFwCss !== '')@media (min-width:992px){ {!! $bsFwCss !!} }@endif{!! $bsFwFull ? \App\Support\FooterWidgetsLayout::visibilityCss($bsFwSlotCount) : '' !!}</style>
            <div class="row gy-4 bs-fw-inner-row" id="bsFooterRow">
                @forelse(($bsFwHasAny ? $bsFooterColumns : collect()) as $column)
                    @if($column['widgets']->isEmpty())
                    <div class="col-12 col-md-6 col-lg-3 bs-fw-col" data-fw-col="{{ $loop->index }}" data-fw-empty></div>
                    @else
                    <div class="col-12 col-md-6 col-lg-3 bs-fw-col" data-fw-col="{{ $loop->index }}">{!! \App\Support\FooterWidgets::open() !!}
                        {{-- «سرعت و عملکرد ‹ Cache Widgets» (App\Support\WidgetCache) --}}
                        {{-- تگ عنوان = «عمومی ‹ برچسب‌های سئو و عنوان ‹ عنوان ابزارک‌های فوتر» (در کلید کش هم) --}}
                        {!! \App\Support\WidgetCache::render('footer-col:' . $column['zone']->name . ':' . $bsFwTitleTag, $column['widgets'], fn () => view('widgets.list', ['widgets' => $column['widgets'], 'pbcTitleTag' => $bsFwTitleTag])->render()) !!}
                    {!! \App\Support\FooterWidgets::close() !!}</div>
                    @endif
                @empty
                    <div class="col-12 text-center bs-fmuted">
                        محتوای فوتر از /admin/widgets قابل تنظیم است.
                    </div>
                @endforelse
            </div>
            {{-- «سرعت و عملکرد ‹ ابزارک های پاورقی»: ساخت محتوای template ستون‌ها --}}
            @if($bsFwHasAny && \App\Support\FooterWidgets::delayEnabled())
                @include('frontend.partials._footer_widgets_assets')
            @endif
        </div>
