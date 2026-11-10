{{--
    «قالب بایگانی دسته (آرت‌منتور)» — ۲۰۲۶-۱۱-۱۰. هم‌ارز single-post.blade.php، با $loopRecord = دسته‌ی جاری
    (source «post-categories»): «عنوان» پویا = نام دسته، «محتوای نوشته» = توضیحات HTML دسته، «نوشته‌ها» با
    «نوشته‌های دسته‌ی جاری» = نوشته‌های همین دسته (صفحه‌بندی با ?page مثل قالب تم، تا canonical/prev/next درست بماند).
    مصرف: App\Http\Controllers\Front\CategoryController::show() (تنظیم: BlogArchiveSettings::templatePageId())
--}}
@include('artmentor::partials._render_functions')

@php
$allContainers = $page->config['containers'] ?? [];
$loopTemplateContainers = pbCollectLoopTemplateContainers($allContainers);
$cssSourceContainers    = array_merge($allContainers, $loopTemplateContainers);
$responsiveCss = pbBuildResponsiveCss($cssSourceContainers);
$customCss     = pbBuildCustomCss($cssSourceContainers);
$pbLoopRecord  = ['source' => 'post-categories', 'model' => $category];
@endphp

@extends('frontend.layouts.app')

@section('title', ($category->meta_title ?: $category->name) . ' | ' . bs_site_title())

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
@endsection

@push('scripts')
  @include('artmentor::partials._runtime_scripts')
@endpush
