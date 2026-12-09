<?php

namespace Database\Seeders;

use App\Enums\RolCuenta;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Parametro;
use App\Models\Socio;
use App\Models\UnidadNegocio;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Estructura base: unidades, plan de cuentas por unidad, cajas, socios de PampaFlow, parámetros y usuario admin. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $unidades = [
            ['nombre' => 'Bazar', 'slug' => UnidadNegocio::BAZAR, 'es_empresa' => true, 'color' => 'amber', 'orden' => 1],
            ['nombre' => 'PampaFlow', 'slug' => UnidadNegocio::PAMPAFLOW, 'es_empresa' => true, 'color' => 'violet', 'orden' => 2],
            ['nombre' => 'Remís', 'slug' => UnidadNegocio::REMIS, 'es_empresa' => false, 'color' => 'sky', 'orden' => 3],
            ['nombre' => 'Campo', 'slug' => UnidadNegocio::CAMPO, 'es_empresa' => false, 'color' => 'emerald', 'orden' => 4],
            ['nombre' => 'Personal', 'slug' => UnidadNegocio::PERSONAL, 'es_empresa' => false, 'color' => 'slate', 'orden' => 5],
            ['nombre' => 'Inversiones', 'slug' => UnidadNegocio::INVERSIONES, 'es_empresa' => false, 'color' => 'teal', 'orden' => 6],
        ];
        $u = [];
        foreach ($unidades as $datos) {
            $u[$datos['slug']] = UnidadNegocio::updateOrCreate(['slug' => $datos['slug']], $datos)->id;
        }

        // Plan de cuentas / rubros por unidad (regla 4).
        $plan = [
            UnidadNegocio::BAZAR => [
                'ingreso' => ['Ventas mostrador (efectivo)', 'Ventas con tarjeta / QR'],
                'reposicion_stock' => ['Reposición de mercadería'],
                'gasto_fijo' => ['Alquiler local', 'Sueldos y adelantos', 'Servicios (luz, agua, internet)', 'Impuestos y tasas', 'Contador'],
                'gasto_variable' => ['Artículos de limpieza', 'Packaging', 'Mantenimiento local', 'Comisiones y posnet', 'Otros gastos Bazar'],
            ],
            UnidadNegocio::PAMPAFLOW => [
                'ingreso' => ['Proyectos / hitos', 'Abonos y mantenimiento'],
                'gasto_fijo' => ['Servidores', 'Licencias / IA', 'Contador'],
                'gasto_variable' => ['Impuestos', 'Comisiones bancarias', 'Hardware', 'Otros gastos PampaFlow'],
            ],
            UnidadNegocio::REMIS => [
                'ingreso' => ['Viajes'],
                'gasto_fijo' => ['Seguro Kangoo', 'Patente Kangoo', 'Habilitación / agencia'],
                'gasto_variable' => ['Combustible', 'Service', 'Cubiertas', 'Lavado', 'Reparaciones'],
            ],
            UnidadNegocio::CAMPO => [
                'ingreso' => ['Arrendamiento'],
                'gasto_variable' => ['Impuestos campo', 'Gastos campo'],
            ],
            UnidadNegocio::PERSONAL => [
                'ingreso' => ['Otros ingresos'],
                'gasto_fijo' => ['Alquiler vivienda', 'Servicios hogar', 'Celular e internet', 'Obra social / salud'],
                'gasto_variable' => ['Supermercado', 'Salud', 'Transporte', 'Ropa', 'Ocio', 'Otros personales'],
            ],
            UnidadNegocio::INVERSIONES => [
                'rendimiento' => ['Intereses', 'Cupones / dividendos'],
            ],
        ];
        foreach ($plan as $slug => $porTipo) {
            foreach ($porTipo as $tipo => $nombres) {
                foreach ($nombres as $nombre) {
                    Categoria::firstOrCreate(['unidad_id' => $u[$slug], 'nombre' => $nombre, 'tipo_movimiento' => $tipo]);
                }
            }
        }

        // Cajas: separación estricta por actividad.
        $cuentas = [
            ['Caja Bazar', 'ARS', UnidadNegocio::BAZAR, RolCuenta::Operativa, false, false],
            ['Mercado Pago Bazar', 'ARS', UnidadNegocio::BAZAR, RolCuenta::Operativa, false, false],
            ['Caja PampaFlow', 'ARS', UnidadNegocio::PAMPAFLOW, RolCuenta::Operativa, false, false],
            ['Caja PampaFlow USD', 'USD', UnidadNegocio::PAMPAFLOW, RolCuenta::Operativa, false, false],
            ['Caja Remís', 'ARS', UnidadNegocio::REMIS, RolCuenta::Operativa, true, false],
            ['Reserva Kangoo', 'ARS', UnidadNegocio::REMIS, RolCuenta::ReservaKangoo, false, false],
            ['Banco Campo', 'ARS', UnidadNegocio::CAMPO, RolCuenta::Operativa, true, false],
            ['Caja Personal', 'ARS', UnidadNegocio::PERSONAL, RolCuenta::Operativa, true, false],
            ['Mercado Pago', 'ARS', UnidadNegocio::PERSONAL, RolCuenta::Operativa, true, false],
            ['Banco', 'ARS', UnidadNegocio::PERSONAL, RolCuenta::Operativa, true, false],
            ['Fondo de emergencia', 'ARS', UnidadNegocio::PERSONAL, RolCuenta::FondoEmergencia, false, false],
            ['Caja USD', 'USD', UnidadNegocio::PERSONAL, RolCuenta::Operativa, false, true],
            ['Broker ARS', 'ARS', UnidadNegocio::INVERSIONES, RolCuenta::Broker, false, false],
            ['Broker USD', 'USD', UnidadNegocio::INVERSIONES, RolCuenta::Broker, false, false],
        ];
        foreach ($cuentas as $i => [$nombre, $moneda, $slug, $rol, $excedente, $meta]) {
            Cuenta::firstOrCreate(['nombre' => $nombre], [
                'moneda' => $moneda, 'saldo_inicial' => 0, 'unidad_id' => $u[$slug], 'rol' => $rol,
                'computa_excedente' => $excedente, 'computa_meta' => $meta, 'orden' => $i + 1,
            ]);
        }

        // Socios de PampaFlow (editar porcentajes en PampaFlow > Socios).
        Socio::firstOrCreate(['unidad_id' => $u[UnidadNegocio::PAMPAFLOW], 'es_titular' => true], ['nombre' => 'Yo (titular)', 'porcentaje_default' => 40]);
        Socio::firstOrCreate(['unidad_id' => $u[UnidadNegocio::PAMPAFLOW], 'es_titular' => false], ['nombre' => 'Compañero', 'porcentaje_default' => 40]);

        $parametros = [
            [Parametro::TC_REFERENCIA, '1500', 'Tipo de cambio de referencia ARS por USD (actualizalo seguido).'],
            [Parametro::META_TERRENO_USD, '30000', 'Valor objetivo del terreno en USD (meta 2028).'],
            [Parametro::RESERVA_KANGOO_MENSUAL, '0', 'Reserva mensual para cubiertas / mantenimiento de la Kangoo (ARS).'],
            [Parametro::FONDO_EMERGENCIA_MESES, '6', 'Meses de gastos fijos personales que debe cubrir el fondo de emergencia (3 a 6).'],
            [Parametro::TASA_DEUDA_CARA, '40', 'TNA (%) a partir de la cual una deuda se considera cara y conviene precancelarla.'],
            [Parametro::ANIO_FASE_TERRENO, '2028', 'Año desde el cual el excedente se destina al terreno en vez de a precancelar deudas.'],
        ];
        foreach ($parametros as [$clave, $valor, $desc]) {
            Parametro::firstOrCreate(['clave' => $clave], ['valor' => $valor, 'descripcion' => $desc]);
        }

        User::firstOrCreate(['email' => config('app.admin.email')], [
            'name' => config('app.admin.name'),
            'password' => config('app.admin.password'),
            'rol' => 'admin',
        ]);
    }
}
