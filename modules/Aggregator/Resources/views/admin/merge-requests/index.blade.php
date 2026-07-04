@extends('admin.layouts.app')
@section('title', 'درخواست‌های اتصال محصول')

@section('content')
<div class="p-6 space-y-5 max-w-6xl">
    <h1 class="text-xl font-bold text-gray-900">درخواست‌های اتصال محصول (تطبیق فروشندگان)</h1>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-lg px-4 py-3">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex gap-2 text-sm">
        @foreach (['pending_admin_approval' => 'در انتظار تایید ادمین', 'pending_owner_approval' => 'در انتظار تایید مالک', 'approved' => 'تایید‌شده', 'rejected' => 'رد‌شده'] as $key => $label)
        <a href="{{ route('admin.aggregator.merge-requests.index', ['status' => $key]) }}"
           class="px-3 py-1.5 rounded-lg {{ $status === $key ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">محصول درخواست‌دهنده</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">فروشنده درخواست‌دهنده</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">قیمت</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">canonical مقصد</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">فروشنده مقصد (مالک)</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">اطمینان</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($mergeRequests as $mr)
                <tr>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            @if ($mr->rawProduct->image_url)
                                <img src="{{ $mr->rawProduct->image_url }}" class="w-8 h-8 rounded object-cover">
                            @endif
                            {{ $mr->rawProduct->title }}
                        </div>
                    </td>
                    <td class="px-4 py-3 text-gray-500">{{ $mr->rawProduct->site->site_name }}</td>
                    <td class="px-4 py-3">{{ number_format($mr->rawProduct->price) }} تومان</td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            @if ($mr->canonicalProduct->representative_image_url)
                                <img src="{{ $mr->canonicalProduct->representative_image_url }}" class="w-8 h-8 rounded object-cover">
                            @endif
                            {{ $mr->canonicalProduct->title }}
                        </div>
                    </td>
                    <td class="px-4 py-3 text-gray-500">{{ $mr->canonicalProduct->createdByAggSite?->site_name ?? '—' }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $mr->confidence_score !== null ? $mr->confidence_score . '٪' : 'دستی' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 rounded text-xs bg-gray-100">{{ $mr->status }}</span>
                    </td>
                    <td class="px-4 py-3">
                        @if ($mr->status === 'pending_admin_approval')
                        <div class="flex gap-2 items-start">
                            <form method="POST" action="{{ route('admin.aggregator.merge-requests.approve', $mr) }}">
                                @csrf
                                <button class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs">تایید</button>
                            </form>
                            <form method="POST" action="{{ route('admin.aggregator.merge-requests.reject', $mr) }}" class="flex gap-2 items-start">
                                @csrf
                                <input type="text" name="reason" placeholder="دلیل رد (الزامی)"
                                       class="border border-gray-300 rounded-lg px-2 py-1 text-xs" required>
                                <button class="px-3 py-1.5 bg-rose-600 text-white rounded-lg text-xs">رد</button>
                            </form>
                        </div>
                        @elseif ($mr->status === 'approved')
                        <form method="POST" action="{{ route('admin.aggregator.merge-requests.unlink', $mr) }}"
                              onsubmit="return confirm('اتصال این محصول لغو شود؟')">
                            @csrf
                            <button class="px-3 py-1.5 bg-gray-600 text-white rounded-lg text-xs">لغو اتصال</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="px-4 py-6 text-center text-gray-400">درخواستی وجود ندارد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $mergeRequests->links() }}
</div>
@endsection
