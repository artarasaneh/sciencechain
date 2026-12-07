<?php

namespace Modules\Academy\Import\Rocket;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Academy\Import\AccountDecisions;
use Modules\Academy\Import\ImportedPassword;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyFiles;
use Modules\Academy\Import\LegacyTime;
use Modules\Academy\Import\PhoneNumber;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;
use Spatie\Permission\Models\Role;

/**
 * کاربران Rocket LMS ⇐ کاربران هسته — ۲۰۲۶-۱۲-۰۷.
 *
 * - رمز: bcrypt همان‌طور می‌ماند؛ هش وردپرسی `$P$` داخل bcrypt پیچیده می‌شود (`$wpb$`) و در اولین
 *   ورود موفق bcrypt ساده می‌شود. هش خام نوشته می‌شود، چون cast `hashed` مدل هش وردپرسی را رمز
 *   می‌پنداشت و دوباره هش می‌کرد. پیچیدن هر هش حدود ربع ثانیه است (هزینه‌ی bcrypt تنظیمات).
 * - حساب کنارگذاشته (فهرست مدیر)، حذف‌شده در مبدأ یا ادغام‌شده ساخته نمی‌شود؛ ردیف خامش بدون هش
 *   رمز در `academy_legacy_records` می‌ماند تا بعداً بازگرداندنی باشد. حساب ادغام‌شده به حساب هدف
 *   نگاشت می‌شود، پس ثبت‌نام و سفارشش به همان می‌رسد.
 * - حسابی که با همان ایمیل از قبل در سایت هست (مثلاً مدیر سایت) همان شخص است: فقط جاهای خالیش پر
 *   می‌شود، رمز و نام و نقشش هرگز.
 * - اجرای دوباره: حسابی که هنوز در سایت تازه وارد نشده به‌روز می‌شود (رمز فقط اگر در مبدأ عوض شده)؛
 *   حسابی که وارد شده دست نمی‌خورد.
 * - نقش: همه `subscriber`، مثل ثبت‌نام تازه. نقش مدیر و مدرس مبدأ خودکار داده نمی‌شود.
 * - حساب کنارگذاشته یا حذف‌شده‌ای که `academy:legacy-restore` بازگردانده (نگاشت دارد) در اجرای بعدی
 *   دوباره کنار نمی‌رود: تصمیم سایت تازه بر فهرست و مبدأ مقدم است.
 */
final class UserImporter
{
    /** نوع نگاشت */
    public const ENTITY = 'user';

    /** اثر انگشت حسابی که از قبل در سایت بود و فقط پذیرفته شد */
    public const ADOPTED = 'adopted';

    /** اثر انگشت حسابی که در حساب دیگری ادغام شد */
    public const MERGED = 'merged';

    /** اندازه‌ی هر دسته؛ هر دسته تراکنش خودش است تا اجرای قطع‌شده از همان‌جا ادامه دهد */
    private const BATCH = 100;

    /** @var array<int, array{local_id: int, fingerprint: string|null}> */
    private array $mapped = [];

    /** @var array<string, int> ایمیل کوچک ⇐ شناسه‌ی کاربر سایت */
    private array $emails = [];

    /** @var array<int, object> حساب‌های ادغامی، برای دور دوم */
    private array $merges = [];

    private ?Role $role = null;

    /**
     * @param  string  $source
     * @param  ImportReport  $report
     * @param  LegacyFiles  $files
     * @param  AccountDecisions  $decisions
     * @param  bool  $dryRun  هش وردپرسی پیچیده نمی‌شود (فقط شمرده می‌شود)
     */
    public function __construct(
        private readonly string $source,
        private readonly ImportReport $report,
        private readonly LegacyFiles $files,
        private readonly AccountDecisions $decisions,
        private readonly bool $dryRun = false,
    ) {}

