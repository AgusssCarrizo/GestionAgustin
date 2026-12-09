<?php

namespace App\Models;

use App\Enums\Moneda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Socio extends Model
{
    protected $table = 'socios';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'porcentaje_default' => 'decimal:2',
            'saldo_pendiente_pago' => 'decimal:2',
            'es_titular' => 'boolean',
            'activo' => 'boolean',
            'moneda' => Moneda::class,
        ];
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadNegocio::class, 'unidad_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'socio_id');
    }
}
