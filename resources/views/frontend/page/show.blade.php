@extends('frontend.layouts.app')

@section('page-content')
<div class="max-w-4xl mx-auto px-4 py-10">

    {{-- Breadcrumb --}}
    <nav class="text-xs text-gray-400 mb-6 flex items-center gap-1.5 flex-wrap">
        <a href="{{ route('home') }}" class="hover:text-blue-600">خانه</a>
        <span>/</span>
        <span class="text-gray-600">{{ $page->title }}</span>
    </nav>

    {{-- Page content --}}
    <article>
        <header class="mb-8 pb-6 border-b border-gray-100">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 leading-relaxed">
                {{ $page->title }}
            </h1>
            <p class="text-xs text-gray-400 mt-3">
                آخرین به‌روزرسانی: {{ $page->updated_at->format('Y/m/d') }}
            </p>
        </header>

        <div class="prose max-w-none text-gray-800">
            {!! $page->content !!}
        </div>
    </article>

</div>
@endsection