    /**
     * همه‌ی کاربران، دسته‌به‌دسته؛ ادغام‌ها در پایان (حساب هدف باید اول وارد شده باشد).
     *
     * @return void
     */
    public function run(): void
    {
        $this->load();

        DB::connection($this->source)->table('users')->orderBy('id')->chunkById(self::BATCH, function ($rows): void {
            DB::transaction(function () use ($rows): void {
                foreach ($rows as $row) {
                    $this->route($row);
                }
            });
        });

        DB::transaction(function (): void {
            foreach ($this->merges as $row) {
                $this->merge($row);
            }
        });
    }

    /**
     * بازگرداندن یک حساب کنارگذاشته از ردیف خامش (`academy_legacy_records`)، بدون دیتابیس مبدأ؛ برای
     * `academy:legacy-restore`. همان قواعد ورود: حساب هم‌ایمیل موجود فقط وصل می‌شود. ردیف خام هش رمز
     * ندارد، پس حساب تازه رمز قابل‌استفاده ندارد و صاحبش «فراموشی رمز» می‌زند.
     *
     * @param  ImportReport  $report
     * @param  object  $row  ردیف خام با ایمیل معتبر
     * @param  bool  $dryRun
     * @return int|null شناسه‌ی کاربر سایت
     */
    public static function restore(ImportReport $report, object $row, bool $dryRun = false): ?int
    {
        $importer = new self('', $report, new LegacyFiles(null, $dryRun), new AccountDecisions(), $dryRun);
        $importer->load();

        return DB::transaction(fn (): ?int => $importer->import($row));
    }

    /**
     * نگاشت‌ها، ایمیل‌های سایت و نقش پیش‌فرض.
     *
     * @return void
     */
    private function load(): void
    {
        $this->mapped = LegacyMap::allFor(CatalogImporter::SOURCE, self::ENTITY);
        foreach (DB::table('users')->get(['id', 'email']) as $user) {
            $this->emails[mb_strtolower(trim((string) $user->email))] = (int) $user->id;
        }
        $this->role = Schema::hasTable('roles')
            ? Role::query()->where('name', 'subscriber')->where('guard_name', 'web')->first()
            : null;
        if ($this->role === null) {
            $this->report->note('نقش subscriber در سایت نیست؛ به کاربران تازه نقشی داده نشد.');
        }
    }

    /**
     * سرنوشت یک ردیف: کنار، ادغام (دور دوم) یا ورود.
     *
     * @param  object  $row
     * @return void
     */
    private function route(object $row): void
    {
        $id = (int) $row->id;
        $this->report->add('نقش در مبدأ', (string) ($row->role_name ?? 'user'));
        // بازگردانده‌شده با academy:legacy-restore: دیگر کنار نمی‌رود
        $restored = isset($this->mapped[$id]) && $this->mapped[$id]['fingerprint'] !== self::MERGED;

        if (isset($this->decisions->skippedRocket[$id]) && ! $restored) {
            $this->keep($row, LegacyRecord::REASON_SKIPPED);
            $this->report->add('کاربر', 'کنار گذاشته (فهرست مدیر)');

            return;
        }

        if (! empty($row->deleted_at) && ! $restored) {
            $this->keep($row, LegacyRecord::REASON_DELETED);
            $this->report->add('کاربر', 'حذف‌شده در مبدأ (کنار رفت)');

            return;
        }

        if (isset($this->decisions->rocketMerges[$id])) {
            $this->merges[$id] = $row;

            return;
        }

        $this->import($row);
    }

