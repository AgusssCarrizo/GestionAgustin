<?php

namespace App\Services;

use App\Enums\Moneda;
use App\Enums\RolCuenta;
use App\Enums\TipoMovimiento as T;
use App\Enums\TipoOperacion;
use App\Models\ActivoInversion;
use App\Models\Cuenta;
use App\Models\Deuda;
use App\Models\Movimiento;
use App\Models\OperacionInversion;
use App\Models\PagoDeuda;
use App\Models\PagoFijoMes;
use App\Models\Parametro;
use App\Models\ProyectoCliente;
use App\Models\Socio;
use App\Models\UnidadNegocio;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Libro mayor único. Toda escritura de movimientos pasa por acá y toda operación
 * compuesta se ejecuta dentro de DB::transaction() compartiendo un mismo grupo_id.
 */
class Ledger
{
    /**
     * Registra una línea del libro mayor. $monto es con signo (+ entra, − sale de la cuenta).
     */
    public function linea(string $grupo, T $tipo, Cuenta $cuenta, float $monto, int $unidadId, string $fecha, array $extra = []): Movimiento
    {
        $tc = (float) ($extra['tc_referencia'] ?? Parametro::tc());
        unset($extra['tc_referencia']);
        $monto = round($monto, 2);

        return Movimiento::create(array_merge([
            'grupo_id' => $grupo,
            'tipo' => $tipo,
            'fecha' => $fecha,
            'unidad_id' => $unidadId,
            'cuenta_id' => $cuenta->id,
            'monto' => $monto,
            'moneda' => $cuenta->moneda,
            'tc_referencia' => $tc,
            'monto_usd_eq' => $extra['monto_usd_eq'] ?? self::aUsd($monto, $cuenta->moneda, $tc),
            'user_id' => Auth::id(),
        ], $extra));
    }

    public static function aUsd(float $monto, Moneda $moneda, float $tc): float
    {
        return round($moneda === Moneda::USD ? $monto : $monto / max($tc, 0.0001), 2);
    }

    public static function convertir(float $monto, Moneda $de, Moneda $a, float $tc): float
    {
        if ($de === $a) {
            return round($monto, 2);
        }

        return round($de === Moneda::USD ? $monto * $tc : $monto / max($tc, 0.0001), 2);
    }

    public static function nuevoGrupo(): string
    {
        return (string) Str::uuid();
    }

    /**
     * Si la cuenta pertenece a otra unidad, genera el par de transferencia interna
     * (regla 1): la unidad dueña de la caja financia a la unidad imputada (o viceversa en ingresos).
     */
    private function parCruzado(string $grupo, Cuenta $cuenta, int $unidadImputada, float $montoConSigno, string $fecha, array $base): void
    {
        if (! $cuenta->unidad_id || $cuenta->unidad_id === $unidadImputada) {
            return;
        }
        $abs = abs($montoConSigno);
        // Egreso: la unidad dueña de la caja transfiere a la imputada. Ingreso: la imputada transfiere a la dueña.
        [$origen, $destino] = $montoConSigno < 0
            ? [$cuenta->unidad_id, $unidadImputada]
            : [$unidadImputada, $cuenta->unidad_id];
        $nota = 'Transferencia interna automática (pago cruzado)';
        $this->linea($grupo, T::TransferenciaSalida, $cuenta, -$abs, $origen, $fecha, $base + ['nota' => $nota]);
        $this->linea($grupo, T::TransferenciaEntrada, $cuenta, $abs, $destino, $fecha, $base + ['nota' => $nota]);
    }

    /** Movimiento simple de Carga Rápida. $monto siempre positivo; el signo lo da el tipo. */
    public function simple(array $d, ?string $grupo = null): string
    {
        return DB::transaction(function () use ($d, $grupo) {
            $grupo ??= self::nuevoGrupo();
            $tipo = $d['tipo'] instanceof T ? $d['tipo'] : T::from($d['tipo']);
            $cuenta = Cuenta::findOrFail($d['cuenta_id']);
            $monto = $tipo->signo() * abs((float) $d['monto']);
            $base = ['tc_referencia' => $d['tc'] ?? Parametro::tc()];

            $this->linea($grupo, $tipo, $cuenta, $monto, (int) $d['unidad_id'], $d['fecha'], $base + [
                'categoria_id' => $d['categoria_id'] ?? null,
                'nota' => $d['nota'] ?? null,
                'es_facturado' => (bool) ($d['es_facturado'] ?? false),
            ]);
            $this->parCruzado($grupo, $cuenta, (int) $d['unidad_id'], $monto, $d['fecha'], $base);

            return $grupo;
        });
    }

