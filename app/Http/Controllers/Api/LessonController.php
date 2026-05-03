<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Lesson;
use App\Models\Option;
use App\Models\Set;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    // D1: Add Lesson (Admin only)
    public function store(Request $request)
    {
        $validator = validator($request->all(), [
            'name'                         => 'required|string',
            'set_id'                       => 'required|exists:sets,id',
            'contents'                     => 'nullable|array',
            'contents.*.type'              => 'required_with:contents|in:learn,quiz',
            'contents.*.content'           => 'required_with:contents|string',
            'contents.*.options'           => 'required_if:contents.*.type,quiz|array',
            'contents.*.options.*.option_text' => 'required_with:contents.*.options|string',
            'contents.*.options.*.is_correct'  => 'required_with:contents.*.options|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid field(s) in request',
                'errors'  => $validator->errors(),
            ], 400);
        }

        // Hitung order otomatis dalam set
        $lastOrder = Lesson::where('set_id', $request->set_id)->max('order');
        $newOrder  = $lastOrder !== null ? $lastOrder + 1 : 0;

        // Buat lesson
        $lesson = Lesson::create([
            'set_id' => $request->set_id,
            'name'   => $request->name,
            'order'  => $newOrder,
        ]);

        // Buat contents jika ada
        if ($request->has('contents') && is_array($request->contents)) {
            foreach ($request->contents as $index => $contentData) {
                $content = Content::create([
                    'lesson_id' => $lesson->id,
                    'type'      => $contentData['type'],
                    'content'   => $contentData['content'],
                    'order'     => $index,
                ]);

                // Buat options jika type quiz
                if ($contentData['type'] === 'quiz' && isset($contentData['options'])) {
                    foreach ($contentData['options'] as $optionData) {
                        Option::create([
                            'content_id'  => $content->id,
                            'option_text' => $optionData['option_text'],
                            'is_correct'  => $optionData['is_correct'],
                        ]);
                    }
                }
            }
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Lesson successfully added',
            'data'    => [
                'name'  => $lesson->name,
                'order' => $lesson->order,
                'id'    => $lesson->id,
            ],
        ], 201);
    }

    // D2: Delete Lesson (Admin only)
    public function destroy($lesson_id)
    {
        $lesson = Lesson::find($lesson_id);

        if (!$lesson) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        $lesson->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Lesson successfully deleted',
        ], 200);
    }

    // D3: Check Answer (User only)
    public function checkAnswer(Request $request, $lesson_id, $content_id)
    {
        // Cari lesson
        $lesson = Lesson::find($lesson_id);
        if (!$lesson) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        // Cari content dan pastikan milik lesson ini
        $content = Content::where('id', $content_id)
                          ->where('lesson_id', $lesson_id)
                          ->first();

        if (!$content) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        // Pastikan type adalah quiz
        if ($content->type !== 'quiz') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Only for quiz content',
            ], 400);
        }

        $validator = validator($request->all(), [
            'option_id' => 'required|exists:options,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid field(s) in request',
                'errors'  => $validator->errors(),
            ], 400);
        }

        // Cari option yang dipilih user
        $option = Option::where('id', $request->option_id)
                        ->where('content_id', $content_id)
                        ->first();

        if (!$option) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Check answer success',
            'data'    => [
                'question'    => $content->content,
                'user_answer' => $option->option_text,
                'is_correct'  => (bool) $option->is_correct,
            ],
        ], 200);
    }

    // D4: Complete Lesson (User only)
    public function complete(Request $request, $lesson_id)
    {
        $lesson = Lesson::find($lesson_id);

        if (!$lesson) {
            return response()->json([
                'status'  => 'not_found',
                'message' => 'Resource not found',
            ], 404);
        }

        $user = $request->user();

        // Cek apakah sudah pernah complete, jika belum baru insert
        $alreadyCompleted = $user->completedLessons()
                                 ->where('lesson_id', $lesson_id)
                                 ->exists();

        if (!$alreadyCompleted) {
            $user->completedLessons()->attach($lesson_id);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Lesson successfully completed',
        ], 200);
    }
}