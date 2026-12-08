<?php

namespace App\Support\UserMerge;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * ادغام دو حساب یک نفر (`users:merge`) — ۲۰۲۶-۱۲-۰۸.
 *
 * هر چه به حساب ادغامی اشاره می‌کند (کارهای هسته در `coreHandlers()` و کارهای ماژول‌ها در
 * `UserReferences`) به حساب ماندنی می‌رود، جاهای خالی حساب ماندنی از آن پر می‌شود، و خودش **غیرفعال**
 * می‌شود، نه حذف: `is_active=false` ورود و نشست باز را می‌بندد، ایمیلش ثبت‌نام تکراری تازه را
 * می‌بندد، و `settings.merged_into` نشان می‌دهد کجا رفته. حذف کاربر (`posts.user_id` و چند جدول دیگر
 * cascade دارند) هر ارجاعی را که ثبت نشده بود بی‌صدا پاک می‌کرد.
 *
 * ایمنی: ستونی که به `users` اشاره می‌کند و ثبت نشده (`unhandled()`) ادغام را متوقف می‌کند؛ حساب مدیر،
 * نویسنده، مدرس یا فروشنده فقط با `--force` (`protections()`)؛ و هر ادغام در یک تراکنش (دستور).
 *
 * رمز، ایمیل، نقش و وضعیت حساب ماندنی دست نمی‌خورند. نقش‌های حساب ادغامی منتقل نمی‌شوند (دادن
 * دسترسی باید آگاهانه باشد) و روی همان حساب غیرفعال می‌مانند.
 */
final class UserMerger
{
    /** نقش‌هایی که حساب را «عادی» نگه می‌دارند (ثبت‌نام سایت و واردکننده‌ها همین را می‌دهند) */
    public const MEMBER_ROLES = ['subscriber'];

    /** کلید `users.settings` که حساب ماندنی را نشان می‌دهد */
    public const MERGED_INTO = 'merged_into';

    /** فایل گزارش، زیر storage/logs */
    public const LOG_FILE = 'users-merge.log';

    /** فیلدهای پروفایل که اگر در حساب ماندنی خالی باشند از حساب ادغامی پر می‌شوند */
    private const FILLABLE = ['display_name' => 'نام نمایشی', 'phone' => 'شماره', 'bio' => 'بیوگرافی', 'avatar' => 'تصویر'];

    /**
     * کارهای هسته و بعد کارهای ثبت‌شده‌ی ماژول‌ها، به ترتیب اجرا.
     *
     * @return array<string, array{columns: list<string>, label: string, handler: \Closure(MergeContext): void}>
     */
    public function handlers(): array
    {
        return $this->coreHandlers() + UserReferences::handlers();
    }

    /**
     * ستون‌هایی که کاری برایشان ثبت شده (`table.column`).
     *
     * @return array<string, true>
     */
    public function covered(): array
    {
        $covered = [];
        foreach ($this->handlers() as $handler) {
            foreach ($handler['columns'] as $column) {
                $covered[$column] = true;
            }
        }

        return $covered;
    }

    /**
     * دلیل‌هایی که ادغام را حتی با `--force` ناممکن می‌کنند.
     *
     * @param  User  $keep
     * @param  User  $drop
     * @return list<string>
     */
    public function blockers(User $keep, User $drop): array
    {
        $reasons = [];
        if ((int) $keep->getKey() === (int) $drop->getKey()) {
            $reasons[] = 'هر دو یک حساب‌اند.';
        }
        if (($into = self::mergedInto($drop)) !== null) {
            $reasons[] = "این حساب پیش‌تر در حساب #{$into} ادغام شده است.";
        }
        if (($into = self::mergedInto($keep)) !== null) {
            $reasons[] = "حساب ماندنی خودش در حساب #{$into} ادغام شده است؛ همان را نگه دار.";
        }
        foreach (UserReferences::blockers() as $check) {
            if (($reason = $check($keep, $drop)) !== null) {
                $reasons[] = $reason;
            }
        }

        return $reasons;
    }

