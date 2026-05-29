@extends('admin.layouts.app')

@section('title', 'ویرایش دیدگاه')
@section('page-title', 'ویرایش دیدگاه')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.comments.index') }}" class="hover:text-blue-600">دیدگاه‌ها</a>
    <span>/</span>
    <a href="{{ route('admin.comments.show', $comment) }}" class="hover:text-blue-600">#{{ $comment->id }}</a>
    <span>/</span>
    <span class="text-gray-700">ویرایش</span>
</div>

<div class="max-w-2xl">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">

        {{-- اطلاعات نویسنده --}}
        <div class="flex items-center gap-3 mb-6 pb-5 border-b border-gray-100">
            <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center font-bold text-gray-600">
                {{ mb_substr($comment->author_name ?? $comment->user?->name ?? '؟', 0, 1) }}
            </div>
            <div>
                <p class="font-medium text-gray-800 text-sm">
                    {{ $comment->author_name ?? $comment->user?->name ?? 'مهمان' }}
                </p>
                @if($comment->post)
                    <p class="text-xs text-gray-400">
                        در: <a href="{{ route('admin.posts.show', $comment->post) }}"
                               class="text-blue-600 hover:underline">{{ $comment->post->title }}</a>
                    </p>
                @endif
            </div>
            <span class="mr-auto text-xs text-gray-400">{{ $comment->created_at->format('Y/m/d H:i') }}</span>
        </div>

        <form method="POST" action="{{ route('admin.comments.update', $comment) }}">
            @csrf @method('PUT')

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        متن دیدگاه <span class="text-red-500">*</span>
                    </label>
                    <textarea name="content" rows="8"
                              class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"
                              required>{{ old('content', $comment->content) }}</textarea>
                    @error('content')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                    <p class="text-xs text-gray-400 mt-1">حداقل ۲ و حداکثر ۲۰۰۰ کاراکتر</p>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg transition">
                        ذخیره تغییرات
                    </button>
                    <a href="{{ route('admin.comments.show', $comment) }}"
                       class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium px-5 py-2.5 rounded-lg transition">
                        انصراف
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

@endsection
