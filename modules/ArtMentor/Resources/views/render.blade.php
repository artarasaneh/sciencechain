@include('artmentor::partials._render_functions')

@php
$allContainers = $page->config['containers'] ?? [];
// ادامه ۱۷۱ — کانتینرهای ریشه‌ی هر صفحه‌ی الگوی شبکه‌حلقه‌ی مرتبط هم به
// ورودی تولید CSS اضافه می‌شن (فقط برای CSS، نه رندر HTML مستقیم — پایین‌تر
// همچنان فقط $allContainers واقعی رندر می‌شه) تا override های ریسپانسیو/
// هاور تعریف‌شده داخل خودِ الگو هم در <style> این صفحه ظاهر بشن.
$loopTemplateContainers = pbCollectLoopTemplateContainers($allContainers);
$cssSourceContainers    = array_merge($allContainers, $loopTemplateContainers);
$responsiveCss = pbBuildResponsiveCss($cssSourceContainers);
$customCss     = pbBuildCustomCss($cssSourceContainers);

// ۲۰۲۶-۱۱-۱۶ — ویجت «دیدگاه‌ها» باید بداند روی کدام برگه است. renderContainer()
// یک تابع ساده است و $page را نمی‌بیند، پس از request()->attributes می‌رود.
request()->attributes->set('pb_current_page', $page);

// ۲۰۲۶-۱۱-۱۶ (دور دوم) — منبع پویای «برگه» تا فیلدهای تاریخ انتشار/به‌روزرسانی
// روی برگه هم کار کنند. دور اول این کار **نشد** چون نگرانی این بود که هر ویجتی
// با `dynamicSource` ست‌شده متن ثابتش خالی شود؛ قبل از این تغییر شمارش واقعی شد:
// روی ۶۱ برگه‌ی غیرقالبِ سایت، **صفر** ویجت `dynamicSource` غیرخالی دارد (دو مورد
// موجود روی خودِ «قالب بایگانی» است و عمدی). پس ریسک سنجیده و صفر بود، نه فرض.
$pbLoopRecord = ['source' => 'pages', 'model' => $page];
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
    {!! $responsiveCss !!}
    /* HOVER + CUSTOM CSS */
    {!! $customCss !!}
  </style>
@endpush

@section('page-content')
  @foreach($page->config['containers'] ?? [] as $container)
    {!! renderContainer($container, 0, [], null, $pbLoopRecord) !!}
  @endforeach
  {{-- ماژول سئو ‹ «اسکیما»: سؤالات متداول قابل‌مشاهده (اگر برای این برگه تعریف شده) --}}
  @if(($pbSeoFaq = (string) \App\Support\SeoExtension::get()?->faqHtml($page)) !== '')
    {{-- جعبه‌ای (۲۰۲۶-۱۱-۱۴): در چیدمان «تمام‌عرض» قالب، .container تمام‌عرض می‌شد ⇒ عرض ثابت مثل کانتینر «جعبه‌ای» آرت‌منتور (۱۱۴۰) --}}
    <div class="pb-seo-faq-wrap" style="max-width:1140px;margin:0 auto;padding:24px 15px 60px;box-sizing:content-box">{!! $pbSeoFaq !!}</div>
  @endif
@endsection

@push('scripts')
  @include('artmentor::partials._runtime_scripts')
@endpush
