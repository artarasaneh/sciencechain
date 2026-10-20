@extends('frontend.layouts.app')

@section('title', 'برچسب: ' . $tag->name . ' | ' . bs_site_title())

@section('page-content')
{{-- ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر، یکسان‌سازی): این صفحه قبلاً کاملاً جدا/دستی‌نویس بود و هیچ تنظیم «وبلاگ ‹
     تنظیمات بایگانی» (الگو/نوارکناری/چکیده/توضیحات‌بعدی) را نمی‌خواند. حالا با /blog و /{دسته‌بندی}/{slug} از
     همان بدنه‌ی مشترک استفاده می‌کند — frontend/partials/_blog_archive_listing.blade.php.
     نشان رنگی تگ (h1) با $bsBlogArchiveH1Html حفظ شد، نه متن ساده. --}}
@include('frontend.partials._blog_archive_listing', [
    'posts' => $posts,
    'bsBlogArchiveTbTitle' => '#' . $tag->name,
    'bsBlogArchiveTbCrumbs' => [['خانه', url('/')], ['وبلاگ', route('blog.index')], ['برچسب: ' . $tag->name, null]],
    'bsBlogArchiveH1Html' => '<span class="badge" style="background:' . e($tag->color ?? '#6c757d') . ';">#' . e($tag->name) . '</span>',
    'bsBlogArchiveDesc' => (string) $tag->description,
])
@endsection
