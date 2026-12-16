{{--
    «قالب تک‌محصول (آرت‌منتور)» — ۲۰۲۶-۱۲-۰۸. هم‌ارز single-post.blade.php برای صفحه‌ی محصول: همه‌ی کانتینرها با
    $loopRecord = محصول جاری رندر می‌شوند تا ویجت‌های محصول (تصاویر، قیمت، افزودن به سبد، زبانه‌ها، ...) و ویجت‌های
    پویا (عنوان/توضیح کوتاه/«محصولات مرتبط») مقدار واقعی همین محصول را نشان دهند.

    مصرف: Modules\Shop\Http\Controllers\Front\ShopController::show() (تنظیم: App\Support\ShopTemplateSettings)
    و کانواس ویرایشگر (PageBuilderController::canvasFrame با محصول پیش‌نمایش و $pbCanvasFrame) ⇒ کانواس همین صفحه است.

    لایوت همان صفحه‌ی پیش‌فرض محصول (frontend.layouts.theme) تا سربرگ/سئو/اسکیمای Product یکسان بمانند: canonical،
    گره Product، BreadcrumbList و meta description از composer «ShopServiceProvider::registerCanonicalUrls» می‌آیند
    که روی همین view هم بسته شده است.
--}}
@include('artmentor::partials._render_functions')

@php
$pbCanvasFrame = !empty($pbCanvasFrame);
$allContainers = $page->config['containers'] ?? [];
\Modules\ArtMentor\Support\ProductTemplate::prepare($product);
$pbLoopRecord  = ['source' => 'products', 'model' => $product];
$pbPageCss     = \Modules\ArtMentor\Support\PageRenderer::css($allContainers);
\App\Support\SeoContext::set('product', \Modules\Shop\Support\ProductSeo::context($product));
@endphp

@extends('frontend.layouts.theme')

@section('title', \Modules\Shop\Support\ProductSeo::title($product) . ' | ' . bs_site_title())

@push('styles')
  @php(\App\Support\BuilderRuntime::markPageRuntime())
  @include('artmentor::partials._runtime_head')
  <style>
    .site__body { padding: 0 !important; }
    @unless($pbCanvasFrame){!! $pbPageCss['responsive'] !!}@endunless
    @unless($pbCanvasFrame){!! $pbPageCss['custom'] !!}@endunless
  </style>
  @if($pbCanvasFrame)
    <style id="pb-canvas-responsive-css"></style>
    <style id="pb-canvas-custom-css"></style>
    @include('artmentor::partials._canvas_frame_head')
  @endif
@endpush

@section('content')
  @if($pbCanvasFrame)
    <template id="pb-canvas-anchor"></template>
  @else
    @foreach($allContainers as $container)
      {!! \Modules\ArtMentor\Support\PageRenderer::section($container, $pbLoopRecord) !!}
    @endforeach
  @endif
@endsection

@push('scripts')
  @include('artmentor::partials._runtime_scripts')
  @if($pbCanvasFrame)
    @include('artmentor::partials._canvas_frame_scripts')
  @endif
@endpush
