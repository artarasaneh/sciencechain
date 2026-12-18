<?php

namespace Modules\Academy\Support;

use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Academy\Models\AcademyOrder;
use Modules\Academy\Models\Course;

final class InstructorDirectory
{
    public const STATES = [
        'active' => 'دارای دسترسی',
        'unlinked' => 'بدون حساب متصل',
        'inactive' => 'حساب غیرفعال',
    ];

    public const SORTS = [
        'recent' => 'تازه‌ترین ثبت',
        'oldest' => 'قدیمی‌ترین ثبت',
        'name' => 'نام مدرس',
        'sales' => 'بیشترین فروش دوره',
    ];

    private const REGISTERED_AT = 'COALESCE(instructor_users.created_at, team_members.created_at)';

    public static function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'status' => ['nullable', Rule::in(array_keys(self::STATES))],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ], [], ['from' => 'تاریخ شروع', 'to' => 'تاریخ پایان']);
    }

    public static function counts(): array
    {
        $totals = DB::table('team_members')->leftJoin('academy_instructors', 'team_members.id', '=', 'academy_instructors.team_member_id')
            ->leftJoin('users as instructor_users', 'academy_instructors.user_id', '=', 'instructor_users.id')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COUNT(CASE WHEN instructor_users.is_active = 1 THEN 1 END) AS active')
            ->selectRaw('COUNT(CASE WHEN instructor_users.id IS NULL THEN 1 END) AS unlinked')
            ->selectRaw('COUNT(CASE WHEN instructor_users.is_active = 0 THEN 1 END) AS inactive')->first();

        return (array) $totals;
    }

    public static function query(array $filters): Builder
    {
        $courses = Course::query()->whereColumn('courses.instructor_id', 'team_members.id');
        $sales = AcademyOrder::query()->paid()->whereIn('course_id', (clone $courses)->select('courses.id'));
        $purchases = AcademyOrder::query()->paid()->whereColumn('academy_orders.user_id', 'instructor_users.id');
        $query = TeamMember::query()->leftJoin('academy_instructors', 'team_members.id', '=', 'academy_instructors.team_member_id')
            ->leftJoin('users as instructor_users', 'academy_instructors.user_id', '=', 'instructor_users.id')
            ->select(['team_members.*', 'instructor_users.id as account_id', 'instructor_users.email as account_email',
                'instructor_users.phone as account_phone', 'instructor_users.is_active as account_active'])
            ->selectRaw(self::REGISTERED_AT.' AS registered_at')
            ->selectSub((clone $courses)->selectRaw('COUNT(*)'), 'courses_count')
            ->selectSub((clone $sales)->selectRaw('COUNT(*)'), 'sales_count')
            ->selectSub($sales->revenueInRials(), 'sales_rials')
            ->selectSub((clone $purchases)->selectRaw('COUNT(*)'), 'purchases_count')
            ->selectSub($purchases->revenueInRials(), 'purchases_rials')
            ->withCasts(['registered_at' => 'datetime', 'account_active' => 'boolean']);

        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function (Builder $members) use ($pattern): void {
                foreach (['team_members.name', 'team_members.email', 'team_members.phone', 'instructor_users.email', 'instructor_users.phone'] as $column) {
                    $members->orWhereRaw("$column LIKE ? ESCAPE '!'", [$pattern]);
                }
            });
        }
        if (isset($filters['from'])) {
            $query->whereRaw(self::REGISTERED_AT.' >= ?', [$filters['from']]);
        }
        if (isset($filters['to'])) {
            $query->whereRaw(self::REGISTERED_AT.' < ?', [Carbon::parse($filters['to'])->addDay()->toDateString()]);
        }

        match ($filters['status'] ?? null) {
            'active' => $query->where('instructor_users.is_active', true),
            'inactive' => $query->where('instructor_users.is_active', false),
            'unlinked' => $query->whereNull('instructor_users.id'),
            default => null,
        };

        match ($filters['sort'] ?? 'recent') {
            'oldest' => $query->orderBy('registered_at'),
            'name' => $query->orderBy('team_members.name'),
            'sales' => $query->orderByDesc('sales_count')->orderByDesc('registered_at'),
            default => $query->orderByDesc('registered_at'),
        };

        return $query->orderByDesc('team_members.id');
    }

    public static function state(TeamMember $member): string
    {
        if ($member->account_id === null) {
            return 'unlinked';
        }

        return $member->account_active ? 'active' : 'inactive';
    }
}
