@php
    $course ??= new \Modules\Academy\Models\Course([
        'title' => $product->title,
        'slug' => $product->slug,
        'excerpt' => $product->short_description,
    ]);
    if ($course->exists) {
        $course->loadMissing(['sections', 'lessons']);
        $lessonsBySection = $course->lessons->groupBy('section_id');
        $sectionOptions = ['' => 'بدون فصل'] + $course->sections->pluck('title', 'id')->all();
        $nextSectionSort = min(2147483647, (int) $course->sections->max('sort') + 1);
        $nextLessonSort = min(2147483647, (int) $course->lessons->max('sort') + 1);
    }
    $focus = session('academy_focus');
@endphp

<section id="academy-course" class="mt-6 space-y-4 rounded-xl border border-gray-200 bg-white p-5"
         aria-labelledby="academy-course-title">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="academy-course-title" class="text-base font-semibold">دورهٔ آموزشی</h2>
        @if($course->exists && $course->isPublished())
            <a href="{{ route('academy.course', $course->slug) }}" class="text-sm text-blue-700">مشاهدهٔ صفحهٔ دوره</a>
        @endif
    </div>

    @include('academy::admin.course-form')

    @if($course->exists)
        <div class="space-y-3 border-t border-gray-200 pt-4">
            <h3 class="font-semibold">فصل‌ها و جلسه‌ها</h3>

            <details class="rounded-lg border border-gray-200" @if($errors->getBag('section-new')->isNotEmpty()) open @endif>
                <summary class="cursor-pointer p-3 text-sm text-blue-700">افزودن فصل</summary>
                <div class="border-t border-gray-200 p-4">
                    @include('academy::admin.section-form', ['section' => new \Modules\Academy\Models\CourseSection()])
                </div>
            </details>
            <details class="rounded-lg border border-gray-200" @if($errors->getBag('lesson-new')->isNotEmpty()) open @endif>
                <summary class="cursor-pointer p-3 text-sm text-blue-700">افزودن جلسه</summary>
                <div class="border-t border-gray-200 p-4">
                    @include('academy::admin.lesson-form', ['lesson' => new \Modules\Academy\Models\CourseLesson()])
                </div>
            </details>

            @foreach($course->sections as $section)
                @php
                    $items = $lessonsBySection->get($section->id, collect());
                    $sectionId = 'section-'.$section->id;
                    $showSection = $focus === $sectionId || $errors->getBag($sectionId)->isNotEmpty()
                        || $items->contains(fn ($item) => $focus === 'lesson-'.$item->id || $errors->getBag('lesson-'.$item->id)->isNotEmpty());
                @endphp
                <details id="{{ $sectionId }}" name="academy-sections" class="rounded-lg border border-gray-200" @if($showSection) open @endif>
                    <summary class="cursor-pointer bg-gray-50 p-3 text-sm font-medium">
                        {{ $section->title }}
                        <span class="ms-2 font-normal text-gray-600">{{ $items->count() }} جلسه @if(! $section->is_published) · پنهان @endif</span>
                    </summary>
                    <div class="space-y-3 p-4">
                        @include('academy::admin.section-form')
                        @foreach($items as $lesson)
                            @include('academy::admin.lesson-row')
                        @endforeach
                    </div>
                </details>
            @endforeach

            @if($lessonsBySection->has(''))
                <div class="space-y-2">
                    <h4 class="text-sm font-medium">جلسه‌های بدون فصل</h4>
                    @foreach($lessonsBySection->get('') as $lesson)
                        @include('academy::admin.lesson-row')
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</section>
