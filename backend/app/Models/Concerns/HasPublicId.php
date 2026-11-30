<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasPublicId
{
    protected static function bootHasPublicId(): void
    {
        static::creating(fn ($record) => $record->public_id ??= static::newPublicId());
    }

    public static function newPublicId(string $prefix = 'p'): string
    {
        return $prefix.'-'.strtolower((string) Str::ulid());
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
