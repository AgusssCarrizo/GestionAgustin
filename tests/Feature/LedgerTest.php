<?php

namespace Tests\Feature;

use App\Enums\Moneda;
use App\Enums\TipoMovimiento as T;
use App\Models\ActivoInversion;
use App\Models\Cuenta;
use App\Models\Deuda;
use App\Models\GastoFijo;
use App\Models\Movimiento;
use App\Models\Parametro;
use App\Models\ProyectoCliente;
use App\Models\Socio;
use App\Models\UnidadNegocio;
use App\Services\Finanzas;
use App\Services\Ledger;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LedgerTest extends TestCase
{
    use RefreshDatabase;

    private Ledger $l;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->l = app(Ledger::class);
    }

    private function u(string $slug): int
    {
        return UnidadNegocio::where('slug', $slug)->value('id');
    }

    private function c(string $nombre): Cuenta
    {
        return Cuenta::where('nombre', $nombre)->firstOrFail();
    }

    private function saldo(string $nombre): float
    {
        return $this->c($nombre)->saldo;
    }

    public function test_movimiento_simple_aplica_signo_segun_tipo(): void
    {
        $this->l->simple(['tipo' => 'ingreso', 'monto' => 1000, 'unidad_id' => $this->u('bazar'), 'cuenta_id' => $this->c('Caja Bazar')->id, 'fecha' => '2027-01-05']);
        $this->l->simple(['tipo' => 'reposicion_stock', 'monto' => 300, 'unidad_id' => $this->u('bazar'), 'cuenta_id' => $this->c('Caja Bazar')->id, 'fecha' => '2027-01-05']);

        $this->assertSame(700.0, $this->saldo('Caja Bazar'));
        $this->assertSame(2, Movimiento::count());
    }

    public function test_pago_cruzado_genera_par_de_transferencia_y_expone_subsidio(): void
    {
        // Campo paga el alquiler del Bazar desde su banco.
        $grupo = $this->l->simple(['tipo' => 'gasto_fijo', 'monto' => 500, 'unidad_id' => $this->u('bazar'), 'cuenta_id' => $this->c('Banco Campo')->id, 'fecha' => '2027-01-10']);

        $movs = Movimiento::where('grupo_id', $grupo)->get();
        $this->assertCount(3, $movs);
        $this->assertSame(-500.0, $this->saldo('Banco Campo'));
        $this->assertEquals(-500, $movs->firstWhere('tipo', T::TransferenciaSalida)->monto);
        $this->assertSame($this->u('campo'), $movs->firstWhere('tipo', T::TransferenciaSalida)->unidad_id);
        $this->assertSame($this->u('bazar'), $movs->firstWhere('tipo', T::TransferenciaEntrada)->unidad_id);

        $er = app(Finanzas::class)->estadoResultados('2027-01');
        $this->assertEquals(-500, $er[$this->u('bazar')]['fijos']);
        $this->assertEquals(500, $er[$this->u('bazar')]['extra']['subsidio_recibido']);
        $this->assertEquals(500, $er[$this->u('campo')]['extra']['subsidios_otorgados']);
        $this->assertEquals(0, $er[$this->u('campo')]['resultado_operativo'], 'El subsidio no es un gasto del Campo');
    }

    public function test_transferencia_genera_par_atomico_y_rechaza_monedas_distintas(): void
    {
        $grupo = $this->l->transferir(['cuenta_origen_id' => $this->c('Banco Campo')->id, 'cuenta_destino_id' => $this->c('Caja Bazar')->id, 'monto' => 200, 'fecha' => '2027-01-02']);
        $this->assertSame(2, Movimiento::where('grupo_id', $grupo)->count());
        $this->assertSame(-200.0, $this->saldo('Banco Campo'));
        $this->assertSame(200.0, $this->saldo('Caja Bazar'));

        $this->expectException(ValidationException::class);
        $this->l->transferir(['cuenta_origen_id' => $this->c('Caja Personal')->id, 'cuenta_destino_id' => $this->c('Caja USD')->id, 'monto' => 10, 'fecha' => '2027-01-02']);
    }

    public function test_transferencia_al_broker_es_aporte_de_inversion(): void
    {
        $grupo = $this->l->transferir(['cuenta_origen_id' => $this->c('Caja USD')->id, 'cuenta_destino_id' => $this->c('Broker USD')->id, 'monto' => 100, 'fecha' => '2027-01-02']);
        $this->assertSame(2, Movimiento::where('grupo_id', $grupo)->where('tipo', T::AporteInversion->value)->count());
    }

    public function test_comprar_usd_calcula_tc_efectivo(): void
    {
        $grupo = $this->l->cambiarDivisa(['cuenta_origen_id' => $this->c('Caja Personal')->id, 'cuenta_destino_id' => $this->c('Caja USD')->id, 'monto_origen' => 150000, 'monto_destino' => 100, 'fecha' => '2027-01-02', 'actualizar_tc' => true]);

        $movs = Movimiento::where('grupo_id', $grupo)->get();
        $this->assertCount(2, $movs);
        $this->assertEquals(1500, $movs->first()->tc_referencia);
        $this->assertEquals(-100, $movs->firstWhere('moneda', Moneda::ARS)->monto_usd_eq);
        $this->assertSame(100.0, $this->saldo('Caja USD'));
        $this->assertEquals(1500, Parametro::tc());
    }

    public function test_cobrar_y_repartir_pampaflow_y_anular_revierte(): void
    {
        $pf = $this->u('pampaflow');
        $titular = Socio::where('es_titular', true)->first();
        $comp = Socio::where('es_titular', false)->first();
        $proyecto = ProyectoCliente::create(['unidad_id' => $pf, 'cliente' => 'ACME', 'proyecto' => 'App', 'moneda' => 'ARS', 'monto_total' => 1000]);

        $grupo = $this->l->cobrarYRepartir([
            'cuenta_id' => $this->c('Caja PampaFlow')->id, 'cuenta_personal_id' => $this->c('Caja Personal')->id,
            'monto' => 1000, 'fecha' => '2027-02-01', 'proyecto_id' => $proyecto->id,
            'porcentajes' => [$titular->id => 40, $comp->id => 35],
        ]);

        $this->assertSame(4, Movimiento::where('grupo_id', $grupo)->count());
        $this->assertSame(250.0, $this->saldo('Caja PampaFlow'), 'Remanente 25% queda como fondo de la empresa');
        $this->assertSame(400.0, $this->saldo('Caja Personal'));
        $this->assertEquals(350, $comp->fresh()->saldo_pendiente_pago);
        $this->assertEquals(1000, $proyecto->fresh()->monto_cobrado);
        $this->assertSame('finalizado', $proyecto->fresh()->estado);

        $this->l->registrarTransferenciaSocio($comp->fresh(), 100);
        $this->assertEquals(250, $comp->fresh()->saldo_pendiente_pago);

        $this->l->anularGrupo($grupo);
        $this->assertSame(0, Movimiento::count());
        $this->assertEquals(-100, $comp->fresh()->saldo_pendiente_pago);
        $this->assertEquals(0, $proyecto->fresh()->monto_cobrado);
        $this->assertSame('activo', $proyecto->fresh()->estado);
    }

    public function test_cobro_rechaza_porcentajes_mayores_a_100(): void
    {
        $socios = Socio::pluck('id');
        $this->expectException(ValidationException::class);
        $this->l->cobrarYRepartir([
            'cuenta_id' => $this->c('Caja PampaFlow')->id, 'cuenta_personal_id' => $this->c('Caja Personal')->id,
            'monto' => 1000, 'fecha' => '2027-02-01', 'porcentajes' => [$socios[0] => 60, $socios[1] => 60],
        ]);
    }

    public function test_pagar_vencimiento_y_deshacer(): void
    {
        GastoFijo::create(['nombre' => 'Alquiler local', 'unidad_id' => $this->u('bazar'), 'monto_estimado' => 800, 'moneda' => 'ARS', 'dia_vencimiento' => 31, 'cuenta_id' => $this->c('Banco Campo')->id]);
        $f = app(Finanzas::class);
        $pago = $f->vencimientos('2027-02')->first();
        $this->assertSame('2027-02-28', $pago->fecha_vencimiento->toDateString(), 'Día 31 se ajusta al último día del mes');

        $grupo = $this->l->pagarVencimiento($pago, ['cuenta_id' => $this->c('Banco Campo')->id, 'monto' => 820, 'fecha' => '2027-02-10']);
        $pago->refresh();
        $this->assertTrue($pago->estaPagado());
        $this->assertEquals(-820, $pago->movimiento->monto);
        $this->assertSame(-820.0, $this->saldo('Banco Campo'));

        $this->expectException(ValidationException::class);
        try {
            $this->l->pagarVencimiento($pago, ['cuenta_id' => $this->c('Banco Campo')->id, 'monto' => 820, 'fecha' => '2027-02-10']);
        } finally {
            $this->l->anularGrupo($grupo);
            $this->assertSame('pendiente', $pago->fresh()->estado);
            $this->assertSame(0.0, $this->saldo('Banco Campo'));
        }
    }

    public function test_pago_de_deuda_actualiza_saldo_y_cuotas(): void
    {
        $deuda = Deuda::create(['acreedor' => 'Banco', 'unidad_id' => $this->u('personal'), 'moneda' => 'USD', 'capital_inicial' => 1000, 'saldo_pendiente' => 1000, 'cuotas_totales' => 4]);

        // Pago en pesos de una deuda en dólares: el capital se convierte al TC.
        $grupo = $this->l->pagarDeuda($deuda, ['cuenta_id' => $this->c('Caja Personal')->id, 'monto' => 375000, 'fecha' => '2027-03-01', 'tc' => 1500, 'cuenta_cuota' => true]);
        $deuda->refresh();
        $this->assertEquals(750, $deuda->saldo_pendiente);
        $this->assertSame(1, $deuda->cuotas_pagas);
        $this->assertSame(250.0, $deuda->cuotaEstimada());
        $this->assertSame(T::PagoDeuda, Movimiento::where('grupo_id', $grupo)->first()->tipo);

        $this->l->anularGrupo($grupo);
        $deuda->refresh();
        $this->assertEquals(1000, $deuda->saldo_pendiente);
        $this->assertSame(0, $deuda->cuotas_pagas);
    }

    public function test_pago_de_deuda_no_supera_el_saldo(): void
    {
        $deuda = Deuda::create(['acreedor' => 'X', 'unidad_id' => $this->u('personal'), 'moneda' => 'ARS', 'capital_inicial' => 100, 'saldo_pendiente' => 100, 'cuotas_totales' => 1]);
        $this->expectException(ValidationException::class);
        $this->l->pagarDeuda($deuda, ['cuenta_id' => $this->c('Caja Personal')->id, 'monto' => 150, 'fecha' => '2027-03-01']);
    }

    public function test_inversiones_precio_promedio_venta_renta_y_anulacion(): void
    {
        $a = ActivoInversion::create(['ticker' => 'ON1', 'nombre' => 'ON', 'balde' => 'renta_fija_usd', 'moneda' => 'USD', 'precio_mercado' => 1.1]);
        $broker = $this->c('Broker USD')->id;
        $this->l->operarInversion($a, ['tipo' => 'compra', 'cuenta_id' => $broker, 'cantidad' => 100, 'precio_unitario' => 1, 'comision' => 0, 'fecha' => '2027-01-01']);
        $g2 = $this->l->operarInversion($a, ['tipo' => 'compra', 'cuenta_id' => $broker, 'cantidad' => 100, 'precio_unitario' => 1.2, 'comision' => 0, 'fecha' => '2027-01-02']);
        $a->refresh();
        $this->assertEquals(200, $a->cantidad_actual);
        $this->assertEquals(1.1, $a->precio_promedio);
        $this->assertSame(-220.0, $this->saldo('Broker USD'));

        $this->l->operarInversion($a, ['tipo' => 'venta', 'cuenta_id' => $broker, 'cantidad' => 50, 'precio_unitario' => 1.3, 'comision' => 1, 'fecha' => '2027-01-03']);
        $this->l->operarInversion($a, ['tipo' => 'renta_cupon', 'cuenta_id' => $broker, 'monto' => 5, 'fecha' => '2027-01-04']);
        $a->refresh();
        $this->assertEquals(150, $a->cantidad_actual);
        $this->assertEquals(9, $a->operaciones()->where('tipo', 'venta')->value('resultado_realizado')); // (1.3-1.1)*50-1
        $this->assertSame(-220 + 64.0 + 5, $this->saldo('Broker USD'));
        $this->assertEquals(0, $a->resultadoNoRealizado()); // mercado 1.1 = promedio

        $this->l->anularGrupo($g2);
        $a->refresh();
        $this->assertEquals(50, $a->cantidad_actual);
        $this->assertEquals(1, $a->precio_promedio);

        $this->expectException(ValidationException::class);
        $this->l->operarInversion($a, ['tipo' => 'venta', 'cuenta_id' => $broker, 'cantidad' => 999, 'precio_unitario' => 1, 'fecha' => '2027-01-05']);
    }

    public function test_compra_de_activo_no_altera_patrimonio(): void
    {
        $f = app(Finanzas::class);
        $this->c('Broker USD')->update(['saldo_inicial' => 1000]);
        $antes = $f->patrimonio($f->cuentasConSaldo(), $f->cartera())['total_usd'];
        $a = ActivoInversion::create(['ticker' => 'SPY', 'nombre' => 'SPY', 'balde' => 'crecimiento', 'moneda' => 'USD']);
        $this->l->operarInversion($a, ['tipo' => 'compra', 'cuenta_id' => $this->c('Broker USD')->id, 'cantidad' => 10, 'precio_unitario' => 50, 'fecha' => '2027-01-01']);
        $despues = $f->patrimonio($f->cuentasConSaldo(), $f->cartera())['total_usd'];
        $this->assertEquals($antes, $despues);
    }

    public function test_estado_de_resultados_bazar_aplica_regla_de_ganancia(): void
    {
        $bazar = $this->u('bazar');
        $caja = $this->c('Caja Bazar')->id;
        foreach ([['ingreso', 1000], ['reposicion_stock', 400], ['gasto_fijo', 300], ['gasto_variable', 50]] as [$tipo, $monto]) {
            $this->l->simple(['tipo' => $tipo, 'monto' => $monto, 'unidad_id' => $bazar, 'cuenta_id' => $caja, 'fecha' => '2027-04-10']);
        }
        $r = app(Finanzas::class)->estadoResultados('2027-04')[$bazar];
        $this->assertEquals(300, $r['extra']['ganancia_regla']);
        $this->assertEquals(250, $r['resultado_operativo']);
        $this->assertTrue($r['extra']['autosustentable']);
    }

    public function test_cascada_de_cierre_respeta_el_orden_y_excluye_empresas(): void
    {
        Parametro::fijar('reserva_kangoo_mensual', 100);
        Parametro::fijar('fondo_emergencia_meses', 1);
        $this->c('Caja Personal')->update(['saldo_inicial' => 2000]);
        $this->c('Caja PampaFlow')->update(['saldo_inicial' => 99999]); // empresa: no cuenta
        GastoFijo::create(['nombre' => 'Alquiler', 'unidad_id' => $this->u('personal'), 'monto_estimado' => 500, 'moneda' => 'ARS', 'dia_vencimiento' => 10]);
        $this->c('Fondo de emergencia')->update(['saldo_inicial' => 200]);

        $c = app(Finanzas::class)->cascada('2027-05');
        $this->assertEquals(2000, $c['disponible']);
        $this->assertEquals(500, $c['paso1']['asignado']);
        $this->assertEquals(100, $c['paso2']['kangoo_asignado']);
        $this->assertEquals(300, $c['paso2']['fondo_asignado']); // meta 500 − 200
        $this->assertEquals(1100, $c['paso3']['excedente_ars']);
        $this->assertEquals(99999, $c['retenido_empresas']);
    }
}
