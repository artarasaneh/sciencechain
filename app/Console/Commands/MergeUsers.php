<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PageCache;
use App\Support\UserMerge\MergeContext;
use App\Support\UserMerge\UserMerger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * ادغام حساب‌های تکراری یک نفر — ۲۰۲۶-۱۲-۰۸.
 *
 * ```
 * php artisan users:merge 12 34              # اجرای آزمایشی: چه چیزی جابه‌جا می‌شود (چیزی نمی‌ماند)
 * php artisan users:merge 12 34 --write      # انجام: حساب ۳۴ در ۱۲ ادغام و غیرفعال می‌شود
 * php artisan users:merge a@mail.test b@mail.test c@mail.test --write   # با ایمیل، چند حساب تکراری
 * ```
 *
 * - پیش‌فرض اجرای آزمایشی است: همه‌ی کار واقعاً در یک تراکنش انجام و در پایان برگردانده می‌شود، پس
 *   شمارش‌ها همان است که `--write` انجام می‌دهد.
 * - با `--write` همه‌ی حساب‌ها در یک تراکنش ادغام می‌شوند (یا همه یا هیچ)، و برای هر ادغام یک خط JSON
 *   با شناسه‌ی همه‌ی ردیف‌های جابه‌جاشده، ردیف‌های پاک‌شده و مقدار پیشین در `storage/logs/users-merge.log`
 *   می‌ماند. خروجی کنسول فقط شمارش و شناسه است (نه نام، ایمیل یا شماره).
 * - حساب مدیر، نویسنده، مدرس یا فروشنده فقط با `--force`؛ ستونی که به کاربر اشاره می‌کند و هیچ ماژولی
 *   ادغامش را ثبت نکرده، ادغام را متوقف می‌کند (`UserMerger::unhandled()`).
 */
class MergeUsers extends Command
{
    /** @var string */
    protected $signature = 'users:merge
        {keep : شناسه یا ایمیل حسابی که می‌ماند}
        {drop* : شناسه یا ایمیل حساب تکراری (یک یا چند) که در حساب ماندنی ادغام و غیرفعال می‌شود}
        {--write : واقعاً ادغام کن؛ بدون این اجرای آزمایشی است و چیزی نمی‌ماند}
        {--force : حساب مدیر، نویسنده، مدرس، فروشنده یا حساب ماندنیِ غیرفعال را هم ادغام کن}';

    /** @var string */
    protected $description = 'حساب‌های تکراری یک نفر را یکی می‌کند: سفارش، ثبت‌نام، نوشته و … به حساب ماندنی می‌روند و حساب تکراری غیرفعال می‌شود (پیش‌فرض: اجرای آزمایشی)';

