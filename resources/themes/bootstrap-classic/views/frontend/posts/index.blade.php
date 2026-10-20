@extends('frontend.layouts.app')

@section('title', 'وبلاگ | ' . bs_site_title())

@section('page-content')
@php
    // توضیح دسته‌ی فیلترشده‌ی بایگانی (/blog?category={id}) — app/Support/BlogArchiveSettings.php
    $bsBlogCatDesc = \App\Support\BlogArchiveSettings::categoryDescription();
@endphp
@include('frontend.partials._blog_archive_listing', [
    'posts' => $posts,
    'bsBlogArchiveTbTitle' => 'وبلاگ',
    'bsBlogArchiveTbCrumbs' => [['خانه', url('/')], ['وبلاگ', null]],
    'bsBlogArchiveUseTitleType' => true,
    'bsBlogArchiveDesc' => $bsBlogCatDesc,
])
@endsection
