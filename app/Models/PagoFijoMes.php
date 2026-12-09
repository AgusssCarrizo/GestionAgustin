<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PagoFijoMes extends Model
{
    protected $table = 'pagos_fijos_mes';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['monto_estimado' => 'decimal:2', 'fecha_vencimiento' => 'date'];
    }

    public function gastoFijo(): BelongsTo
    {
        return $this->belongsTo(GastoFijo::class, 'gasto_fijo_id');
    }

    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class, 'movimiento_id');
    }

    public function estaPagado(): bool
    {
        return $this->estado === 'pagado';
    }

    /** Semáforo: verde pagado, rojo vencido, amarillo vence en <= 5 días, gris más adelante. */
    public function semaforo(?Carbon $hoy = null): string
    {
        if ($this->estaPagado()) {
            return 'verde';
        }
        $hoy ??= Carbon::today();
        $dias = $hoy->diffInDays($this->fecha_vencimiento, false);

        return match (true) {
            $dias < 0 => 'rojo',
            $dias <= 5 => 'amarillo',
            default => 'gris',
        };
    }
}
