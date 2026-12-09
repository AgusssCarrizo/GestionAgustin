<?php

namespace App\Models;

use App\Enums\TipoMovimiento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Categoria extends Model
{
    protected $table = 'categorias';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['activa' => 'boolean', 'tipo_movimiento' => TipoMovimiento::class];
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadNegocio::class, 'unidad_id');
    }

    public function scopeActivas(Builder $q): Builder
    {
        return $q->where('activa', true)->orderBy('nombre');
    }
}
