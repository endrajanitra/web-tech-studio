<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\SetController;
use App\Http\Controllers\Api\LessonController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);

    // Course - semua user
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{slug}', [CourseController::class, 'show']);

    // User only
    Route::post('/lessons/{lesson_id}/contents/{content_id}/check', [LessonController::class, 'checkAnswer']); // D3
    Route::put('/lessons/{lesson_id}/complete', [LessonController::class, 'complete']);                        // D4

    // Admin only
    Route::middleware('isAdmin')->group(function () {
        // Course
        Route::post('/courses', [CourseController::class, 'store']);
        Route::put('/courses/{slug}', [CourseController::class, 'update']);
        Route::delete('/courses/{slug}', [CourseController::class, 'destroy']);

        // Set
        Route::post('/courses/{course}/sets', [SetController::class, 'store']);
        Route::delete('/courses/{course}/sets/{set_id}', [SetController::class, 'destroy']);

        // Lesson
        Route::post('/lessons', [LessonController::class, 'store']);          // D1
        Route::delete('/lessons/{lesson_id}', [LessonController::class, 'destroy']); // D2
    });
});