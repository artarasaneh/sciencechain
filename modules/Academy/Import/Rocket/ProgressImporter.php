<?php

namespace Modules\Academy\Import\Rocket;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Academy\Import\EnrollmentClaims;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyTime;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LessonProgress;

/**
 * پیشرفت Rocket LMS (`course_learning`: جلسه‌ی دیده‌شده) ⇐ جلسه‌ی تمام‌شده — ۲۰۲۶-۱۲-۰۷.
 *
 * هر ردیف یک جلسه‌ی فایلی است که کاربر «دیدم» زده؛ تاریخش تاریخ پایان جلسه می‌شود (زودترین، اگر
 * کاربر در سایت تازه هم تمامش کرده). بعد درصد پیشرفت ثبت‌نام‌های همان کاربر و دوره از نو حساب
 * می‌شود؛ ثبت‌نامی که بعداً از ووکامرس ساخته شود پیشرفتش را خودش برمی‌دارد.
 */
final class ProgressImporter
{
    /** اندازه‌ی هر دسته */
    private const BATCH = 500;

    /** @var array<int, int> */
    private array $users = [];

    /** @var Collection<int, CourseLesson> شناسه‌ی فایل Rocket ⇐ جلسه */
    private Collection $lessons;

    /** @var array<string, array{0: int, 1: int}> کاربر و دوره‌هایی که باید از نو حساب شوند */
    private array $touched = [];

    /**
     * @param  string  $source
     * @param  ImportReport  $report
     */
    public function __construct(
        private readonly string $source,
        private readonly ImportReport $report,
    ) {}

    /**
     * همه‌ی ردیف‌ها، سپس محاسبه‌ی دوباره‌ی درصدها.
     *
     * @return void
     */
    public function run(): void
    {
        foreach (LegacyMap::allFor(CatalogImporter::SOURCE, UserImporter::ENTITY) as $rocketId => $map) {
            $this->users[$rocketId] = $map['local_id'];
        }
        $this->lessons = CourseLesson::query()->whereNotNull('legacy_id')->get(['id', 'course_id', 'legacy_id'])->keyBy('legacy_id');

        DB::connection($this->source)->table('course_learning')->orderBy('id')->chunkById(self::BATCH, function (Collection $rows): void {
            DB::transaction(function () use ($rows): void {
                foreach ($rows as $row) {
                    $this->import($row);
                }
            });
        });

        DB::transaction(function (): void {
            foreach ($this->touched as [$userId, $courseId]) {
                EnrollmentClaims::syncProgress($userId, $courseId);
            }
        });
        $this->report->add('پیشرفت', 'کاربر و دوره‌ی حساب‌شده', count($this->touched));
    }

    /**
     * یک جلسه‌ی دیده‌شده.
     *
     * @param  object  $row
     * @return void
     */
    private function import(object $row): void
    {
        $lesson = ! empty($row->file_id) ? $this->lessons->get((int) $row->file_id) : null;
        $userId = $this->users[(int) ($row->user_id ?? 0)] ?? null;
        if ($lesson === null || $userId === null) {
            $this->report->add('پیشرفت', match (true) {
                empty($row->file_id) => 'جلسه‌ی غیرفایلی (وارد نشد)',
                $lesson === null     => 'جلسه‌ی واردنشده',
                default              => 'کاربر واردنشده',
            });

            return;
        }

        $completedAt = LegacyTime::fromUnix($row->created_at ?? null) ?? now();
        $progress = LessonProgress::query()->firstOrNew(['user_id' => $userId, 'lesson_id' => $lesson->id]);
        $progress->course_id = (int) $lesson->course_id;
        if ($progress->completed_at === null || $completedAt->lt($progress->completed_at)) {
            $progress->completed_at = $completedAt;
        }
        $created = ! $progress->exists;
        if ($progress->isDirty()) {
            $progress->save();
        }

        $this->touched[$userId . ':' . $lesson->course_id] = [$userId, (int) $lesson->course_id];
        $this->report->add('پیشرفت', $created ? 'جلسه‌ی تمام‌شده وارد شد' : 'از قبل بود');
    }
}
