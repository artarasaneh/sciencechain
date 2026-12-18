@extends('academy::instructor.layout')

@section('title', 'سفارش‌های دوره‌های من')
@section('instructor-content')
    <h1 class="h4 mb-4">سفارش‌های دوره‌های من</h1>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    @foreach(['دوره', 'خریدار', 'مبلغ', 'وضعیت', 'تاریخ ثبت'] as $label)
                        <th scope="col">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>{{ $order->course->title }}</td>
                        <td>{{ $order->user?->display_name ?: ($order->user?->name ?? 'خریدار نامشخص') }}</td>
                        <td class="text-nowrap">{{ \Modules\Academy\Support\CoursePrice::format($order->amount, $order->currency) }}</td>
                        <td>{{ __('academy::orders.'.$order->status) }}</td>
                        <td class="text-nowrap">
                            @if($order->created_at)
                                <time datetime="{{ $order->created_at->toAtomString() }}">{{ \App\Support\JalaliDate::format($order->created_at) }} <bdi>{{ \App\Support\JalaliDate::faDigits($order->created_at->format('H:i')) }}</bdi></time>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary">سفارشی برای دوره‌های شما وجود ندارد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links('pagination::bootstrap-5') }}
@endsection
