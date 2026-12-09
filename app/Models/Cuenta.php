<?php

namespace App\Models;

use App\Enums\Moneda;
use App\Enums\RolCuenta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cuenta extends Model
{
    protected $table = 'cuentas';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'moneda' => Moneda::class,
            'rol' => RolCuenta::class,
            'saldo_inicial' => 'decimal:2',
            'computa_excedente' => 'boolean',
            'computa_meta' => 'boolean',
            'activa' => 'boolean',
        ];
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadNegocio::class, 'unidad_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'cuenta_id');
    }

    public function scopeActivas(Builder $q): Builder
    {
        return $q->where('activa', true)->orderBy('orden')->orderBy('nombre');
    }

    /** Agrega el atributo calculado `saldo` = saldo_inicial + suma del libro mayor. */
    public function scopeConSaldo(Builder $q, ?string $hasta = null): Builder
    {
        return $q->withSum(['movimientos as movimientos_sum' => function ($m) use ($hasta) {
            if ($hasta) {
                $m->where('fecha', '<=', $hasta);
            }
        }], 'monto');
    }

    public function getSaldoAttribute(): float
    {
        $suma = array_key_exists('movimientos_sum', $this->attributes)
            ? (float) $this->attributes['movimientos_sum']
            : (float) $this->movimientos()->sum('monto');

        return round((float) $this->saldo_inicial + $suma, 2);
    }

    public function etiqueta(): string
    {
        return $this->nombre.' ('.$this->moneda->value.')';
    }
}
