<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Page;
use App\Models\Post;
use App\Support\DemoCommentContent;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * ساخت دیدگاه‌های ساختگی برای نوشته‌ها و برگه‌ها — ۲۰۲۶-۱۱-۱۶.
 *
 * ── چه می‌کند ───────────────────────────────────────────────────────────────
 * برای هر نوشته‌ی منتشرشده ۱ تا ۵ دیدگاه مهمان با نام خیالی، متن متناسب با
 * دسته‌ی نوشته و تاریخِ تصادفیِ **بعد از تاریخ انتشار** می‌سازد و وضعیتشان را
 * `pending` می‌گذارد — یعنی **روی سایت دیده نمی‌شوند** تا مدیر در
 * `/admin/comments` تأییدشان کند (تصمیم کاربر، ۲۰۲۶-۱۱-۱۶؛ پیش‌فرض قبلی
 * `approved` بود). با `--status=approved` می‌توان رفتار قبلی را گرفت.
 *
 * با `--pages` همین کار روی برگه‌ها انجام می‌شود (ستون افزایشی
 * `comments.page_id`؛ مبنای تاریخ `created_at` چون برگه `published_at` ندارد،
 * و مخزن متن فقط عمومی است چون برگه دسته‌بندی ندارد).
 *
 * ── ⚠️ ماهیت داده ──────────────────────────────────────────────────────────
 * این دیدگاه‌ها **واقعی نیستند**. نام‌ها خیالی‌اند و هیچ‌کدام به ردیفی در
 * `users` وصل نمی‌شوند؛ یعنی هیچ حرفِ ساختگی‌ای به اسم یک همکار واقعی ثبت
 * نمی‌شود. ایمیل‌ها روی دامنه‌ی رزروشده‌ی `example.com` ساخته می‌شوند.
 *
 * ── برگشت‌پذیری ────────────────────────────────────────────────────────────
 * هر ردیف `ip_address` از بازه‌ی `203.0.113.0/24` می‌گیرد (TEST-NET-3). ۱۱
 * دیدگاه واقعیِ مهاجرت‌شده از وردپرس `ip_address = NULL` دارند، پس این دو
 * هیچ‌وقت قاطی نمی‌شوند و `--purge` فقط ساخته‌های همین دستور را پاک می‌کند.
 *
 * ── آنچه این دستور **نمی‌کند** ─────────────────────────────────────────────
 * به `posts.updated_at` دست نمی‌زند. `SitemapController` مقدار `lastmod` و
 * `SeoSchema` مقدار `dateModified` را از همان ستون می‌خوانند، پس ثبت دیدگاه
 * هیچ سیگنال «به‌روزرسانی» برای گوگل نمی‌سازد.
 *
 * پیش‌فرض **فقط گزارش** است (dry-run)؛ نوشتن فقط با `--write`.
 */
class SeedDemoComments extends Command
{
    protected $signature = 'artacms:seed-comments
        {--min=1 : کمینه‌ی تعداد دیدگاه برای هر نوشته}
        {--max=5 : بیشینه‌ی تعداد دیدگاه برای هر نوشته}
        {--limit= : فقط روی این تعداد نوشته‌ی اول کار کن}
        {--slug=* : فقط این اسلاگ‌ها (قابل تکرار)}
        {--category= : فقط نوشته‌های این دسته (id یا slug)}
        {--pages : به‌جای نوشته‌ها روی برگه‌ها کار کن (ستون comments.page_id)}
        {--status=pending : وضعیت ردیف‌های ساخته‌شده — pending (پیش‌فرض) یا approved}
        {--with-existing : روی نوشته‌هایی که از قبل دیدگاه دارند هم بگذار}
        {--reply-chance=25 : درصد احتمال اینکه هر دیدگاه یک پاسخ بگیرد}
        {--days-after=3 : کمترین فاصله‌ی دیدگاه از تاریخ انتشار (روز)}
        {--seed= : بذر تصادفی برای خروجی تکرارپذیر}
        {--enable-commentable : ستون is_commentable هدف‌ها را هم روشن کن}
        {--purge : به‌جای ساخت، دیدگاه‌های ساخته‌شده با همین دستور را حذف کن}
        {--write : واقعاً در دیتابیس بنویس (بدون این فقط گزارش می‌دهد)}';

    protected $description = 'دیدگاه‌های ساختگی برای نوشته‌ها/برگه‌ها می‌سازد (پیش‌فرض: فقط گزارش)';

    /** روی برگه‌ها کار می‌کنیم؟ (‎--pages‎) */
    private bool $onPages = false;

    /** وضعیت ردیف‌های ساخته‌شده (‎--status‎). */
    private string $status = 'pending';

