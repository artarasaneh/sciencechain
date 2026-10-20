@extends('frontend.layouts.app')

@section('title', $category->name . ' | ' . bs_site_title())

@section('page-content')
{{-- یکسان‌سازی ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: ساخت کامل taxonomy پروژه‌ها) — عیناً الگوی
     frontend/category/show.blade.php (وبلاگ): از همان بدنه‌ی مشترک استفاده می‌کند —
     frontend/partials/_project_archive_listing.blade.php. --}}
@include('frontend.partials._project_archive_listing', [
    'projects' => $projects,
    'bsPjArchiveTbTitle' => $category->name,
    'bsPjArchiveTbCrumbs' => [['خانه', url('/')], [\App\Support\ProjectArchiveSettings::archiveTitle(), route('projects.index')], [$category->name, null]],
    'bsPjArchiveDesc' => (string) $category->description,
])
@endsection
