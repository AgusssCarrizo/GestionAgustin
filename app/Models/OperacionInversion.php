<?php

namespace App\Models;

use App\Enums\TipoOperacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperacionInversion extends Model
{
    protected $table = 'operaciones_inversion';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tipo' => TipoOperacion::class,
            'cantidad' => 'decimal:6',
            'precio_unitario' => 'decimal:4',
            'comision' => 'decimal:2',
            'resultado_realizado' => 'decimal:2',
            'fecha' => 'date',
        ];
    }

    public function activo(): BelongsTo
    {
        return $this->belongsTo(ActivoInversion::class, 'activo_id');
    }

    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class, 'movimiento_id');
    }
}
