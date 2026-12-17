@php($lessonAnchor = 'lesson-'.$lesson->id)
<details id="{{ $lessonAnchor }}" name="academy-lessons-{{ $lesson->section_id ?? 'loose' }}" class="rounded-lg border border-gray-200"
         @if($focus === $lessonAnchor || $errors->getBag($lessonAnchor)->isNotEmpty()) open @endif>
    <summary class="cursor-pointer p-3 text-sm">
        {{ $lesson->title }}
        @if($lesson->status !== 'published')
            <span class="ms-2 text-xs text-gray-600">پیش‌نویس</span>
        @endif
    </summary>
    <div class="border-t border-gray-200 p-4">
        @include('academy::admin.lesson-form')
    </div>
</details>
