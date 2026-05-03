<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    protected $fillable = [
        'set_id',
        'name',
        'order',
    ];
    protected $hidden = [
    'set_id',
    'created_at',
    'updated_at',
];

    public function set()
    {
        return $this->belongsTo(Set::class);
    }

    public function contents()
    {
        return $this->hasMany(Content::class)->orderBy('order');
    }

    public function completedByUsers()
    {
        return $this->belongsToMany(User::class, 'lesson_user', 'lesson_id', 'user_id');
    }
}