@extends('admin.layouts.app')

@section('title', 'نظرات دوره‌های آرتاآکادمی')
@section('page-title', 'نظرات دوره‌های آرتاآکادمی')

@section('content')
    @php($statuses = \Modules\Academy\Models\CourseComment::STATUSES)
    <form method="POST" action="{{ route('admin.academy.comments.settings') }}" class="mb-4 flex flex-wrap items-center gap-4 rounded-xl border border-gray-200 bg-white p-4">
        @csrf
        @method('PATCH')
        <input type="hidden" name="enabled" value="0">
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="enabled" value="1" @checked($enabled)> فعال‌سازی نظرات دوره‌ها
        </label>
        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">ذخیرهٔ تنظیم</button>
    </form>

    <form method="GET" action="{{ route('admin.academy.comments.index') }}" class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-gray-200 bg-white p-4">
        <label for="academy-comment-course" class="text-sm">دوره</label>
        <select id="academy-comment-course" name="course" class="max-w-full rounded-lg border-gray-300 text-sm">
            <option value="">همهٔ دوره‌ها</option>
            @foreach($courses as $id => $title)
                <option value="{{ $id }}" @selected((int) ($filters['course'] ?? 0) === $id)>{{ $title }}</option>
            @endforeach
        </select>
        <label for="academy-comment-status" class="text-sm">وضعیت</label>
        <select id="academy-comment-status" name="status" class="rounded-lg border-gray-300 text-sm">
            <option value="">همهٔ وضعیت‌ها</option>
            @foreach($statuses as $status => $label)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg border border-gray-300 px-4 py-2 text-sm">نمایش نتایج</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="w-full min-w-[42rem] text-start text-sm">
            <thead class="bg-gray-100 text-gray-700">
                <tr>
                    @foreach(['دوره', 'نویسنده', 'نظر', 'تاریخ', 'وضعیت و اقدامات'] as $label)
                        <th scope="col" class="p-3 text-start">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($comments as $comment)
                    <tr class="align-top odd:bg-white even:bg-gray-50">
                        <td class="p-3"><a class="text-blue-700 hover:underline" href="{{ route('admin.academy.courses.edit', $comment->course) }}">{{ $comment->course->title }}</a></td>
                        <td class="p-3">{{ $comment->author_name }}</td>
                        <td class="max-w-xl whitespace-pre-wrap break-words p-3">{{ $comment->body }}</td>
                        <td class="whitespace-nowrap p-3">{{ \App\Support\JalaliDate::format($comment->created_at) }}</td>
                        <td class="p-3">
                            <form method="POST" action="{{ route('admin.academy.comments.update', $comment) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="status" aria-label="وضعیت نظر {{ $comment->id }}" class="rounded-lg border-gray-300 text-sm">
                                    @foreach($statuses as $status => $label)
                                        <option value="{{ $status }}" @selected($comment->status === $status)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="text-blue-700 hover:underline">ذخیره</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="p-6 text-center text-gray-600" colspan="5">نظری برای نمایش وجود ندارد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $comments->links() }}</div>
@endsection
