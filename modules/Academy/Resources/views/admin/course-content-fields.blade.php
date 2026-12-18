@php($bag = 'course')
@include('academy::admin.field', ['name' => 'excerpt', 'label' => 'خلاصه', 'value' => $course->excerpt, 'type' => 'richtext', 'rows' => 2])
@include('academy::admin.field', ['name' => 'body', 'label' => 'توضیحات دوره', 'value' => $course->body, 'type' => 'richtext'])
@include('academy::admin.field', [
    'name' => 'featured_image_file', 'label' => 'تصویر شاخص', 'value' => null, 'type' => 'file',
    'accept' => 'image/jpeg,image/png,image/webp,image/gif',
    'preview' => \Modules\Academy\Support\CourseSeo::imageUrl($course->featured_image),
])
@include('academy::admin.field', [
    'name' => 'cover_file', 'label' => 'تصویر کاور', 'value' => null, 'type' => 'file',
    'accept' => 'image/jpeg,image/png,image/webp,image/gif',
    'preview' => \Modules\Academy\Support\CourseSeo::imageUrl($course->cover),
])
@include('academy::admin.media-fields', ['prefix' => 'intro', 'sourceLabel' => 'منبع ویدیوی معرفی', 'urlLabel' => 'لینک ویدیوی معرفی', 'media' => $course->intro_video])
