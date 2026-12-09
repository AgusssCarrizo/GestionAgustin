<?php

namespace App\Models;

use App\Enums\Moneda;
use App\Enums\TipoMovimiento;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Movimiento extends Model
{
    protected $table = 'movimientos';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'tipo' => TipoMovimiento::class,
            'moneda' => Moneda::class,
            'monto' => 'decimal:2',
            'tc_referencia' => 'decimal:4',
            'monto_usd_eq' => 'decimal:2',
            'es_facturado' => 'boolean',
        ];
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadNegocio::class, 'unidad_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
    }

    public function deuda(): BelongsTo
    {
        return $this->belongsTo(Deuda::class, 'deuda_id');
    }

    public function socio(): BelongsTo
    {
        return $this->belongsTo(Socio::class, 'socio_id');
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(ProyectoCliente::class, 'proyecto_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pagoFijo(): HasOne
    {
        return $this->hasOne(PagoFijoMes::class, 'movimiento_id');
    }

    public function scopeDelPeriodo(Builder $q, string $periodo): Builder
    {
        [$desde, $hasta] = self::rangoPeriodo($periodo);

        return $q->whereBetween('fecha', [$desde, $hasta]);
    }

    /** Restringe a las unidades que el usuario puede ver (rol lector_unidad). */
    public function scopeVisiblesPara(Builder $q, ?User $user): Builder
    {
        if ($user && ! $user->esAdmin()) {
            $q->where('unidad_id', $user->unidad_id ?? 0);
        }

        return $q;
    }

    /** @return array{0:string,1:string} */
    public static function rangoPeriodo(string $periodo): array
    {
        $inicio = Carbon::createFromFormat('Y-m-d', $periodo.'-01')->startOfDay();

        return [$inicio->toDateString(), $inicio->copy()->endOfMonth()->toDateString()];
    }
}
