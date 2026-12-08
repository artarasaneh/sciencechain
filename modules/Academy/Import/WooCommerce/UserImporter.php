<?php

namespace Modules\Academy\Import\WooCommerce;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Academy\Import\AccountDecisions;
use Modules\Academy\Import\ImportedPassword;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyTime;
use Modules\Academy\Import\PhoneNumber;
use Modules\Academy\Import\Rocket\CatalogImporter;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;
use Spatie\Permission\Models\Role;

/**
 * کاربران وردپرس/ووکامرس ⇐ کاربران هسته — ۲۰۲۶-۱۲-۰۷.
 *
 * بعد از کاربران Rocket اجرا می‌شود (اگر سایت Rocket هم داشته): بیشتر خریداران ووکامرس همان
 * کاربران Rocket‌اند و با ایمیل یکی می‌شوند.
 *
 * - حساب هم‌ایمیل موجود همان شخص است: فقط جاهای خالی پر می‌شود (شماره از `billing_phone`، نام
 *   واقعی جای نامی که از ایمیل ساخته شده بود، بیوگرافی)؛ رمز، ایمیل، وضعیت و نقش هرگز.
 * - ایمیلی که مال حساب Rocket ادغام‌شده است ⇐ به حساب هدف همان ادغام وصل می‌شود.
 * - تصمیم ادغام (`wp_id` در فایل تصمیم‌ها) ⇐ نگاشت به حساب هدف، ردیف خام برای جداکردن بعدی.
 * - حساب فقط-وردپرسی ساخته می‌شود: هش `$P$` پیچیده (`$wpb$`)، تاریخ عضویت از `user_registered`
 *   (UTC)، نقش `subscriber`. اجرای دوباره رمز را فقط وقتی هش مبدأ عوض شده دوباره می‌پیچد و
 *   حسابی را که در سایت تازه وارد شده دست نمی‌زند.
 */
final class UserImporter
{
    /** نام مبدأ در نگاشت‌ها */
    public const SOURCE = 'woocommerce';

    /** نوع نگاشت */
    public const ENTITY = 'user';

    /** اثر انگشت حسابی که از قبل بود و فقط وصل شد */
    public const MATCHED = 'matched';

    /** اثر انگشت حسابی که در حساب دیگری ادغام شد */
    public const MERGED = 'merged';

    /** اندازه‌ی هر دسته، هر دسته یک تراکنش */
    private const BATCH = 100;

    /** متاهایی که خوانده می‌شوند */
    private const META = ['first_name', 'last_name', 'billing_first_name', 'billing_last_name', 'billing_phone', 'description'];

    /** @var array<int, array{local_id: int, fingerprint: string|null}> */
    private array $mapped = [];

    /** @var array<string, int> ایمیل کوچک ⇐ شناسه‌ی کاربر سایت */
    private array $emails = [];

    /** @var array<string, int> ایمیل حساب Rocket ادغام‌شده ⇐ حساب هدف */
    private array $mergedRocket = [];

    /** @var array<int, array{0: object, 1: array<string, string>}> */
    private array $merges = [];

    private ?Role $role = null;

    /**
     * @param  WooTables  $tables
     * @param  ImportReport  $report
     * @param  AccountDecisions  $decisions
     * @param  bool  $dryRun
     */
    public function __construct(
        private readonly WooTables $tables,
        private readonly ImportReport $report,
        private readonly AccountDecisions $decisions,
        private readonly bool $dryRun = false,
    ) {}

    /**
     * همه‌ی کاربران، دسته‌به‌دسته؛ ادغام‌ها در پایان.
     *
     * @return void
     */
    public function run(): void
    {
        $this->load();

        $this->tables->table('users')->orderBy('ID')->chunkById(self::BATCH, function ($rows): void {
            $meta = $this->tables->meta('usermeta', 'user_id', $rows->pluck('ID')->map(fn ($id): int => (int) $id)->all(), self::META);
            DB::transaction(function () use ($rows, $meta): void {
                foreach ($rows as $row) {
                    $this->route($row, $meta[(int) $row->ID] ?? []);
                }
            });
        }, 'ID');

        DB::transaction(function (): void {
            foreach ($this->merges as [$row, $meta]) {
                $this->merge($row, $meta);
            }
        });

        $shared = DB::table('users')->whereNotNull('phone')->where('phone', '<>', '')
            ->groupBy('phone')->havingRaw('COUNT(*) > 1')->pluck('phone')->count();
        if ($shared > 0) {
            $this->report->note("{$shared} شماره بین بیش از یک حساب سایت مشترک است (خانواده، یا حسابی که «جدا» ماند).");
        }
    }

