<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Option extends Model
{
    protected $fillable = [
        'content_id',
        'option_text',
        'is_correct',
    ];

    public function content()
    {
        return $this->belongsTo(Content::class);
    }
}