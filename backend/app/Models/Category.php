<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasPublicId;

    protected $fillable = ['name', 'description'];
}
