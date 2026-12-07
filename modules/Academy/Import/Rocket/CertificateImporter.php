<?php

namespace Modules\Academy\Import\Rocket;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyTime;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCertificate;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;

/**
 * گواهی‌های دوره‌ی Rocket LMS ⇐ گواهی ماژول آموزش — ۲۰۲۶-۱۲-۰۷.
 *
 * کد چاپ‌شده روی گواهی Rocket شناسه‌ی همان ردیف است، پس در `legacy_code` می‌ماند تا استعلام گواهی‌های
 * قدیمی جواب بدهد؛ هر گواهی کد تازه‌ی خودش را هم می‌گیرد. تاریخ صدور همان تاریخ Rocket است و نام
 * دانشجو و عنوان دوره در `snapshot` (کلیدهای `student_name` و `course_title`) نگه داشته می‌شود.
 * گواهی آزمون، دوره‌ی حذف‌شده یا دانشجوی واردنشده بایگانی می‌شود. گواهی‌ای که سایت تازه برای همان
 * دانشجو و دوره صادر کرده دست نمی‌خورد.
 */
final class CertificateImporter
{
    /** نوع ردیف کنارگذاشته */
    public const ENTITY = 'certificate';

    /**
     * @param  string  $source
     * @param  ImportReport  $report
     */
    public function __construct(
        private readonly string $source,
        private readonly ImportReport $report,
    ) {}

    /**
     * همه‌ی گواهی‌ها در یک تراکنش (شمارشان کم است).
     *
     * @return void
     */
    public function run(): void
    {
        $users = [];
        foreach (LegacyMap::allFor(CatalogImporter::SOURCE, UserImporter::ENTITY) as $rocketId => $map) {
            $users[$rocketId] = $map['local_id'];
        }
        $courses = Course::query()->whereNotNull('legacy_id')->get()->keyBy('legacy_id');

        DB::transaction(function () use ($users, $courses): void {
            foreach (DB::connection($this->source)->table('certificates')->orderBy('id')->get() as $row) {
                $id = (int) $row->id;
                $course = $courses->get((int) ($row->webinar_id ?? 0));
                $user = isset($users[(int) $row->student_id]) ? User::query()->find($users[(int) $row->student_id]) : null;

                if (($row->type ?? 'course') !== 'course' || $course === null || $user === null) {
                    LegacyRecord::keep(CatalogImporter::SOURCE, self::ENTITY, $id, LegacyRecord::REASON_SKIPPED, (array) $row);
                    $this->report->add('گواهی', ($row->type ?? 'course') !== 'course' ? 'گواهی آزمون (بایگانی شد)' : 'دوره یا دانشجوی واردنشده (بایگانی شد)');

                    continue;
                }

                $certificate = CourseCertificate::query()->where('legacy_code', (string) $id)->first();
                $existing = CourseCertificate::query()->where('user_id', $user->id)->where('course_id', $course->id)->first();
                if ($certificate === null && $existing !== null) {
                    $this->report->add('گواهی', 'سایت تازه برای همین دوره صادر کرده (دست نخورد)');

                    continue;
                }

                $created = $certificate === null;
                $certificate ??= new CourseCertificate(['code' => CourseCertificate::newCode()]);
                $certificate->fill([
                    'user_id'     => $user->id,
                    'course_id'   => $course->id,
                    'legacy_code' => (string) $id,
                    'issued_at'   => LegacyTime::fromUnix($row->created_at ?? null) ?? now(),
                    'snapshot'    => ['student_name' => $user->name, 'course_title' => $course->title],
                ])->save();

                LegacyRecord::query()->where('source', CatalogImporter::SOURCE)->where('entity', self::ENTITY)->where('legacy_id', $id)->delete();
                $this->report->add('گواهی', $created ? 'ساخته شد' : 'به‌روز شد');
            }
        });
    }
}
