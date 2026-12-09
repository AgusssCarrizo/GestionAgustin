<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PagoDeuda extends Model
{
    protected $table = 'pagos_deuda';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['monto_capital' => 'decimal:2', 'cuenta_cuota' => 'boolean'];
    }

    public function deuda(): BelongsTo
    {
        return $this->belongsTo(Deuda::class, 'deuda_id');
    }

    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class, 'movimiento_id');
    }
}
