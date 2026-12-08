{{-- صفحه‌ی پخش یک جلسه (Http/Controllers/Front/LearnController::show). ایندکس نمی‌شود. آدرس فایل همان لحظه امضا شده
     (Support/LessonMediaUrl)؛ فایلی که مرورگر پخش نمی‌کند (مثل wmv داده‌ی قدیمی) لینک دانلود می‌گیرد. اسکریپت پایین
     فقط جای پخش را برای «ادامه از همان‌جا» ذخیره می‌کند و از همان‌جا شروع می‌کند. --}}
@extends('frontend.layouts.app')

@section('title', $lesson->title . ' | ' . $course->title . ' | ' . bs_site_title())

@section('page-content')
@php
    $acEnrolled = $enrollment !== null;
    $acDone = in_array($lesson->id, $completed, true);
@endphp
<div class="container py-4 ac-learn">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="{{ route('academy.catalog') }}" class="text-decoration-none">{{ app(\Modules\Academy\Support\AcademySettings::class)->catalogTitle() }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('academy.course', $course->slug) }}" class="text-decoration-none">{{ $course->title }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $lesson->title }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <h1 class="h5 mb-3">{{ $lesson->title }}</h1>

            @if($mediaUrl && $playable)
                <video id="acPlayer" class="w-100 rounded bg-black mb-3" controls preload="metadata" playsinline controlsList="nodownload"
                       src="{{ $mediaUrl }}" data-position="{{ (int) $position }}"
                       @if($acEnrolled) data-save-url="{{ route('academy.lesson.position', [$course->slug, $lesson->id]) }}" @endif></video>
            @elseif($mediaUrl)
                <div class="alert alert-light border mb-3">
                    <p class="mb-2">این فایل در مرورگر پخش نمی‌شود؛ دانلودش کنید.</p>
                    <a href="{{ $mediaUrl }}" class="btn btn-outline-primary btn-sm" rel="nofollow"><i class="fa-solid fa-download me-1" aria-hidden="true"></i>دانلود فایل جلسه</a>
                </div>
            @endif

            @if(trim(strip_tags((string) $lesson->body)) !== '')
                <div class="fs-6 lh-lg mb-3 ar-content">{!! \App\Support\ContentImages::optimize($lesson->body) !!}</div>
            @endif

            <div class="d-flex flex-wrap align-items-center gap-2 border-top pt-3">
                @if($previous)
                    <a href="{{ route('academy.learn', [$course->slug, $previous->id]) }}" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-right me-1" aria-hidden="true"></i>جلسه‌ی قبل</a>
                @endif
                <span class="flex-grow-1"></span>
                @if($acEnrolled)
                    @if($acDone)
                        <span class="badge text-bg-success"><i class="fa-solid fa-check me-1" aria-hidden="true"></i>تمام شده</span>
                        @if($next)
                            <a href="{{ route('academy.learn', [$course->slug, $next->id]) }}" class="btn btn-primary btn-sm">جلسه‌ی بعد<i class="fa-solid fa-arrow-left ms-1" aria-hidden="true"></i></a>
                        @endif
                    @else
                        <form method="POST" action="{{ route('academy.lesson.complete', [$course->slug, $lesson->id]) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">{{ $next ? 'تمام شد، جلسه‌ی بعد' : 'تمام شد' }}</button>
                        </form>
                    @endif
                @elseif($next && $next->is_preview)
                    <a href="{{ route('academy.learn', [$course->slug, $next->id]) }}" class="btn btn-outline-primary btn-sm">جلسه‌ی بعد<i class="fa-solid fa-arrow-left ms-1" aria-hidden="true"></i></a>
                @else
                    <a href="{{ route('academy.course', $course->slug) }}" class="btn btn-primary btn-sm">ثبت‌نام در دوره</a>
                @endif
            </div>
        </div>

        <aside class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <a href="{{ route('academy.course', $course->slug) }}" class="d-block fw-semibold text-decoration-none mb-2">{{ $course->title }}</a>
                    @if($acEnrolled)
                        <div class="d-flex justify-content-between small mb-1"><span>پیشرفت</span><span>{{ (int) $enrollment->progress_percent }}٪</span></div>
                        <div class="progress mb-3" role="progressbar" aria-label="پیشرفت" aria-valuenow="{{ (int) $enrollment->progress_percent }}" aria-valuemin="0" aria-valuemax="100" style="height:6px;">
                            <div class="progress-bar" style="width: {{ (int) $enrollment->progress_percent }}%"></div>
                        </div>
                    @endif
                    <div style="max-height:70vh;overflow-y:auto;">
                        @include('academy::front.partials.curriculum', ['course' => $course, 'outline' => $outline, 'enrolled' => $acEnrolled, 'completed' => $completed, 'current' => $lesson->id])
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
@if($mediaUrl && $playable)
<script>
(function () {
    var v = document.getElementById('acPlayer');
    if (!v) { return; }
    var start = parseInt(v.dataset.position || '0', 10);
    if (start > 5) {
        v.addEventListener('loadedmetadata', function () {
            if (start < v.duration - 5) { v.currentTime = start; }
        }, { once: true });
    }
    var url = v.dataset.saveUrl;
    if (!url) { return; }
    var token = document.querySelector('meta[name="csrf-token"]');
    var last = -1;
    var started = false; // تا پخش نشده، جای قبلی با صفر رونویسی نشود
    function save() {
        if (!started) { return; }
        var s = Math.floor(v.currentTime || 0);
        if (s === last) { return; }
        last = s;
        var body = new FormData();
        body.append('seconds', String(s));
        fetch(url, { method: 'POST', body: body, credentials: 'same-origin', keepalive: true,
            headers: { 'X-CSRF-TOKEN': token ? token.content : '', 'Accept': 'application/json' } }).catch(function () {});
    }
    var timer = null;
    v.addEventListener('play', function () { started = true; if (!timer) { timer = setInterval(save, 15000); } });
    v.addEventListener('pause', function () { clearInterval(timer); timer = null; save(); });
    window.addEventListener('pagehide', save);
})();
</script>
@endif
@endsection
