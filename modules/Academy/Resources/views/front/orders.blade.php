@extends('academy::front.account.layout')

@section('title', 'خریدهای آموزشی من')
@section('student-content')
    @php
        $digits = fn ($value) => \App\Support\JalaliDate::faDigits((string) $value);
        $duration = $minutes > 0 ? $digits(sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60)) : '—';
    @endphp
    <section aria-labelledby="student-activity">
        <h1 class="academy-student__heading" id="student-activity">فعالیت‌های من</h1>
        <dl class="academy-student__panel academy-student__stats">
            @foreach([
                ['دوره‌های خریداری‌شده', $digits($purchased), 'circle-play'],
                ['مدت دوره‌های خریداری‌شده', $duration, 'clock'],
                ['دوره‌های دارای دسترسی فعال', $digits($active), 'graduation-cap'],
            ] as [$label, $value, $icon])
                <div>
                    <i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>
                    <dt>{{ $label }}</dt>
                    <dd><bdi>{{ $value }}</bdi></dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section aria-labelledby="student-purchases">
        <h2 class="academy-student__heading" id="student-purchases">خریدهای آموزشی من</h2>
        @forelse($orders as $order)
            @php($course = $order->course)
            <article class="academy-student__panel academy-student__purchase">
                @if($course->cardImage())
                    <img class="academy-student__cover" src="{{ \Modules\Academy\Support\CourseSeo::imageUrl($course->cardImage()) }}" alt="" loading="lazy">
                @else
                    <span class="academy-student__cover academy-student__cover--fallback" aria-hidden="true"><i class="fa-solid fa-graduation-cap"></i></span>
                @endif
                <div class="academy-student__purchase-body">
                    <header>
                        <h3><a href="{{ route('academy.orders.show', $order) }}">{{ $course->title }}</a></h3>
                        <details class="academy-student__actions">
                            <summary aria-label="عملیات خرید {{ $course->title }}"><i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i></summary>
                            <div>
                                <a href="{{ route('academy.orders.show', $order) }}">جزئیات سفارش</a>
                                @if($course->isPublished())
                                    <a href="{{ route('academy.course', $course->slug) }}">صفحهٔ دوره</a>
                                @endif
                            </div>
                        </details>
                    </header>
                    <p class="academy-student__status">{{ $order->legacyStatusLabel() ?? __('academy::orders.'.$order->status) }}</p>
                    <strong class="academy-student__amount">{{ \Modules\Academy\Support\CoursePrice::format($order->amount, $order->currency) }}</strong>
                    <dl class="academy-student__metadata">
                        @if($course->category)
                            <div><dt>دسته‌بندی</dt><dd>{{ $course->category->name }}</dd></div>
                        @endif
                        @if($course->instructor)
                            <div><dt>مدرس</dt><dd>{{ $course->instructor->name }}</dd></div>
                        @endif
                        @if($order->created_at)
                            <div><dt>تاریخ سفارش</dt><dd><time datetime="{{ $order->created_at->toAtomString() }}">{{ \App\Support\JalaliDate::formatLong($order->created_at) }}</time></dd></div>
                        @endif
                    </dl>
                </div>
            </article>
        @empty
            <p class="academy-student__panel p-4">هنوز خرید آموزشی ثبت نشده است.</p>
        @endforelse
        @if($orders->hasPages())
            {{ $orders->links('pagination::bootstrap-5') }}
        @endif
    </section>
@endsection
