@extends('admin.layouts.app')

@section('title', 'تیم')
@section('page-title', 'تیم')

@section('content')
@if(session('success'))<div class="mb-4 p-3 bg-green-50 text-green-700 rounded-lg text-sm">{{ session('success') }}</div>@endif
<div class="flex items-center justify-between mb-5">
    <p class="text-sm text-gray-500">مجموع {{ $members->total() }} عضو</p>
    <a href="{{ route('admin.teams.create') }}" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">عضو جدید</a>
</div>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="w-full text-sm">
        <thead><tr class="border-b border-gray-100 bg-gray-50 text-right"><th class="px-4 py-3">نام</th><th class="px-4 py-3 hidden md:table-cell">سمت</th><th class="px-4 py-3">وضعیت</th><th class="px-4 py-3">ایندکس</th><th class="px-4 py-3 w-40">عملیات</th></tr></thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($members as $m)
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            @if($m->photoUrl())<img src="{{ $m->photoUrl() }}" alt="" class="w-9 h-9 rounded-full object-cover flex-shrink-0">@endif
                            <span>{{ $m->name }}</span>
                        </div>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell text-gray-500">{{ $m->position }}</td>
                    <td class="px-4 py-3">{{ $m->status === 'published' ? 'منتشرشده' : 'پیش‌نویس' }}</td>
                    <td class="px-4 py-3">@if($m->noindex)<span class="text-xs px-2 py-0.5 rounded bg-amber-50 text-amber-700">نوایندکس</span>@else<span class="text-xs px-2 py-0.5 rounded bg-green-50 text-green-700">ایندکس</span>@endif</td>
                    <td class="px-4 py-3 flex gap-3">
                        <a href="{{ route('admin.teams.edit', $m) }}" class="text-blue-600">ویرایش</a>
                        @if($m->status === 'published')<a href="{{ route('teams.show', $m->slug) }}" target="_blank" class="text-gray-600">نمایش</a>@endif
                        <form method="POST" action="{{ route('admin.teams.destroy', $m) }}" onsubmit="return confirm('حذف شود؟')">@csrf @method('DELETE')<button class="text-red-600">حذف</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">هنوز عضوی ثبت نشده است.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $members->links() }}</div>
@endsection
