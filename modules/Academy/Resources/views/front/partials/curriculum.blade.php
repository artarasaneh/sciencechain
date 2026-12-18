{{-- سرفصل دوره (صفحه‌ی دوره و کنار صفحه‌ی جلسه). ورودی‌ها: $course، $outline (Support/CourseOutline)،
     $enrolled (ثبت‌نام فعال دارد)، $completed (شناسه‌ی جلسه‌های تمام‌شده)، $current (شناسه‌ی جلسه‌ی جاری یا null).
     جلسه‌ای پیوند دارد که کاربر می‌تواند ببیند: با ثبت‌نام همه، بدون آن فقط پیش‌نمایش‌ها. --}}
@php
    $acCurrent = $current ?? null;
    $acIcons = [\Modules\Academy\Models\CourseLesson::TYPE_VIDEO => 'fa-circle-play', \Modules\Academy\Models\CourseLesson::TYPE_FILE => 'fa-file-arrow-down', \Modules\Academy\Models\CourseLesson::TYPE_TEXT => 'fa-file-lines'];
@endphp
<div class="ac-curriculum">
    @foreach($outline->groups() as $acGroup)
        <div class="mb-3">
            @if($acGroup['section'])
                <h3 class="h6 fw-bold mb-2">{{ $acGroup['section']->title }}</h3>
                @if($acGroup['section']->body)
                    <div class="ar-content mb-2">{!! \App\Support\ContentImages::optimize($acGroup['section']->body) !!}</div>
                @endif
            @endif
            <ul class="list-group">
                @foreach($acGroup['lessons'] as $acLesson)
                    @php
                        $acOpen = $enrolled || $acLesson->is_preview;
                        $acDone = in_array($acLesson->id, $completed, true);
                        $acIsCurrent = $acCurrent === $acLesson->id;
                    @endphp
                    <li class="list-group-item d-flex align-items-center gap-2 {{ $acIsCurrent ? 'active' : '' }}"@if($acIsCurrent) aria-current="step"@endif>
                        <i class="fa-solid {{ $acIcons[$acLesson->type] ?? 'fa-circle-play' }} {{ $acIsCurrent ? '' : 'text-secondary' }}" aria-hidden="true"></i>
                        @if($acOpen && ! $acIsCurrent)
                            <a href="{{ route('academy.learn', [$course->slug, $acLesson->id]) }}" class="flex-grow-1 text-decoration-none">{{ $acLesson->title }}</a>
                        @else
                            <span class="flex-grow-1">{{ $acLesson->title }}</span>
                        @endif
                        @if($acDone)
                            <i class="fa-solid fa-circle-check text-success" title="تمام شده" aria-label="تمام شده"></i>
                        @elseif(! $enrolled && $acLesson->is_preview)
                            <span class="badge text-bg-success">پیش‌نمایش</span>
                        @elseif(! $acOpen)
                            <i class="fa-solid fa-lock text-secondary" title="فقط برای ثبت‌نام‌شده‌ها" aria-label="قفل"></i>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
