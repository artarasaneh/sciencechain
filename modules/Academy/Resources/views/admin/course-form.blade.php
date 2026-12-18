<form method="POST" enctype="multipart/form-data" class="space-y-4"
      action="{{ $course->exists ? route($editorRoutes.'courses.update', $course) : route($editorRoutes.'courses.store') }}">
    @csrf
    @if($course->exists)
        @method('PATCH')
    @endif
    @if(! $instructorMode || ! $course->exists)
        @include('academy::admin.field', ['bag' => 'course', 'name' => 'title', 'label' => 'عنوان دوره', 'value' => $course->title, 'required' => true])
        @include('academy::admin.field', ['bag' => 'course', 'name' => 'slug', 'label' => 'نامک دوره', 'value' => $course->slug, 'dir' => 'ltr', 'required' => true])
    @endif
    @include('academy::admin.course-content-fields')
    @if(! $instructorMode || ! $course->exists)
        @include('academy::admin.field', ['bag' => 'course', 'name' => 'access_days', 'label' => 'مدت دسترسی (روز، خالی = نامحدود)', 'value' => $course->access_days, 'type' => 'number', 'min' => 1])
        @include('academy::admin.field', ['bag' => 'course', 'name' => 'is_free', 'label' => 'نوع ثبت‌نام', 'value' => (int) $course->is_free, 'options' => [0 => 'پولی', 1 => 'رایگان']])
        @include('academy::admin.field', ['bag' => 'course', 'name' => 'price', 'label' => \Modules\Academy\Support\CoursePrice::currency() === 'IRR' ? 'مبلغ دوره (ریال)' : 'مبلغ دوره (تومان)', 'value' => $course->price, 'type' => 'number', 'min' => 1])
        @include('academy::admin.field', ['bag' => 'course', 'name' => 'compare_price', 'label' => 'قیمت پیش از تخفیف', 'value' => $course->compare_price, 'type' => 'number', 'min' => 1])
        @include('academy::admin.field', ['bag' => 'course', 'name' => 'category_id', 'label' => 'دستهٔ دوره', 'value' => $course->category_id, 'options' => $categories])
        @unless($instructorMode)
            @include('academy::admin.field', ['bag' => 'course', 'name' => 'instructor_id', 'label' => 'مدرس دوره', 'value' => $course->instructor_id, 'options' => $instructors])
            @include('academy::admin.field', ['bag' => 'course', 'name' => 'status', 'label' => 'وضعیت دوره', 'value' => $course->status ?? 'draft', 'options' => ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'archived' => 'بایگانی']])
        @endunless
    @endif
    @if(! $instructorMode && module_active('seo') && view()->exists('seo::metabox'))
        @include('seo::metabox', ['model' => $course->exists ? $course : null, 'type' => 'course'])
    @endif
    <button class="{{ $instructorMode ? 'btn btn-primary btn-sm' : 'rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700' }}">
        {{ $course->exists ? 'ذخیرهٔ دوره' : ($instructorMode ? 'ساخت پیش‌نویس دوره' : 'ساخت دوره') }}
    </button>
</form>