    /** Edita un movimiento simple: recrea las líneas del grupo conservando el grupo_id. */
    public function editarSimple(string $grupo, array $d): string
    {
        return DB::transaction(function () use ($grupo, $d) {
            $this->asegurarEditable($grupo);
            Movimiento::where('grupo_id', $grupo)->delete();

            return $this->simple($d, $grupo);
        });
    }

    public function esEditable(string $grupo): bool
    {
        $movs = Movimiento::where('grupo_id', $grupo)->get();
        $simples = array_map(fn ($t) => $t->value, T::simples());
        $principales = $movs->filter(fn ($m) => in_array($m->tipo->value, $simples, true));

        return $principales->count() === 1
            && $movs->every(fn ($m) => in_array($m->tipo->value, array_merge($simples, [T::TransferenciaSalida->value, T::TransferenciaEntrada->value]), true))
            && $movs->every(fn ($m) => ! $m->deuda_id && ! $m->socio_id && ! $m->proyecto_id)
            && ! PagoFijoMes::whereIn('movimiento_id', $movs->pluck('id'))->exists()
            && ! OperacionInversion::whereIn('movimiento_id', $movs->pluck('id'))->exists();
    }

    private function asegurarEditable(string $grupo): void
    {
        if (! $this->esEditable($grupo)) {
            throw ValidationException::withMessages(['grupo' => 'Esta operación es compuesta: anulala y volvé a cargarla.']);
        }
    }

    /** Transferir entre cajas (misma moneda). Hacia/desde el broker se registra como aporte/rescate de inversión. */
    public function transferir(array $d): string
    {
        return DB::transaction(function () use ($d) {
            $origen = Cuenta::findOrFail($d['cuenta_origen_id']);
            $destino = Cuenta::findOrFail($d['cuenta_destino_id']);
            if ($origen->id === $destino->id) {
                throw ValidationException::withMessages(['cuenta_destino_id' => 'La cuenta destino debe ser distinta de la origen.']);
            }
            if ($origen->moneda !== $destino->moneda) {
                throw ValidationException::withMessages(['cuenta_destino_id' => 'Las cuentas tienen distinta moneda: usá Comprar USD (cambio de divisa).']);
            }
            $monto = abs((float) $d['monto']);
            $grupo = self::nuevoGrupo();
            $unidadOrigen = (int) ($d['unidad_origen_id'] ?? $origen->unidad_id ?? UnidadNegocio::idPorSlug(UnidadNegocio::PERSONAL));
            $unidadDestino = (int) ($d['unidad_destino_id'] ?? $destino->unidad_id ?? UnidadNegocio::idPorSlug(UnidadNegocio::PERSONAL));

            [$tSalida, $tEntrada] = match (true) {
                $destino->rol === RolCuenta::Broker && $origen->rol !== RolCuenta::Broker => [T::AporteInversion, T::AporteInversion],
                $origen->rol === RolCuenta::Broker && $destino->rol !== RolCuenta::Broker => [T::RescateInversion, T::RescateInversion],
                default => [T::TransferenciaSalida, T::TransferenciaEntrada],
            };
            $base = ['tc_referencia' => $d['tc'] ?? Parametro::tc(), 'nota' => $d['nota'] ?? null];
            $this->linea($grupo, $tSalida, $origen, -$monto, $unidadOrigen, $d['fecha'], $base);
            $this->linea($grupo, $tEntrada, $destino, $monto, $unidadDestino, $d['fecha'], $base);

            return $grupo;
        });
    }

    /** Cambio de divisa (Comprar USD o vender). El TC efectivo = pesos / dólares. */
    public function cambiarDivisa(array $d): string
    {
        return DB::transaction(function () use ($d) {
            $origen = Cuenta::findOrFail($d['cuenta_origen_id']);
            $destino = Cuenta::findOrFail($d['cuenta_destino_id']);
            if ($origen->moneda === $destino->moneda) {
                throw ValidationException::withMessages(['cuenta_destino_id' => 'Para un cambio de divisa las cuentas deben tener distinta moneda.']);
            }
            $montoOrigen = abs((float) $d['monto_origen']);
            $montoDestino = abs((float) $d['monto_destino']);
            [$ars, $usd] = $origen->moneda === Moneda::ARS ? [$montoOrigen, $montoDestino] : [$montoDestino, $montoOrigen];
            $tc = round($ars / max($usd, 0.0001), 4);
            $grupo = self::nuevoGrupo();
            $personal = UnidadNegocio::idPorSlug(UnidadNegocio::PERSONAL);
            $unidad = (int) ($d['unidad_id'] ?? $origen->unidad_id ?? $personal);
            $base = ['tc_referencia' => $tc, 'monto_usd_eq' => null, 'nota' => $d['nota'] ?? null];

            $this->linea($grupo, T::CambioDivisa, $origen, -$montoOrigen, $unidad, $d['fecha'], ['monto_usd_eq' => -$usd] + $base);
            $this->linea($grupo, T::CambioDivisa, $destino, $montoDestino, (int) ($destino->unidad_id ?? $unidad), $d['fecha'], ['monto_usd_eq' => $usd] + $base);

            if (! empty($d['actualizar_tc'])) {
                Parametro::fijar(Parametro::TC_REFERENCIA, $tc);
            }

            return $grupo;
        });
    }

