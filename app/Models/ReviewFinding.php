<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewFinding extends Model
{
    protected $guarded = [];

    protected $casts = ['is_resolved' => 'boolean', 'resolved_at' => 'datetime'];
}
