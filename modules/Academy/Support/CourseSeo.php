<?php

namespace Modules\Academy\Support;

use App\Support\SeoContext;
use App\Support\SeoExtension;
use App\Support\SeoSchema;
use Artesaos\SEOTools\Facades\OpenGraph;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\Support\Facades\Storage;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCategory;

/**
 * سئوی صفحه‌های سایت ماژول آموزش: متا، Open Graph، اسکیمای Course و راهنمای مسیر.
 *
 * ویوها از `frontend.layouts.app` ارث می‌برند که SEOMeta را در stack «head» چاپ می‌کند؛ لایوت تم
 * عنوان را از `@section('title')` و توضیح را از همین stack می‌خواند. نوع‌های SeoContext این‌جا
 * (`course`، `course_catalog`، `course_category`) برای ماژول سئو تازه‌اند: تا قالبی برایشان تعریف
 * نشود، همان عنوان و توضیح هسته می‌ماند.
 */
final class CourseSeo
{
    /** سقف طول توضیح در اسکیما. */
    private const SCHEMA_DESC_MAX = 1000;

    /**
     * متای صفحه‌ی یک دوره.
     *
     * @param  Course  $course
     * @param  int|null  $price  قیمت فروشگاه به واحد فروشگاه، یا null وقتی قیمتی معلوم نیست
     * @param  array<int, array{0: string, 1: string|null}>  $crumbs  راهنمای مسیر
     * @return void
     */
    public static function course(Course $course, ?int $price, array $crumbs): void
    {
        $url = route('academy.course', $course->slug);
        $seo = SeoExtension::get();
        $custom = trim((string) ($seo && $course->meta_description ? $course->meta_description : $course->excerpt));
        $description = $custom !== '' ? mb_substr(self::plain($custom), 0, 300) : SeoContext::excerpt($course->body);
        $title = self::title($course);

        SEOMeta::setTitle($title);
        SEOMeta::setDescription($description);
        SEOMeta::setCanonical($url);
        // SEOMeta singleton است: در پردازه‌ی ماندگار (worker/تست) prev/next بایگانی قبلی نماند
        SEOMeta::setPrev(null);
        SEOMeta::setNext(null);
        SeoContext::set('course', ['title' => $title, 'excerpt' => SeoContext::excerpt($course->body ?: $custom),
            'category' => $course->category?->name, 'has_desc' => $custom !== '']);

        OpenGraph::setTitle($title);
        OpenGraph::setDescription($description);
        OpenGraph::setUrl($url);
        OpenGraph::setType('website');
        $image = self::imageUrl($course->cardImage());
        $socialImage = $seo?->ogImage($course) ?? $image;
        if ($socialImage !== null) {
            OpenGraph::addImage($socialImage);
        }

        SeoSchema::add(self::courseNode($course, $url, $description, $price, $image));
        SeoSchema::breadcrumb($crumbs);

        // ماژول سئو (اگر فعال): canonical/robots/og دلخواهی که برای همین دوره ثبت شده، بعد از متای پایه
        $seo?->apply($course);
    }

    public static function title(Course $course): string
    {
        return SeoExtension::get() && $course->meta_title ? $course->meta_title : (string) $course->title;
    }

    /**
     * متای فهرست دوره‌ها یا یک دسته (canonical و صفحه‌بندی را ArchiveSeo می‌گذارد).
     *
     * @param  string  $title
     * @param  string  $description  '' یعنی توضیح سراسری سایت
     * @param  array<int, array{0: string, 1: string|null}>  $crumbs
     * @param  CourseCategory|null  $category
     * @return void
     */
    public static function listing(string $title, string $description, array $crumbs, ?CourseCategory $category = null): void
    {
        SEOMeta::setTitle($title);
        if ($description !== '') {
            SEOMeta::setDescription($description);
            OpenGraph::setDescription($description);
        }
        OpenGraph::setTitle($title);
        OpenGraph::setType('website');

        SeoContext::set($category ? 'course_category' : 'course_catalog', ['title' => $title, 'term' => $title,
            'excerpt' => SeoContext::excerpt($category?->description ?? ''), 'has_desc' => $description !== '']);
        SeoSchema::breadcrumb($crumbs);

        // جستجوی داخلی ایندکس نشود (مثل نتیجه‌ی جستجوی سایت)
        if (CourseCatalog::search(request()) !== '') {
            SEOMeta::setRobots('noindex, follow');
        }
        if ($category !== null) {
            SeoExtension::get()?->apply($category);
        }
    }

