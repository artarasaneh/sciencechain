{{-- کارت یک دوره در فهرست (همان قالب کارت فروشگاهِ قالب: card h-100 border-0 shadow-sm). ورودی: $course
     (با category، instructor و published_lessons_count؛ product وقتی فروشگاه فعال است). --}}
@php
    $acUrl = route('academy.course', $course->slug);
    $acProduct = ! $course->is_free && $course->relationLoaded('product') ? $course->product : null;
    $acOnSale = $acProduct !== null && (int) $acProduct->compare_price > (int) $acProduct->price;
@endphp
<div class="col">
    <article class="card h-100 border-0 shadow-sm ac-course-card">
        <a href="{{ $acUrl }}" class="text-decoration-none position-relative">
            @if($course->cover)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($course->cover) }}"{!! \App\Support\ResponsiveImage::attrs($course->cover, false, \App\Support\ResponsiveImage::SIZES_CARD) !!} class="card-img-top" alt="{{ $course->title }}" loading="lazy" style="aspect-ratio:16/9;object-fit:cover;">
            @else
                <span class="card-img-top d-flex align-items-center justify-content-center bg-body-secondary text-secondary" style="aspect-ratio:16/9;"><i class="fa-solid fa-graduation-cap fa-2x" aria-hidden="true"></i></span>
            @endif
            @if($acOnSale)
                <span class="badge bg-danger position-absolute top-0 end-0 m-2">{{ (int) $acProduct->discount_percent }}٪</span>
            @endif
        </a>
        <div class="card-body d-flex flex-column">
            @if($course->category)
                <div class="small text-secondary mb-1">{{ $course->category->name }}</div>
            @endif
            <a href="{{ $acUrl }}" class="text-decoration-none text-body">
                <h2 class="h6 mb-2">{{ $course->title }}</h2>
            </a>
            <div class="small text-secondary d-flex flex-wrap gap-3 mb-3">
                @if($course->instructor)
                    <span><i class="fa-regular fa-user me-1" aria-hidden="true"></i>{{ $course->instructor->name }}</span>
                @endif
                @if((int) $course->published_lessons_count > 0)
                    <span><i class="fa-regular fa-circle-play me-1" aria-hidden="true"></i>{{ (int) $course->published_lessons_count }} جلسه</span>
                @endif
            </div>
            <div class="mt-auto d-flex align-items-center gap-2">
                @if($course->is_free)
                    <span class="badge bg-success">رایگان</span>
                @elseif($acProduct)
                    <span class="fw-bold">{{ \Modules\Academy\Support\CoursePrice::format($acProduct->price) }}</span>
                    @if($acOnSale)
                        <span class="text-decoration-line-through small text-secondary">{{ \App\Support\Price::number((float) $acProduct->compare_price) }}</span>
                    @endif
                @endif
            </div>
        </div>
    </article>
</div>
