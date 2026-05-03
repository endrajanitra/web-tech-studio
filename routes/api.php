<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\SetController;
use App\Http\Controllers\Api\LessonController;
use App\Http\Controllers\Api\UserController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);

    // ⚠️ Semua route spesifik dulu sebelum route dinamis
    Route::get('/users/progress', [UserController::class, 'progress']);                         // E2
    Route::post('/courses/{course_slug}/register', [UserController::class, 'registerCourse']); // E1

    // Course
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{slug}', [CourseController::class, 'show']);

    // User & Admin
    Route::post('/lessons/{lesson_id}/contents/{content_id}/check', [LessonController::class, 'checkAnswer']);
    Route::put('/lessons/{lesson_id}/complete', [LessonController::class, 'complete']);

    // Admin only
    Route::middleware('isAdmin')->group(function () {
        Route::post('/courses', [CourseController::class, 'store']);
        Route::put('/courses/{slug}', [CourseController::class, 'update']);
        Route::delete('/courses/{slug}', [CourseController::class, 'destroy']);

        Route::post('/courses/{course}/sets', [SetController::class, 'store']);
        Route::delete('/courses/{course}/sets/{set_id}', [SetController::class, 'destroy']);

        Route::post('/lessons', [LessonController::class, 'store']);
        Route::delete('/lessons/{lesson_id}', [LessonController::class, 'destroy']);
    });
});