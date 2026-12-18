<?php

namespace Modules\Academy\Support;

use Illuminate\Support\Collection;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\CourseSection;

/**
 * سرفصل منتشرشده‌ی یک دوره، به همان ترتیبی که دانشجو می‌بیند: فصل‌ها به ترتیب، جلسه‌های هر فصل به
 * ترتیب، و در آخر جلسه‌هایی که فصل ندارند. جلسه‌ی فصلِ منتشرنشده دیده نمی‌شود.
 *
 * «جلسه‌ی بعد/قبل» و «اولین جلسه»ی پخش‌کننده از همین ترتیب می‌آیند، نه از ستون sort سراسری.
 */
final class CourseOutline
{
    /** @var list<array{section: CourseSection|null, lessons: Collection<int, CourseLesson>}> */
    private array $groups = [];

    /** @var Collection<int, CourseLesson> */
    private Collection $lessons;

    /**
     * @param  Course  $course
     */
    public function __construct(Course $course)
    {
        $sections = CourseSection::query()->where('course_id', $course->id)->where('is_published', true)
            ->orderBy('sort')->orderBy('id')->get();
        $lessons = CourseLesson::query()->where('course_id', $course->id)->published()
            ->orderBy('sort')->orderBy('id')->get();

        foreach ($sections as $section) {
            $own = $lessons->where('section_id', $section->id)->values();
            if ($own->isNotEmpty() || $section->body) {
                $this->groups[] = ['section' => $section, 'lessons' => $own];
            }
        }

        $loose = $lessons->whereNull('section_id')->values();
        if ($loose->isNotEmpty()) {
            $this->groups[] = ['section' => null, 'lessons' => $loose];
        }

        $this->lessons = collect($this->groups)->flatMap(fn (array $g) => $g['lessons'])->values();
        foreach ($this->lessons as $lesson) {
            $lesson->setRelation('course', $course);
        }
    }

    /**
     * فصل‌ها با جلسه‌هایشان.
     *
     * @return list<array{section: CourseSection|null, lessons: Collection<int, CourseLesson>}>
     */
    public function groups(): array
    {
        return $this->groups;
    }

    /**
     * همه‌ی جلسه‌های دیدنی، به ترتیب.
     *
     * @return Collection<int, CourseLesson>
     */
    public function lessons(): Collection
    {
        return $this->lessons;
    }

    /**
     * جلسه‌ای از همین سرفصل با این شناسه، یا null.
     *
     * @param  int  $id
     * @return CourseLesson|null
     */
    public function find(int $id): ?CourseLesson
    {
        return $this->lessons->first(fn (CourseLesson $l) => $l->id === $id);
    }

    /**
     * جلسه‌ی قبل یا بعد از یک جلسه.
     *
     * @param  CourseLesson  $lesson
     * @param  int  $step  ‎-1 یا 1
     * @return CourseLesson|null
     */
    public function sibling(CourseLesson $lesson, int $step): ?CourseLesson
    {
        $index = $this->lessons->search(fn (CourseLesson $l) => $l->id === $lesson->id);

        return $index === false ? null : $this->lessons->get($index + $step);
    }

    /**
     * شمار جلسه‌های پیش‌نمایش.
     *
     * @return int
     */
    public function previewCount(): int
    {
        return $this->lessons->where('is_preview', true)->count();
    }
}
