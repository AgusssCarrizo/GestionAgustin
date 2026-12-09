<?php

namespace App\Models;

use App\Enums\RolUsuario;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'rol', 'unidad_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol' => RolUsuario::class,
        ];
    }

    /** Emails en minúsculas: PostgreSQL compara texto distinguiendo mayúsculas. */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $v) => $v === null ? null : mb_strtolower(trim($v)));
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadNegocio::class, 'unidad_id');
    }

    public function esAdmin(): bool
    {
        return ($this->rol ?? RolUsuario::Admin) === RolUsuario::Admin;
    }

    public function puedeVerUnidad(int $unidadId): bool
    {
        return $this->esAdmin() || (int) $this->unidad_id === $unidadId;
    }
}
