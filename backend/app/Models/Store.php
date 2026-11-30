<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    use HasPublicId;

    protected $fillable = ['category_id', 'name', 'description', 'address', 'city', 'phone', 'logo', 'banner'];
    protected $casts = ['active' => 'boolean', 'moderation_hidden' => 'boolean'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('active', true)->where('moderation_hidden', false)
            ->whereHas('owner', fn (Builder $owner) => $owner->where('blocked', false));
    }
}
