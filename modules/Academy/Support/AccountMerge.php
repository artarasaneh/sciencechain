<?php

namespace Modules\Academy\Support;

use App\Support\UserMerge\MergeContext;
use App\Support\UserMerge\UserReferences;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Academy\Import\EnrollmentClaims;
use Modules\Academy\Import\Rocket\CatalogImporter;
use Modules\Academy\Import\Rocket\UserImporter as RocketUsers;
use Modules\Academy\Import\WooCommerce\UserImporter as WooUsers;

/**
 * ماژول آموزش در ادغام دو حساب یک نفر (`users:merge` هسته) — ۲۰۲۶-۱۲-۰۸.
 *
 * هر (کاربر، دوره) یک ثبت‌نام و یک گواهی دارد و هر (کاربر، جلسه) یک ردیف پیشرفت، پس دوره‌ای که در هر
 * دو حساب هست یکی می‌شود، نه جابه‌جا:
 *
 * - پیشرفت جلسه: تمام‌شده اگر در یکی تمام شده (زودترین تاریخ)، و جای پخش بیشترینِ دو.
 * - ثبت‌نام: ردیفی می‌ماند که الان دسترسی می‌دهد (لغونشده، منقضی‌نشده)، بعد ادعای قوی‌تر (خرید پولی >
 *   رایگان > دستی، همان رده‌ی واردکننده `EnrollmentClaims::rank()`)، بعد «با سفارش»، بعد ردیف حساب
 *   ماندنی. منبع، سفارش و مبلغ همان ردیف می‌ماند (مبلغ‌ها جمع نمی‌شوند و لغو سفارش همان ردیف را می‌بندد)؛
 *   انقضا مادام‌العمر اگر یکی از دو ردیف لغونشده مادام‌العمر است وگرنه دیرترین؛ شروع مثل واردکننده
 *   (تاریخ خرید و رایگان بر تاریخ ردیف دستی مقدم)؛ پایان زودترین. درصد پیشرفت از جلسه‌های یکی‌شده
 *   دوباره حساب می‌شود.
 * - گواهی: منتقل می‌شود، مگر حساب ماندنی گواهی همان دوره را داشته باشد؛ آن‌وقت روی حساب ادغامی
 *   می‌ماند تا شماره‌اش (شاید چاپ‌شده) همچنان استعلام شود.
 * - نگاشت سامانه‌ی قبلی: حساب‌های Rocket و ووکامرس که به حساب ادغامی نگاشت شده بودند به حساب ماندنی
 *   نگاشت می‌شوند با اثر انگشت «پذیرفته» (`adopted`/`matched`)، پس اجرای دوباره‌ی واردکننده فقط
 *   جاهای خالی حساب ماندنی را پر می‌کند: نه حساب جدا می‌سازد، نه ایمیل و رمز حساب ماندنی را با ردیف
 *   قدیمی بازنویسی می‌کند. نگاشتِ «ادغام» فایل تصمیم‌ها همان می‌ماند.
 */
final class AccountMerge
{
    /** بخش ثبت‌نام در گزارش */
    private const ENROLLMENT = 'ثبت‌نام دوره';

    /** بخش گواهی در گزارش */
    private const CERTIFICATE = 'گواهی دوره';

    /** بخش نگاشت سامانه‌ی قبلی در گزارش */
    private const LEGACY = 'حساب سامانه‌ی قبلی';

    /**
     * ثبت در رجیستری هسته (هسته‌ی قدیمیِ بی رجیستری ⇐ هیچ).
     *
     * @return void
     */
    public static function register(): void
    {
        if (! class_exists(UserReferences::class)) {
            return;
        }

        UserReferences::register(
            'academy',
            ['course_lesson_progress.user_id', 'course_enrollments.user_id', 'course_certificates.user_id'],
            'آموزش',
            self::merge(...)
        );
        UserReferences::register('academy-legacy', [], self::LEGACY, self::legacy(...));
    }

