@extends('admin.layouts.app')

@section('title', 'دوره‌های آموزشی')
@section('page-title', 'دوره‌های آموزشی')

@push('styles')
    <style>
        .academy-course-actions {
            position: fixed;
            inset: auto;
            margin: 0;
            min-width: 11rem;
            max-height: calc(100dvh - 1rem);
            overflow: auto;
        }
    </style>
@endpush

@section('content')
    @php
        use App\Support\JalaliDate;
        use Modules\Academy\Models\Course;
        use Modules\Academy\Support\CoursePrice;

        $statuses = [
            Course::STATUS_DRAFT => ['پیش‌نویس', 'text-amber-700'],
            Course::STATUS_PUBLISHED => ['منتشرشده', 'text-green-700'],
            Course::STATUS_ARCHIVED => ['بایگانی', 'text-gray-500'],
        ];
    @endphp
    <a href="{{ route('admin.academy.courses.create') }}" class="inline-block rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">افزودن دوره</a>

    <div class="mt-4 overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="w-full min-w-[66rem] text-center text-sm text-gray-700">
            <thead class="bg-gray-100 text-gray-700">
                <tr>
                    <th scope="col" class="px-3 py-4">شناسه</th>
                    <th scope="col" class="w-1/4 px-4 py-4 text-start">عنوان</th>
                    <th scope="col" class="px-3 py-4">مدرس</th>
                    <th scope="col" class="px-3 py-4">قیمت</th>
                    <th scope="col" class="px-3 py-4">فروش‌ها</th>
                    <th scope="col" class="px-3 py-4">درآمد</th>
                    <th scope="col" class="px-3 py-4">تعداد دانشجویان</th>
                    <th scope="col" class="px-3 py-4">تاریخ ایجاد</th>
                    <th scope="col" class="px-3 py-4">تاریخ به‌روزرسانی</th>
                    <th scope="col" class="px-3 py-4">وضعیت</th>
                    <th scope="col" class="px-3 py-4">اقدامات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($courses as $course)
                    @php
                        [$status, $statusColor] = $statuses[$course->status] ?? [$course->status, 'text-gray-700'];
                        if ($course->status === Course::STATUS_PUBLISHED && ! $course->isPublished()) {
                            [$status, $statusColor] = ['زمان‌بندی‌شده', 'text-blue-700'];
                        }
                        $created = $course->legacy_id ? ($course->published_at ?? $course->created_at) : $course->created_at;
                    @endphp
                    <tr class="align-middle odd:bg-white even:bg-gray-50">
                        <td class="px-3 py-4"><bdi>{{ $course->legacy_id ?? $course->id }}</bdi></td>
                        <td class="px-4 py-4 text-start">
                            <a class="font-semibold text-blue-700 hover:underline" href="{{ route('admin.academy.courses.edit', $course) }}">{{ $course->title }}</a>
                            @if($course->category)
                                <span class="mt-1 block text-xs text-gray-600">{{ $course->category->name }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-4">{{ $course->instructor?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-4">{{ $course->is_free ? 'رایگان' : ($course->price ? CoursePrice::format($course->price) : '—') }}</td>
                        <td class="px-3 py-4">
                            <a class="font-medium text-blue-700 hover:underline" href="{{ route('admin.academy.orders.index', ['course' => $course->id]) }}" aria-label="سفارش‌های {{ $course->title }}">{{ $course->sales_count }}</a>
                        </td>
                        <td class="whitespace-nowrap px-3 py-4">{{ CoursePrice::format($course->revenue_rials, 'IRR') }}</td>
                        <td class="px-3 py-4">
                            <a class="font-medium text-blue-700 hover:underline" href="{{ route('admin.academy.courses.students', $course) }}" aria-label="دانش‌آموزان {{ $course->title }}">{{ $course->students_count }}</a>
                        </td>
                        @foreach([$created, $course->updated_at] as $date)
                            <td class="whitespace-nowrap px-3 py-4">
                                @if($date)
                                    <time datetime="{{ $date->toAtomString() }}">
                                        {{ JalaliDate::format($date) }}
                                        <bdi class="mt-1 block text-xs text-gray-500">{{ JalaliDate::faDigits($date->format('H:i')) }}</bdi>
                                    </time>
                                @else
                                    —
                                @endif
                            </td>
                        @endforeach
                        <td class="whitespace-nowrap px-3 py-4 font-medium {{ $statusColor }}">{{ $status }}</td>
                        <td class="px-3 py-4">
                            @include('academy::admin.course-actions')
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="p-8 text-gray-600">هنوز دوره‌ای ثبت نشده است.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $courses->links() }}</div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.academy-course-actions').forEach((panel) => {
            const trigger = document.querySelector('[popovertarget="' + panel.id + '"]');
            const position = () => {
                if (!panel.matches(':popover-open')) return;

                const button = trigger.getBoundingClientRect();
                const gap = 6;
                const width = panel.offsetWidth;
                const height = panel.offsetHeight;
                const left = Math.max(gap, Math.min(button.right - width, window.innerWidth - width - gap));
                const below = button.bottom + gap;
                const top = below + height <= window.innerHeight - gap ? below : Math.max(gap, button.top - height - gap);
                Object.assign(panel.style, { top: top + 'px', left: left + 'px' });
            };

            panel.addEventListener('toggle', position);
            window.addEventListener('resize', position);
            window.addEventListener('scroll', position, true);
            panel.querySelector('[data-confirm-course-delete]').addEventListener('submit', (event) => {
                if (!window.confirm('این دوره و محتوای آن حذف شود؟')) event.preventDefault();
            });
        });
    </script>
@endpush
