<?php

namespace Modules\Academy\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Modules\Academy\Models\AcademyOrder;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Services\AcademyBalePayment;
use Modules\Academy\Services\AcademyCheckout;
use Modules\Academy\Support\CourseSeo;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcademyOrderController
{
    /** سابقهٔ خرید دوره‌های همین حساب. */
    public function history(Request $request): View
    {
        $userId = $request->user()->id;
        $owned = AcademyOrder::query()->where('user_id', $userId)->whereHas('course');
        $paidCourses = Course::query()->whereIn('id', (clone $owned)->paid()->select('course_id'));
        $orders = (clone $owned)->with(['course.category', 'course.instructor'])
            ->latest('created_at')->latest('id')->paginate(20);
        $purchased = (clone $paidCourses)->count();
        $minutes = (int) $paidCourses->sum('duration_minutes');
        $active = CourseEnrollment::query()->where('user_id', $userId)->active()->count();

        CourseSeo::private('خریدهای آموزشی من');

        return view('academy::front.orders', compact('orders', 'purchased', 'minutes', 'active'));
    }

    /** صفحهٔ پرداخت و وضعیت رسید برای صاحب سفارش. */
    public function show(Request $request, AcademyOrder $order): View
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);

        CourseSeo::private('جزئیات سفارش دوره');

        return view('academy::front.order', [
            'order' => $order,
            'bankAvailable' => AcademyCheckout::bankConfigured(),
            'baleAvailable' => AcademyBalePayment::configured() && AcademyBalePayment::rials($order) > 0,
            'baleDetails' => AcademyBalePayment::details($order),
        ]);
    }

    public function beginBale(Request $request, AcademyOrder $order): RedirectResponse
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);
        abort_unless(AcademyBalePayment::configured(), 404);
        app(AcademyBalePayment::class)->begin($order);

        return to_route('academy.orders.show', $order);
    }

    public function refreshBale(Request $request, AcademyOrder $order): RedirectResponse
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);
        try {
            $message = app(AcademyBalePayment::class)->refresh($order);
        } catch (\Throwable) {
            return to_route('academy.orders.show', $order)->with('warning', 'استعلام بله فعلاً در دسترس نیست. کمی بعد دوباره تلاش کنید.');
        }

        return to_route('academy.orders.show', $order)->with('payment_status', $message);
    }

    /** دریافت رسید از صاحب سفارش. */
    public function submit(Request $request, AcademyOrder $order, AcademyCheckout $checkout): RedirectResponse
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);
        abort_unless(AcademyCheckout::bankConfigured(), 404);
        $request->validate(['receipt' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:5120']]);
        $checkout->submit($order, $request->file('receipt'));

        return redirect()->route('academy.orders.show', $order);
    }

    /** فهرست پرداخت‌های مستقل و سوابق منتقل‌شده. */
    public function adminIndex(Request $request): View
    {
        $sorts = [
            'newest' => 'جدیدترین',
            'oldest' => 'قدیمی‌ترین',
            'highest' => 'بیشترین مبلغ',
            'lowest' => 'کمترین مبلغ',
        ];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'course' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(AcademyOrder::STATUSES)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'sort' => ['nullable', Rule::in(array_keys($sorts))],
        ], [], ['from' => 'از تاریخ', 'to' => 'تا تاریخ']);

        $query = AcademyOrder::query()->with(['course:id,title', 'user:id,name,email']);
        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $query->where(function ($orders) use ($pattern): void {
                $orders->whereRaw("reference LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("legacy_number LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('course', fn ($courses) => $courses->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('user', fn ($users) => $users->whereRaw("name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!'", [$pattern, $pattern]));
            });
        }
        if (isset($filters['course'])) {
            $query->where('course_id', $filters['course']);
        }
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['from'])) {
            $query->where('created_at', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->where('created_at', '<', \Illuminate\Support\Carbon::parse($filters['to'])->addDay()->toDateString());
        }

        $sort = $filters['sort'] ?? 'newest';
        $direction = in_array($sort, ['oldest', 'lowest'], true) ? 'asc' : 'desc';
        if (in_array($sort, ['highest', 'lowest'], true)) {
            $query->orderByRaw("CASE WHEN currency = 'IRT' THEN amount * 10 ELSE amount END $direction");
        }
        $orders = $query->orderBy('created_at', $direction)->orderBy('id', $direction)->paginate(30)->withQueryString();
        $courses = Course::query()->orderBy('title')->pluck('title', 'id');

        return view('academy::admin.orders', compact('orders', 'courses', 'filters', 'sorts', 'sort'));
    }

    /** دریافت رسید خصوصی برای بررسی مدیر. */
    public function receipt(AcademyOrder $order): StreamedResponse
    {
        abort_unless($order->receipt && Storage::disk('local')->exists($order->receipt), 404);

        return Storage::disk('local')->download($order->receipt);
    }

    /** تأیید پرداخت از پنل آکادمی. */
    public function approve(Request $request, AcademyOrder $order, AcademyCheckout $checkout): RedirectResponse
    {
        $checkout->approve($order, $request->user());

        return back()->with('success', 'پرداخت تأیید شد و دسترسی دوره فعال شد.');
    }
}
