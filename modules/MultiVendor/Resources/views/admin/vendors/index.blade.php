@extends('admin.layouts.app')
@section('title', 'مدیریت فروشندگان')

@section('content')
<div class="p-6 space-y-5">
    <h1 class="text-2xl font-bold text-gray-900">فروشندگان</h1>

    {{-- Tab Counts --}}
    <div class="flex gap-2 text-sm">
        @foreach(['pending' => ['label' => 'در انتظار', 'color' => 'amber'], 'active' => ['label' => 'فعال', 'color' => 'emerald'], 'suspended' => ['label' => 'معلق', 'color' => 'rose'], 'rejected' => ['label' => 'رد شده', 'color' => 'gray']] as $s => $meta)
        <a href="{{ request()->fullUrlWithQuery(['status' => $s]) }}"
           class="px-4 py-2 rounded-lg {{ request('status') === $s ? "bg-{$meta['color']}-600 text-white" : 'bg-white text-gray-600 border border-gray-200' }}">
            {{ $meta['label'] }}
            <span class="ml-1 text-xs">({{ $counts[$s] ?? 0 }})</span>
        </a>
        @endforeach
        <a href="{{ route('admin.vendors.index') }}"
           class="px-4 py-2 rounded-lg {{ !request('status') ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 border border-gray-200' }}">
            همه
        </a>
    </div>

    {{-- Search --}}
    <form method="GET" class="bg-white rounded-xl shadow-sm p-4 flex gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="نام فروشگاه / ایمیل..."
               class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm">
        @if(request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <button class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm">جستجو</button>
    </form>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">فروشگاه</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">صاحب</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">امتیاز</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">ثبت‌نام</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($vendors as $vendor)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            @if($vendor->logo)
                            <img src="{{ Storage::url($vendor->logo) }}" class="w-8 h-8 rounded-full object-cover">
                            @else
                            <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-600 text-xs font-bold">
                                {{ substr($vendor->shop_name, 0, 1) }}
                            </div>
                            @endif
                            <div>
                                <p class="font-medium text-gray-900">{{ $vendor->shop_name }}</p>
                                @if($vendor->is_verified)
                                <span class="text-xs text-emerald-600">✓ تایید هویت شده</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ $vendor->user?->name }}</td>
                    <td class="px-4 py-3">
                        @php $statusColors = ['active'=>'emerald','pending'=>'amber','suspended'=>'rose','rejected'=>'gray']; @endphp
                        <span class="px-2 py-0.5 rounded-full text-xs bg-{{ $statusColors[$vendor->status] ?? 'gray' }}-100 text-{{ $statusColors[$vendor->status] ?? 'gray' }}-700">
                            {{ $vendor->statusLabel() }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-600">{{ $vendor->rating }} ⭐ ({{ $vendor->review_count }})</td>
                    <td class="px-4 py-3 text-gray-400 text-xs">{{ $vendor->created_at->format('Y/m/d') }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.vendors.show', $vendor) }}" class="text-xs text-indigo-600 hover:underline">مشاهده</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">فروشنده‌ای یافت نشد</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $vendors->links() }}</div>
    </div>
</div>
@endsection
