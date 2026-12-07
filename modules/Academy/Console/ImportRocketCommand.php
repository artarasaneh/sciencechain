<?php

namespace Modules\Academy\Console;

use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use InvalidArgumentException;
use Modules\Academy\Console\Concerns\RunsImport;
use Modules\Academy\Import\AccountDecisions;
use Modules\Academy\Import\CsvRows;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyFiles;
use Modules\Academy\Import\Rocket\BlogImporter;
use Modules\Academy\Import\Rocket\CatalogImporter;
use Modules\Academy\Import\Rocket\CertificateImporter;
use Modules\Academy\Import\Rocket\OrderImporter;
use Modules\Academy\Import\Rocket\ProgressImporter;
use Modules\Academy\Import\Rocket\SaleImporter;
use Modules\Academy\Import\Rocket\UserImporter;
use Modules\Academy\Import\SourceConnection;

/**
 * ورود داده از Rocket LMS به ماژول آموزش — ۲۰۲۶-۱۲-۰۷.
 *
 * مبدأ دیتابیس جدایی است که دامپ Rocket در آن لود شده؛ فقط خوانده می‌شود. ترتیب بخش‌ها ثابت است
 * (کاتالوگ، کاربران، سفارش‌ها، فروش‌ها، پیشرفت، گواهی‌ها، وبلاگ) و هر بخش تراکنش خودش را دارد: کاتالوگ
 * یکجا، بقیه دسته‌به‌دسته، چون پیچیدن هزاران هش وردپرسی چند دقیقه طول می‌کشد و اجرای قطع‌شده باید از
 * همان‌جا ادامه دهد. هر بخش تکرارپذیر است، پس اجرای دوباره چیزی را تکرار نمی‌کند. اگر سایت فروشگاه
 * ووکامرس هم داشته، بعد از این دستور `academy:import-woocommerce` اجرا می‌شود.
 *
 * `--dry-run` همه‌ی بخش‌ها را در یک تراکنش بیرونی اجرا و در پایان برمی‌گرداند (فایلی کپی و هشی
 * پیچیده نمی‌شود)، پس شمارش‌هایش همان اجرای واقعی است.
 *
 * خروجی فقط شمارش است، چون مبدأ داده‌ی شخصی واقعی دارد (`ImportReport`).
 */
class ImportRocketCommand extends Command
{
    use ConfirmableTrait;
    use RunsImport;

    /** @var string */
    protected $signature = 'academy:import-rocket
        {--connection= : اتصال دیتابیس مبدأ که در config/database.php تعریف شده}
        {--database= : یا نام دیتابیس مبدأ روی همان سرور دیتابیس سایت (MySQL/MariaDB)}
        {--files= : ریشه‌ی وب سایت قدیمی، پوشه‌ای که store/ داخلش است (برای تصاویر)}
        {--only= : فقط این بخش‌ها، با ویرگول: catalog,users,orders,sales,progress,certificates,blog}
        {--skip-accounts= : CSV حساب‌هایی که وارد نمی‌شوند (ستون rocket_id)}
        {--decisions= : CSV تصمیم‌های ادغام حساب (rocket_id,wp_id,decision,merge_into)}
        {--skip-sales= : CSV فروش و سفارش‌های نمونه‌ی نصب Rocket که بایگانی می‌شوند (entity,id؛ entity = sale یا order)}
        {--source-credits= : CSV ذکر منبع نوشته‌هایی که برگردان مقاله‌ی دیگری‌اند (slug,source_url و اختیاری source_title)}
        {--dry-run : اجرای کامل در تراکنش و برگرداندن در پایان؛ فایلی کپی نمی‌شود}
        {--force : در محیط production بدون پرسش}';

    /** @var string */
    protected $description = 'دوره‌ها، کاربران، سفارش‌ها، ثبت‌نام‌ها، پیشرفت، گواهی‌ها و وبلاگ Rocket LMS را از دیتابیس مبدأ وارد سایت می‌کند';

    /**
     * بخش‌ها به ترتیب اجرا، با جدول‌هایی که در مبدأ لازم دارند.
     *
     * @var array<string, list<string>>
     */
    private const SECTIONS = [
        'catalog' => [
            'categories', 'category_translations', 'users', 'webinars', 'webinar_translations',
            'webinar_chapters', 'webinar_chapter_translations', 'webinar_chapter_items', 'files', 'file_translations',
        ],
        'users'        => ['users'],
        'orders'       => ['orders', 'order_items'],
        'sales'        => ['sales'],
        'progress'     => ['course_learning'],
        'certificates' => ['certificates'],
        'blog'         => ['blog', 'blog_translations', 'blog_categories', 'blog_category_translations'],
    ];

