<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = [
        'name',
        'description',
        'slug',
        'is_published',
    ];
    protected $casts = [
        'is_published' => 'boolean',
    ];

    public function sets()
    {
        return $this->hasMany(Set::class)->orderBy('order');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'course_user');
    }
}