    /**
     * Regla 5: Cobrar y repartir (PampaFlow). Genera bajo un mismo grupo_id el ingreso bruto,
     * la liquidación pendiente del compañero, el retiro propio a la caja personal y deja el remanente.
     *
     * @param  array<int, float>  $porcentajes  socio_id => porcentaje
     */
    public function cobrarYRepartir(array $d): string
    {
        return DB::transaction(function () use ($d) {
            $cuenta = Cuenta::findOrFail($d['cuenta_id']);
            $unidadPf = (int) ($d['unidad_id'] ?? UnidadNegocio::idPorSlug(UnidadNegocio::PAMPAFLOW));
            $personal = UnidadNegocio::idPorSlug(UnidadNegocio::PERSONAL);
            $bruto = abs((float) $d['monto']);
            $tc = (float) ($d['tc'] ?? Parametro::tc());
            $grupo = self::nuevoGrupo();
            $socios = Socio::where('unidad_id', $unidadPf)->where('activo', true)->get()->keyBy('id');
            $porcentajes = $d['porcentajes'] ?? $socios->mapWithKeys(fn ($s) => [$s->id => (float) $s->porcentaje_default])->all();

            if (array_sum(array_map('floatval', $porcentajes)) > 100.001) {
                throw ValidationException::withMessages(['porcentajes' => 'La suma de porcentajes no puede superar 100%.']);
            }

            $proyecto = ! empty($d['proyecto_id']) ? ProyectoCliente::lockForUpdate()->findOrFail($d['proyecto_id']) : null;
            $base = ['tc_referencia' => $tc];
            $nota = $d['nota'] ?? ($proyecto ? 'Cobro '.$proyecto->etiqueta() : 'Cobro PampaFlow');

            $this->linea($grupo, T::Ingreso, $cuenta, $bruto, $unidadPf, $d['fecha'], $base + [
                'categoria_id' => $d['categoria_id'] ?? null,
                'proyecto_id' => $proyecto?->id,
                'es_facturado' => (bool) ($d['es_facturado'] ?? false),
                'nota' => $nota,
            ]);

            $repartido = 0.0;
            foreach ($porcentajes as $socioId => $pct) {
                $socio = $socios->get((int) $socioId);
                $pct = (float) $pct;
                if (! $socio || $pct <= 0) {
                    continue;
                }
                $parte = round($bruto * $pct / 100, 2);
                $repartido += $parte;

                if ($socio->es_titular) {
                    $destino = Cuenta::findOrFail($d['cuenta_personal_id']);
                    if ($destino->moneda !== $cuenta->moneda) {
                        throw ValidationException::withMessages(['cuenta_personal_id' => 'La caja personal debe tener la misma moneda que el cobro.']);
                    }
                    $this->linea($grupo, T::RetiroSocio, $cuenta, -$parte, $unidadPf, $d['fecha'], $base + ['socio_id' => $socio->id, 'nota' => "Retiro {$socio->nombre} ({$pct}%)"]);
                    $this->linea($grupo, T::RetiroSocio, $destino, $parte, (int) ($destino->unidad_id ?? $personal), $d['fecha'], $base + ['socio_id' => $socio->id, 'nota' => "Retiro PampaFlow ({$pct}%)"]);
                } else {
                    $this->linea($grupo, T::LiquidacionSocio, $cuenta, -$parte, $unidadPf, $d['fecha'], $base + ['socio_id' => $socio->id, 'nota' => "Liquidación {$socio->nombre} ({$pct}%) · pendiente de transferir"]);
                    $socio->saldo_pendiente_pago = round((float) $socio->saldo_pendiente_pago + self::convertir($parte, $cuenta->moneda, $socio->moneda, $tc), 2);
                    $socio->save();
                }
            }

            if ($proyecto) {
                $proyecto->recalcular();
            }

            return $grupo;
        });
    }

