<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    use HasPublicId;

    protected $fillable = [
        'reporter_id', 'target_type', 'target_public_id', 'reason', 'description',
        'open_key', 'status', 'decision_reason', 'decided_at', 'decided_by',
    ];
    protected $casts = ['decided_at' => 'datetime'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