    /**
     * پیشرفت، ثبت‌نام و گواهی.
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    public static function merge(MergeContext $ctx): void
    {
        if (! $ctx->has('course_enrollments')) {
            return;
        }

        $courses = DB::table('course_enrollments')->where('user_id', $ctx->dropId())->pluck('course_id')
            ->merge(DB::table('course_lesson_progress')->where('user_id', $ctx->dropId())->distinct()->pluck('course_id'))
            ->map(fn ($id): int => (int) $id)->unique()->values();

        $ctx->moveUnique('course_lesson_progress', 'user_id', ['lesson_id'], 'پیشرفت جلسه', static fn (object $keep, object $drop): array => [
            'position_seconds' => max((int) $keep->position_seconds, (int) $drop->position_seconds),
            'completed_at'     => self::earliest($keep->completed_at, $drop->completed_at),
            'updated_at'       => self::latest($keep->updated_at, $drop->updated_at),
        ]);

        self::enrollments($ctx);

        // درصد، آخرین جلسه و تاریخ پایان از جلسه‌های یکی‌شده (فقط جلسه‌ی منتشرشده)
        foreach ($courses as $courseId) {
            EnrollmentClaims::syncProgress($ctx->keepId(), $courseId);
        }

        self::certificates($ctx);
    }

    /**
     * نگاشت حساب‌های سامانه‌ی قبلی و ادغام‌های زمان ورود.
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    public static function legacy(MergeContext $ctx): void
    {
        if ($ctx->has('academy_legacy_map')) {
            $maps = DB::table('academy_legacy_map')->where('entity', RocketUsers::ENTITY)->where('local_id', $ctx->dropId())->orderBy('id')->get();
            foreach ($maps as $map) {
                $fingerprint = match (true) {
                    $map->fingerprint === RocketUsers::MERGED => $map->fingerprint,
                    $map->source === CatalogImporter::SOURCE  => RocketUsers::ADOPTED,
                    $map->source === WooUsers::SOURCE         => WooUsers::MATCHED,
                    default                                   => $map->fingerprint,
                };
                $ctx->update('academy_legacy_map', $map, ['local_id' => $ctx->keepId(), 'fingerprint' => $fingerprint]);
                $ctx->count(self::LEGACY, 'به حساب ماندنی نگاشت شد');
            }
            if ($maps->isNotEmpty()) {
                $ctx->note('اجرای دوباره‌ی واردکننده‌ها برای حساب قدیمیِ این شخص حساب جدا نمی‌سازد و فقط جاهای خالی حساب ماندنی را پر می‌کند.');
            }
        }

        if ($ctx->hasColumn('academy_legacy_records', 'merged_into')) {
            foreach (DB::table('academy_legacy_records')->where('merged_into', $ctx->dropId())->orderBy('id')->get() as $record) {
                $ctx->update('academy_legacy_records', $record, ['merged_into' => $ctx->keepId()]);
                $ctx->count(self::LEGACY, 'ادغام زمان ورود به حساب ماندنی اشاره می‌کند');
            }
        }
    }

    /**
     * ثبت‌نام‌ها.
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    private static function enrollments(MergeContext $ctx): void
    {
        $kept = DB::table('course_enrollments')->where('user_id', $ctx->keepId())->get()->keyBy('course_id');

        foreach (DB::table('course_enrollments')->where('user_id', $ctx->dropId())->orderBy('id')->get() as $row) {
            $mine = $kept->get($row->course_id);
            if ($mine === null) {
                DB::table('course_enrollments')->where('id', $row->id)->update(['user_id' => $ctx->keepId()]);
                $ctx->moved('course_enrollments', 'user_id', [$row->id]);
                $ctx->count(self::ENROLLMENT, MergeContext::MOVED);

                continue;
            }

            // برابری ⇐ ردیف حساب ماندنی
            [$winner, $loser] = self::enrollmentScore($row) > self::enrollmentScore($mine) ? [$row, $mine] : [$mine, $row];
            $values = self::combineEnrollments($winner, $loser) + ['user_id' => $ctx->keepId()];

            // اول پاک: legacy_sale_id یکتاست و ممکن است از ردیف پاک‌شده بیاید
            DB::table('course_enrollments')->where('id', $loser->id)->delete();
            $ctx->deleted('course_enrollments', [$loser]);
            $ctx->update('course_enrollments', $winner, $values);
            if ((int) $winner->user_id === $ctx->dropId()) {
                $ctx->moved('course_enrollments', 'user_id', [$winner->id]);
            }
            $ctx->count(self::ENROLLMENT, MergeContext::JOINED);
        }
    }

    /**
     * رتبه‌ی یک ثبت‌نام برای ماندن: دسترسی الان، بعد رده‌ی ادعا، بعد «با سفارش».
     *
     * @param  object  $row
     * @return list<int>
     */
    private static function enrollmentScore(object $row): array
    {
        $open = $row->revoked_at === null;

        return [
            $open ? 1 : 0,
            $open && ($row->expires_at === null || Carbon::parse($row->expires_at)->isFuture()) ? 1 : 0,
            EnrollmentClaims::rank((string) $row->source, (int) $row->amount_paid),
            $row->order_id !== null ? 1 : 0,
        ];
    }

