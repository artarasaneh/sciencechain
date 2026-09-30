@extends('admin.layouts.app')

@section('title', 'پروژه‌ها')
@section('page-title', 'پروژه‌ها')

@section('content')
<div class="flex items-center justify-between mb-5">
    <p class="text-sm text-gray-500">مجموع {{ $projects->total() }} پروژه</p>
    <a href="{{ route('admin.projects.create') }}" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">پروژه‌ی جدید</a>
</div>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="w-full text-sm">
        <thead><tr class="border-b border-gray-100 bg-gray-50 text-right"><th class="px-4 py-3">عنوان</th><th class="px-4 py-3">وضعیت</th><th class="px-4 py-3 hidden md:table-cell">تاریخ</th><th class="px-4 py-3 w-32">عملیات</th></tr></thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($projects as $p)
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">{{ $p->title }}</td>
                    <td class="px-4 py-3">{{ $p->status === 'published' ? 'منتشرشده' : 'پیش‌نویس' }}</td>
                    <td class="px-4 py-3 hidden md:table-cell">{{ $p->published_at?->format('Y/m/d') }}</td>
                    <td class="px-4 py-3 flex gap-2">
                        <a href="{{ route('admin.projects.edit', $p) }}" class="text-blue-600">ویرایش</a>
                        <form method="POST" action="{{ route('admin.projects.destroy', $p) }}" onsubmit="return confirm('حذف شود؟')">@csrf @method('DELETE')<button class="text-red-600">حذف</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">هنوز پروژه‌ای ثبت نشده است.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $projects->links() }}</div>
@endsection