    /**
     * ورود یا به‌روزرسانی یک حساب.
     *
     * @param  object  $row
     * @return int|null شناسه‌ی کاربر سایت
     */
    private function import(object $row): ?int
    {
        $id = (int) $row->id;
        $email = mb_strtolower(trim((string) ($row->email ?? '')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->keep($row, LegacyRecord::REASON_SKIPPED);
            $this->report->add('کاربر', 'ایمیل نامعتبر (کنار رفت)');

            return null;
        }

        $mapped = $this->mapped[$id] ?? null;
        if ($mapped !== null && $mapped['fingerprint'] === self::MERGED) {
            // دفعه‌ی قبل ادغام شده بود و حالا جدا وارد می‌شود: حساب هدف مال این ردیف نیست
            $mapped = null;
        }
        $user = $mapped !== null ? User::query()->find($mapped['local_id']) : null;

        if ($user === null && isset($this->emails[$email])) {
            return $this->adopt(User::query()->findOrFail($this->emails[$email]), $row);
        }

        if ($user !== null && $mapped['fingerprint'] === self::ADOPTED) {
            return $this->adopt($user, $row);
        }

        if ($user !== null && $user->last_login_at !== null) {
            $this->report->add('کاربر', 'در سایت تازه وارد شده (دست نخورد)');

            return (int) $user->id;
        }

        $created = $user === null;
        $user ??= new User();
        $fingerprint = ImportedPassword::fingerprint($row->password ?? null);

        $profile = $this->profile($row, $email);
        if (! $created) {
            // خانه‌ی خالی مبدأ چیزی را که مبدأ دیگر (ووکامرس) پر کرده پاک نمی‌کند
            $profile = array_filter($profile, fn ($value): bool => $value !== null);
            if ($profile['name'] === Str::before($email, '@') && filled($user->name)) {
                unset($profile['name']);
            }
        }
        $user->forceFill($profile);
        if ($created) {
            $user->forceFill([
                'created_at' => LegacyTime::fromUnix($row->created_at ?? null) ?? now(),
            ]);
        }

        if ($created || $mapped['fingerprint'] !== $fingerprint) {
            // هش خام، بیرون از cast «hashed»
            $user->setRawAttributes(['password' => ImportedPassword::hash($row->password ?? null, $this->report, $this->dryRun)] + $user->getAttributes());
        } else {
            $this->report->add('رمز', 'بدون تغییر');
        }

        $avatar = $this->files->import($row->avatar ?? null, $this->report, 'آواتار کاربر');
        if ($avatar !== null) {
            $user->avatar = $avatar;
        }

        $user->save();

        if ($created && $this->role !== null) {
            $user->assignRole($this->role);
        }

        LegacyMap::remember(CatalogImporter::SOURCE, self::ENTITY, $id, (int) $user->id, $fingerprint);
        $this->forgetKept($id);
        $this->mapped[$id] = ['local_id' => (int) $user->id, 'fingerprint' => $fingerprint];
        $this->emails[$email] = (int) $user->id;
        $this->report->add('کاربر', $created ? 'ساخته شد' : 'به‌روز شد');

        return (int) $user->id;
    }

    /**
     * حساب موجودِ هم‌ایمیل: همان شخص است. فقط جاهای خالی پر می‌شود؛ رمز، نام، وضعیت و نقش نه.
     *
     * @param  User  $user
     * @param  object  $row
     * @return int
     */
    private function adopt(User $user, object $row): int
    {
        $profile = $this->profile($row, (string) $user->email);
        foreach (['phone', 'bio', 'email_verified_at'] as $field) {
            if (blank($user->{$field}) && $profile[$field] !== null) {
                $user->{$field} = $profile[$field];
            }
        }

        if (blank($user->avatar)) {
            $avatar = $this->files->import($row->avatar ?? null, $this->report, 'آواتار کاربر');
            if ($avatar !== null) {
                $user->avatar = $avatar;
            }
        }

        $user->save();

        LegacyMap::remember(CatalogImporter::SOURCE, self::ENTITY, (int) $row->id, (int) $user->id, self::ADOPTED);
        $this->forgetKept((int) $row->id);
        $this->mapped[(int) $row->id] = ['local_id' => (int) $user->id, 'fingerprint' => self::ADOPTED];
        $this->report->add('کاربر', 'حساب هم‌ایمیل موجود (فقط جاهای خالی پر شد)');

        return (int) $user->id;
    }

    /**
     * حساب ادغامی ⇐ نگاشت به حساب هدف، و ردیف خامش برای جداکردن بعدی.
     *
     * @param  object  $row
     * @return void
     */
    private function merge(object $row): void
    {
        $id = (int) $row->id;
        [$targetSource, $targetId] = $this->decisions->rocketMerges[$id];
        $target = $targetSource === AccountDecisions::ROCKET
            ? ($this->mapped[$targetId]['local_id'] ?? null)
            : LegacyMap::localId('woocommerce', self::ENTITY, $targetId);

        if ($target === null) {
            $this->report->add('کاربر', 'هدف ادغام وارد نشده (جدا وارد شد)');
            $this->import($row);

            return;
        }

        // شماره‌ی همان شخص اگر حساب هدف شماره ندارد
        $phone = PhoneNumber::normalize($row->mobile ?? null);
        if ($phone !== null) {
            User::query()->whereKey($target)->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', ''))->update(['phone' => $phone]);
        }

        LegacyMap::remember(CatalogImporter::SOURCE, self::ENTITY, $id, (int) $target, self::MERGED);
        $this->mapped[$id] = ['local_id' => (int) $target, 'fingerprint' => self::MERGED];
        $this->keep($row, LegacyRecord::REASON_MERGED, (int) $target);
        $this->report->add('کاربر', 'در حساب دیگر ادغام شد');
    }

    /**
     * فیلدهای پروفایل از ردیف مبدأ.
     *
     * @param  object  $row
     * @param  string  $email
     * @return array<string, mixed>
     */
    private function profile(object $row, string $email): array
    {
        $name = trim((string) ($row->full_name ?? ''));
        $phone = PhoneNumber::normalize($row->mobile ?? null);
        $active = ($row->status ?? 'active') !== 'inactive' && ! (bool) ($row->ban ?? false);

        $this->report->add('موبایل', match (true) {
            $phone === null                          => 'خالی یا نامعتبر',
            PhoneNumber::iranMobile($phone) !== null => 'موبایل ایران (یکسان شد)',
            default                                  => 'شماره‌ی دیگر (خام ماند)',
        });
        if (! $active) {
            $this->report->add('وضعیت', 'غیرفعال');
        } elseif (($row->status ?? 'active') === 'pending') {
            $this->report->add('وضعیت', 'در انتظار تأیید در مبدأ (فعال وارد شد)');
        }

        return [
            'name'              => $name !== '' ? Str::limit($name, 250, '') : Str::before($email, '@'),
            'email'             => $email,
            'bio'               => trim((string) ($row->bio ?? '')) ?: null,
            'phone'             => $phone,
            'is_active'         => $active,
            'email_verified_at' => ! empty($row->verified) ? (LegacyTime::fromUnix($row->created_at ?? null) ?? now()) : null,
        ];
    }

    /**
     * حسابی که حالا وارد شد دیگر «کنارگذاشته» نیست (مثلاً فهرست مدیر عوض شده).
     *
     * @param  int  $legacyId
     * @return void
     */
    private function forgetKept(int $legacyId): void
    {
        LegacyRecord::query()->where('source', CatalogImporter::SOURCE)->where('entity', self::ENTITY)
            ->where('legacy_id', $legacyId)->delete();
    }

    /**
     * ردیف خام بدون هش رمز و بدون مقدار باینری (ستون مکان Rocket از نوع POINT است).
     *
     * @param  object  $row
     * @param  string  $reason
     * @param  int|null  $mergedInto
     * @return void
     */
    private function keep(object $row, string $reason, ?int $mergedInto = null): void
    {
        $payload = [];
        foreach ((array) $row as $key => $value) {
            if (is_string($value) && ! mb_check_encoding($value, 'UTF-8')) {
                continue;
            }
            $payload[$key] = $value;
        }

        LegacyRecord::keep(CatalogImporter::SOURCE, self::ENTITY, (int) $row->id, $reason, $payload, $mergedInto);
    }
}