    /**
     * ستون‌های ردیف ماندنی از هر دو ثبت‌نام.
     *
     * @param  object  $winner
     * @param  object  $loser
     * @return array<string, mixed>
     */
    private static function combineEnrollments(object $winner, object $loser): array
    {
        $rows = [$winner, $loser];
        $values = [];

        // انقضا فقط از ردیف‌های لغونشده؛ ردیف ماندنیِ لغوشده (هر دو لغوشده) همان می‌ماند
        if ($winner->revoked_at === null) {
            $open = array_values(array_filter($rows, static fn (object $row): bool => $row->revoked_at === null));
            $expiries = array_map(static fn (object $row) => $row->expires_at, $open);
            $values['expires_at'] = in_array(null, $expiries, true)
                ? null
                : array_reduce($expiries, static fn ($carry, $date) => self::latest($carry, $date));
        }

        // شروع: زودترین تاریخ از رده‌ی بالاتر (خرید و رایگان بر دستی/مهاجرت، مثل EnrollmentClaims)
        $starts = array_values(array_filter($rows, static fn (object $row): bool => $row->started_at !== null));
        usort($starts, static fn (object $a, object $b): int => [self::tier($b), Carbon::parse($a->started_at)->getTimestamp()]
            <=> [self::tier($a), Carbon::parse($b->started_at)->getTimestamp()]);
        $values['started_at'] = $starts[0]->started_at ?? null;

        $values['completed_at'] = self::earliest($winner->completed_at, $loser->completed_at);
        $values['legacy_sale_id'] = $winner->legacy_sale_id ?? $loser->legacy_sale_id;
        $values['last_lesson_id'] = $winner->last_lesson_id ?? $loser->last_lesson_id;
        $values['progress_percent'] = max((int) $winner->progress_percent, (int) $loser->progress_percent);
        $values['created_at'] = self::earliest($winner->created_at, $loser->created_at);
        $values['updated_at'] = now();

        return $values;
    }

    /**
     * گواهی‌ها: گواهی دوره‌ای که حساب ماندنی ندارد منتقل می‌شود؛ گواهی دوره‌ای که هر دو دارند روی
     * حساب ادغامی می‌ماند (هر (کاربر، دوره) یک گواهی است و شماره‌ی هر دو ممکن است چاپ یا جایی
     * گذاشته شده باشد: پاک‌کردن استعلامش را می‌شکست).
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    private static function certificates(MergeContext $ctx): void
    {
        if (! $ctx->has('course_certificates')) {
            return;
        }

        $kept = DB::table('course_certificates')->where('user_id', $ctx->keepId())->pluck('course_id')
            ->map(fn ($id): int => (int) $id)->flip();

        foreach (DB::table('course_certificates')->where('user_id', $ctx->dropId())->orderBy('id')->get(['id', 'course_id']) as $row) {
            if ($kept->has((int) $row->course_id)) {
                $ctx->count(self::CERTIFICATE, 'هر دو حساب داشتند (روی حساب ادغامی ماند)');
                $ctx->note('گواهی دوره‌ای که هر دو حساب داشتند روی حساب ادغامی ماند تا شماره‌اش همچنان استعلام شود؛ پنل شخص گواهی حساب ماندنی را نشان می‌دهد.');

                continue;
            }

            DB::table('course_certificates')->where('id', $row->id)->update(['user_id' => $ctx->keepId()]);
            $ctx->moved('course_certificates', 'user_id', [$row->id]);
            $ctx->count(self::CERTIFICATE, MergeContext::MOVED);
        }
    }

    /**
     * رده‌ی تاریخ شروع: ادعای خرید یا رایگان ۱، دستی و مهاجرت ۰.
     *
     * @param  object  $row
     * @return int
     */
    private static function tier(object $row): int
    {
        return EnrollmentClaims::rank((string) $row->source, (int) $row->amount_paid) >= 2 ? 1 : 0;
    }

    /**
     * زودترینِ دو زمان (null یعنی «نیست»).
     *
     * @param  mixed  $a
     * @param  mixed  $b
     * @return mixed
     */
    private static function earliest(mixed $a, mixed $b): mixed
    {
        if ($a === null || $b === null) {
            return $a ?? $b;
        }

        return Carbon::parse($a)->lte(Carbon::parse($b)) ? $a : $b;
    }

    /**
     * دیرترینِ دو زمان (null یعنی «نیست»).
     *
     * @param  mixed  $a
     * @param  mixed  $b
     * @return mixed
     */
    private static function latest(mixed $a, mixed $b): mixed
    {
        if ($a === null || $b === null) {
            return $a ?? $b;
        }

        return Carbon::parse($a)->gte(Carbon::parse($b)) ? $a : $b;
    }
}
