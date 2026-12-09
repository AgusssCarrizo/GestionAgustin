<?php

namespace Database\Seeders;

use App\Models\ActivoInversion;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Deuda;
use App\Models\GastoFijo;
use App\Models\PagoFijoMes;
use App\Models\ProyectoCliente;
use App\Models\Socio;
use App\Models\UnidadNegocio;
use App\Services\Finanzas;
use App\Services\Ledger;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo para probar el sistema: php artisan db:seed --class=DemoSeeder
 * (No usar sobre la base real: carga saldos y movimientos ficticios.)
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        $l = app(Ledger::class);
        $u = fn (string $s) => UnidadNegocio::idPorSlug($s);
        $c = fn (string $n) => Cuenta::where('nombre', $n)->value('id');
        $cat = fn (string $slug, string $n) => Categoria::where('unidad_id', $u($slug))->where('nombre', $n)->value('id');
        $hoy = Carbon::today();
        $periodo = $hoy->format('Y-m');
        $dia = fn (int $d) => $hoy->copy()->day(min($d, $hoy->daysInMonth))->toDateString();

        foreach (['Caja Bazar' => 350000, 'Caja PampaFlow' => 900000, 'Caja Remís' => 120000, 'Banco Campo' => 600000,
            'Caja Personal' => 150000, 'Mercado Pago' => 280000, 'Fondo de emergencia' => 1500000, 'Caja USD' => 2500, 'Broker USD' => 300] as $n => $saldo) {
            Cuenta::where('nombre', $n)->update(['saldo_inicial' => $saldo]);
        }

        $fijos = [
            ['Alquiler vivienda', 'personal', 'Alquiler vivienda', 'Banco Campo', 450000, 10],
            ['Alquiler local', 'bazar', 'Alquiler local', 'Banco Campo', 380000, 10],
            ['Sueldo empleada', 'bazar', 'Sueldos y adelantos', 'Caja Bazar', 420000, 5],
            ['Luz local', 'bazar', 'Servicios (luz, agua, internet)', 'Caja Bazar', 45000, 18],
            ['Seguro Kangoo', 'remis', 'Seguro Kangoo', 'Caja Remís', 85000, 15],
            ['Patente Kangoo', 'remis', 'Patente Kangoo', 'Caja Remís', 30000, 20],
            ['Servidores', 'pampaflow', 'Servidores', 'Caja PampaFlow', 60000, 1],
            ['Celular e internet', 'personal', 'Celular e internet', 'Mercado Pago', 35000, 12],
        ];
        foreach ($fijos as [$nombre, $slug, $categoria, $cuenta, $monto, $diaV]) {
            GastoFijo::firstOrCreate(['nombre' => $nombre], [
                'unidad_id' => $u($slug), 'categoria_id' => $cat($slug, $categoria), 'cuenta_id' => $c($cuenta),
                'monto_estimado' => $monto, 'moneda' => 'ARS', 'dia_vencimiento' => $diaV,
            ]);
        }
        app(Finanzas::class)->generarVencimientos($periodo);

        $tarjeta = Deuda::firstOrCreate(['acreedor' => 'Tarjeta Visa (plan)'], [
            'unidad_id' => $u('personal'), 'moneda' => 'ARS', 'capital_inicial' => 1200000, 'saldo_pendiente' => 1200000,
            'cuotas_totales' => 12, 'dia_vencimiento' => 8, 'tasa_anual' => 75, 'cuenta_id' => $c('Banco'),
        ]);
        Deuda::firstOrCreate(['acreedor' => 'Préstamo familiar'], [
            'unidad_id' => $u('personal'), 'moneda' => 'USD', 'capital_inicial' => 3000, 'saldo_pendiente' => 3000,
            'cuotas_totales' => 10, 'dia_vencimiento' => 25, 'tasa_anual' => 0, 'cuenta_id' => $c('Caja USD'),
        ]);

        $p = ProyectoCliente::firstOrCreate(['cliente' => 'Cliente Demo SA', 'proyecto' => 'Sistema de turnos'], [
            'unidad_id' => $u('pampaflow'), 'moneda' => 'ARS', 'monto_total' => 3000000, 'estado' => 'activo',
        ]);

        // Movimientos del mes
        $l->simple(['tipo' => 'ingreso', 'monto' => 820000, 'unidad_id' => $u('bazar'), 'categoria_id' => $cat('bazar', 'Ventas mostrador (efectivo)'), 'cuenta_id' => $c('Caja Bazar'), 'fecha' => $dia(3)]);
        $l->simple(['tipo' => 'ingreso', 'monto' => 540000, 'unidad_id' => $u('bazar'), 'categoria_id' => $cat('bazar', 'Ventas con tarjeta / QR'), 'cuenta_id' => $c('Mercado Pago Bazar'), 'fecha' => $dia(4), 'es_facturado' => true]);
        $l->simple(['tipo' => 'reposicion_stock', 'monto' => 610000, 'unidad_id' => $u('bazar'), 'categoria_id' => $cat('bazar', 'Reposición de mercadería'), 'cuenta_id' => $c('Caja Bazar'), 'fecha' => $dia(5)]);
        $l->simple(['tipo' => 'gasto_variable', 'monto' => 18500, 'unidad_id' => $u('bazar'), 'categoria_id' => $cat('bazar', 'Artículos de limpieza'), 'cuenta_id' => $c('Caja Bazar'), 'fecha' => $dia(6)]);
        $l->simple(['tipo' => 'gasto_variable', 'monto' => 26000, 'unidad_id' => $u('bazar'), 'categoria_id' => $cat('bazar', 'Packaging'), 'cuenta_id' => $c('Caja Bazar'), 'fecha' => $dia(6)]);
        $l->simple(['tipo' => 'ingreso', 'monto' => 950000, 'unidad_id' => $u('campo'), 'categoria_id' => $cat('campo', 'Arrendamiento'), 'cuenta_id' => $c('Banco Campo'), 'fecha' => $dia(1)]);
        $l->simple(['tipo' => 'ingreso', 'monto' => 680000, 'unidad_id' => $u('remis'), 'categoria_id' => $cat('remis', 'Viajes'), 'cuenta_id' => $c('Caja Remís'), 'fecha' => $dia(7)]);
        $l->simple(['tipo' => 'gasto_variable', 'monto' => 210000, 'unidad_id' => $u('remis'), 'categoria_id' => $cat('remis', 'Combustible'), 'cuenta_id' => $c('Caja Remís'), 'fecha' => $dia(7)]);
        $l->simple(['tipo' => 'gasto_variable', 'monto' => 140000, 'unidad_id' => $u('personal'), 'categoria_id' => $cat('personal', 'Supermercado'), 'cuenta_id' => $c('Mercado Pago'), 'fecha' => $dia(2)]);

        $socios = Socio::where('unidad_id', $u('pampaflow'))->get();
        $l->cobrarYRepartir([
            'cuenta_id' => $c('Caja PampaFlow'), 'cuenta_personal_id' => $c('Caja Personal'), 'monto' => 1000000,
            'proyecto_id' => $p->id, 'categoria_id' => $cat('pampaflow', 'Proyectos / hitos'), 'fecha' => $dia(8), 'es_facturado' => true,
            'porcentajes' => $socios->mapWithKeys(fn ($s) => [$s->id => (float) $s->porcentaje_default])->all(),
        ]);

        // Campo paga el alquiler del local (pago cruzado => par de transferencia automático).
        $alquilerLocal = PagoFijoMes::where('periodo', $periodo)->whereHas('gastoFijo', fn ($q) => $q->where('nombre', 'Alquiler local'))->first();
        if ($alquilerLocal && ! $alquilerLocal->estaPagado()) {
            $l->pagarVencimiento($alquilerLocal, ['cuenta_id' => $c('Banco Campo'), 'monto' => 380000, 'fecha' => $dia(10)]);
        }
        $servidores = PagoFijoMes::where('periodo', $periodo)->whereHas('gastoFijo', fn ($q) => $q->where('nombre', 'Servidores'))->first();
        if ($servidores && ! $servidores->estaPagado()) {
            $l->pagarVencimiento($servidores, ['cuenta_id' => $c('Caja PampaFlow'), 'monto' => 60000, 'fecha' => $dia(1)]);
        }

        $l->pagarDeuda($tarjeta, ['cuenta_id' => $c('Banco Campo'), 'monto' => 100000, 'fecha' => $dia(8), 'cuenta_cuota' => true]);

        $l->cambiarDivisa(['cuenta_origen_id' => $c('Caja Personal'), 'cuenta_destino_id' => $c('Caja USD'), 'monto_origen' => 150000, 'monto_destino' => 100, 'fecha' => $dia(9)]);

        // Cartera
        $mm = ActivoInversion::firstOrCreate(['ticker' => 'FCI-MM'], ['nombre' => 'FCI Money Market', 'balde' => 'liquidez', 'moneda' => 'ARS', 'plataforma' => 'Mercado Pago', 'precio_mercado' => 1]);
        $on = ActivoInversion::firstOrCreate(['ticker' => 'ON-YPF26'], ['nombre' => 'ON YPF 2026 (USD)', 'balde' => 'renta_fija_usd', 'moneda' => 'USD', 'plataforma' => 'Broker', 'precio_mercado' => 1.02]);
        $spy = ActivoInversion::firstOrCreate(['ticker' => 'SPY'], ['nombre' => 'CEDEAR SPY', 'balde' => 'crecimiento', 'moneda' => 'USD', 'plataforma' => 'Broker', 'precio_mercado' => 15.8]);
        $l->transferir(['cuenta_origen_id' => $c('Caja USD'), 'cuenta_destino_id' => $c('Broker USD'), 'monto' => 1500, 'fecha' => $dia(9)]);
        $l->operarInversion($on, ['tipo' => 'compra', 'cuenta_id' => $c('Broker USD'), 'cantidad' => 1200, 'precio_unitario' => 1.0, 'comision' => 3, 'fecha' => $dia(9)]);
        $l->operarInversion($spy, ['tipo' => 'compra', 'cuenta_id' => $c('Broker USD'), 'cantidad' => 30, 'precio_unitario' => 14.5, 'comision' => 1, 'fecha' => $dia(9)]);
        $l->transferir(['cuenta_origen_id' => $c('Mercado Pago'), 'cuenta_destino_id' => $c('Broker ARS'), 'monto' => 100000, 'fecha' => $dia(9)]);
        $l->operarInversion($mm, ['tipo' => 'compra', 'cuenta_id' => $c('Broker ARS'), 'cantidad' => 100000, 'precio_unitario' => 1, 'comision' => 0, 'fecha' => $dia(9), 'precio_mercado' => 1.012]);
        $l->operarInversion($on, ['tipo' => 'renta_cupon', 'cuenta_id' => $c('Broker USD'), 'monto' => 24, 'fecha' => $dia(9)]);
    }
}
