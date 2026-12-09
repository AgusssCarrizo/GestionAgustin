<?php

namespace App\Services;

use App\Enums\Balde;
use App\Enums\Moneda;
use App\Enums\RolCuenta;
use App\Enums\TipoMovimiento as T;
use App\Models\ActivoInversion;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Deuda;
use App\Models\GastoFijo;
use App\Models\Movimiento;
use App\Models\PagoFijoMes;
use App\Models\Parametro;
use App\Models\Socio;
use App\Models\UnidadNegocio;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Consultas y cálculos de solo lectura: saldos, estados de resultados, semáforo,
 * cascada de cierre mensual, cartera de inversiones y meta 2028.
 */
class Finanzas
{
    public const SQL_ARS = "SUM(CASE WHEN moneda = 'USD' THEN monto * tc_referencia ELSE monto END)";

    public static function periodoActual(): string
    {
        return Carbon::today()->format('Y-m');
    }

    public static function periodoValido(?string $p): string
    {
        return ($p && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p)) ? $p : self::periodoActual();
    }

    public function tc(): float
    {
        return Parametro::tc();
    }

    public function enArs(float $monto, Moneda $moneda): float
    {
        return $moneda === Moneda::USD ? $monto * $this->tc() : $monto;
    }

    public function enUsd(float $monto, Moneda $moneda): float
    {
        return $moneda === Moneda::USD ? $monto : $monto / $this->tc();
    }

    /** @return Collection<int, Cuenta> */
    public function cuentasConSaldo(?User $user = null): Collection
    {
        $q = Cuenta::activas()->conSaldo()->with('unidad');
        if ($user && ! $user->esAdmin()) {
            $q->where('unidad_id', $user->unidad_id ?? 0);
        }

        return $q->get();
    }

    public function totalesCuentas(Collection $cuentas): array
    {
        $ars = $cuentas->where('moneda', Moneda::ARS)->sum(fn ($c) => $c->saldo);
        $usd = $cuentas->where('moneda', Moneda::USD)->sum(fn ($c) => $c->saldo);

        return ['ars' => round($ars, 2), 'usd' => round($usd, 2), 'usd_eq' => round($usd + $ars / $this->tc(), 2)];
    }

    /** Genera (idempotente) los vencimientos del período a partir de las plantillas de gastos fijos. */
    public function generarVencimientos(string $periodo): void
    {
        $inicio = Carbon::createFromFormat('Y-m-d', $periodo.'-01');
        foreach (GastoFijo::where('activo', true)->get() as $g) {
            $dia = min($g->dia_vencimiento, $inicio->daysInMonth);
            PagoFijoMes::firstOrCreate(
                ['gasto_fijo_id' => $g->id, 'periodo' => $periodo],
                ['estado' => 'pendiente', 'monto_estimado' => $g->monto_estimado, 'fecha_vencimiento' => $inicio->copy()->day($dia)->toDateString()],
            );
        }
    }

    /** @return Collection<int, PagoFijoMes> */
    public function vencimientos(string $periodo): Collection
    {
        $this->generarVencimientos($periodo);

        return PagoFijoMes::with(['gastoFijo.unidad', 'gastoFijo.cuenta', 'movimiento.cuenta'])
            ->where('periodo', $periodo)
            ->orderBy('fecha_vencimiento')
            ->get();
    }

    public function semaforo(string $periodo): array
    {
        $v = $this->vencimientos($periodo);
        $cont = ['verde' => 0, 'amarillo' => 0, 'rojo' => 0, 'gris' => 0];
        foreach ($v as $p) {
            $cont[$p->semaforo()]++;
        }
        $pendiente = $v->reject->estaPagado()->sum(fn ($p) => $this->enArs((float) $p->monto_estimado, $p->gastoFijo->moneda));

        return ['conteo' => $cont, 'total' => $v->count(), 'pendiente_ars' => round($pendiente, 2), 'items' => $v];
    }

    /**
     * Estado de Resultados del mes por unidad (regla 4). Importes en ARS (USD convertidos al TC del movimiento).
     */
    public function estadoResultados(string $periodo, ?User $user = null): array
    {
        [$desde, $hasta] = Movimiento::rangoPeriodo($periodo);
        $filas = Movimiento::query()
            ->visiblesPara($user)
            ->whereBetween('fecha', [$desde, $hasta])
            ->groupBy('unidad_id', 'tipo', 'categoria_id')
            ->select('unidad_id', 'tipo', 'categoria_id', DB::raw(self::SQL_ARS.' as total_ars'), DB::raw('SUM(monto_usd_eq) as total_usd'))
            ->get();

        $categorias = Categoria::pluck('nombre', 'id');
        $unidades = UnidadNegocio::activas()->get();
        if ($user && ! $user->esAdmin()) {
            $unidades = $unidades->where('id', $user->unidad_id);
        }
        $kangoo = Parametro::numero(Parametro::RESERVA_KANGOO_MENSUAL);

        $res = [];
        foreach ($unidades as $u) {
            $propias = $filas->where('unidad_id', $u->id);
            $porTipo = [];
            $detalle = [];
            foreach ($propias as $f) {
                $tipo = $f->tipo instanceof T ? $f->tipo->value : $f->tipo;
                $porTipo[$tipo] = ($porTipo[$tipo] ?? 0) + (float) $f->total_ars;
                $nombre = $f->categoria_id ? ($categorias[$f->categoria_id] ?? 'Sin rubro') : 'Sin rubro';
                $detalle[$tipo][$nombre] = ($detalle[$tipo][$nombre] ?? 0) + (float) $f->total_ars;
            }
            foreach ($detalle as &$d) {
                arsort($d);
            }
            unset($d);
            $v = fn (T $t) => round($porTipo[$t->value] ?? 0, 2);

            $ingresos = $v(T::Ingreso) + $v(T::Rendimiento);
            $stock = $v(T::ReposicionStock);
            $fijos = $v(T::GastoFijo);
            $variables = $v(T::GastoVariable);
            $operativo = round($ingresos + $stock + $fijos + $variables, 2);
            $transfEntrada = $v(T::TransferenciaEntrada);
            $transfSalida = $v(T::TransferenciaSalida);

            $extra = [];
            if ($u->slug === UnidadNegocio::BAZAR) {
                $extra['ganancia_regla'] = round($ingresos + $stock + $fijos, 2);
                $extra['subsidio_recibido'] = $transfEntrada;
                $extra['autosustentable'] = $operativo >= 0;
            } elseif ($u->slug === UnidadNegocio::REMIS) {
                $extra['reserva_kangoo'] = -$kangoo;
                $extra['ganancia_real'] = round($operativo - $kangoo, 2);
            } elseif ($u->slug === UnidadNegocio::CAMPO) {
                $extra['subsidios_otorgados'] = -$transfSalida;
            } elseif ($u->slug === UnidadNegocio::PAMPAFLOW) {
                $extra['liquidaciones'] = $v(T::LiquidacionSocio);
                $extra['retiros'] = $v(T::RetiroSocio);
                $extra['retenido_empresa'] = round($operativo + $v(T::LiquidacionSocio) + $v(T::RetiroSocio), 2);
            }

            $res[$u->id] = [
                'unidad' => $u,
                'por_tipo' => array_map(fn ($x) => round($x, 2), $porTipo),
                'detalle' => $detalle,
                'ingresos' => round($ingresos, 2),
                'reposicion' => $stock,
                'fijos' => $fijos,
                'variables' => $variables,
                'resultado_operativo' => $operativo,
                'pagos_deuda' => $v(T::PagoDeuda),
                'transferencias_netas' => round($transfEntrada + $transfSalida, 2),
                'flujo_neto' => round(array_sum($porTipo), 2),
                'extra' => $extra,
                'tiene_movimientos' => ! empty($porTipo),
            ];
        }

        return $res;
    }

    /** Saldo ARS-equivalente de las cuentas que cumplen el filtro. */
    private function saldoArs(Collection $cuentas, callable $filtro): float
    {
        return round($cuentas->filter($filtro)->sum(fn ($c) => $this->enArs($c->saldo, $c->moneda)), 2);
    }

    /**
     * Regla 3: cascada de cierre mensual.
     * (1) gastos fijos y cuotas de deuda, (2) reserva Kangoo + fondo de emergencia, (3) excedente dolarizable.
     * El dinero retenido en empresas (Bazar, PampaFlow) nunca cuenta como excedente personal.
     */
    public function cascada(string $periodo): array
    {
        $tc = $this->tc();
        $cuentas = $this->cuentasConSaldo();
        $unidades = UnidadNegocio::all()->keyBy('id');
        $esEmpresa = fn (?int $id) => $id && ($unidades[$id]->es_empresa ?? false);
        [$desde, $hasta] = Movimiento::rangoPeriodo($periodo);

        $disponible = $this->saldoArs($cuentas, fn ($c) => $c->computa_excedente);

        // Paso 1: vencimientos pendientes y cuotas de deuda del mes.
        $pendientes = $this->vencimientos($periodo)->reject->estaPagado();
        $fijosPersonales = 0.0;
        $pendEmpresa = [];
        foreach ($pendientes as $p) {
            $monto = $this->enArs((float) $p->monto_estimado, $p->gastoFijo->moneda);
            $uid = $p->gastoFijo->unidad_id;
            if ($esEmpresa($uid)) {
                $pendEmpresa[$uid] = ($pendEmpresa[$uid] ?? 0) + $monto;
            } else {
                $fijosPersonales += $monto;
            }
        }
        $cuotas = 0.0;
        $detalleCuotas = [];
        foreach (Deuda::where('saldo_pendiente', '>', 0)->get() as $deuda) {
            if ($deuda->pagadaEnPeriodo($periodo)) {
                continue;
            }
            $cuota = $this->enArs($deuda->cuotaEstimada(), $deuda->moneda);
            if ($esEmpresa($deuda->unidad_id)) {
                $pendEmpresa[$deuda->unidad_id] = ($pendEmpresa[$deuda->unidad_id] ?? 0) + $cuota;
            } else {
                $cuotas += $cuota;
                $detalleCuotas[] = ['acreedor' => $deuda->acreedor, 'monto' => round($cuota, 2)];
            }
        }
        // Si la caja de una empresa no alcanza para sus propios vencimientos, el faltante se cubre con fondos personales (subsidio).
        $deficits = [];
        foreach ($pendEmpresa as $uid => $monto) {
            $caja = $this->saldoArs($cuentas, fn ($c) => $c->unidad_id === $uid && $c->rol === RolCuenta::Operativa);
            $deficit = max(0, round($monto - $caja, 2));
            if ($deficit > 0) {
                $deficits[] = ['unidad' => $unidades[$uid]->nombre, 'pendiente' => round($monto, 2), 'caja' => $caja, 'deficit' => $deficit];
            }
        }
        $deficitTotal = array_sum(array_column($deficits, 'deficit'));
        $req1 = round($fijosPersonales + $cuotas + $deficitTotal, 2);
        $asig1 = min(max($disponible, 0), $req1);
        $resto = round(max($disponible, 0) - $asig1, 2);

        // Paso 2: reserva Kangoo del mes + completar fondo de emergencia.
        $kangooMensual = Parametro::numero(Parametro::RESERVA_KANGOO_MENSUAL);
        $cuentasKangoo = $cuentas->where('rol', RolCuenta::ReservaKangoo)->pluck('id');
        $aportadoKangoo = (float) Movimiento::whereIn('cuenta_id', $cuentasKangoo)->whereBetween('fecha', [$desde, $hasta])->where('monto', '>', 0)->sum('monto');
        $reqKangoo = max(0, round($kangooMensual - $aportadoKangoo, 2));
        $asigKangoo = min($resto, $reqKangoo);
        $resto = round($resto - $asigKangoo, 2);

        $meses = Parametro::numero(Parametro::FONDO_EMERGENCIA_MESES, 6);
        $fijosMensuales = GastoFijo::where('activo', true)->get()
            ->reject(fn ($g) => $esEmpresa($g->unidad_id))
            ->sum(fn ($g) => $this->enArs((float) $g->monto_estimado, $g->moneda));
        $metaFondo = round($fijosMensuales * $meses, 2);
        $fondoActual = $this->saldoArs($cuentas, fn ($c) => $c->rol === RolCuenta::FondoEmergencia);
        $reqFondo = max(0, round($metaFondo - $fondoActual, 2));
        $asigFondo = min($resto, $reqFondo);
        $resto = round($resto - $asigFondo, 2);

        // Paso 3: excedente dolarizable (incluye los retiros propios de PampaFlow ya acreditados en cajas personales).
        $retirosPf = (float) Movimiento::where('tipo', T::RetiroSocio->value)->where('monto', '>', 0)
            ->whereBetween('fecha', [$desde, $hasta])->sum(DB::raw("CASE WHEN moneda = 'USD' THEN monto * tc_referencia ELSE monto END"));
        $anioTerreno = (int) Parametro::numero(Parametro::ANIO_FASE_TERRENO, 2028);
        $tasaCara = Parametro::numero(Parametro::TASA_DEUDA_CARA, 40);
        $deudasCaras = Deuda::where('saldo_pendiente', '>', 0)->whereNotNull('tasa_anual')->where('tasa_anual', '>=', $tasaCara)
            ->orderByDesc('tasa_anual')->get();
        $faseTerreno = (int) substr($periodo, 0, 4) >= $anioTerreno;
        $destino = (! $faseTerreno && $deudasCaras->isNotEmpty()) ? 'precancelar' : 'invertir';

        return [
            'periodo' => $periodo,
            'tc' => $tc,
            'disponible' => round($disponible, 2),
            'paso1' => [
                'fijos_personales' => round($fijosPersonales, 2),
                'cuotas_deuda' => round($cuotas, 2),
                'detalle_cuotas' => $detalleCuotas,
                'deficits_empresas' => $deficits,
                'requerido' => $req1,
                'asignado' => round($asig1, 2),
                'faltante' => round($req1 - $asig1, 2),
            ],
            'paso2' => [
                'kangoo_mensual' => $kangooMensual,
                'kangoo_aportado' => round($aportadoKangoo, 2),
                'kangoo_requerido' => $reqKangoo,
                'kangoo_asignado' => round($asigKangoo, 2),
                'fondo_meses' => $meses,
                'fondo_meta' => $metaFondo,
                'fondo_actual' => $fondoActual,
                'fondo_requerido' => $reqFondo,
                'fondo_asignado' => round($asigFondo, 2),
            ],
            'paso3' => [
                'excedente_ars' => $resto,
                'excedente_usd' => round($resto / $tc, 2),
                'retiros_pampaflow_mes' => round($retirosPf, 2),
                'destino' => $destino,
                'fase_terreno' => $faseTerreno,
                'deudas_caras' => $deudasCaras->map(fn ($d) => ['id' => $d->id, 'acreedor' => $d->acreedor, 'tasa' => (float) $d->tasa_anual, 'saldo' => (float) $d->saldo_pendiente, 'moneda' => $d->moneda->value])->all(),
            ],
            'retenido_empresas' => $this->saldoArs($cuentas, fn ($c) => $esEmpresa($c->unidad_id)),
        ];
    }

    /** Cartera agrupada por baldes, en USD equivalente. */
    public function cartera(): array
    {
        $activos = ActivoInversion::where('activo', true)->orderBy('balde')->orderBy('ticker')->get();
        $baldes = [];
        foreach (Balde::cases() as $b) {
            $items = $activos->where('balde', $b);
            $baldes[$b->value] = [
                'balde' => $b,
                'activos' => $items,
                'valor_usd' => round($items->sum(fn ($a) => $this->enUsd($a->valorMercado(), $a->moneda)), 2),
                'costo_usd' => round($items->sum(fn ($a) => $this->enUsd($a->costo(), $a->moneda)), 2),
                'no_realizado_usd' => round($items->sum(fn ($a) => $this->enUsd($a->resultadoNoRealizado(), $a->moneda)), 2),
            ];
        }
        $total = array_sum(array_column($baldes, 'valor_usd'));

        return ['baldes' => $baldes, 'total_usd' => round($total, 2), 'activos' => $activos];
    }

    /** Termómetro de meta: Caja USD + Balde 2 frente al objetivo del terreno. */
    public function metaTerreno(?array $cartera = null, ?Collection $cuentas = null): array
    {
        $cartera ??= $this->cartera();
        $cuentas ??= $this->cuentasConSaldo();
        $cajaUsd = round($cuentas->filter(fn ($c) => $c->computa_meta)->sum(fn ($c) => $this->enUsd($c->saldo, $c->moneda)), 2);
        $balde2 = $cartera['baldes'][Balde::RentaFijaUsd->value]['valor_usd'] ?? 0;
        $meta = Parametro::numero(Parametro::META_TERRENO_USD, 0);
        $actual = round($cajaUsd + $balde2, 2);

        return [
            'caja_usd' => $cajaUsd,
            'balde2' => $balde2,
            'actual' => $actual,
            'meta' => $meta,
            'faltante' => max(0, round($meta - $actual, 2)),
            'porcentaje' => $meta > 0 ? min(100, round($actual / $meta * 100, 1)) : 0,
        ];
    }

    /** Patrimonio neto en USD: cuentas + cartera a valor de mercado. */
    public function patrimonio(Collection $cuentas, array $cartera): array
    {
        $tot = $this->totalesCuentas($cuentas);

        return [
            'cuentas_usd' => $tot['usd_eq'],
            'cartera_usd' => $cartera['total_usd'],
            'total_usd' => round($tot['usd_eq'] + $cartera['total_usd'], 2),
        ];
    }

    public function pendienteSocios(?int $unidadId = null): Collection
    {
        return Socio::where('activo', true)->where('es_titular', false)
            ->when($unidadId, fn ($q) => $q->where('unidad_id', $unidadId))
            ->where('saldo_pendiente_pago', '>', 0)->get();
    }
}
