<form method="POST" class="space-y-4"
      action="{{ $course->exists ? route('admin.academy.courses.update', $course) : route('admin.academy.products.course.store', $product) }}">
    @csrf
    @if($course->exists)
        @method('PATCH')
    @endif
    @include('academy::admin.field', ['bag' => 'course', 'name' => 'title', 'label' => 'عنوان دوره', 'value' => $course->title, 'required' => true])
    @include('academy::admin.field', ['bag' => 'course', 'name' => 'slug', 'label' => 'نامک دوره', 'value' => $course->slug, 'dir' => 'ltr', 'required' => true])
    @include('academy::admin.field', ['bag' => 'course', 'name' => 'excerpt', 'label' => 'خلاصه', 'value' => $course->excerpt, 'type' => 'textarea', 'rows' => 2])
    @include('academy::admin.field', ['bag' => 'course', 'name' => 'body', 'label' => 'توضیحات دوره', 'value' => $course->body, 'type' => 'textarea'])
    @include('academy::admin.field', ['bag' => 'course', 'name' => 'access_days', 'label' => 'مدت دسترسی (روز، خالی = نامحدود)', 'value' => $course->access_days, 'type' => 'number', 'min' => 1])
    @if(! $course->exists || $course->product_id !== null)
        @include('academy::admin.field', ['bag' => 'course', 'name' => 'is_free', 'label' => 'نوع ثبت‌نام', 'value' => (int) $course->is_free, 'options' => [0 => 'خرید با قیمت محصول', 1 => 'رایگان']])
    @else
        <input type="hidden" name="is_free" value="{{ (int) $course->is_free }}">
    @endif
    @include('academy::admin.field', ['bag' => 'course', 'name' => 'status', 'label' => 'وضعیت دوره', 'value' => $course->status ?? 'draft', 'options' => ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'archived' => 'بایگانی']])
    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
        {{ $course->exists ? 'ذخیرهٔ دوره' : 'ساخت دوره' }}
    </button>
</form>
