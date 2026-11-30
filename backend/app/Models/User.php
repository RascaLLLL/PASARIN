<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasPublicId, Notifiable;

    protected $fillable = ['name', 'username', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['blocked' => 'boolean', 'password' => 'hashed'];
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    public function verification(): HasOne
    {
        return $this->hasOne(OwnerVerification::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' && ! $this->blocked;
    }

    public function canManageStore(Store $store): bool
    {
        return ! $this->blocked && ($this->isAdmin() || ($this->role === 'owner' && $store->user_id === $this->id));
    }
}
