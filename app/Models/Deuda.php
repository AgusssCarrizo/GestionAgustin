<?php

namespace App\Models;

use App\Enums\Moneda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Deuda extends Model
{
    protected $table = 'deudas';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'moneda' => Moneda::class,
            'capital_inicial' => 'decimal:2',
            'saldo_pendiente' => 'decimal:2',
            'tasa_anual' => 'decimal:2',
        ];
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadNegocio::class, 'unidad_id');
    }

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoDeuda::class, 'deuda_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'deuda_id');
    }

    public function estaCancelada(): bool
    {
        return (float) $this->saldo_pendiente <= 0.009;
    }

    public function cuotasRestantes(): int
    {
        return max(0, $this->cuotas_totales - $this->cuotas_pagas);
    }

    /** Cuota estimada: saldo pendiente repartido en las cuotas restantes. */
    public function cuotaEstimada(): float
    {
        if ($this->estaCancelada()) {
            return 0;
        }

        return round((float) $this->saldo_pendiente / max(1, $this->cuotasRestantes()), 2);
    }

    public function progresoCapital(): float
    {
        $cap = (float) $this->capital_inicial;

        return $cap > 0 ? max(0, min(100, ($cap - (float) $this->saldo_pendiente) / $cap * 100)) : 100;
    }

    public function progresoCuotas(): float
    {
        return $this->cuotas_totales > 0 ? min(100, $this->cuotas_pagas / $this->cuotas_totales * 100) : 0;
    }

    /** Recalcula saldo y cuotas pagas desde el historial de pagos (usado al anular). */
    public function recalcular(): void
    {
        $capitalPagado = (float) $this->pagos()->sum('monto_capital');
        $this->saldo_pendiente = max(0, round((float) $this->capital_inicial - $capitalPagado, 2));
        $this->cuotas_pagas = min($this->cuotas_totales, $this->pagos()->where('cuenta_cuota', true)->count());
        $this->save();
    }

    public function pagadaEnPeriodo(string $periodo): bool
    {
        [$d, $h] = Movimiento::rangoPeriodo($periodo);

        return $this->movimientos()->whereBetween('fecha', [$d, $h])->exists();
    }
}
