@include('artmentor::partials._render_functions')

@php
$allContainers = $page->config['containers'] ?? [];
// ۲۰۲۶-۱۲-۰۸ — مسیر رندر واحد: همین کلاس کانواس ویرایشگر (iframe) را هم رندر می‌کند،
// پس HTML/CSS هر بخش در ویرایشگر و سایت یکی است. ترتیب/منطق دقیقاً همان قبلی است
// (توضیح هر مرحله داخل خودِ Modules\ArtMentor\Support\PageRenderer).
$pbLoopRecord = \Modules\ArtMentor\Support\PageRenderer::boot($page);
$pbPageCss    = \Modules\ArtMentor\Support\PageRenderer::css($allContainers);
$responsiveCss = $pbPageCss['responsive'];
$customCss     = $pbPageCss['custom'];
// کانواس ویرایشگر (PageBuilderController::canvasFrame): همین صفحه با همین layout/CSS/JS،
// اما بخش‌ها را ویرایشگر از مسیر canvasRender (همین PageRenderer) تزریق می‌کند.
$pbCanvasFrame = !empty($pbCanvasFrame);
@endphp

@extends('frontend.layouts.app')

{{-- ۲۰۲۶-۱۱-۰۹: قبلاً فقط $page->title (بدون «عنوان سئو» و نام سایت) — منبع واحد: App\Support\PageSeo --}}
@section('title', \App\Support\PageSeo::title($page))

@push('styles')
  {{-- runtime مشترک (CSS پایه + viewport) — partials/_runtime_head؛ این صفحه خودش runtime رو داره، پس
       BuilderRuntime به محتوای آرت‌منتوری بقیه‌ی صفحه (الگوها/سربرگ/پاورقی) دوباره runtime نمی‌ده. --}}
  @php(\App\Support\BuilderRuntime::markPageRuntime())
  @include('artmentor::partials._runtime_head')
  <style>
    .site__body { padding: 0 !important; }
    /* RESPONSIVE WIDTH/PADDING/MARGIN OVERRIDES */
    @unless($pbCanvasFrame){!! $responsiveCss !!}@endunless
    /* HOVER + CUSTOM CSS */
    @unless($pbCanvasFrame){!! $customCss !!}@endunless
  </style>
  @if($pbCanvasFrame)
    {{-- همان جای <style> بالا در cascade؛ محتوا را کانواس با هر رندر جایگزین می‌کند --}}
    <style id="pb-canvas-responsive-css"></style>
    <style id="pb-canvas-custom-css"></style>
    @include('artmentor::partials._canvas_frame_head')
  @endif
@endpush

@section('page-content')
  @if($pbCanvasFrame && (!empty($pbCanvasFooter) || !empty($pbCanvasHeader)))
    {{-- کانواس پاورقی‌ساز/سربرگ‌ساز: نشانگر داخل خودِ پاورقی/سربرگ قالب است
         (frontend/partials/_footer.blade.php، components/theme/header.blade.php) --}}
  @elseif($pbCanvasFrame && isset($pbCanvasLoopHtml))
    {{-- کانواس «الگوی آیتم حلقه»: بخش سایتی که شبکه‌ی میزبان الگو در آن است؛ نشانگر داخل خانه‌ی اول
         (Modules\ArtMentor\Support\LoopItemCanvas) --}}
    {!! $pbCanvasLoopHtml !!}
  @elseif($pbCanvasFrame)
    {{-- نشانگر جای بخش‌ها؛ اسکریپت کانواس پدرش را برمی‌دارد و خودش را حذف می‌کند تا
         ساختار DOM دقیقاً مثل سایت بماند (هیچ wrapper اضافه‌ای دور بخش‌ها نیست). --}}
    <template id="pb-canvas-anchor"></template>
  @else
    @foreach($allContainers as $container)
      {!! \Modules\ArtMentor\Support\PageRenderer::section($container, $pbLoopRecord) !!}
    @endforeach
  @endif
  {{-- ماژول سئو ‹ «اسکیما»: سؤالات متداول قابل‌مشاهده (اگر برای این برگه تعریف شده) --}}
  @if(($pbSeoFaq = (string) \App\Support\SeoExtension::get()?->faqHtml($page)) !== '')
    {{-- جعبه‌ای (۲۰۲۶-۱۱-۱۴): در چیدمان «تمام‌عرض» قالب، .container تمام‌عرض می‌شد ⇒ عرض ثابت مثل کانتینر «جعبه‌ای» آرت‌منتور (۱۱۴۰) --}}
    <div class="pb-seo-faq-wrap" style="max-width:1140px;margin:0 auto;padding:24px 15px 60px;box-sizing:content-box">{!! $pbSeoFaq !!}</div>
  @endif
@endsection

@push('scripts')
  @include('artmentor::partials._runtime_scripts')
  @if($pbCanvasFrame)
    @include('artmentor::partials._canvas_frame_scripts')
  @endif
@endpush
