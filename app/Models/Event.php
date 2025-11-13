<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'title',
        'date',
        'max_attendees',
        'current_attendees',
    ];

    protected $casts = [
        'date' => 'date',
    ];
}
