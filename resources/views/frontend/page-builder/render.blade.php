@extends('frontend.layouts.app')

@section('title', $page->meta_title ?: $page->title)
@section('meta_description', $page->meta_description ?? '')

@section('page-content')
<div class="page-builder-render">
    @foreach($page->sections as $section)
        @php
            $settings = $section->settings ?? [];
            $style = implode('; ', array_filter([
                isset($settings['backgroundColor']) ? "background-color: {$settings['backgroundColor']}" : '',
                isset($settings['paddingTop'])      ? "padding-top: {$settings['paddingTop']}"           : '',
                isset($settings['paddingBottom'])   ? "padding-bottom: {$settings['paddingBottom']}"     : '',
            ]));
        @endphp
        <section style="{{ $style }}" class="pb-section">
            <div class="container mx-auto px-4">
                @foreach($section->elements as $element)
                    @include('frontend.page-builder.elements.' . $element->type, ['element' => $element])
                @endforeach
            </div>
        </section>
    @endforeach
</div>
@endsection