    /** El compañero recibió su transferencia: baja el saldo pendiente de su cuenta corriente. */
    public function registrarTransferenciaSocio(Socio $socio, float $monto): void
    {
        DB::transaction(function () use ($socio, $monto) {
            $socio = Socio::lockForUpdate()->findOrFail($socio->id);
            if ($monto > (float) $socio->saldo_pendiente_pago + 0.009) {
                throw ValidationException::withMessages(['monto' => 'El monto supera el saldo pendiente del socio.']);
            }
            $socio->saldo_pendiente_pago = round((float) $socio->saldo_pendiente_pago - $monto, 2);
            $socio->save();
        });
    }

    /** Vencimientos: marcar como pagado crea el movimiento gasto_fijo y descuenta de la cuenta. */
    public function pagarVencimiento(PagoFijoMes $pago, array $d): string
    {
        return DB::transaction(function () use ($pago, $d) {
            $pago = PagoFijoMes::lockForUpdate()->findOrFail($pago->id);
            if ($pago->estaPagado()) {
                throw ValidationException::withMessages(['pago' => 'Este vencimiento ya está pagado.']);
            }
            $gasto = $pago->gastoFijo;
            $cuenta = Cuenta::findOrFail($d['cuenta_id'] ?? $gasto->cuenta_id);
            $monto = -abs((float) ($d['monto'] ?? $pago->monto_estimado));
            $grupo = self::nuevoGrupo();
            $base = ['tc_referencia' => $d['tc'] ?? Parametro::tc()];

            $mov = $this->linea($grupo, T::GastoFijo, $cuenta, $monto, $gasto->unidad_id, $d['fecha'], $base + [
                'categoria_id' => $gasto->categoria_id,
                'nota' => trim('Vencimiento '.$gasto->nombre.' '.$pago->periodo.' '.($d['nota'] ?? '')),
            ]);
            $this->parCruzado($grupo, $cuenta, $gasto->unidad_id, $monto, $d['fecha'], $base);

            $pago->update(['estado' => 'pagado', 'movimiento_id' => $mov->id]);

            return $grupo;
        });
    }

    /** Deudas: registra el pago, actualiza saldo y cuotas y genera el movimiento pago_deuda. */
    public function pagarDeuda(Deuda $deuda, array $d): string
    {
        return DB::transaction(function () use ($deuda, $d) {
            $deuda = Deuda::lockForUpdate()->findOrFail($deuda->id);
            $cuenta = Cuenta::findOrFail($d['cuenta_id']);
            $tc = (float) ($d['tc'] ?? Parametro::tc());
            $monto = abs((float) $d['monto']);
            $capital = isset($d['monto_capital']) && $d['monto_capital'] !== '' && $d['monto_capital'] !== null
                ? abs((float) $d['monto_capital'])
                : self::convertir($monto, $cuenta->moneda, $deuda->moneda, $tc);
            if ($capital > (float) $deuda->saldo_pendiente + 0.01) {
                throw ValidationException::withMessages(['monto_capital' => 'El capital cancelado supera el saldo pendiente ('.number_format((float) $deuda->saldo_pendiente, 2, ',', '.').').']);
            }
            $grupo = self::nuevoGrupo();
            $base = ['tc_referencia' => $tc];
            $mov = $this->linea($grupo, T::PagoDeuda, $cuenta, -$monto, $deuda->unidad_id, $d['fecha'], $base + [
                'deuda_id' => $deuda->id,
                'categoria_id' => $d['categoria_id'] ?? null,
                'nota' => trim('Pago '.$deuda->acreedor.' '.($d['nota'] ?? '')),
            ]);
            $this->parCruzado($grupo, $cuenta, $deuda->unidad_id, -$monto, $d['fecha'], $base);

            PagoDeuda::create([
                'deuda_id' => $deuda->id,
                'movimiento_id' => $mov->id,
                'monto_capital' => $capital,
                'cuenta_cuota' => (bool) ($d['cuenta_cuota'] ?? true),
            ]);
            $deuda->recalcular();

            return $grupo;
        });
    }

