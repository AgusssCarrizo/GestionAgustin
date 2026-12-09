{{-- Estado de resultados de una unidad. Espera $r (fila de Finanzas::estadoResultados) y opcional $abierto. --}}
@use('App\Enums\TipoMovimiento', 'T')
@php
    $slug = $r['unidad']->slug;
    $grupos = [
        [T::Ingreso, 'Ingresos'], [T::Rendimiento, 'Rendimientos'], [T::ReposicionStock, 'Reposición de stock'],
        [T::GastoFijo, 'Gastos fijos'], [T::GastoVariable, 'Gastos variables'],
    ];
    $otros = [
        [T::PagoDeuda, 'Pagos de deuda'], [T::LiquidacionSocio, 'Liquidaciones a socios'], [T::RetiroSocio, 'Retiros de socios'],
        [T::TransferenciaEntrada, 'Transferencias recibidas'], [T::TransferenciaSalida, 'Transferencias enviadas'],
        [T::CambioDivisa, 'Cambio de divisa'], [T::AporteInversion, 'Aportes a inversión'], [T::RescateInversion, 'Rescates de inversión'],
    ];
@endphp
<details class="group card" @if($abierto ?? false) open @endif>
    <summary class="flex cursor-pointer list-none items-center gap-3 p-4">
        <x-unidad-badge :unidad="$r['unidad']" />
        <span class="flex-1 text-xs text-slate-500">Resultado operativo</span>
        <span class="font-semibold tabular-nums {{ color_signo($r['resultado_operativo']) }}">{{ money($r['resultado_operativo'], 'ARS', 0) }}</span>
        <span class="text-slate-400 transition group-open:rotate-90">›</span>
    </summary>
    <div class="border-t border-slate-100 px-4 pb-4 text-sm">
        @if (! $r['tiene_movimientos'])
            <p class="pt-3 text-slate-400">Sin movimientos en el período.</p>
        @else
            <table class="mt-2 w-full">
                @foreach ($grupos as [$tipo, $label])
                    @continue(! isset($r['por_tipo'][$tipo->value]))
                    <tr class="font-medium"><td class="pt-2">{{ $label }}</td><td class="num pt-2 {{ color_signo($r['por_tipo'][$tipo->value]) }}">{{ money($r['por_tipo'][$tipo->value], 'ARS', 0) }}</td></tr>
                    @foreach ($r['detalle'][$tipo->value] ?? [] as $rubro => $monto)
                        <tr class="text-xs text-slate-500"><td class="pl-3">{{ $rubro }}</td><td class="num">{{ money($monto, 'ARS', 0) }}</td></tr>
                    @endforeach
                @endforeach
                <tr class="border-t border-slate-200 font-semibold"><td class="pt-2">Resultado operativo</td><td class="num pt-2 {{ color_signo($r['resultado_operativo']) }}">{{ money($r['resultado_operativo'], 'ARS', 0) }}</td></tr>

                @if ($slug === 'bazar')
                    <tr class="text-xs"><td class="text-slate-500">Ganancia operativa (Ingresos − Stock − Fijos)</td><td class="num">{{ money($r['extra']['ganancia_regla'], 'ARS', 0) }}</td></tr>
                    <tr class="text-xs"><td class="text-slate-500">Subsidio recibido de otras unidades</td><td class="num">{{ money($r['extra']['subsidio_recibido'], 'ARS', 0) }}</td></tr>
                    <tr class="text-xs"><td colspan="2" class="pt-1">
                        @if ($r['extra']['autosustentable'])
                            <span class="badge bg-emerald-100 text-emerald-800">Autosustentable este mes</span>
                        @else
                            <span class="badge bg-rose-100 text-rose-800">Necesita subsidio para cubrir sus costos</span>
                        @endif
                    </td></tr>
                @elseif ($slug === 'remis')
                    <tr class="text-xs"><td class="text-slate-500">Reserva mantenimiento Kangoo</td><td class="num">{{ money($r['extra']['reserva_kangoo'], 'ARS', 0) }}</td></tr>
                    <tr class="font-semibold"><td>Ganancia real Remís</td><td class="num {{ color_signo($r['extra']['ganancia_real']) }}">{{ money($r['extra']['ganancia_real'], 'ARS', 0) }}</td></tr>
                @elseif ($slug === 'campo')
                    <tr class="text-xs"><td class="text-slate-500">Financió a otras unidades (alquileres, etc.)</td><td class="num">{{ money($r['extra']['subsidios_otorgados'], 'ARS', 0) }}</td></tr>
                @elseif ($slug === 'pampaflow')
                    <tr class="text-xs"><td class="text-slate-500">Liquidaciones compañero</td><td class="num">{{ money($r['extra']['liquidaciones'], 'ARS', 0) }}</td></tr>
                    <tr class="text-xs"><td class="text-slate-500">Retiro propio</td><td class="num">{{ money($r['extra']['retiros'], 'ARS', 0) }}</td></tr>
                    <tr class="font-semibold"><td>Retenido en la empresa</td><td class="num {{ color_signo($r['extra']['retenido_empresa']) }}">{{ money($r['extra']['retenido_empresa'], 'ARS', 0) }}</td></tr>
                @endif

                @php $hayOtros = collect($otros)->contains(fn ($o) => isset($r['por_tipo'][$o[0]->value])); @endphp
                @if ($hayOtros)
                    <tr><td colspan="2" class="pt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Movimientos de caja no operativos</td></tr>
                    @foreach ($otros as [$tipo, $label])
                        @continue(! isset($r['por_tipo'][$tipo->value]) || ($slug === 'pampaflow' && in_array($tipo, [T::LiquidacionSocio, T::RetiroSocio])))
                        <tr class="text-xs"><td class="text-slate-500">{{ $label }}</td><td class="num {{ color_signo($r['por_tipo'][$tipo->value]) }}">{{ money($r['por_tipo'][$tipo->value], 'ARS', 0) }}</td></tr>
                    @endforeach
                @endif
                <tr class="border-t border-slate-200 text-xs font-semibold"><td class="pt-2">Flujo neto de caja de la unidad</td><td class="num pt-2 {{ color_signo($r['flujo_neto']) }}">{{ money($r['flujo_neto'], 'ARS', 0) }}</td></tr>
            </table>
            <div class="mt-3 flex gap-3 text-xs">
                <a class="link" href="{{ route('unidades.reporte', [$r['unidad'], 'periodo' => $periodo]) }}">Reporte completo</a>
                @if (auth()->user()->esAdmin())
                    <a class="link" href="{{ route('movimientos.index', ['periodo' => $periodo, 'unidad_id' => $r['unidad']->id]) }}">Ver movimientos</a>
                @endif
            </div>
        @endif
    </div>
</details>