    /**
     * دلیل‌هایی که ادغام را به `--force` نیازمند می‌کنند (مدیر، نویسنده، مدرس، فروشنده، …).
     *
     * @param  User  $user
     * @param  bool  $isKeep  حساب ماندنی؟ (حساب ماندنیِ غیرفعال هم دلیل است)
     * @return list<string>
     */
    public function protections(User $user, bool $isKeep = false): array
    {
        $reasons = [];
        if ($isKeep && ! $user->isActive()) {
            $reasons[] = 'حساب ماندنی غیرفعال است (بعد از ادغام کسی نمی‌تواند با آن وارد شود).';
        }

        $roles = $user->getRoleNames()->diff(self::MEMBER_ROLES)->values()->all();
        if ($roles !== []) {
            $reasons[] = 'نقش ' . implode('، ', $roles) . '.';
        }
        if ($user->getDirectPermissions()->isNotEmpty()) {
            $reasons[] = 'دسترسی مستقیم دارد.';
        }
        if (Schema::hasTable('posts') && ($posts = DB::table('posts')->where('user_id', $user->getKey())->count()) > 0) {
            $reasons[] = "نویسنده‌ی {$posts} نوشته است (نام نویسنده روی سایت عوض می‌شود).";
        }
        if (Schema::hasColumn('team_members', 'user_email') && filled($user->email)
            && DB::table('team_members')->whereRaw('LOWER(user_email) = ?', [mb_strtolower(trim((string) $user->email))])->exists()) {
            $reasons[] = 'به پروفایل عضو تیم یا مدرس وصل است.';
        }
        foreach (UserReferences::guards() as $check) {
            if (($reason = $check($user)) !== null) {
                $reasons[] = $reason;
            }
        }

        return $reasons;
    }

    /**
     * ستون‌هایی که به `users` اشاره می‌کنند (کلید خارجی، یا نام `user_id`/`*_user_id`)، کاری برایشان
     * ثبت نشده، و حساب ادغامی در آن‌ها ردیف دارد. هر کدام ادغام را متوقف می‌کند.
     *
     * @param  User  $drop
     * @return array<string, int> `table.column` ⇐ تعداد ردیف
     */
    public function unhandled(User $drop): array
    {
        $covered = $this->covered();
        $prefix = DB::connection()->getTablePrefix();
        $found = [];

        foreach (Schema::getTables() as $info) {
            $table = (string) $info['name'];
            if ($prefix !== '' && str_starts_with($table, $prefix)) {
                $table = substr($table, strlen($prefix));
            }
            if ($table === 'users') {
                continue;
            }

            $columns = [];
            foreach (Schema::getForeignKeys($table) as $foreign) {
                $target = (string) $foreign['foreign_table'];
                if ($prefix !== '' && str_starts_with($target, $prefix)) {
                    $target = substr($target, strlen($prefix));
                }
                if ($target === 'users' && count($foreign['columns']) === 1) {
                    $columns[] = (string) $foreign['columns'][0];
                }
            }
            foreach (Schema::getColumnListing($table) as $column) {
                if ($column === 'user_id' || str_ends_with($column, '_user_id')) {
                    $columns[] = $column;
                }
            }

            foreach (array_unique($columns) as $column) {
                if (isset($covered["{$table}.{$column}"])) {
                    continue;
                }
                $count = DB::table($table)->where($column, $drop->getKey())->count();
                if ($count > 0) {
                    $found["{$table}.{$column}"] = $count;
                }
            }
        }

        return $found;
    }

    /**
     * ادغام: کارهای ثبت‌شده، پرکردن جاهای خالی حساب ماندنی، و غیرفعال‌کردن حساب ادغامی. تراکنش با
     * فراخواننده است (اجرای آزمایشی همان را برمی‌گرداند).
     *
     * @param  User  $keep
     * @param  User  $drop
     * @return MergeContext
     */
    public function merge(User $keep, User $drop): MergeContext
    {
        $ctx = new MergeContext($keep, $drop);

        foreach ($this->handlers() as $handler) {
            ($handler['handler'])($ctx);
        }

        $this->fillProfile($ctx);
        $this->retire($ctx);

        return $ctx;
    }