    /**
     * بازگرداندن یک حساب کنارگذاشته از ردیف خامش (`academy_legacy_records`)، بدون دیتابیس مبدأ؛ برای
     * `academy:legacy-restore`. همان قواعد ورود: حساب هم‌ایمیل موجود فقط وصل می‌شود؛ حساب تازه رمز
     * قابل‌استفاده ندارد (ردیف خام هش ندارد) و صاحبش «فراموشی رمز» می‌زند.
     *
     * @param  ImportReport  $report
     * @param  object  $row  ردیف خام کاربر وردپرس با ایمیل معتبر
     * @param  array<string, string>  $meta
     * @param  bool  $dryRun
     * @return int|null شناسه‌ی کاربر سایت
     */
    public static function restore(ImportReport $report, object $row, array $meta, bool $dryRun = false): ?int
    {
        $importer = new self(new WooTables(''), $report, new AccountDecisions(), $dryRun);
        $importer->load();

        return DB::transaction(fn (): ?int => $importer->import($row, $meta));
    }

    /**
     * نگاشت‌ها، ایمیل‌های سایت، ادغام‌های Rocket و نقش پیش‌فرض.
     *
     * @return void
     */
    private function load(): void
    {
        $this->mapped = LegacyMap::allFor(self::SOURCE, self::ENTITY);
        foreach (DB::table('users')->get(['id', 'email']) as $user) {
            $this->emails[mb_strtolower(trim((string) $user->email))] = (int) $user->id;
        }
        $merged = LegacyRecord::query()->where('source', CatalogImporter::SOURCE)->where('entity', self::ENTITY)
            ->where('reason', LegacyRecord::REASON_MERGED)->whereNotNull('merged_into')->get(['payload', 'merged_into']);
        foreach ($merged as $record) {
            $email = mb_strtolower(trim((string) ($record->payload['email'] ?? '')));
            if ($email !== '') {
                $this->mergedRocket[$email] = (int) $record->merged_into;
            }
        }
        $this->role = Schema::hasTable('roles')
            ? Role::query()->where('name', 'subscriber')->where('guard_name', 'web')->first()
            : null;
        if ($this->role === null) {
            $this->report->note('نقش subscriber در سایت نیست؛ به کاربران تازه‌ی ووکامرس نقشی داده نشد.');
        }
    }

    /**
     * ادغام (دور دوم) یا ورود.
     *
     * @param  object  $row
     * @param  array<string, string>  $meta
     * @return void
     */
    private function route(object $row, array $meta): void
    {
        if (isset($this->decisions->wordpressMerges[(int) $row->ID])) {
            $this->merges[(int) $row->ID] = [$row, $meta];

            return;
        }

        $this->import($row, $meta);
    }

