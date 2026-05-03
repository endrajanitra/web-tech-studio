<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = [
        'full_name',
        'username',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
    ];

    // Relasi ke course yang diikuti
    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_user');
    }

    // Relasi ke lesson yang sudah selesai
    public function completedLessons()
    {
        return $this->belongsToMany(Lesson::class, 'lesson_user', 'user_id', 'lesson_id');
    }
}