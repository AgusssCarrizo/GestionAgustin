<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametro extends Model
{
    public const TC_REFERENCIA = 'tc_referencia';

    public const META_TERRENO_USD = 'meta_terreno_usd';

    public const RESERVA_KANGOO_MENSUAL = 'reserva_kangoo_mensual';

    public const FONDO_EMERGENCIA_MESES = 'fondo_emergencia_meses';

    public const TASA_DEUDA_CARA = 'tasa_deuda_cara';

    public const ANIO_FASE_TERRENO = 'anio_fase_terreno';

    protected $table = 'parametros';

    protected $guarded = [];

    private static array $cache = [];

    public static function valor(string $clave, mixed $default = null): mixed
    {
        if (! array_key_exists($clave, self::$cache)) {
            self::$cache[$clave] = static::where('clave', $clave)->value('valor');
        }

        return self::$cache[$clave] ?? $default;
    }

    public static function numero(string $clave, float $default = 0): float
    {
        return (float) self::valor($clave, $default);
    }

    public static function fijar(string $clave, mixed $valor, ?string $descripcion = null): void
    {
        $datos = ['valor' => $valor];
        if ($descripcion !== null) {
            $datos['descripcion'] = $descripcion;
        }
        static::updateOrCreate(['clave' => $clave], $datos);
        self::$cache[$clave] = $valor;
    }

    public static function limpiarCache(): void
    {
        self::$cache = [];
    }

    public static function tc(): float
    {
        return max(0.0001, self::numero(self::TC_REFERENCIA, 1));
    }
}