    public function handle(): int
    {
        $write         = (bool) $this->option('write');
        $this->onPages = (bool) $this->option('pages');

        if ($this->option('purge')) {
            return $this->purge($write);
        }

        $status = (string) $this->option('status');
        if (! in_array($status, ['pending', 'approved'], true)) {
            $this->error('--status فقط pending یا approved می‌پذیرد.');

            return self::FAILURE;
        }
        $this->status = $status;

        $min = max(0, (int) $this->option('min'));
        $max = max($min, (int) $this->option('max'));

        if ($max === 0) {
            $this->error('--max باید بزرگ‌تر از صفر باشد.');

            return self::FAILURE;
        }

        if (($seed = $this->option('seed')) !== null) {
            mt_srand((int) $seed);
        }

        $posts = $this->onPages ? $this->targetPages() : $this->targetPosts();
        $noun  = $this->onPages ? 'برگه' : 'نوشته';

        if ($posts->isEmpty()) {
            $this->warn(sprintf('هیچ %s‌ای با این فیلترها پیدا نشد.', $noun));

            return self::SUCCESS;
        }

        $this->line(sprintf('%s‌های هدف: %d', $noun, $posts->count()));
        $this->newLine();

        $now       = CarbonImmutable::now();
        $daysAfter = max(0, (int) $this->option('days-after'));
        $replyPct  = max(0, min(100, (int) $this->option('reply-chance')));

        $madeComments = 0;
        $madeReplies  = 0;
        $skipped      = 0;
        $samples      = [];

        foreach ($posts as $post) {
            // برگه `published_at` ندارد ⇒ مبنا تاریخ ساختش است
            $base = CarbonImmutable::parse($post->published_at ?? $post->created_at);
            $from = $base->addDays($daysAfter);

            // نوشته‌ی خیلی تازه: هنوز پنجره‌ای برای تاریخ دیدگاه باز نشده
            if ($from->greaterThanOrEqualTo($now)) {
                $skipped++;

                continue;
            }

            $pool  = $this->onPages
                ? DemoCommentContent::pagePool()
                : DemoCommentContent::poolFor($post->category?->name);
            $count = random_int($min, $max);

            if ($count === 0) {
                continue;
            }

            $texts = $this->pickDistinct($pool, $count);

            foreach ($texts as $text) {
                $at   = $this->randomBetween($from, $now);
                $name = DemoCommentContent::randomName();

                $parent = $write ? $this->makeComment($post->id, null, $name, $text, $at) : null;

                $madeComments++;

                if (count($samples) < 5) {
                    $samples[] = [$post->slug, $name, mb_substr($text, 0, 42) . '…', $at->format('Y-m-d')];
                }

                // پاسخ: تاریخش همیشه بعد از دیدگاه والد و قبل از حالا
                if (random_int(1, 100) > $replyPct) {
                    continue;
                }

                $replyCeil = $at->addDays(6)->greaterThan($now) ? $now : $at->addDays(6);
                $replyFrom = $at->addHours(2);

                if ($replyFrom->greaterThanOrEqualTo($replyCeil)) {
                    continue;
                }

                $replyAt = $this->randomBetween($replyFrom, $replyCeil);

                if ($write && $parent !== null) {
                    $replies = DemoCommentContent::replyPool();

                    $this->makeComment(
                        $post->id,
                        $parent->id,
                        DemoCommentContent::randomName(),
                        $replies[array_rand($replies)],
                        $replyAt,
                    );
                }

                $madeReplies++;
            }
        }

        if ($write && $this->option('enable-commentable')) {
            $model   = $this->onPages ? Page::class : Post::class;
            $enabled = $model::whereIn('id', $posts->pluck('id'))->where('is_commentable', false)
                ->update(['is_commentable' => true]);
            $this->line(sprintf('is_commentable روشن شد روی %d %s.', $enabled, $noun));
        }

        if ($samples !== []) {
            $this->table([$noun, 'نام', 'متن', 'تاریخ'], $samples);
        }

        $this->newLine();
        $this->info(sprintf(
            '%s %d دیدگاه + %d پاسخ روی %d %s (%d %s‌ی خیلی تازه رد شد).',
            $write ? sprintf('ساخته شد (%s):', $this->status) : sprintf('[dry-run] ساخته می‌شود (%s):', $this->status),
            $madeComments,
            $madeReplies,
            $posts->count() - $skipped,
            $noun,
            $skipped,
            $noun,
        ));

        if (! $write) {
            $this->comment('برای نوشتن واقعی، دوباره با --write اجرا کن.');
        }

        return self::SUCCESS;
    }

    /**
     * حذف دیدگاه‌های نشانه‌دارِ همین دستور.
     */
    private function purge(bool $write): int
    {
        $query = Comment::where('ip_address', 'like', DemoCommentContent::MARKER_PREFIX . '%');
        $count = $query->count();

        if (! $write) {
            $this->info(sprintf('[dry-run] %d دیدگاه ساختگی حذف می‌شود.', $count));
            $this->comment('برای حذف واقعی، دوباره با --purge --write اجرا کن.');

            return self::SUCCESS;
        }

        // forceDelete چون مدل SoftDeletes دارد و ردیف‌های ساختگی نباید باقی بمانند
        $query->forceDelete();
        $this->info(sprintf('%d دیدگاه ساختگی حذف شد.', $count));

        return self::SUCCESS;
    }

