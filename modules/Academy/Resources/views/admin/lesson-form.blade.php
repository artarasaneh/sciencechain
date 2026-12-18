@php($bag = $lesson->exists ? 'lesson-'.$lesson->id : 'lesson-new')
<form method="POST" enctype="multipart/form-data" class="space-y-3"
      action="{{ $lesson->exists ? route($editorRoutes.'lessons.update', [$course, $lesson]) : route($editorRoutes.'lessons.store', $course) }}">
    @csrf
    @if($lesson->exists)
        @method('PATCH')
    @endif
    @include('academy::admin.field', ['name' => 'title', 'label' => 'عنوان جلسه', 'value' => $lesson->title, 'required' => true])
    @include('academy::admin.field', ['name' => 'section_id', 'label' => 'فصل', 'value' => $lesson->section_id, 'options' => $sectionOptions])
    @include('academy::admin.field', ['name' => 'type', 'label' => 'نوع جلسه', 'value' => $lesson->type ?? 'video', 'options' => ['video' => 'ویدیو', 'text' => 'متن', 'file' => 'فایل']])
    @include('academy::admin.media-fields', ['prefix' => 'media', 'sourceLabel' => 'منبع ویدیو یا فایل جلسه', 'urlLabel' => 'لینک ویدیو یا فایل جلسه', 'media' => $lesson->media])
    @include('academy::admin.field', [
        'name' => 'body', 'label' => 'توضیحات جلسه', 'type' => 'richtext',
        'value' => \Modules\Academy\Support\EditorHtml::lessonInput($lesson->body, (bool) $lesson->body_is_html),
    ])
    @include('academy::admin.field', ['name' => 'sort', 'label' => 'ترتیب جلسه', 'value' => $lesson->sort ?? $nextLessonSort, 'type' => 'number', 'min' => 0, 'required' => true])
    @include('academy::admin.field', ['name' => 'is_preview', 'label' => 'دسترسی', 'value' => (int) $lesson->is_preview, 'options' => [0 => 'فقط ثبت‌نام‌شده‌ها', 1 => 'پیش‌نمایش عمومی']])
    @include('academy::admin.field', ['name' => 'status', 'label' => 'وضعیت جلسه', 'value' => $lesson->status ?? 'draft', 'options' => ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده']])
    <button class="{{ ($instructorMode ?? false) ? 'btn btn-primary btn-sm' : 'rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700' }}">
        {{ $lesson->exists ? 'ذخیرهٔ جلسه' : 'افزودن جلسه' }}
    </button>
</form>
