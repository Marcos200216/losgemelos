<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{

    /**
     * Módulos que puede ver. La administradora ve todo.
     * Si permissions es null, ve todos los módulos (valor por defecto).
     */
    public function canAccess(string $module): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->permissions === null) {
            return array_key_exists($module, config('modules'));
        }

        return in_array($module, $this->permissions, true);
    }

    /** Ruta a la que cae después de entrar. */
    public function homeRoute(): ?string
    {
        $orden = ['dashboard', 'sell'];
        $orden = array_merge($orden, array_keys(config('modules')));

        foreach (array_unique($orden) as $module) {
            $route = config("modules.$module.route");
            if ($route && \Illuminate\Support\Facades\Route::has($route) && $this->canAccess($module)) {
                return $route;
            }
        }

        return null;
    }


    public function canGiveDiscount(): bool
    {
        return $this->isAdmin() || $this->can_discount;
    }

    use Notifiable;

    protected $fillable = [
        'can_discount','name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'can_discount' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function cashSessions(): HasMany
    {
        return $this->hasMany(CashSession::class);
    }
}