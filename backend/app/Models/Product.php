<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasPublicId;

    protected $fillable = ['category_id', 'name', 'description', 'price', 'type', 'city', 'active'];
    protected $casts = ['active' => 'boolean', 'moderation_hidden' => 'boolean', 'price' => 'integer'];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('active', true)->where('moderation_hidden', false)
            ->whereHas('store', fn (Builder $store) => $store->published());
    }
}
