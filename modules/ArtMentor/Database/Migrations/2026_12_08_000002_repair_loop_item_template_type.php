<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 🐛 ترمیم الگوهای آیتم حلقه‌ای که «ساخت الگوی جدید» بی‌نوع ذخیره کرده بود — ۲۰۲۶-۱۲-۰۸.
 *
 * `template_type`/`loop_source` در `$fillable` مدل `App\Models\Page` نیستند ⇒ `Page::create` در
 * `PageBuilderController::createLoopTemplate` بی‌صدا دورشان می‌انداخت (رفع: forceFill در همان متد). الگوی
 * ساخته‌شده روی سایت درست کار می‌کرد (شبکه با شناسه‌اش می‌خواندش) ولی در فهرست «انتخاب الگو» نمی‌آمد و
 * ویرایشگر آن را الگوی حلقه نمی‌شناخت.
 *
 * فقط برگه‌هایی که slug ساخت همان متد را دارند (`__loop-item-…__`) و نوعشان خالی است لمس می‌شوند. منبع از
 * اولین شبکه/چرخ‌وفلک حلقه‌ای که از الگو استفاده می‌کند خوانده می‌شود (همان نگاشت pbLoopGridResolvedSource و
 * ویرایشگر: manual/related ⇐ itemType، current_query ⇐ posts) و اگر هیچ‌کدام نبود `posts`.
 * قابل‌تکرار است (بار دوم چیزی پیدا نمی‌کند).
 */
return new class extends Migration
{
    /**
     * نوع و منبع الگوهای بی‌نوع.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pages') || ! Schema::hasColumn('pages', 'template_type')) {
            return;
        }

        // «_» در LIKE هر نویسه است (و escape بین MySQL/SQLite یکی نیست) ⇒ پیش‌فیلتر LIKE + بررسی دقیق در PHP
        $broken = DB::table('pages')
            ->whereNull('template_type')
            ->where('slug', 'like', '%loop-item-%')
            ->get(['id', 'slug'])
            ->filter(fn ($row) => str_starts_with((string) $row->slug, '__loop-item-'))
            ->pluck('id');

        foreach ($broken as $id) {
            DB::table('pages')->where('id', $id)->update([
                'template_type' => 'loop-item',
                'loop_source'   => $this->sourceOf((int) $id),
            ]);
        }
    }

    /**
     * برگشت ممکن نیست (معلوم نیست کدام ردیف‌ها خراب بودند) و لازم هم نیست: داده‌ی درست است.
     */
    public function down(): void
    {
        //
    }

    /**
     * منبع الگو از اولین حلقه‌ای که از آن استفاده می‌کند.
     *
     * @param  int  $templateId
     * @return string
     */
    private function sourceOf(int $templateId): string
    {
        $rows = DB::table('pages')
            ->where('id', '!=', $templateId)
            ->where(function ($q) use ($templateId) {
                $q->where('config', 'like', '%"templatePageId":' . $templateId . '%')
                  ->orWhere('config', 'like', '%"templatePageId":"' . $templateId . '"%');
            })
            ->pluck('config');

        foreach ($rows as $raw) {
            $config = json_decode((string) $raw, true);
            $source = is_array($config) ? $this->findSource((array) ($config['containers'] ?? []), $templateId) : null;
            if ($source !== null) {
                return $source;
            }
        }

        return 'posts';
    }

    /**
     * منبع حلقه‌ای که این الگو را دارد، در یک درخت.
     *
     * @param  array  $nodes
     * @param  int  $templateId
     * @return string|null
     */
    private function findSource(array $nodes, int $templateId): ?string
    {
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }
            $type = $node['layout']['containerType'] ?? '';
            $lg   = (array) ($node['loopGrid'] ?? []);
            if (($type === 'loop-grid' || $type === 'loop-carousel') && (string) ($lg['templatePageId'] ?? '') === (string) $templateId) {
                $source = (string) ($lg['source'] ?? 'posts');
                if ($source === 'manual' || $source === 'related') {
                    return (string) ($lg['itemType'] ?? 'posts');
                }

                return $source === 'current_query' ? 'posts' : $source;
            }
            if (($found = $this->findSource((array) ($node['children'] ?? []), $templateId)) !== null) {
                return $found;
            }
        }

        return null;
    }
};
