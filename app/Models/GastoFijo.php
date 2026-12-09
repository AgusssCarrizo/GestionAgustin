<?php

namespace App\Models;

use App\Enums\Moneda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GastoFijo extends Model
{
    protected $table = 'gastos_fijos';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['moneda' => Moneda::class, 'monto_estimado' => 'decimal:2', 'activo' => 'boolean'];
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

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoFijoMes::class, 'gasto_fijo_id');
    }
}