    /** Inversiones: compra / venta / renta de un activo, con su movimiento en el libro mayor. */
    public function operarInversion(ActivoInversion $activo, array $d): string
    {
        return DB::transaction(function () use ($activo, $d) {
            $activo = ActivoInversion::lockForUpdate()->findOrFail($activo->id);
            $tipo = TipoOperacion::from($d['tipo']);
            $cuenta = Cuenta::findOrFail($d['cuenta_id']);
            $inversiones = UnidadNegocio::idPorSlug(UnidadNegocio::INVERSIONES);
            $grupo = self::nuevoGrupo();
            $base = ['tc_referencia' => $d['tc'] ?? Parametro::tc()];
            $cantidad = abs((float) ($d['cantidad'] ?? 0));
            $precio = abs((float) ($d['precio_unitario'] ?? 0));
            $comision = abs((float) ($d['comision'] ?? 0));

            if ($tipo !== TipoOperacion::RentaCupon && $cuenta->moneda !== $activo->moneda) {
                throw ValidationException::withMessages(['cuenta_id' => "El activo cotiza en {$activo->moneda->value}: elegí una cuenta en esa moneda."]);
            }

            $resultado = null;
            if ($tipo === TipoOperacion::Compra) {
                $total = round($cantidad * $precio + $comision, 2);
                $mov = $this->linea($grupo, T::AporteInversion, $cuenta, -$total, $inversiones, $d['fecha'], $base + ['nota' => "Compra {$activo->ticker} x {$cantidad}"]);
            } elseif ($tipo === TipoOperacion::Venta) {
                if ($cantidad > (float) $activo->cantidad_actual + 0.0000005) {
                    throw ValidationException::withMessages(['cantidad' => 'No podés vender más de la tenencia actual ('.(float) $activo->cantidad_actual.').']);
                }
                $total = round($cantidad * $precio - $comision, 2);
                $resultado = round(($precio - (float) $activo->precio_promedio) * $cantidad - $comision, 2);
                $mov = $this->linea($grupo, T::RescateInversion, $cuenta, $total, $inversiones, $d['fecha'], $base + ['nota' => "Venta {$activo->ticker} x {$cantidad}"]);
            } else {
                $monto = abs((float) $d['monto']);
                $precio = $monto;
                $cantidad = 0;
                $mov = $this->linea($grupo, T::Rendimiento, $cuenta, $monto, $inversiones, $d['fecha'], $base + ['nota' => "Renta/cupón {$activo->ticker}"]);
            }

            OperacionInversion::create([
                'activo_id' => $activo->id,
                'tipo' => $tipo,
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'comision' => $tipo === TipoOperacion::RentaCupon ? 0 : $comision,
                'resultado_realizado' => $resultado,
                'fecha' => $d['fecha'],
                'movimiento_id' => $mov->id,
            ]);

            if (! empty($d['precio_mercado'])) {
                $activo->precio_mercado = $d['precio_mercado'];
                $activo->precio_actualizado_at = now();
            } elseif ($tipo !== TipoOperacion::RentaCupon && (float) $activo->precio_mercado <= 0) {
                $activo->precio_mercado = $precio;
                $activo->precio_actualizado_at = now();
            }
            $activo->save();
            $activo->recalcular();

            return $grupo;
        });
    }

    /** Anula todas las líneas de un grupo y revierte sus efectos (vencimientos, deudas, socios, proyectos, cartera). */
    public function anularGrupo(string $grupo): void
    {
        DB::transaction(function () use ($grupo) {
            $movs = Movimiento::where('grupo_id', $grupo)->lockForUpdate()->get();
            if ($movs->isEmpty()) {
                return;
            }
            $ids = $movs->pluck('id');

            PagoFijoMes::whereIn('movimiento_id', $ids)->update(['estado' => 'pendiente', 'movimiento_id' => null]);

            $deudas = PagoDeuda::whereIn('movimiento_id', $ids)->pluck('deuda_id')->unique();
            PagoDeuda::whereIn('movimiento_id', $ids)->delete();

            $activos = OperacionInversion::whereIn('movimiento_id', $ids)->pluck('activo_id')->unique();
            OperacionInversion::whereIn('movimiento_id', $ids)->delete();

            foreach ($movs->where('tipo', T::LiquidacionSocio) as $m) {
                if ($socio = Socio::lockForUpdate()->find($m->socio_id)) {
                    $socio->saldo_pendiente_pago = round((float) $socio->saldo_pendiente_pago - self::convertir(abs((float) $m->monto), $m->moneda, $socio->moneda, (float) $m->tc_referencia), 2);
                    $socio->save();
                }
            }
            $proyectos = $movs->pluck('proyecto_id')->filter()->unique();

            Movimiento::whereIn('id', $ids)->delete();

            Deuda::whereIn('id', $deudas)->get()->each->recalcular();
            ActivoInversion::whereIn('id', $activos)->get()->each->recalcular();
            ProyectoCliente::whereIn('id', $proyectos)->get()->each->recalcular();
        });
    }
}
