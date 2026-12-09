<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnidadNegocio extends Model
{
    public const BAZAR = 'bazar';

    public const CAMPO = 'campo';

    public const REMIS = 'remis';

    public const PAMPAFLOW = 'pampaflow';

    public const PERSONAL = 'personal';

    public const INVERSIONES = 'inversiones';

    protected $table = 'unidades_negocio';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['activa' => 'boolean', 'es_empresa' => 'boolean'];
    }

    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class, 'unidad_id');
    }

    public function cuentas(): HasMany
    {
        return $this->hasMany(Cuenta::class, 'unidad_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'unidad_id');
    }

    public function scopeActivas(Builder $q): Builder
    {
        return $q->where('activa', true)->orderBy('orden')->orderBy('nombre');
    }

    public static function porSlug(string $slug): ?self
    {
        return static::where('slug', $slug)->first();
    }

    private static array $cacheIds = [];

    public static function idPorSlug(string $slug): ?int
    {
        return self::$cacheIds[$slug] ??= static::where('slug', $slug)->value('id');
    }

    public static function limpiarCache(): void
    {
        self::$cacheIds = [];
    }
}
