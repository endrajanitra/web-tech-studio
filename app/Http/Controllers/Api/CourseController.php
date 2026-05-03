<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    // B1: Add Course (Admin only)
    public function store(Request $request)
    {
        $validator = validator($request->all(), [
            'name'        => 'required|string',
            'description' => 'nullable|string',
            'slug'        => 'required|string|unique:courses,slug',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid field(s) in request',
                'errors'  => $validator->errors(),
            ], 400);
        }

        $course = Course::create([
            'name'         => $request->name,
            'description'  => $request->description,
            'slug'         => $request->slug,
            'is_published' => false, // default draft
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Course successfully added',
            'data'    => [
                'name'        => $course->name,
                'description' => $course->description,
                'slug'        => $course->slug,
                'updated_at'  => $course->updated_at,
                'created_at'  => $course->created_at,
                'id'          => $course->id,
            ],
        ], 201);
    }

    // B2: Edit Course (Admin only)
    public function update(Request $request, $slug)
    {
        $course = Course::where('slug', $slug)->first();

        if (!$course) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        $validator = validator($request->all(), [
            'name'         => 'required|string',
            'description'  => 'nullable|string',
            'is_published' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid field(s) in request',
                'errors'  => $validator->errors(),
            ], 400);
        }

        $course->update([
            'name'         => $request->name,
            'description'  => $request->description,
            'is_published' => $request->is_published ?? $course->is_published,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Course successfully updated',
            'data'    => [
                'id'           => $course->id,
                'name'         => $course->name,
                'slug'         => $course->slug,
                'description'  => $course->description,
                'is_published' => $course->is_published,
                'created_at'   => $course->created_at,
                'updated_at'   => $course->updated_at,
            ],
        ], 200);
    }

    // B3: Delete Course (Admin only)
    public function destroy($slug)
    {
        $course = Course::where('slug', $slug)->first();

        if (!$course) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        $course->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Course successfully deleted',
        ], 200);
    }

    // B4: Get All Published Courses (All logged-in users)
    public function index()
    {
        $courses = Course::where('is_published', true)->get();

        return response()->json([
            'status'  => 'success',
            'message' => 'Courses retrieved successfully',
            'data'    => [
                'courses' => $courses,
            ],
        ], 200);
    }

    // B5: Get Course Details (All logged-in users)
    public function show($slug)
    {
        $course = Course::where('slug', $slug)
            ->with([
                'sets.lessons.contents.options' => function ($query) {
                    $query->select('id', 'content_id', 'option_text');
                },
            ])
            ->first();

        if (!$course) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        // Format sets → lessons → contents → options
        $sets = $course->sets->map(function ($set) {
            return [
                'id'      => $set->id,
                'name'    => $set->name,
                'order'   => $set->order,
                'lessons' => $set->lessons->map(function ($lesson) {
                    return [
                        'id'       => $lesson->id,
                        'name'     => $lesson->name,
                        'order'    => $lesson->order,
                        'contents' => $lesson->contents->map(function ($content) {
                            $data = [
                                'id'      => $content->id,
                                'type'    => $content->type,
                                'content' => $content->content,
                                'order'   => $content->order,
                            ];

                            // Hanya tampilkan options jika type quiz
                            if ($content->type === 'quiz') {
                                $data['options'] = $content->options->map(fn($opt) => [
                                    'id'          => $opt->id,
                                    'option_text' => $opt->option_text,
                                ]);
                            }

                            return $data;
                        }),
                    ];
                }),
            ];
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Course details retrieved successfully',
            'data'    => [
                'id'           => $course->id,
                'name'         => $course->name,
                'slug'         => $course->slug,
                'description'  => $course->description,
                'is_published' => $course->is_published,
                'created_at'   => $course->created_at,
                'updated_at'   => $course->updated_at,
                'sets'         => $sets,
            ],
        ], 200);
    }
}