@extends('frontend.layouts.app')

@section('title', \App\Support\ProjectArchiveSettings::archiveTitle() . ' | ' . bs_site_title())

@section('page-content')
@include('frontend.partials._project_archive_listing', [
    'projects' => $projects,
    'bsPjArchiveUseTitleType' => true,
])
@endsection
