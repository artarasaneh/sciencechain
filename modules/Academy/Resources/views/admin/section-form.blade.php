@php($bag = $section->exists ? 'section-'.$section->id : 'section-new')
<form method="POST" class="space-y-3"
      action="{{ $section->exists ? route($editorRoutes.'sections.update', [$course, $section]) : route($editorRoutes.'sections.store', $course) }}">
    @csrf
    @if($section->exists)
        @method('PATCH')
    @endif
    @include('academy::admin.field', ['name' => 'title', 'label' => 'عنوان فصل', 'value' => $section->title, 'required' => true])
    @include('academy::admin.field', ['name' => 'body', 'label' => 'توضیحات فصل', 'value' => $section->body, 'type' => 'richtext'])
    @include('academy::admin.field', ['name' => 'sort', 'label' => 'ترتیب فصل', 'value' => $section->sort ?? $nextSectionSort, 'type' => 'number', 'min' => 0, 'required' => true])
    @include('academy::admin.field', ['name' => 'is_published', 'label' => 'نمایش فصل', 'value' => (int) ($section->is_published ?? true), 'options' => [1 => 'نمایان', 0 => 'پنهان']])
    <button class="{{ ($instructorMode ?? false) ? 'btn btn-primary btn-sm' : 'rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700' }}">
        {{ $section->exists ? 'ذخیرهٔ فصل' : 'افزودن فصل' }}
    </button>
</form>