    /**
     * افزودن یک خط JSON به گزارش ادغام‌ها (`storage/logs/users-merge.log`) برای برگرداندن دستی.
     *
     * @param  MergeContext  $ctx
     * @param  bool  $forced
     * @return string مسیر فایل
     */
    public function writeLog(MergeContext $ctx, bool $forced): string
    {
        $path = storage_path('logs/' . self::LOG_FILE);
        File::ensureDirectoryExists(dirname($path));
        File::append($path, json_encode(
            ['at' => now()->toIso8601String(), 'forced' => $forced] + $ctx->log(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        ) . "\n");

        return $path;
    }

    /**
     * شناسه‌ی حسابی که این حساب در آن ادغام شده، یا null.
     *
     * @param  User  $user
     * @return int|null
     */
    public static function mergedInto(User $user): ?int
    {
        $into = $user->settings[self::MERGED_INTO] ?? null;

        return is_numeric($into) ? (int) $into : null;
    }

    /**
     * حساب‌های ادغام‌شده ⇐ حساب نهایی‌شان (زنجیره‌ی ادغام دنبال می‌شود). برای کدی که کاربر را از روی
     * ایمیل پیدا می‌کند (واردکننده‌ها): ایمیل حساب غیرفعال‌شده باید به حساب ماندنی برسد، نه به خودش.
     *
     * @return array<int, int>
     */
    public static function mergedOwners(): array
    {
        if (! Schema::hasColumn('users', 'settings')) {
            return [];
        }

        $into = [];
        foreach (DB::table('users')->where('settings', 'like', '%"' . self::MERGED_INTO . '"%')->get(['id', 'settings']) as $row) {
            $settings = json_decode((string) $row->settings, true);
            if (is_array($settings) && is_numeric($settings[self::MERGED_INTO] ?? null)) {
                $into[(int) $row->id] = (int) $settings[self::MERGED_INTO];
            }
        }

        $owners = [];
        foreach (array_keys($into) as $id) {
            $seen = [];
            $owner = $id;
            while (isset($into[$owner]) && ! isset($seen[$owner])) {
                $seen[$owner] = true;
                $owner = $into[$owner];
            }
            $owners[$id] = $owner;
        }

        return $owners;
    }

    /**
     * جدول‌های هسته.
     *
     * @return array<string, array{columns: list<string>, label: string, handler: \Closure(MergeContext): void}>
     */
    private function coreHandlers(): array
    {
        $move = static fn (string $table, string $column, string $label): array => [
            'columns' => ["{$table}.{$column}"],
            'label'   => $label,
            'handler' => static fn (MergeContext $ctx) => $ctx->move($table, $column, $label),
        ];
        $morphTypes = array_values(array_unique([User::class, (new User())->getMorphClass()]));

        return [
            'posts.user_id'          => $move('posts', 'user_id', 'نوشته‌ها'),
            'comments.user_id'       => $move('comments', 'user_id', 'دیدگاه‌ها'),
            'projects.user_id'       => $move('projects', 'user_id', 'پروژه‌ها'),
            'system_updates.user_id' => $move('system_updates', 'user_id', 'سابقه‌ی به‌روزرسانی سیستم'),
            'notifications'          => [
                'columns' => [],
                'label'   => 'اعلان‌ها',
                'handler' => static function (MergeContext $ctx) use ($morphTypes): void {
                    if (! $ctx->hasColumn('notifications', 'notifiable_id')) {
                        return;
                    }
                    $query = DB::table('notifications')->whereIn('notifiable_type', $morphTypes)->where('notifiable_id', $ctx->dropId());
                    $ids = (clone $query)->pluck('id')->all();
                    if ($ids !== []) {
                        $query->update(['notifiable_id' => $ctx->keepId()]);
                        $ctx->count('اعلان‌ها', MergeContext::MOVED, count($ids));
                        $ctx->moved('notifications', 'notifiable_id', $ids);
                    }
                },
            ],
            'personal_access_tokens' => [
                'columns' => [],
                'label'   => 'توکن API',
                'handler' => static function (MergeContext $ctx) use ($morphTypes): void {
                    if (! $ctx->hasColumn('personal_access_tokens', 'tokenable_id')) {
                        return;
                    }
                    // توکن برای حساب دیگری ساخته شده بود؛ منتقل‌کردنش دسترسی تازه به حساب ماندنی می‌داد
                    $count = DB::table('personal_access_tokens')->whereIn('tokenable_type', $morphTypes)
                        ->where('tokenable_id', $ctx->dropId())->delete();
                    if ($count > 0) {
                        $ctx->count('توکن API', MergeContext::DELETED, $count);
                    }
                },
            ],
            'sessions.user_id' => [
                'columns' => ['sessions.user_id'],
                'label'   => 'نشست باز',
                'handler' => static fn (MergeContext $ctx) => $ctx->deleteRows('sessions', 'user_id', 'نشست باز'),
            ],
            'password_reset_tokens' => [
                'columns' => [],
                'label'   => 'لینک بازیابی رمز',
                'handler' => static function (MergeContext $ctx): void {
                    if (! $ctx->hasColumn('password_reset_tokens', 'email') || blank($ctx->drop->email)) {
                        return;
                    }
                    $count = DB::table('password_reset_tokens')->where('email', $ctx->drop->email)->delete();
                    if ($count > 0) {
                        $ctx->count('لینک بازیابی رمز', MergeContext::DELETED, $count);
                    }
                },
            ],
            'team_members.user_email' => [
                'columns' => [],
                'label'   => 'پروفایل عضو تیم',
                'handler' => static function (MergeContext $ctx): void {
                    if (! $ctx->hasColumn('team_members', 'user_email') || blank($ctx->drop->email)) {
                        return;
                    }
                    $email = static fn (User $user): string => mb_strtolower(trim((string) $user->email));
                    $linked = DB::table('team_members')->whereRaw('LOWER(user_email) = ?', [$email($ctx->drop)])->orderBy('id')->get();
                    if ($linked->isEmpty()) {
                        return;
                    }
                    if (DB::table('team_members')->whereRaw('LOWER(user_email) = ?', [$email($ctx->keep)])->exists()) {
                        $ctx->note('هر دو حساب به پروفایل عضو تیم وصل‌اند؛ پروفایل حساب ادغامی دست نخورد (نوشته‌هایش حالا جعبه‌ی نویسنده‌ی حساب ماندنی را نشان می‌دهند).');

                        return;
                    }
                    // نوشته‌ها به حساب ماندنی رفتند؛ جعبه‌ی نویسنده‌ی زیرشان باید همان پروفایل بماند
                    foreach ($linked as $member) {
                        $ctx->update('team_members', $member, ['user_email' => $email($ctx->keep)]);
                    }
                    $ctx->count('پروفایل عضو تیم', 'به حساب ماندنی وصل شد', $linked->count());
                },
            ],
            'roles' => [
                'columns' => [],
                'label'   => 'نقش',
                'handler' => static function (MergeContext $ctx): void {
                    $missing = $ctx->drop->getRoleNames()->diff($ctx->keep->getRoleNames())->values()->all();
                    if ($missing !== []) {
                        $ctx->note('نقش‌های حساب ادغامی منتقل نشد (' . implode('، ', $missing) . ')؛ اگر لازم است دستی به حساب ماندنی بده.');
                    }
                    if ($ctx->drop->getDirectPermissions()->isNotEmpty()) {
                        $ctx->note('دسترسی‌های مستقیم حساب ادغامی منتقل نشد.');
                    }
                },
            ],
        ];
    }

    /**
     * جاهای خالی حساب ماندنی از حساب ادغامی: نام نمایشی، شماره، بیوگرافی، تصویر، و نام اگر نام حساب
     * ماندنی همان بخش اول ایمیلش است (واردکننده‌ها و ثبت‌نام بی‌نام چنین می‌سازند). تاریخ عضویت زودترِ
     * دو حساب و آخرین ورود دیرترِ دو حساب. رمز، ایمیل، تأیید ایمیل، نقش و وضعیت هرگز.
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    private function fillProfile(MergeContext $ctx): void
    {
        $keep = DB::table('users')->where('id', $ctx->keepId())->first();
        $drop = DB::table('users')->where('id', $ctx->dropId())->first();
        if ($keep === null || $drop === null) {
            return;
        }

        $values = [];
        $labels = [];
        foreach (self::FILLABLE as $field => $label) {
            if (property_exists($keep, $field) && blank($keep->{$field}) && filled($drop->{$field} ?? null)) {
                $values[$field] = $drop->{$field};
                $labels[] = $label;
            }
        }

        $generated = static fn (object $row): bool => blank($row->name) || trim((string) $row->name) === Str::before((string) $row->email, '@');
        if ($generated($keep) && ! $generated($drop)) {
            $values['name'] = $drop->name;
            $labels[] = 'نام';
        }
        if ($drop->created_at !== null && ($keep->created_at === null || (string) $drop->created_at < (string) $keep->created_at)) {
            $values['created_at'] = $drop->created_at;
            $labels[] = 'تاریخ عضویت (زودتر)';
        }
        if ($drop->last_login_at !== null && ($keep->last_login_at === null || (string) $drop->last_login_at > (string) $keep->last_login_at)) {
            $values['last_login_at'] = $drop->last_login_at;
            $labels[] = 'آخرین ورود (دیرتر)';
        }

        if ($values !== []) {
            $ctx->update('users', $keep, $values);
            $ctx->count('حساب ماندنی', 'جای خالی پر شد', count($values));
            $ctx->note('از حساب ادغامی به حساب ماندنی آمد: ' . implode('، ', $labels) . '.');
        }
    }

    /**
     * حساب ادغامی غیرفعال می‌شود و به حساب ماندنی اشاره می‌کند؛ «مرا به خاطر بسپار» آن باطل می‌شود.
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    private function retire(MergeContext $ctx): void
    {
        $drop = DB::table('users')->where('id', $ctx->dropId())->first();
        if ($drop === null) {
            return;
        }

        $settings = is_string($drop->settings) ? json_decode($drop->settings, true) : null;
        $settings = is_array($settings) ? $settings : [];
        $settings[self::MERGED_INTO] = $ctx->keepId();
        $settings['merged_at'] = now()->toIso8601String();

        $ctx->changed('users', $ctx->dropId(), ['is_active' => $drop->is_active, 'settings' => $drop->settings]);
        DB::table('users')->where('id', $ctx->dropId())->update([
            'is_active'      => false,
            'remember_token' => null,
            'settings'       => json_encode($settings, JSON_UNESCAPED_UNICODE),
            'updated_at'     => now(),
        ]);
        $ctx->count('حساب ادغامی', 'غیرفعال شد و به حساب ماندنی اشاره می‌کند');
    }
}
