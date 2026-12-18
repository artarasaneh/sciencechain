<?php

namespace Modules\Academy\Support;

use Illuminate\Database\Eloquent\Builder;
use Modules\Academy\Models\AcademyOrder;
use Modules\Academy\Models\Course;

final class CourseMetrics
{
    public static function query(): Builder
    {
        return Course::query()
            ->with(['category:id,name', 'instructor:id,name'])
            ->withCount([
                'enrollments as students_count' => fn (Builder $query) => $query->whereNull('revoked_at'),
                'orders as sales_count' => fn (Builder $query) => $query->paid(),
            ])
            ->addSelect([
                'revenue_rials' => AcademyOrder::query()
                    ->paid()->whereColumn('academy_orders.course_id', 'courses.id')
                    ->selectRaw("COALESCE(SUM(CASE WHEN currency = 'IRT' THEN amount * 10 ELSE amount END), 0)"),
            ]);
    }
}
