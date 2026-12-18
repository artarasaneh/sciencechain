<?php

namespace Modules\Academy\Http\Controllers\Instructor;

use App\Http\Controllers\Admin\MediaController;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Academy\Models\Course;
use Modules\Academy\Support\InstructorAccess;

class CourseImageController
{
    public function picker(Request $request, MediaController $media, ?Course $course = null): JsonResponse
    {
        $this->authorizeCourse($request, $course);
        $request->validate(['search' => ['nullable', 'string', 'max:120'], 'page' => ['nullable', 'integer', 'min:1']]);
        $request->query->set('type', 'raster-image');

        return $media->picker($request);
    }

    public function store(Request $request, MediaService $media, ?Course $course = null): JsonResponse
    {
        $this->authorizeCourse($request, $course);
        $request->validate(['file' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120']]);

        try {
            $result = $media->uploadImage($request->file('file'), 'academy');

            return response()->json(['success' => true, 'path' => $result['original'], 'url' => $result['url']]);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    private function authorizeCourse(Request $request, ?Course $course): void
    {
        if ($course !== null) {
            InstructorAccess::authorize($request->user(), $course);
        } else {
            abort_if(InstructorAccess::memberId($request->user()) === null, 404);
        }
    }
}