    /**
     * اجرای دستور.
     *
     * @param  UserMerger  $merger
     * @return int
     */
    public function handle(UserMerger $merger): int
    {
        $write = (bool) $this->option('write');
        $force = (bool) $this->option('force');

        $keep = $this->resolve((string) $this->argument('keep'));
        if ($keep === null) {
            $this->error('حساب ماندنی پیدا نشد (شناسه یا ایمیل).');

            return self::FAILURE;
        }

        /** @var array<int, User> $drops */
        $drops = [];
        foreach ((array) $this->argument('drop') as $position => $value) {
            $drop = $this->resolve((string) $value);
            if ($drop === null) {
                $this->error('حساب تکراری شماره‌ی ' . ($position + 1) . ' پیدا نشد (شناسه یا ایمیل).');

                return self::FAILURE;
            }
            if (isset($drops[$drop->getKey()])) {
                $this->error("حساب #{$drop->getKey()} دو بار آمده است.");

                return self::FAILURE;
            }
            $drops[(int) $drop->getKey()] = $drop;
        }

        $this->describe('ماندنی', $keep);
        foreach ($drops as $drop) {
            $this->describe('تکراری', $drop);
        }

        $blocked = [];
        $protected = array_map(fn (string $reason): string => "#{$keep->getKey()}: {$reason}", $merger->protections($keep, true));
        foreach ($drops as $drop) {
            foreach ($merger->blockers($keep, $drop) as $reason) {
                $blocked[] = "#{$drop->getKey()}: {$reason}";
            }
            foreach ($merger->unhandled($drop) as $column => $count) {
                $blocked[] = "#{$drop->getKey()}: {$count} ردیف در `{$column}` که هیچ ماژولی ادغامش را ثبت نکرده (ماژول صاحب این جدول فعال است؟).";
            }
            foreach ($merger->protections($drop) as $reason) {
                $protected[] = "#{$drop->getKey()}: {$reason}";
            }
        }

        if ($blocked !== []) {
            $this->newLine();
            $this->error('ادغام ممکن نیست:');
            foreach ($blocked as $reason) {
                $this->line('  • ' . $reason);
            }

            return self::FAILURE;
        }

        if ($protected !== []) {
            $this->newLine();
            $this->warn($force ? 'با --force ادغام می‌شود، با اینکه:' : 'این حساب‌ها حساس‌اند:');
            foreach ($protected as $reason) {
                $this->line('  • ' . $reason);
            }
            if (! $force) {
                $this->error('اگر مطمئنی همان شخص است، همان دستور را با --force بزن.');

                return self::FAILURE;
            }
        }

        $this->newLine();
        if ($write) {
            $question = count($drops) === 1
                ? 'حساب #' . array_key_first($drops) . " در #{$keep->getKey()} ادغام و غیرفعال شود؟"
                : count($drops) . " حساب در #{$keep->getKey()} ادغام و غیرفعال شوند؟";
            if ($this->input->isInteractive() && ! $this->confirm($question, false)) {
                $this->line('انجام نشد.');

                return self::FAILURE;
            }
        } else {
            $this->info('اجرای آزمایشی: همه‌چیز در یک تراکنش انجام و در پایان برگردانده می‌شود؛ چیزی نمی‌ماند.');
        }

        /** @var list<MergeContext> $contexts */
        $contexts = [];
        DB::beginTransaction();
        try {
            foreach ($drops as $drop) {
                $contexts[] = $merger->merge($keep->fresh() ?? $keep, $drop->fresh() ?? $drop);
            }
            $write ? DB::commit() : DB::rollBack();
        } catch (Throwable $e) {
            DB::rollBack();
            $this->error('ادغام متوقف شد و هیچ تغییری نماند: ' . self::mask($e->getMessage()));

            return self::FAILURE;
        }

        foreach ($contexts as $ctx) {
            $this->newLine();
            $this->line("<options=bold>#{$ctx->dropId()} ⇐ #{$ctx->keepId()}</>");
            $this->table(['بخش', 'شمارنده', 'تعداد'], $ctx->rows());
            foreach ($ctx->notes() as $note) {
                $this->line('• ' . $note);
            }
        }

        $this->newLine();
        if (! $write) {
            $this->comment('اجرای آزمایشی بود. برای انجام، همان دستور را با --write بزن.');

            return self::SUCCESS;
        }

        // نام نویسنده و صاحب دیدگاه روی صفحه‌های کش‌شده‌ی مهمان عوض شده است
        PageCache::bump();

        try {
            foreach ($contexts as $ctx) {
                $path = $merger->writeLog($ctx, $force);
            }
            $this->info('انجام شد. جزئیات برای برگرداندن دستی: ' . str_replace(base_path() . DIRECTORY_SEPARATOR, '', $path ?? ''));
        } catch (Throwable $e) {
            $this->warn('ادغام انجام شد ولی فایل گزارش نوشته نشد: ' . self::mask($e->getMessage()));
        }

        return self::SUCCESS;
    }

    /**
     * حساب با شناسه یا ایمیل (بزرگی حروف مهم نیست).
     *
     * @param  string  $value
     * @return User|null
     */
    private function resolve(string $value): ?User
    {
        $value = trim($value);
        if (ctype_digit($value)) {
            return User::query()->find((int) $value);
        }
        if (str_contains($value, '@')) {
            return User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($value)])->first();
        }

        return null;
    }

    /**
     * یک خط درباره‌ی حساب، بی نام و ایمیل.
     *
     * @param  string  $role
     * @param  User  $user
     * @return void
     */
    private function describe(string $role, User $user): void
    {
        $roles = $user->getRoleNames()->implode('، ');
        $this->line(sprintf(
            'حساب %s #%d — عضو از %s، آخرین ورود %s، %s%s',
            $role,
            $user->getKey(),
            $user->created_at?->format('Y-m-d') ?? '؟',
            $user->last_login_at?->format('Y-m-d') ?? 'هرگز',
            $user->isActive() ? 'فعال' : 'غیرفعال',
            $roles !== '' ? "، نقش {$roles}" : ''
        ));
    }

    /**
     * پیام خطا بدون ایمیل و شماره (خطای کلید تکراری مقدار ردیف را در متن می‌آورد).
     *
     * @param  string  $message
     * @return string
     */
    private static function mask(string $message): string
    {
        $message = (string) preg_replace('/[^\s\'"@]+@[^\s\'"@]+/u', '[email]', $message);

        return (string) preg_replace('/\+?\d[\d\s-]{6,}\d/u', '[number]', $message);
    }
}
