@extends('admin.layouts.app')

@section('title', 'سفارش‌های آکادمی')
@section('page-title', 'سفارش‌های آکادمی')
@section('content')
    @php
        $control = 'w-full rounded-lg border-gray-300 bg-white text-sm focus:border-blue-500 focus:ring-blue-500';
        $statusColors = [
            'pending' => 'bg-gray-100 text-gray-700',
            'review' => 'bg-amber-100 text-amber-900',
            'paid' => 'bg-green-100 text-green-800',
            'legacy' => 'bg-blue-100 text-blue-800',
        ];
    @endphp
    <form method="GET" action="{{ route('admin.academy.orders.index') }}" class="mb-5 rounded-xl border border-gray-200 bg-white p-4">
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <label class="flex items-center gap-3 text-sm text-gray-700">
                <span class="w-24 shrink-0">جست‌وجو</span>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120"
                       placeholder="شناسهٔ سفارش، نام دوره یا خریدار" class="{{ $control }}">
            </label>
            <label class="flex items-center gap-3 text-sm text-gray-700">
                <span class="w-24 shrink-0">دوره</span>
                <select name="course" class="{{ $control }}">
                    <option value="">همهٔ دوره‌ها</option>
                    @foreach($courses as $id => $title)
                        <option value="{{ $id }}" @selected((int) ($filters['course'] ?? 0) === $id)>{{ $title }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex items-center gap-3 text-sm text-gray-700">
                <span class="w-24 shrink-0">وضعیت</span>
                <select name="status" class="{{ $control }}">
                    <option value="">همهٔ وضعیت‌ها</option>
                    @foreach(\Modules\Academy\Models\AcademyOrder::STATUSES as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('academy::orders.' . $status) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex items-center gap-3 text-sm text-gray-700">
                <span class="w-24 shrink-0">از تاریخ میلادی</span>
                <input type="date" name="from" dir="ltr" value="{{ $filters['from'] ?? '' }}" class="{{ $control }}">
            </label>
            <label class="flex items-center gap-3 text-sm text-gray-700">
                <span class="w-24 shrink-0">تا تاریخ میلادی</span>
                <input type="date" name="to" dir="ltr" value="{{ $filters['to'] ?? '' }}" class="{{ $control }}">
            </label>
            <label class="flex items-center gap-3 text-sm text-gray-700">
                <span class="w-24 shrink-0">مرتب‌سازی</span>
                <select name="sort" class="{{ $control }}">
                    @foreach($sorts as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        @if($errors->any())
            <ul class="mt-3 space-y-1 text-sm text-red-700" role="alert">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">اعمال فیلتر</button>
            <a href="{{ route('admin.academy.orders.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">پاک کردن فیلترها</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="w-full min-w-[52rem] text-right text-sm">
            <thead class="bg-gray-100 text-gray-700">
                <tr>
                    <th scope="col" class="px-4 py-3">دوره و شناسهٔ سفارش</th>
                    <th scope="col" class="px-4 py-3">خریدار</th>
                    <th scope="col" class="px-4 py-3">مبلغ</th>
                    <th scope="col" class="px-4 py-3">وضعیت</th>
                    <th scope="col" class="px-4 py-3">تاریخ و زمان</th>
                    <th scope="col" class="px-4 py-3">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($orders as $order)
                    <tr class="align-middle odd:bg-white even:bg-gray-50">
                        <td class="px-4 py-3">
                            <a class="font-medium text-blue-700 hover:underline" href="{{ route('admin.academy.courses.edit', $order->course_id) }}">{{ $order->course->title }}</a>
                            <bdi class="mt-1 block max-w-64 break-all text-xs text-gray-500">{{ $order->legacy_number ?? $order->reference }}</bdi>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $order->user?->name ?? 'خریدار نامشخص' }}</div>
                            @if($order->user?->email)
                                <bdi class="mt-1 block max-w-56 break-all text-xs text-gray-500">{{ $order->user->email }}</bdi>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 font-medium {{ $order->status === 'paid' ? 'text-green-700' : 'text-gray-800' }}">
                            {{ \Modules\Academy\Support\CoursePrice::format($order->amount, $order->currency) }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $statusColors[$order->status] ?? 'bg-gray-100 text-gray-700' }}">
                                {{ __('academy::orders.' . $order->status) }}
                            </span>
                            @if($order->legacy_status)
                                <bdi class="mt-1 block text-xs text-gray-500">{{ $order->legacy_status }}</bdi>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if($order->created_at)
                                <time datetime="{{ $order->created_at->toAtomString() }}">
                                    {{ \App\Support\JalaliDate::format($order->created_at) }}
                                    <bdi class="mt-1 block text-xs text-gray-500">{{ \App\Support\JalaliDate::faDigits($order->created_at->format('H:i')) }}</bdi>
                                </time>
                            @else
                                <span class="text-gray-500">ثبت نشده</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($order->status === 'review')
                                <div class="flex flex-wrap items-center gap-2 whitespace-nowrap">
                                    <a class="text-blue-700 hover:underline" href="{{ route('admin.academy.orders.receipt', $order) }}">دریافت رسید</a>
                                    <form method="POST" action="{{ route('admin.academy.orders.approve', $order) }}">
                                        @csrf
                                        <button class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs text-white hover:bg-blue-700">تأیید پرداخت</button>
                                    </form>
                                </div>
                            @else
                                <span class="text-gray-400" aria-hidden="true">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-600">سفارشی با این فیلترها پیدا نشد.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
