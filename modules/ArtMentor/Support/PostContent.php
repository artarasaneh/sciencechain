<?php

namespace Modules\ArtMentor\Support;

use App\Support\ContentImages;

/**
 * متن نوشته‌ای که با آرت‌منتور ساخته می‌شود — یک منبع برای سایت (`posts.content`) و کانواس ویرایشگر.
 *
 * سایت متن نوشته را از `posts.content` می‌خواند (قالب `frontend/posts/show` یا ویجت «محتوای نوشته» در
 * «قالب تک‌نوشته»)، نه از builder_data. پس کانواس نسخه‌ی ۲ نوشته باید دقیقاً همان چیزی را نشان دهد که html()
 * در `content` می‌نویسد — این کلاس هر دو را از یک قاعده می‌سازد (منتقل‌شده از PostBuilderController::configToContent
 * در ۲۰۲۶-۱۲-۰۸، بدون تغییر رفتار).
 *
 * دو حالت:
 * - «ساده» (isSimple): همان ساختاری که ویرایشگر از متن یک نوشته‌ی معمولی می‌سازد — یک کانتینر و فقط ویجت‌های
 *   متن/HTML بدون استایل اختصاصی ⇒ خودِ HTML ویجت‌ها بدون هیچ پوسته‌ای، تا متن نوشته (و فرم «ویرایش نوشته») همان
 *   HTML تمیز بماند. ⚠️ تنظیمات ظاهری خودِ کانتینر در این حالت روی سایت اثری ندارند (از قبل همین بود).
 * - هر چیدمان دیگر ⇒ رندر کامل آرت‌منتور + CSS آن (همان الگوی App\Support\PatternPage).
 */
final class PostContent
{
    /**
     * توابع رندر آرت‌منتور (داخل یک partial بلید، با function_exists محافظت‌شده).
     */
    public static function boot(): void
    {
        view('artmentor::partials._render_functions')->render();
    }

    /**
     * آیا این چیدمان «ساده» است (فقط HTML خام روی سایت)؟
     *
     * @param  array  $containers
     * @return bool
     */
    public static function isSimple(array $containers): bool
    {
        self::boot();

        if (count($containers) !== 1 || ! empty($containers[0]['advanced']['customCss']) || ! empty($containers[0]['advanced']['cssClass'])) {
            return false;
        }
        foreach ($containers[0]['children'] ?? [] as $child) {
            $isText = ($child['type'] ?? '') === 'widget' && in_array($child['widget'] ?? '', ['richtext', 'html'], true);
            $style  = $isText ? pbRichTextContentStyle($child) : null;
            if (! $isText || $style['wrapperStyle'] !== '' || $style['extraCss'] !== ''
                || ! empty($child['advanced']['customCss']) || ! empty($child['advanced']['cssClass'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * HTML متن نوشته (آنچه در `posts.content` ذخیره و روی سایت نشان داده می‌شود).
     *
     * @param  array  $containers
     * @return string
     */
    public static function html(array $containers): string
    {
        if (self::isSimple($containers)) {
            $parts = array_map(fn ($child) => trim((string) ($child['content']['html'] ?? '')), $containers[0]['children'] ?? []);

            return implode("\n", array_filter($parts, fn ($h) => $h !== ''));
        }

        $css  = self::css($containers);
        $html = $css !== '' ? '<style>' . $css . '</style>' : '';
        foreach ($containers as $container) {
            $html .= renderContainer($container);
        }

        return $html;
    }

    /**
     * CSS واکنشگرا + دلخواه/هاور (فقط حالت غیرساده؛ حالت ساده هیچ <style>ی ندارد).
     *
     * @param  array  $containers
     * @return string
     */
    public static function css(array $containers): string
    {
        self::boot();

        return pbBuildResponsiveCss($containers) . pbBuildCustomCss($containers);
    }

    /**
     * HTML یک بخش برای کانواس نسخه‌ی ۲ — همان چیزی که سایت در جای این بخش نشان می‌دهد.
     *
     * حالت ساده: سایت فقط HTML خام ویجت‌ها را دارد؛ کانواس برای انتخاب/جابه‌جایی به یک المان برای کانتینر و هر ویجت
     * نیاز دارد ⇒ «پوسته‌ی شفاف»: divهای block بدون padding/border/margin/min-height. حاشیه‌ی عنوان/پاراگراف از
     * divهای بی‌حاشیه‌ی block رد می‌شود و همان‌طور فرو می‌ریزد که در HTML خام ⇒ چیدمان پیکسلی یکسان. (عامل کانواس
     * ردیف/ستون را از display:flex تشخیص می‌دهد؛ block ⇒ ستونی.)
     * ContentImages::optimize مثل سایت (قالب/ویجت «محتوای نوشته» روی کل متن صدا می‌زنند؛ برای هر تگ <img> مستقل است).
     *
     * @param  array  $container
     * @param  bool  $simple  خروجی isSimple() برای کل چیدمان
     * @return string
     */
    public static function canvasSection(array $container, bool $simple): string
    {
        self::boot();

        if (! $simple) {
            return ContentImages::optimize(renderContainer($container));
        }

        $plain = 'display:block;margin:0;padding:0;border:0';
        $kids  = '';
        foreach ($container['children'] ?? [] as $child) {
            $kids .= '<div class="pb-widget" data-container-id="' . e((string) ($child['id'] ?? '')) . '" style="' . $plain . '">'
                . ContentImages::optimize(trim((string) ($child['content']['html'] ?? '')))
                . '</div>';
        }

        return '<div class="pb-c" data-container-id="' . e((string) ($container['id'] ?? '')) . '" style="' . $plain . '">'
            . '<div class="pb-ci" style="' . $plain . '">' . $kids . '</div></div>';
    }
}
