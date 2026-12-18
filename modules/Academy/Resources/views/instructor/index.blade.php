@extends('academy::instructor.layout')

@section('title', 'پیشخوان مدرس')
@section('instructor-content')
    @php
        $number = fn (int $value) => \App\Support\JalaliDate::faDigits(number_format($value));
        $money = fn (int $value) => \Modules\Academy\Support\CoursePrice::format($value, 'IRR');
        $stats = [
            ['دوره‌ها', $number($courses->total()), 'book-open', 'green', '#instructor-courses'],
            ['دانشجویان', $number($studentsCount), 'user-graduate', 'blue', route('academy.instructor.students.index')],
            ['سفارش‌ها', $number($ordersCount), 'receipt', 'rose', route('academy.instructor.orders.index')],
            ['فروش این ماه', $money($monthlySales->last()['amount']), 'chart-line', 'violet', '#instructor-sales'],
        ];
        $maxSales = max(1, $monthlySales->max('amount'));
        $hasWelcomeArt = View::exists('academy::instructor.welcome-art');
    @endphp

    <section class="academy-instructor__panel academy-instructor__hero {{ $hasWelcomeArt ? 'academy-instructor__hero--illustrated' : '' }}" aria-labelledby="instructor-dashboard">
        <div>
            <p class="academy-instructor__eyebrow">پیشخوان مدرس</p>
            <h1 id="instructor-dashboard">سلام {{ $member->name }}، خوش آمدید</h1>
            <p>دوره‌هایتان را مدیریت کنید و سفارش‌ها و ثبت‌نام‌ها را ببینید.</p>
            <a class="academy-instructor__primary" href="{{ route('academy.instructor.courses.create') }}">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> افزودن دوره
            </a>
        </div>
        @includeIf('academy::instructor.welcome-art')
    </section>

    <div class="academy-instructor__stats" aria-label="آمار دوره‌ها">
        @foreach($stats as [$label, $value, $icon, $color, $href])
            <a class="academy-instructor__panel academy-instructor__stat" href="{{ $href }}">
                <span class="academy-instructor__stat-icon academy-instructor__stat-icon--{{ $color }}"><i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i></span>
                <span>
                    <span class="academy-instructor__muted">{{ $label }}</span>
                    <strong>{{ $value }}</strong>
                </span>
            </a>
        @endforeach
    </div>

    <div class="academy-instructor__overview">
        <section class="academy-instructor__panel academy-instructor__section" id="instructor-sales" aria-labelledby="instructor-sales-heading">
            <h2 id="instructor-sales-heading">فروش ماهانه</h2>
            <p class="academy-instructor__muted">مبلغ سفارش‌های پرداخت‌شده در ۱۲ ماه میلادی، به ریال</p>
            <div class="academy-instructor__chart" aria-hidden="true">
                @foreach($monthlySales as $sale)
                    <div class="academy-instructor__chart-month" title="{{ $sale['label'] }} · {{ $money($sale['amount']) }}">
                        <div class="academy-instructor__chart-track"><span style="--bar-height: {{ round($sale['amount'] / $maxSales * 100, 2) }}%"></span></div>
                        <span>{{ $number((int) $sale['month']) }}</span>
                    </div>
                @endforeach
            </div>
            @if($monthlySales->max('amount') === 0)
                <p class="academy-instructor__muted mb-0">در این بازه فروش پرداخت‌شده‌ای ثبت نشده است.</p>
            @endif
            <details class="academy-instructor__chart-values">
                <summary>مبلغ هر ماه</summary>
                <dl>
                    @foreach($monthlySales as $sale)
                        <div><dt>{{ \App\Support\JalaliDate::faDigits($sale['label']) }}</dt><dd>{{ $money($sale['amount']) }}</dd></div>
                    @endforeach
                </dl>
            </details>
        </section>

        <section class="academy-instructor__panel academy-instructor__section" aria-labelledby="instructor-recent-orders">
            <div class="academy-instructor__section-head">
                <h2 id="instructor-recent-orders">آخرین سفارش‌ها</h2>
                <a href="{{ route('academy.instructor.orders.index') }}">همهٔ سفارش‌ها</a>
            </div>
            <ul class="academy-instructor__rows">
                @forelse($recentOrders as $order)
                    <li>
                        <div>
                            <strong>{{ $order->course->title }}</strong>
                            <span class="academy-instructor__muted">
                                {{ $order->legacyStatusLabel() ?? __('academy::orders.'.$order->status) }}
                                @if($order->created_at)
                                    · <time datetime="{{ $order->created_at->toAtomString() }}">{{ \App\Support\JalaliDate::format($order->created_at) }}</time>
                                @endif
                            </span>
                        </div>
                        <bdi>{{ \Modules\Academy\Support\CoursePrice::format($order->amount, $order->currency) }}</bdi>
                    </li>
                @empty
                    <li class="academy-instructor__muted">هنوز سفارشی برای دوره‌هایتان ثبت نشده است.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="academy-instructor__panel academy-instructor__section" id="instructor-courses" aria-labelledby="instructor-courses-heading">
        <h2 id="instructor-courses-heading">دوره‌های من</h2>
        <div class="academy-instructor__rows academy-instructor__course-list">
            @forelse($courses as $course)
                <a href="{{ route('academy.instructor.courses.edit', $course) }}">
                    <span>
                        <strong>{{ $course->title }}</strong>
                        <span class="academy-instructor__muted">
                            {{ match($course->status) { 'published' => 'منتشرشده', 'archived' => 'بایگانی', default => 'پیش‌نویس' } }}
                            · {{ $number($course->lessons_count) }} جلسه · {{ $number($course->enrollments_count) }} ثبت‌نام
                        </span>
                    </span>
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                </a>
            @empty
                <p class="academy-instructor__muted mb-0">هنوز دوره‌ای ندارید.</p>
            @endforelse
        </div>
        @if($courses->hasPages())
            <div class="mt-4">{{ $courses->fragment('instructor-courses')->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
@endsection
