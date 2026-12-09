<?php

namespace App\Models;

use App\Enums\Moneda;
use App\Enums\TipoMovimiento;
use App\Services\Ledger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProyectoCliente extends Model
{
    protected $table = 'proyectos_clientes';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'moneda' => Moneda::class,
            'monto_total' => 'decimal:2',
            'monto_cobrado' => 'decimal:2',
        ];
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadNegocio::class, 'unidad_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'proyecto_id');
    }

    public function saldoPorCobrar(): float
    {
        return max(0, round((float) $this->monto_total - (float) $this->monto_cobrado, 2));
    }

    public function porcentajeCobrado(): float
    {
        return (float) $this->monto_total > 0 ? min(100, (float) $this->monto_cobrado / (float) $this->monto_total * 100) : 0;
    }

    /** Recalcula lo cobrado desde los ingresos vinculados (en la moneda del proyecto) y el estado. */
    public function recalcular(): void
    {
        $cobrado = 0.0;
        foreach ($this->movimientos()->where('tipo', TipoMovimiento::Ingreso->value)->get() as $m) {
            $cobrado += Ledger::convertir((float) $m->monto, $m->moneda, $this->moneda, (float) $m->tc_referencia);
        }
        $this->monto_cobrado = round($cobrado, 2);
        if ($this->monto_cobrado >= (float) $this->monto_total - 0.009 && (float) $this->monto_total > 0) {
            $this->estado = 'finalizado';
        } elseif ($this->estado === 'finalizado' && $this->isDirty('monto_cobrado')) {
            $this->estado = 'activo';
        }
        $this->save();
    }

    public function etiqueta(): string
    {
        return $this->cliente.' · '.$this->proyecto;
    }
}