    /**
     * اجرای دستور.
     *
     * @return int
     */
    public function handle(): int
    {
        try {
            $source = SourceConnection::resolve($this->option('connection'), $this->option('database'));
            $sections = $this->requestedSections(array_keys(self::SECTIONS));
            $root = $this->filesRoot();
            $decisions = AccountDecisions::fromFiles($this->option('skip-accounts'), $this->option('decisions'));
            $demo = $this->demoRows();
            $credits = $this->sourceCredits();
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $needed = array_values(array_unique(array_merge(...array_map(fn (string $s): array => self::SECTIONS[$s], $sections))));
        $missing = SourceConnection::missingTables($source, $needed);
        if ($missing !== []) {
            $this->error('این جدول‌ها در مبدأ نیستند (دامپ Rocket LMS؟): ' . implode('، ', $missing));

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        if (! $dryRun && ! $this->confirmToProceed('داده در دیتابیس همین سایت نوشته می‌شود.')) {
            return self::FAILURE;
        }

        $report = new ImportReport();
        $files = new LegacyFiles($root, $dryRun);

        return $this->runImport($report, $dryRun, 'ورود داده از Rocket LMS…', function () use ($sections, $source, $report, $files, $decisions, $demo, $credits, $dryRun): void {
            foreach ($sections as $section) {
                match ($section) {
                    'catalog'      => (new CatalogImporter($source, $report, $files))->run(),
                    'users'        => (new UserImporter($source, $report, $files, $decisions, $dryRun))->run(),
                    'orders'       => (new OrderImporter($source, $report, $demo['order']))->run(),
                    'sales'        => (new SaleImporter($source, $report, $demo['sale']))->run(),
                    'progress'     => (new ProgressImporter($source, $report))->run(),
                    'certificates' => (new CertificateImporter($source, $report))->run(),
                    'blog'         => (new BlogImporter($source, $report, $files, $credits))->run(),
                };
            }
        });
    }

    /**
     * ریشه‌ی فایل‌های سایت قدیمی، اگر داده شده؛ باید پوشه‌ی `store` داشته باشد.
     *
     * @return string|null
     *
     * @throws InvalidArgumentException
     */
    private function filesRoot(): ?string
    {
        $root = trim((string) $this->option('files'));
        if ($root === '') {
            return null;
        }

        if (! is_dir($root . '/store')) {
            throw new InvalidArgumentException('در --files پوشه‌ی store نیست؛ ریشه‌ی وب سایت قدیمی را بده.');
        }

        return rtrim($root, '/');
    }

    /**
     * فروش‌ها و سفارش‌های نمونه‌ی نصب Rocket (`--skip-sales`).
     *
     * @return array{sale: array<int, true>, order: array<int, true>}
     *
     * @throws InvalidArgumentException
     */
    private function demoRows(): array
    {
        $rows = ['sale' => [], 'order' => []];
        foreach (CsvRows::read($this->option('skip-sales'), ['entity', 'id']) as $line => $row) {
            $entity = strtolower(trim($row['entity']));
            $id = (int) $row['id'];
            if (! isset($rows[$entity]) || $id <= 0) {
                throw new InvalidArgumentException("خط {$line} فایل --skip-sales: entity باید sale یا order و id عدد باشد.");
            }
            $rows[$entity][$id] = true;
        }

        return $rows;
    }

    /**
     * ذکر منبع نوشته‌ها (`--source-credits`)، با نامک کوچک‌شده تا بزرگی حروف مهم نباشد.
     *
     * @return array<string, array{url: string, title: string}>
     *
     * @throws InvalidArgumentException
     */
    private function sourceCredits(): array
    {
        $credits = [];
        foreach (CsvRows::read($this->option('source-credits'), ['slug', 'source_url']) as $line => $row) {
            $slug = mb_strtolower(trim($row['slug']));
            $url = CatalogImporter::url($row['source_url']);
            if ($slug === '' || $url === null) {
                throw new InvalidArgumentException("خط {$line} فایل --source-credits: slug خالی است یا source_url آدرس http(s) نیست.");
            }
            if (isset($credits[$slug])) {
                throw new InvalidArgumentException("خط {$line} فایل --source-credits: نامک تکراری است.");
            }
            $credits[$slug] = ['url' => $url, 'title' => trim((string) preg_replace('/\s+/u', ' ', $row['source_title'] ?? ''))];
        }

        return $credits;
    }
}
