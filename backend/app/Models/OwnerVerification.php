<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OwnerVerification extends Model
{
    protected $fillable = ['status', 'reason', 'ktp', 'nib', 'submitted_at', 'reviewed_at', 'reviewed_by'];
    protected $casts = ['ktp' => 'array', 'nib' => 'array', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
}
