<?php

namespace Modules\Seo\Console;

use App\Models\Post;
use Illuminate\Console\Command;
use Modules\Seo\Models\SeoMeta;
use Modules\Seo\Models\SeoRedirect;
use Modules\Seo\Support\RedirectService;

/**
 * اعمال تصمیم‌های «بند ۴» گزارش سئوی ۴ آذر ۱۴۰۵: مقاله‌های خارج از تخصص سایت.
 *
 * چرا دستور جدا و نه migration: این تصمیم ترافیک از دست می‌دهد (گروه ۴۱۰ + noindex روی هم حدود
 * ۱٬۸۰۰ کلیک در ۱۶ ماه = نزدیک ۵٪ کل کلیک‌های سایت) و باید با تصمیم صریح مدیر سایت اجرا شود.
 * بدون `--apply` هیچ‌چیز تغییر نمی‌کند و فقط گزارش می‌دهد.
 *
 *   php artisan seo:offniche                 # فقط گزارش (هیچ تغییری)
 *   php artisan seo:offniche --apply         # اعمال هر سه گروه
 *   php artisan seo:offniche --apply --group=noindex
 *
 * چه می‌کند (داده از modules/Seo/Database/data/legacy-url-rules.php):
 *   gone (۸۰):    نوشته ⇒ پیش‌نویس (از نقشه‌ی سایت بیرون می‌رود) + ریدایرکت ۴۱۰
 *   merge (۵):    نوشته ⇒ پیش‌نویس + ریدایرکت ۳۰۱ به مقاله‌ی قوی‌ترِ هم‌موضوع
 *   noindex (۲۲): فقط `robots_noindex` در متای سئو؛ صفحه برای کاربر و بک‌لینک‌ها می‌ماند
 *
 * قابل‌تکرار است؛ اجرای دوباره چیزی را دوباره عوض نمی‌کند.
 */
class OffNicheCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'seo:offniche {--apply : واقعاً اعمال کن (بدون این گزینه فقط گزارش)}
        {--group=all : all|gone|merge|noindex}
        {--force : اجرا روی سایتی که میزبانش artarasaneh.com نیست}';

    /**
     * @var string
     */
    protected $description = 'تصمیم‌های بند ۴ گزارش سئو (مقاله‌های خارج از تخصص): ۴۱۰، ادغام ۳۰۱ و noindex';

    /**
     * @return int
     */
    public function handle(): int
    {
        // این فهرست نامک‌های artarasaneh.com است، نه داده‌ی هسته؛ روی نصب دیگری اجرا نشود
        $host = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if (! $this->option('force') && $host !== 'artarasaneh.com' && ! str_ends_with($host, '.artarasaneh.com')) {
            $this->error('این تصمیم‌ها مخصوص artarasaneh.com است (میزبان فعلی: ' . ($host ?: '؟') . '). با --force اجبار کنید.');

            return self::FAILURE;
        }

        $rules = require __DIR__ . '/../Database/data/legacy-url-rules.php';
        $off   = $rules['offniche'];
        $group = (string) $this->option('group');
        $apply = (bool) $this->option('apply');

        if (! in_array($group, ['all', 'gone', 'merge', 'noindex'], true)) {
            $this->error('گزینه‌ی --group باید all یا gone یا merge یا noindex باشد.');

            return self::FAILURE;
        }

        $done = ['draft' => 0, 'gone' => 0, 'moved' => 0, 'noindex' => 0, 'missing' => 0];

        if ($group === 'all' || $group === 'gone') {
            foreach ($this->unique($off['gone']) as $path) {
                $post = $this->post($path);
                if ($post === null) {
                    $done['missing']++;
                    $this->line("  — بی‌اثر (نوشته‌ای با این نامک نیست): {$path}");

                    continue;
                }
                $done['gone']++;
                if ($post->status === 'published') {
                    $done['draft']++;
                }
                if ($apply) {
                    $this->draft($post);
                    $this->rule($path, null, 410);
                }
            }
        }

        if ($group === 'all' || $group === 'merge') {
            foreach ($off['merge'] as $path => $target) {
                $post = $this->post($path);
                $done['moved']++;
                if ($apply) {
                    if ($post !== null) {
                        $this->draft($post);
                    }
                    $this->rule($path, $target, 301);
                }
            }
        }

        if ($group === 'all' || $group === 'noindex') {
            foreach ($this->unique($off['noindex']) as $path) {
                $post = $this->post($path);
                if ($post === null) {
                    // دسته/هاب (مثل /cyptocurrency و /nft) نوشته نیست ⇒ noindex آن از تنظیمات خودش
                    $this->line("  — نوشته نیست، دستی noindex کنید: {$path}");
                    $done['missing']++;

                    continue;
                }
                $done['noindex']++;
                if ($apply) {
                    SeoMeta::updateOrCreate(
                        ['seoable_type' => Post::class, 'seoable_id' => $post->id],
                        ['robots_noindex' => true]
                    );
                }
            }
        }

        if ($apply) {
            RedirectService::flush();
        }

        $this->newLine();
        $this->table(['کار', 'تعداد'], [
            ['۴۱۰ (نوشته‌ی حذف‌شده)', $done['gone']],
            ['از این تعداد، منتشرشده بودند و پیش‌نویس می‌شوند', $done['draft']],
            ['۳۰۱ ادغام', $done['moved']],
            ['noindex', $done['noindex']],
            ['بی‌اثر / دستی', $done['missing']],
        ]);
        $this->info($apply ? 'اعمال شد.' : 'فقط گزارش بود؛ برای اعمال --apply بزنید.');

        return self::SUCCESS;
    }

    /**
     * نامک‌های یکتا (فهرست داده هر مسیر را با نویسه‌ی فارسی و عربی دارد؛ این‌جا فقط یکی لازم است).
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    private function unique(array $paths): array
    {
        return array_values(array_unique($paths));
    }

    /**
     * نوشته‌ی متناظر یک مسیر (`/slug`).
     *
     * @param  string  $path
     * @return Post|null
     */
    private function post(string $path): ?Post
    {
        return Post::withoutGlobalScopes()->where('slug', ltrim($path, '/'))->first();
    }

    /**
     * پیش‌نویس‌کردن نوشته (بدون دست‌زدن به محتوا؛ از نقشه‌ی سایت و بایگانی‌ها بیرون می‌رود).
     *
     * @param  Post  $post
     */
    private function draft(Post $post): void
    {
        if ($post->status !== 'draft') {
            $post->status = 'draft';
            $post->saveQuietly();
        }
    }

    /**
     * افزودن/به‌روزرسانی یک ریدایرکت.
     *
     * @param  string  $source
     * @param  string|null  $target
     * @param  int  $code
     */
    private function rule(string $source, ?string $target, int $code): void
    {
        $source = RedirectService::normalize($source);
        $row = SeoRedirect::firstOrNew(['source_hash' => sha1($source)]);
        $row->fill(['source' => $source, 'match_type' => 'exact', 'target' => $target, 'status_code' => $code, 'is_auto' => false, 'is_active' => true]);
        $row->save();
    }
}
