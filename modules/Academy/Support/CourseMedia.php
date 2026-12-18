<?php

namespace Modules\Academy\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Academy\Models\Course;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CourseMedia
{
    public const VIDEO_LIMIT_KB = 153600;

    private const VIDEO_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];
    private const PLAYABLE = ['mp4', 'm4v', 'webm', 'ogv', 'ogg', 'mov'];

    public static function videoLimitMb(): int
    {
        $limits = array_filter([
            self::VIDEO_LIMIT_KB * 1024,
            ini_parse_quantity((string) ini_get('upload_max_filesize')),
            ini_parse_quantity((string) ini_get('post_max_size')),
        ], fn (int $bytes) => $bytes > 0);

        return (int) floor(min($limits) / (1024 * 1024));
    }

    public static function rules(string $prefix, bool $lesson = false): array
    {
        $source = $prefix.'_source';
        $types = $lesson ? ['required_if:'.$source.',upload', 'prohibited_unless:type,video'] : ['required_if:'.$source.',upload'];

        return [
            $source => ['nullable', Rule::in(['keep', 'upload', 'external', 'none'])],
            $prefix.'_file' => ['nullable', 'file', 'prohibited_unless:'.$source.',upload', ...$types,
                'mimetypes:'.implode(',', array_keys(self::VIDEO_TYPES)), 'max:'.self::VIDEO_LIMIT_KB],
            $prefix.'_url' => ['nullable', 'required_if:'.$source.',external', 'url:http,https', 'max:2048'],
        ];
    }

    public static function selection(array $data, string $prefix, ?array $current, string $bag): ?array
    {
        return match ($data[$prefix.'_source'] ?? 'keep') {
            'external' => ($current['url'] ?? null) === $data[$prefix.'_url']
                ? $current : array_replace(
                    array_diff_key($current ?? [], array_flip(['path', 'mime'])),
                    ['provider' => 'external', 'url' => $data[$prefix.'_url']],
                ),
            'upload' => self::uploadVideo($data[$prefix.'_file'], $prefix.'_file', $bag),
            'none' => null,
            default => $current,
        };
    }

    public static function isUploaded(?array $media): bool
    {
        return ($media['provider'] ?? null) === 'upload';
    }

    public static function playable(string $url): bool
    {
        return in_array(self::extension($url), self::PLAYABLE, true);
    }

    public static function introduction(Course $course): array
    {
        $media = $course->intro_video;
        if (self::isUploaded($media)) {
            return [route('academy.media.intro', $course), true];
        }

        $url = trim((string) ($media['url'] ?? ''));
        if ($url === '' || in_array(self::extension($url), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg'], true)) {
            return ['', false];
        }
        $playable = self::playable($url);
        if ($playable && ($media['provider'] ?? null) === 'external') {
            $url = app(LessonMediaUrl::class)->sign($url);
        }

        return [$url, $playable];
    }

    public static function serve(?array $media): BinaryFileResponse
    {
        $path = $media['path'] ?? '';
        $mime = $media['mime'] ?? '';
        abort_unless(self::isUploaded($media) && isset(self::VIDEO_TYPES[$mime])
            && preg_match('~\Aacademy/videos/[a-zA-Z0-9]+\.(?:mp4|webm)\z~', $path), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate();
    }

    private static function uploadVideo(UploadedFile $file, string $field, string $bag): array
    {
        $mime = $file->getMimeType();
        $path = $file->storeAs('academy/videos', pathinfo($file->hashName(), PATHINFO_FILENAME).'.'.self::VIDEO_TYPES[$mime], 'local');
        if ($path === false) {
            throw ValidationException::withMessages([$field => 'ذخیرهٔ ویدیو انجام نشد. دوباره تلاش کنید.'])->errorBag($bag);
        }

        return ['provider' => 'upload', 'path' => $path, 'mime' => $mime];
    }

    private static function extension(string $url): string
    {
        return strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
    }
}
