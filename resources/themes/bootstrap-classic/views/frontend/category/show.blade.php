@extends('frontend.layouts.app')

@section('title', $category->name . ' | ' . bs_site_title())

@section('page-content')
{{-- ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر، یکسان‌سازی): این صفحه قبلاً کاملاً جدا/دستی‌نویس بود و هیچ تنظیم «وبلاگ ‹
     تنظیمات بایگانی» (الگو/نوارکناری/چکیده/توضیحات‌بعدی) را نمی‌خواند. حالا با /blog و /tag/{slug} از همان
     بدنه‌ی مشترک استفاده می‌کند — frontend/partials/_blog_archive_listing.blade.php. --}}
@include('frontend.partials._blog_archive_listing', [
    'posts' => $posts,
    'bsBlogArchiveTbTitle' => $category->name,
    'bsBlogArchiveTbCrumbs' => [['خانه', url('/')], ['وبلاگ', route('blog.index')], [$category->name, null]],
    'bsBlogArchiveDesc' => (string) $category->description,
])
@endsection