    /**
     * نوشته‌های هدف بر اساس فیلترهای ورودی.
     *
     * @return Collection<int, Post>
     */
    private function targetPosts(): Collection
    {
        $query = Post::query()
            ->where('status', 'published')
            ->with('category:id,name')
            ->select('id', 'slug', 'category_id', 'published_at', 'created_at', 'is_commentable');

        if ($slugs = $this->option('slug')) {
            $query->whereIn('slug', $slugs);
        }

        if (($category = $this->option('category')) !== null) {
            $categoryId = is_numeric($category)
                ? (int) $category
                : Category::where('slug', $category)->value('id');

            $query->where('category_id', $categoryId);
        }

        if (! $this->option('with-existing')) {
            $query->whereDoesntHave('comments');
        }

        $query->orderBy('id');

        if (($limit = $this->option('limit')) !== null) {
            $query->limit((int) $limit);
        }

        return $query->get();
    }

    /**
     * برگه‌های هدف — ۲۰۲۶-۱۱-۱۶.
     *
     * برگه دسته‌بندی ندارد، پس ‎--category‎ اینجا بی‌اثر است (قانون ۴.۵: چیزی
     * که داده‌ی پشتیبان ندارد، ساختگی ساخته نمی‌شود).
     *
     * @return Collection<int, Page>
     */
    private function targetPages(): Collection
    {
        $query = Page::query()
            ->where('status', 'published')
            ->select('id', 'slug', 'created_at', 'is_commentable')
            // برگه‌های سیستمی آرت‌منتور (__header__، __loop-item-…__) — در فرانت ۴۰۴
            ->whereRaw("substr(slug, 1, 2) <> '__'")
            // قالب/سربرگ/پاورقی: محتوایشان روی همه‌ی صفحات تکرار می‌شود، دیدگاه آنجا بی‌معناست
            // (همان منبع واحدی که SitemapController برای کنار گذاشتنشان استفاده می‌کند)
            ->whereKeyNot(array_values(array_unique(array_merge(
                \App\Support\PageSeo::nonIndexableIds(),
                \App\Support\PatternPage::sitePartIds(),
                $this->archiveTemplateIds(),
            ))));

        if ($slugs = $this->option('slug')) {
            $query->whereIn('slug', $slugs);
        }

        if (! $this->option('with-existing')) {
            $query->whereDoesntHave('comments');
        }

        $query->orderBy('id');

        if (($limit = $this->option('limit')) !== null) {
            $query->limit((int) $limit);
        }

        return $query->get();
    }

    /**
     * شناسه‌ی «قالب بایگانی دسته» (در PageSeo::nonIndexableIds نیست).
     *
     * @return int[]
     */
    private function archiveTemplateIds(): array
    {
        $v = (string) \App\Models\Setting::get('bootstrap_theme_blog_archive_template', '');

        return preg_match('/^page:(\d+)$/', $v, $m) ? [(int) $m[1]] : [];
    }

    /**
     * ساخت یک ردیف دیدگاه با تاریخ دلخواه.
     *
     * نکته: `created_at`/`updated_at` قبل از `save()` ست می‌شوند، پس Eloquent
     * رویشان نمی‌نویسد — ولی رخداد `saved` همچنان شلیک می‌شود و
     * `PageCacheInvalidationProvider` کش صفحه‌ی مهمان را باطل می‌کند.
     */
    private function makeComment(int $ownerId, ?int $parentId, string $name, string $text, CarbonImmutable $at): Comment
    {
        $comment = new Comment([
            'post_id'      => $this->onPages ? null : $ownerId,
            'page_id'      => $this->onPages ? $ownerId : null,
            'user_id'      => null,
            'parent_id'    => $parentId,
            'author_name'  => $name,
            'author_email' => DemoCommentContent::emailFor($name, $ownerId),
            'content'      => $text,
            'status'       => $this->status,
            'ip_address'   => DemoCommentContent::markerIp(),
        ]);

        $comment->created_at = $at;
        $comment->updated_at = $at;
        $comment->save();

        return $comment;
    }

    /**
     * n متن متمایز از مخزن (اگر مخزن کوچک‌تر بود، همان اندازه‌ی مخزن).
     *
     * @param  list<string>  $pool
     * @return list<string>
     */
    private function pickDistinct(array $pool, int $n): array
    {
        $unique = array_values(array_unique($pool));
        shuffle($unique);

        return array_slice($unique, 0, min($n, count($unique)));
    }

    /**
     * تاریخ تصادفی بین دو زمان.
     */
    private function randomBetween(CarbonImmutable $from, CarbonImmutable $to): CarbonImmutable
    {
        $start = $from->getTimestamp();
        $end   = $to->getTimestamp();

        if ($end <= $start) {
            return $from;
        }

        return CarbonImmutable::createFromTimestamp(random_int($start, $end), $from->getTimezone());
    }
}
