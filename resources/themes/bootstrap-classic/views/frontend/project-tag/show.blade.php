@extends('frontend.layouts.app')

@section('title', 'برچسب: ' . $tag->name . ' | ' . bs_site_title())

@section('page-content')
{{-- یکسان‌سازی ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: ساخت کامل taxonomy پروژه‌ها) — عیناً الگوی
     frontend/tag/show.blade.php (وبلاگ): از همان بدنه‌ی مشترک استفاده می‌کند —
     frontend/partials/_project_archive_listing.blade.php. نشان رنگی تگ (h1) با
     $bsPjArchiveH1Html حفظ شد، نه متن ساده. --}}
@include('frontend.partials._project_archive_listing', [
    'projects' => $projects,
    'bsPjArchiveTbTitle' => '#' . $tag->name,
    'bsPjArchiveTbCrumbs' => [['خانه', url('/')], [\App\Support\ProjectArchiveSettings::archiveTitle(), route('projects.index')], ['برچسب: ' . $tag->name, null]],
    'bsPjArchiveH1Html' => '<span class="badge" style="background:' . e($tag->color ?? '#6c757d') . ';">#' . e($tag->name) . '</span>',
    'bsPjArchiveDesc' => (string) $tag->description,
])
@endsection
