{{--
    «قالب تک‌نوشته (آرت‌منتور)» — ۲۰۲۶-۱۱-۰۸. هم‌ارز render.blade.php، با یک تفاوت: همه‌ی کانتینرها با
    $loopRecord = نوشته‌ی جاری رندر می‌شوند تا ویجت‌های پویا (عنوان/تاریخ شمسی/زمان مطالعه/دسته/تصویر/
    «محتوای نوشته»/«نوشته‌ها ‹ مرتبط با نوشته‌ی جاری») مقدار واقعی همین نوشته را نشان دهند.
    مصرف: App\Http\Controllers\Front\PostController::show() (تنظیم: BlogSingleSettings::templatePageId())
--}}
@include('artmentor::partials._render_functions')

@php
$allContainers = $page->config['containers'] ?? [];
$loopTemplateContainers = pbCollectLoopTemplateContainers($allContainers);
$cssSourceContainers    = array_merge($allContainers, $loopTemplateContainers);
$responsiveCss = pbBuildResponsiveCss($cssSourceContainers);
$customCss     = pbBuildCustomCss($cssSourceContainers);
$pbLoopRecord  = ['source' => 'posts', 'model' => $post];
@endphp

@extends('frontend.layouts.app')

@section('title', ($post->meta_title ?: $post->title) . ' | ' . bs_site_title())

@push('styles')
  @php(\App\Support\BuilderRuntime::markPageRuntime())
  @include('artmentor::partials._runtime_head')
  <style>
    .site__body { padding: 0 !important; }
    {!! $responsiveCss !!}
    {!! $customCss !!}
  </style>
@endpush

@section('page-content')
  @foreach($allContainers as $container)
    {!! renderContainer($container, 0, [], null, $pbLoopRecord) !!}
  @endforeach
  {{-- ماژول سئو ‹ «اسکیما»: سؤالات متداول قابل‌مشاهده‌ی این نوشته (اگر تعریف شده) --}}
  @if(($pbSeoFaq = (string) \App\Support\SeoExtension::get()?->faqHtml($post)) !== '')
    {{-- جعبه‌ای (۲۰۲۶-۱۱-۱۴): در چیدمان «تمام‌عرض» قالب، .container تمام‌عرض می‌شد ⇒ عرض ثابت مثل کانتینر «جعبه‌ای» آرت‌منتور (۱۱۴۰) --}}
    <div class="pb-seo-faq-wrap" style="max-width:1140px;margin:0 auto;padding:24px 15px 60px;box-sizing:content-box">{!! $pbSeoFaq !!}</div>
  @endif
@endsection

@push('scripts')
  @include('artmentor::partials._runtime_scripts')
@endpush
