<?php

namespace Modules\Academy\Console;

use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Modules\Academy\Console\Concerns\RunsImport;
use Modules\Academy\Import\AccountDecisions;
use Modules\Academy\Import\CsvRows;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\SourceConnection;
use Modules\Academy\Import\WooCommerce\OrderImporter;
use Modules\Academy\Import\WooCommerce\UserImporter;
use Modules\Academy\Import\WooCommerce\WooTables;
use Modules\Academy\Models\Course;

/**
 * ورود کاربران و سفارش‌های ووکامرس (فروشگاه دوره‌ی وردپرسی) به سایت — ۲۰۲۶-۱۲-۰۷.
 *
 * مبدأ دیتابیس جدایی است که بک‌آپ وردپرس در آن لود شده؛ فقط خوانده می‌شود. اگر سایت Rocket هم
 * داشته، اول `academy:import-rocket` (دوره‌ها و کاربران) اجرا می‌شود و بعد این دستور: خریداران با
 * ایمیل به همان حساب‌ها وصل می‌شوند و محصولات با نامک به همان دوره‌ها.
 *
 * بخش‌ها به ترتیب: کاربران، سفارش‌ها (با پرداخت، یادداشت و ثبت‌نام دوره). هر بخش دسته‌به‌دسته
 * تراکنش خودش را دارد و تکرارپذیر است. `--dry-run` همه را در پایان برمی‌گرداند.
 *
 * فقط ذخیره‌ی سفارش در `wp_posts` خوانده می‌شود؛ جدول‌های HPOS (`wc_orders`) هنوز نه.
 */
class ImportWooCommerceCommand extends Command
{
    use ConfirmableTrait;
    use RunsImport;

    /** @var string */
    protected $signature = 'academy:import-woocommerce
        {--connection= : اتصال دیتابیس مبدأ که در config/database.php تعریف شده}
        {--database= : یا نام دیتابیس مبدأ روی همان سرور دیتابیس سایت (MySQL/MariaDB)}
        {--prefix=wp_ : پیشوند جدول‌های وردپرس}
        {--only= : فقط این بخش‌ها، با ویرگول: users,orders}
        {--decisions= : CSV تصمیم‌های ادغام حساب (rocket_id,wp_id,decision,merge_into)}
        {--product-map= : CSV نگاشت محصولی که نامکش با دوره فرق دارد (product_id,course_slug)}
        {--dry-run : اجرای کامل در تراکنش و برگرداندن در پایان}
        {--force : در محیط production بدون پرسش}';

    /** @var string */
    protected $description = 'کاربران، سفارش‌ها و ثبت‌نام‌های ووکامرس را از دیتابیس وردپرس مبدأ وارد سایت می‌کند';

    /**
     * بخش‌ها به ترتیب اجرا، با جدول‌هایی (بی‌پیشوند) که در مبدأ لازم دارند.
     *
     * @var array<string, list<string>>
     */
    private const SECTIONS = [
        'users'  => ['users', 'usermeta'],
        'orders' => ['posts', 'postmeta', 'options', 'woocommerce_order_items', 'woocommerce_order_itemmeta', 'comments', 'commentmeta'],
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
            $tables = new WooTables($source, (string) $this->option('prefix'));
            $sections = $this->requestedSections(array_keys(self::SECTIONS));
            $decisions = AccountDecisions::fromFiles(null, $this->option('decisions'));
            $productMap = in_array('orders', $sections, true) ? $this->productMap() : [];
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $needed = array_values(array_unique(array_merge(...array_map(fn (string $s): array => self::SECTIONS[$s], $sections))));
        $missing = SourceConnection::missingTables($source, $tables->names($needed));
        if ($missing !== []) {
            $this->error('این جدول‌ها در مبدأ نیستند (بک‌آپ وردپرس؟ پیشوند؟): ' . implode('، ', $missing));

            return self::FAILURE;
        }
        if (in_array('orders', $sections, true) && $this->usesHpos($tables)) {
            $this->error('سفارش‌ها در جدول‌های HPOS ووکامرس (wc_orders) هستند؛ این واردکننده فقط ذخیره در posts را می‌خواند.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        if (! $dryRun && ! $this->confirmToProceed('داده در دیتابیس همین سایت نوشته می‌شود.')) {
            return self::FAILURE;
        }

        $report = new ImportReport();

        return $this->runImport($report, $dryRun, 'ورود داده از ووکامرس…', function () use ($sections, $tables, $report, $decisions, $productMap, $dryRun): void {
            foreach ($sections as $section) {
                match ($section) {
                    'users'  => (new UserImporter($tables, $report, $decisions, $dryRun))->run(),
                    'orders' => (new OrderImporter($tables, $report, $productMap))->run(),
                };
            }
        });
    }

    /**
     * نگاشت صریح محصول ⇐ نامک دوره؛ هر نامک باید دوره‌ی واردشده‌ای داشته باشد.
     *
     * @return array<int, string>
     *
     * @throws InvalidArgumentException
     */
    private function productMap(): array
    {
        $map = [];
        foreach (CsvRows::read($this->option('product-map'), ['product_id', 'course_slug']) as $line => $row) {
            $productId = (int) $row['product_id'];
            $slug = trim($row['course_slug']);
            if ($productId <= 0 || $slug === '') {
                throw new InvalidArgumentException("خط {$line} نگاشت محصول: product_id و course_slug لازم است.");
            }
            $map[$productId] = $slug;
        }

        if ($map !== []) {
            $known = Course::query()->whereIn('slug', array_values($map))->pluck('slug')->all();
            $unknown = array_diff(array_unique(array_values($map)), $known);
            if ($unknown !== []) {
                throw new InvalidArgumentException('این نامک‌های نگاشت محصول دوره ندارند (اول دوره‌ها را وارد کن): ' . implode('، ', $unknown));
            }
        }

        return $map;
    }

    /**
     * سفارش‌ها در HPOS‌اند و در posts نه؟
     *
     * @param  WooTables  $tables
     * @return bool
     */
    private function usesHpos(WooTables $tables): bool
    {
        if (! Schema::connection($tables->connection)->hasTable($tables->prefix . 'wc_orders')) {
            return false;
        }

        return $tables->table('wc_orders')->where('type', 'shop_order')->exists()
            && ! $tables->table('posts')->where('post_type', 'shop_order')->exists();
    }
}