    /**
     * وصل به حساب موجود، یا ساخت/به‌روزرسانی حساب فقط-وردپرسی.
     *
     * @param  object  $row
     * @param  array<string, string>  $meta
     * @return int|null
     */
    private function import(object $row, array $meta): ?int
    {
        $id = (int) $row->ID;
        $email = mb_strtolower(trim((string) ($row->user_email ?? '')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->keep($row, $meta, LegacyRecord::REASON_SKIPPED);
            $this->report->add('کاربر ووکامرس', 'ایمیل نامعتبر (کنار رفت)');

            return null;
        }

        $mapped = $this->mapped[$id] ?? null;
        if ($mapped !== null && $mapped['fingerprint'] === self::MERGED) {
            $mapped = null;
        }
        $user = $mapped !== null ? User::query()->find($mapped['local_id']) : null;

        if ($user === null) {
            if (isset($this->emails[$email])) {
                return $this->match(User::query()->findOrFail($this->emails[$email]), $row, $meta, 'حساب هم‌ایمیل موجود (فقط جاهای خالی پر شد)');
            }
            if (isset($this->mergedRocket[$email]) && ($target = User::query()->find($this->mergedRocket[$email])) !== null) {
                return $this->match($target, $row, $meta, 'هم‌ایمیل حساب ادغام‌شده‌ی Rocket (به حساب هدف وصل شد)');
            }
        } elseif ($mapped['fingerprint'] === self::MATCHED) {
            return $this->match($user, $row, $meta, 'حساب هم‌ایمیل موجود (فقط جاهای خالی پر شد)');
        }

        if ($user !== null && $user->last_login_at !== null) {
            $this->report->add('کاربر ووکامرس', 'در سایت تازه وارد شده (دست نخورد)');

            return (int) $user->id;
        }

        $created = $user === null;
        $user ??= new User();
        $fingerprint = ImportedPassword::fingerprint($row->user_pass ?? null);

        $user->forceFill([
            'name'      => $this->name($row, $meta, $email),
            'email'     => $email,
            'phone'     => PhoneNumber::normalize($meta['billing_phone'] ?? null),
            'bio'       => trim($meta['description'] ?? '') ?: null,
            'is_active' => true,
        ]);
        if ($created) {
            $user->forceFill(['created_at' => LegacyTime::fromUtc($row->user_registered ?? null) ?? now()]);
        }
        if ($created || $mapped['fingerprint'] !== $fingerprint) {
            $user->setRawAttributes(['password' => ImportedPassword::hash($row->user_pass ?? null, $this->report, $this->dryRun)] + $user->getAttributes());
        } else {
            $this->report->add('رمز', 'بدون تغییر');
        }
        $user->save();

        if ($created && $this->role !== null) {
            $user->assignRole($this->role);
        }

        $this->remember($id, (int) $user->id, $fingerprint);
        $this->emails[$email] = (int) $user->id;
        $this->report->add('کاربر ووکامرس', $created ? 'فقط در ووکامرس بود (ساخته شد)' : 'به‌روز شد');

        return (int) $user->id;
    }

    /**
     * حساب موجود همان شخص است: فقط جاهای خالی پر می‌شود.
     *
     * @param  User  $user
     * @param  object  $row
     * @param  array<string, string>  $meta
     * @param  string  $counter
     * @return int
     */
    private function match(User $user, object $row, array $meta, string $counter): int
    {
        $phone = PhoneNumber::normalize($meta['billing_phone'] ?? null);
        if (blank($user->phone) && $phone !== null) {
            $user->phone = $phone;
            $this->report->add('موبایل', 'از ووکامرس به حساب موجود اضافه شد');
        }

        $name = $this->realName($meta);
        if ($name !== null && (blank($user->name) || $user->name === Str::before((string) $user->email, '@'))) {
            $user->name = $name;
            $this->report->add('نام', 'نام واقعی از ووکامرس جای نام ساخته‌شده از ایمیل');
        }

        $bio = trim($meta['description'] ?? '');
        if (blank($user->bio) && $bio !== '') {
            $user->bio = $bio;
        }

        if ($user->isDirty()) {
            $user->save();
        }

        $this->remember((int) $row->ID, (int) $user->id, self::MATCHED);
        $this->report->add('کاربر ووکامرس', $counter);

        return (int) $user->id;
    }

    /**
     * حساب ادغامی ⇐ نگاشت به حساب هدف و ردیف خامش برای جداکردن بعدی.
     *
     * @param  object  $row
     * @param  array<string, string>  $meta
     * @return void
     */
    private function merge(object $row, array $meta): void
    {
        $id = (int) $row->ID;
        [$targetSource, $targetId] = $this->decisions->wordpressMerges[$id];
        $target = $targetSource === AccountDecisions::ROCKET
            ? LegacyMap::localId(CatalogImporter::SOURCE, self::ENTITY, $targetId)
            : ($this->mapped[$targetId]['local_id'] ?? null);
        $target = $target !== null ? User::query()->find($target) : null;

        if ($target === null) {
            $this->report->add('کاربر ووکامرس', 'هدف ادغام وارد نشده (جدا وارد شد)');
            $this->import($row, $meta);

            return;
        }

        $phone = PhoneNumber::normalize($meta['billing_phone'] ?? null);
        if (blank($target->phone) && $phone !== null) {
            $target->forceFill(['phone' => $phone])->save();
        }

        $this->remember($id, (int) $target->id, self::MERGED);
        $this->keep($row, $meta, LegacyRecord::REASON_MERGED, (int) $target->id);
        $this->report->add('کاربر ووکامرس', 'در حساب دیگر ادغام شد');
    }

    /**
     * نام نمایشی حساب تازه.
     *
     * @param  object  $row
     * @param  array<string, string>  $meta
     * @param  string  $email
     * @return string
     */
    private function name(object $row, array $meta, string $email): string
    {
        $display = trim((string) ($row->display_name ?? ''));

        return $this->realName($meta)
            ?? ($display !== '' && ! str_contains($display, '@') ? Str::limit($display, 250, '') : Str::before($email, '@'));
    }

    /**
     * نام و نام خانوادگی (پروفایل یا صورت‌حساب)، اگر هست.
     *
     * @param  array<string, string>  $meta
     * @return string|null
     */
    private function realName(array $meta): ?string
    {
        foreach ([['first_name', 'last_name'], ['billing_first_name', 'billing_last_name']] as [$first, $last]) {
            $name = trim(preg_replace('/\s+/u', ' ', trim($meta[$first] ?? '') . ' ' . trim($meta[$last] ?? '')) ?? '');
            if ($name !== '') {
                return Str::limit($name, 250, '');
            }
        }

        return null;
    }

    /**
     * نگاشت و پاک‌کردن ردیف کنارگذاشته‌ی قبلی همین حساب.
     *
     * @param  int  $legacyId
     * @param  int  $localId
     * @param  string  $fingerprint
     * @return void
     */
    private function remember(int $legacyId, int $localId, string $fingerprint): void
    {
        LegacyMap::remember(self::SOURCE, self::ENTITY, $legacyId, $localId, $fingerprint);
        $this->mapped[$legacyId] = ['local_id' => $localId, 'fingerprint' => $fingerprint];

        if ($fingerprint !== self::MERGED) {
            LegacyRecord::query()->where('source', self::SOURCE)->where('entity', self::ENTITY)
                ->where('legacy_id', $legacyId)->delete();
        }
    }

    /**
     * ردیف خام با متاهای خوانده‌شده، بدون هش رمز و توکن.
     *
     * @param  object  $row
     * @param  array<string, string>  $meta
     * @param  string  $reason
     * @param  int|null  $mergedInto
     * @return void
     */
    private function keep(object $row, array $meta, string $reason, ?int $mergedInto = null): void
    {
        LegacyRecord::keep(self::SOURCE, self::ENTITY, (int) $row->ID, $reason, (array) $row + ['meta' => $meta], $mergedInto);
    }
}
