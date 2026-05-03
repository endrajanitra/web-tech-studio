<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // E1: Register to a Course
    public function registerCourse(Request $request, $course_slug)
    {
        $user = $request->user();

        // Cari course berdasarkan slug dan harus published
        $course = Course::where('slug', $course_slug)
                        ->where('is_published', true)
                        ->first();

        if (!$course) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        // Cek apakah user sudah terdaftar di course ini
        $alreadyRegistered = $user->courses()
                                  ->where('course_id', $course->id)
                                  ->exists();

        if ($alreadyRegistered) {
            return response()->json([
                'status'  => 'error',
                'message' => 'The user is already registered for this course',
            ], 400);
        }

        // Daftarkan user ke course
        $user->courses()->attach($course->id);

        return response()->json([
            'status'  => 'success',
            'message' => 'User registered successful',
        ], 201);
    }

    // E2: Get User Progress
    public function progress(Request $request)
    {
        $user = $request->user();

        // Ambil semua course yang diikuti beserta relasinya
        $registeredCourses = $user->courses()->get();

        // Ambil semua lesson_id yang sudah completed oleh user ini
        $completedLessonIds = $user->completedLessons()->pluck('lessons.id')->toArray();

        $progress = $registeredCourses->map(function ($course) use ($completedLessonIds) {

            // Ambil semua lesson dalam course ini
            $allLessons = \App\Models\Lesson::whereHas('set', function ($q) use ($course) {
                $q->where('course_id', $course->id);
            })->get();

            // Filter hanya yang sudah completed
            $completedLessons = $allLessons->filter(function ($lesson) use ($completedLessonIds) {
                return in_array($lesson->id, $completedLessonIds);
            })->map(fn($lesson) => [
                'id'    => $lesson->id,
                'name'  => $lesson->name,
                'order' => $lesson->order,
            ])->values();

            return [
                'course' => [
                    'id'           => $course->id,
                    'name'         => $course->name,
                    'slug'         => $course->slug,
                    'description'  => $course->description,
                    'is_published' => $course->is_published,
                    'created_at'   => $course->created_at,
                    'updated_at'   => $course->updated_at,
                ],
                'completed_lessons' => $completedLessons,
            ];
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'User progress retrieved successfully',
            'data'    => [
                'progress' => $progress,
            ],
        ], 200);
    }
}