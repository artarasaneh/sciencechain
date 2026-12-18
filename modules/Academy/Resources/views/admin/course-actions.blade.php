@php
    $menuId = 'academy-course-actions-'.$course->id;
    $unpublish = $course->status === \Modules\Academy\Models\Course::STATUS_PUBLISHED;
    $itemClass = 'flex w-full items-center gap-2 whitespace-nowrap rounded px-3 py-2 text-start hover:bg-gray-50 focus-visible:outline focus-visible:outline-blue-600';
@endphp
<button type="button" popovertarget="{{ $menuId }}" aria-label="اقدامات {{ $course->title }}"
        class="inline-flex h-9 w-9 items-center justify-center rounded hover:bg-gray-100 focus-visible:outline focus-visible:outline-blue-600">
    <i class="mdi mdi-dots-vertical text-xl" aria-hidden="true"></i>
</button>
<div popover id="{{ $menuId }}" dir="rtl" aria-label="اقدامات {{ $course->title }}"
     class="academy-course-actions rounded-lg border border-gray-200 bg-white p-2 text-sm font-medium text-gray-800 shadow-lg">
    <form method="POST" action="{{ route('admin.academy.courses.publication', $course) }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="published" value="{{ $unpublish ? '0' : '1' }}">
        <button type="submit" class="{{ $itemClass }} {{ $unpublish ? 'text-red-600' : 'text-green-700' }}">
            <i class="mdi {{ $unpublish ? 'mdi-close' : 'mdi-check' }} text-lg" aria-hidden="true"></i>
            {{ $unpublish ? 'عدم انتشار' : 'انتشار' }}
        </button>
    </form>
    @foreach([
        ['admin.academy.courses.compose', [$course, 'announcement'], 'mdi-bell', 'ارسال اعلان'],
        ['admin.academy.courses.students', $course, 'mdi-account-group', 'دانش‌آموزان'],
        ['admin.academy.courses.statistics', $course, 'mdi-chart-pie', 'آمار'],
        ['admin.academy.courses.compose', [$course, 'email'], 'mdi-message', 'ارسال پیام'],
        ['admin.academy.courses.edit', $course, 'mdi-pencil', 'ویرایش'],
    ] as [$destination, $parameters, $icon, $label])
        <a href="{{ route($destination, $parameters) }}" class="{{ $itemClass }}">
            <i class="mdi {{ $icon }} text-lg" aria-hidden="true"></i>{{ $label }}
        </a>
    @endforeach
    <form method="POST" action="{{ route('admin.academy.courses.destroy', $course) }}" data-confirm-course-delete>
        @csrf
        @method('DELETE')
        <button type="submit" class="{{ $itemClass }}"><i class="mdi mdi-close text-lg" aria-hidden="true"></i>حذف</button>
    </form>
</div>
