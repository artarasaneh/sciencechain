@extends('admin.layouts.app')

@php $isNew = ! $project->exists; @endphp
@section('title', $isNew ? 'پروژه‌ی جدید' : 'ویرایش پروژه')
@section('page-title', $isNew ? 'پروژه‌ی جدید' : 'ویرایش پروژه')

@section('content')
@if(session('success'))<div class="mb-4 p-3 bg-green-50 text-green-700 rounded-lg text-sm">{{ session('success') }}</div>@endif
@if($errors->any())<div class="mb-4 p-3 bg-red-50 text-red-700 rounded-lg text-sm">{{ $errors->first() }}</div>@endif
<form method="POST" enctype="multipart/form-data" action="{{ $isNew ? route('admin.projects.store') : route('admin.projects.update', $project) }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4 max-w-3xl">
    @csrf @unless($isNew) @method('PUT') @endunless
    <div><label class="block text-sm mb-1">عنوان</label><input name="title" value="{{ old('title', $project->title) }}" required class="w-full border rounded-lg px-3 py-2 text-sm"></div>
    <div><label class="block text-sm mb-1">نامک (اختیاری)</label><input name="slug" dir="ltr" value="{{ old('slug', $project->slug) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
    <div><label class="block text-sm mb-1">چکیده</label><textarea name="excerpt" rows="2" class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('excerpt', $project->excerpt) }}</textarea></div>
    <div><label class="block text-sm mb-1">توضیحات (HTML)</label><textarea name="content" rows="10" class="w-full border rounded-lg px-3 py-2 text-sm">{{ old('content', $project->content) }}</textarea></div>
    <div>
        <label class="block text-sm mb-1">تصویر شاخص</label>
        @if($project->featured_image)<img src="{{ asset('storage/' . $project->featured_image) }}" class="h-24 rounded mb-2" alt="">@endif
        <input type="file" name="featured_image" accept="image/*" class="text-sm">
    </div>
    <div class="grid grid-cols-3 gap-4">
        <div><label class="block text-sm mb-1">وضعیت</label><select name="status" class="w-full border rounded-lg px-3 py-2 text-sm"><option value="published" @selected(old('status', $project->status) === 'published')>منتشرشده</option><option value="draft" @selected(old('status', $project->status) === 'draft')>پیش‌نویس</option></select></div>
        <div><label class="block text-sm mb-1">تاریخ انتشار</label><input type="datetime-local" name="published_at" value="{{ old('published_at', optional($project->published_at)->format('Y-m-d\TH:i')) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm mb-1">ترتیب</label><input type="number" name="sort_order" min="0" value="{{ old('sort_order', $project->sort_order ?? 0) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
    </div>
    {{-- یکسان‌سازی ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر: ساخت کامل taxonomy پروژه‌ها) — عیناً الگوی admin/posts/create.blade.php --}}
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm mb-1">دسته‌بندی</label>
            <select name="project_category_id" class="w-full border rounded-lg px-3 py-2 text-sm">
                <option value="">انتخاب دسته‌بندی</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ old('project_category_id', $project->project_category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm mb-1">برچسب‌ها</label>
            <div class="flex flex-wrap gap-2 border rounded-lg px-3 py-2">
                @foreach($tags as $tag)
                    <label class="flex items-center gap-1.5 cursor-pointer select-none">
                        <input type="checkbox" name="tags[]" value="{{ $tag->id }}"
                               class="w-3.5 h-3.5 text-blue-600 rounded border-gray-300"
                               {{ in_array($tag->id, old('tags', $selectedTags)) ? 'checked' : '' }}>
                        <span class="text-xs text-gray-700">{{ $tag->name }}</span>
                        @if($tag->color)
                            <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: {{ $tag->color }}"></span>
                        @endif
                    </label>
                @endforeach
            </div>
        </div>
    </div>
    <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg">ذخیره</button>
</form>

{{-- زبان‌ها و ترجمه‌ها — ماژول چندزبانگی (translation)؛ فقط در حالت ویرایش و بیرون از فرم --}}
@if(! $isNew && module_active('translation') && view()->exists('translation::metabox'))
    <div class="mt-4 max-w-3xl">
        @include('translation::metabox', ['model' => $project, 'type' => 'project'])
    </div>
@endif
@endsection
