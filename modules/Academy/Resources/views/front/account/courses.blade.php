{{-- «دوره‌های من» در حساب کاربری (Http/Controllers/Front/MyCoursesController). همان چیدمان صفحه‌های حساب قالب: منوی
     حساب (shop::front.account._sidebar، اگر فروشگاه هست) در ستون کناری. --}}
@extends('frontend.layouts.app')

@section('title', 'دوره‌های من | ' . bs_site_title())

@section('page-content')
<div class="container py-4 ac-my-courses">
    <div class="row g-4">
        <aside class="col-lg-3">
            <nav class="list-group" aria-label="حساب آکادمی">
                <a class="list-group-item list-group-item-action active" href="{{ route('academy.account.courses') }}">دوره‌های من</a>
                <a class="list-group-item list-group-item-action" href="{{ route('academy.orders.index') }}">خریدهای آموزشی من</a>
                @if(\Modules\Academy\Support\InstructorAccess::memberId(auth()->user()) !== null)
                    <a class="list-group-item list-group-item-action" href="{{ route('academy.instructor.index') }}">پنل مدرس</a>
                @endif
            </nav>
        </aside>
        <div class="col-lg-9">
            <h1 class="h5 mb-4">دوره‌های من</h1>

            @if($announcements->isNotEmpty())
                <section class="mb-4" aria-labelledby="academy-announcements">
                    <h2 id="academy-announcements" class="h6 mb-3">اعلان‌های دوره‌ها</h2>
                    <div class="list-group">
                        @foreach($announcements as $announcement)
                            <details class="list-group-item">
                                <summary>
                                    <strong>{{ $announcement->title }}</strong>
                                    <span class="small text-secondary ms-2">{{ $announcement->course->title }}</span>
                                </summary>
                                <p class="mb-0 mt-2" style="white-space: pre-line">{{ $announcement->body }}</p>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($enrollments->isEmpty())
                <div class="alert alert-light border text-center py-5">
                    هنوز در دوره‌ای ثبت‌نام نکرده‌اید.
                    <div class="mt-3"><a href="{{ route('academy.catalog') }}" class="btn btn-primary btn-sm">دیدن دوره‌ها</a></div>
                </div>
            @else
                <div class="list-group mb-5">
                    @foreach($enrollments as $acEnrollment)
                        @php
                            $acCourse = $acEnrollment->course;
                            $acActive = $acEnrollment->isActive();
                        @endphp
                        <div class="list-group-item py-3">
                            <div class="d-flex gap-3 align-items-center">
                                <a href="{{ route('academy.course', $acCourse->slug) }}" class="flex-shrink-0 d-none d-sm-block" style="width:120px;">
                                    @if($acCourse->cover)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($acCourse->cover) }}" class="rounded w-100" alt="" loading="lazy" style="aspect-ratio:16/9;object-fit:cover;">
                                    @else
                                        <span class="rounded d-flex align-items-center justify-content-center bg-body-secondary text-secondary" style="aspect-ratio:16/9;"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i></span>
                                    @endif
                                </a>
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <a href="{{ route('academy.course', $acCourse->slug) }}" class="fw-semibold text-decoration-none d-block text-truncate">{{ $acCourse->title }}</a>
                                    <div class="small text-secondary mb-2">
                                        @if(! $acActive)
                                            <span class="badge text-bg-secondary">{{ $acEnrollment->revoked_at ? 'لغو شده' : 'دسترسی تمام شده' }}</span>
                                        @elseif($acEnrollment->expires_at)
                                            دسترسی تا {{ \App\Support\JalaliDate::format($acEnrollment->expires_at) }}
                                        @else
                                            دسترسی همیشگی
                                        @endif
                                    </div>
                                    <div class="progress" role="progressbar" aria-label="پیشرفت" aria-valuenow="{{ (int) $acEnrollment->progress_percent }}" aria-valuemin="0" aria-valuemax="100" style="height:6px;">
                                        <div class="progress-bar" style="width: {{ (int) $acEnrollment->progress_percent }}%"></div>
                                    </div>
                                    <div class="small text-secondary mt-1">{{ (int) $acEnrollment->progress_percent }}٪ پیشرفت</div>
                                </div>
                                <div class="flex-shrink-0">
                                    @if($acActive)
                                        <a href="{{ route('academy.learn', $acCourse->slug) }}" class="btn btn-primary btn-sm">{{ $acEnrollment->last_lesson_id ? 'ادامه' : 'شروع' }}</a>
                                    @else
                                        <a href="{{ route('academy.course', $acCourse->slug) }}" class="btn btn-outline-secondary btn-sm">صفحه‌ی دوره</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($certificates->isNotEmpty())
                <h2 class="h6 mb-3">گواهی‌های من</h2>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr><th>دوره</th><th>کد گواهی</th><th>تاریخ صدور</th></tr>
                        </thead>
                        <tbody>
                            @foreach($certificates as $acCertificate)
                                <tr>
                                    <td>{{ $acCertificate->course?->title ?? ($acCertificate->snapshot['course_title'] ?? '') }}</td>
                                    <td dir="ltr" class="text-end"><code>{{ $acCertificate->legacy_code ?? $acCertificate->code }}</code></td>{{-- گواهی منتقل‌شده: همان کد چاپ‌شده روی گواهی قدیم --}}
                                    <td>{{ \App\Support\JalaliDate::format($acCertificate->issued_at) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
