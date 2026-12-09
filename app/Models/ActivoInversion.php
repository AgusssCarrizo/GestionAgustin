<?php

namespace App\Models;

use App\Enums\Balde;
use App\Enums\Moneda;
use App\Enums\TipoOperacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivoInversion extends Model
{
    protected $table = 'activos_inversion';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'balde' => Balde::class,
            'moneda' => Moneda::class,
            'cantidad_actual' => 'decimal:6',
            'precio_promedio' => 'decimal:4',
            'precio_mercado' => 'decimal:4',
            'precio_actualizado_at' => 'datetime',
            'activo' => 'boolean',
        ];
    }

    public function operaciones(): HasMany
    {
        return $this->hasMany(OperacionInversion::class, 'activo_id');
    }

    public function valorMercado(): float
    {
        return round((float) $this->cantidad_actual * (float) $this->precio_mercado, 2);
    }

    public function costo(): float
    {
        return round((float) $this->cantidad_actual * (float) $this->precio_promedio, 2);
    }

    /** Resultado no realizado = (precio_mercado − precio_promedio) × cantidad_actual. */
    public function resultadoNoRealizado(): float
    {
        return round(((float) $this->precio_mercado - (float) $this->precio_promedio) * (float) $this->cantidad_actual, 2);
    }

    public function rentasCobradas(): float
    {
        return round((float) $this->operaciones()->where('tipo', TipoOperacion::RentaCupon->value)->sum('precio_unitario'), 2);
    }

    /**
     * Reconstruye cantidad y precio promedio ponderado (comisión incluida en el costo)
     * a partir del historial de operaciones. Determinista: se usa tras anular una operación.
     */
    public function recalcular(): void
    {
        $cantidad = 0.0;
        $promedio = 0.0;
        $ops = $this->operaciones()->orderBy('fecha')->orderBy('id')->get();
        foreach ($ops as $op) {
            $cant = (float) $op->cantidad;
            if ($op->tipo === TipoOperacion::Compra) {
                $nueva = $cantidad + $cant;
                $promedio = $nueva > 0 ? (($cantidad * $promedio) + ($cant * (float) $op->precio_unitario) + (float) $op->comision) / $nueva : 0;
                $cantidad = $nueva;
            } elseif ($op->tipo === TipoOperacion::Venta) {
                $cantidad = max(0, $cantidad - $cant);
                if ($cantidad < 0.0000005) {
                    $cantidad = 0;
                    $promedio = 0;
                }
            }
        }
        $this->cantidad_actual = round($cantidad, 6);
        $this->precio_promedio = round($promedio, 4);
        $this->save();
    }
}