    /**
     * صفحه‌ای که نباید ایندکس شود (پخش جلسه، دوره‌های من).
     *
     * @param  string  $title
     * @return void
     */
    public static function private(string $title): void
    {
        SEOMeta::setTitle($title);
        SEOMeta::setRobots('noindex, nofollow');
        // SEOMeta singleton است: در پردازه‌ی ماندگار (worker/تست) متای صفحه‌ی قبلی نماند
        SEOMeta::setDescription('');
        SEOMeta::setCanonical(url()->current());
        SEOMeta::setPrev(null);
        SEOMeta::setNext(null);
    }

    /**
     * آدرس مطلق کاور دوره، یا null.
     *
     * @param  Course  $course
     * @return string|null
     */
    public static function coverUrl(Course $course): ?string
    {
        return self::imageUrl($course->coverImage());
    }

    public static function imageUrl(?string $path): ?string
    {
        $cover = trim((string) $path);
        if ($cover === '') {
            return null;
        }

        return preg_match('#^https?://#i', $cover) ? $cover : url(Storage::disk('public')->url($cover));
    }

    /**
     * گره Course در `@graph` هسته. قیمت به ریال (IRR) اعلام می‌شود چون ISO 4217 «تومان» ندارد.
     *
     * @param  Course  $course
     * @param  string  $url
     * @param  string  $description
     * @param  int|null  $price
     * @param  string|null  $image
     * @return array<string, mixed>
     */
    private static function courseNode(Course $course, string $url, string $description, ?int $price, ?string $image): array
    {
        $node = [
            '@type'       => 'Course',
            '@id'         => $url . '#course',
            'name'        => (string) $course->title,
            'description' => mb_substr(self::plain($course->body) ?: $description, 0, self::SCHEMA_DESC_MAX),
            'url'         => $url,
            'inLanguage'  => SeoSchema::language(),
            'provider'    => ['@id' => SeoSchema::id('organization')],
        ];
        if ($image !== null) {
            $node['image'] = $image;
        }

        $offer = self::offer($course, $url, $price);
        if ($offer !== null) {
            $node['offers'] = $offer;
        }

        $instance = ['@type' => 'CourseInstance', 'courseMode' => 'Online'];
        if ($course->duration_minutes) {
            $instance['courseWorkload'] = 'PT' . intdiv((int) $course->duration_minutes, 60) . 'H' . ((int) $course->duration_minutes % 60) . 'M';
        }
        if ($course->instructor?->name) {
            $instance['instructor'] = ['@type' => 'Person', 'name' => (string) $course->instructor->name];
        }
        $node['hasCourseInstance'] = $instance;

        return $node;
    }

    /**
     * پیشنهاد قیمت: رایگان، یا قیمت فروشگاه به ریال. بدون قیمت معلوم، پیشنهادی ساخته نمی‌شود.
     *
     * @param  Course  $course
     * @param  string  $url
     * @param  int|null  $price
     * @return array<string, mixed>|null
     */
    private static function offer(Course $course, string $url, ?int $price): ?array
    {
        if ($course->is_free) {
            return ['@type' => 'Offer', 'category' => 'Free', 'price' => 0, 'priceCurrency' => 'IRR', 'url' => $url,
                'availability' => 'https://schema.org/InStock'];
        }
        if ($price === null) {
            return null;
        }
        $rials = CoursePrice::rials($price);

        return ['@type' => 'Offer', 'category' => 'Paid', 'price' => $rials, 'priceCurrency' => 'IRR', 'url' => $url,
            'availability' => 'https://schema.org/InStock'];
    }

    /**
     * متن ساده‌ی یک HTML (یک خط، بدون تگ).
     *
     * @param  string|null  $html
     * @return string
     */
    private static function plain(?string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
