<x-layouts.app titulo="Cierre mensual">
    <x-page-header titulo="Cierre mensual" subtitulo="Cascada de asignación: (1) obligaciones, (2) reservas, (3) excedente a dolarizar">
        <x-periodo-nav :periodo="$periodo" ruta="cierre.index" />
    </x-page-header>

    @php $p1 = $c['paso1']; $p2 = $c['paso2']; $p3 = $c['paso3']; @endphp

    <div class="card card-pad mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="card-title">Disponible personal</p>
            <p class="text-2xl font-bold">{{ money($c['disponible']) }}</p>
            <p class="text-xs text-slate-500">Suma de cuentas marcadas "computa excedente". Retenido en empresas (no disponible): {{ money($c['retenido_empresas'], 'ARS', 0) }}</p>
        </div>
        <p class="text-sm text-slate-500">TC de referencia: <strong>{{ money($c['tc']) }}</strong></p>
    </div>

    <ol class="space-y-4">
        <li class="card card-pad">
            <div class="flex items-start gap-3">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-indigo-600 font-bold text-white">1</span>
                <div class="flex-1">
                    <h2 class="font-semibold">Cubrir el 100% de gastos fijos y cuotas de deuda</h2>
                    <dl class="mt-2 space-y-1 text-sm">
                        <div class="flex justify-between"><dt>Gastos fijos personales pendientes</dt><dd class="num">{{ money($p1['fijos_personales']) }}</dd></div>
                        <div class="flex justify-between"><dt>Cuotas de deuda aún no pagadas este mes</dt><dd class="num">{{ money($p1['cuotas_deuda']) }}</dd></div>
                        @foreach ($p1['detalle_cuotas'] as $dc)
                            <div class="flex justify-between pl-3 text-xs text-slate-500"><dt>{{ $dc['acreedor'] }}</dt><dd class="num">{{ money($dc['monto']) }}</dd></div>
                        @endforeach
                        @foreach ($p1['deficits_empresas'] as $d)
                            <div class="flex justify-between text-rose-700"><dt>Déficit de caja {{ $d['unidad'] }} (pendiente {{ money($d['pendiente'], 'ARS', 0) }} vs caja {{ money($d['caja'], 'ARS', 0) }})</dt><dd class="num">{{ money($d['deficit']) }}</dd></div>
                        @endforeach
                        <div class="flex justify-between border-t border-slate-200 pt-1 font-semibold"><dt>Asignado</dt><dd class="num">{{ money($p1['asignado']) }} / {{ money($p1['requerido']) }}</dd></div>
                    </dl>
                    @if ($p1['faltante'] > 0)
                        <p class="mt-2 rounded-lg bg-rose-50 p-2 text-sm text-rose-700">Faltan {{ money($p1['faltante']) }} para cubrir las obligaciones del mes.</p>
                    @endif
                    <div class="mt-3 flex gap-2"><a href="{{ route('vencimientos.index', ['periodo' => $periodo]) }}" class="btn btn-light btn-sm">Ir a vencimientos</a><a href="{{ route('deudas.index') }}" class="btn btn-light btn-sm">Ir a deudas</a></div>
                </div>
            </div>
        </li>

        <li class="card card-pad">
            <div class="flex items-start gap-3">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-indigo-600 font-bold text-white">2</span>
                <div class="flex-1">
                    <h2 class="font-semibold">Reserva de mantenimiento Kangoo y fondo de emergencia</h2>
                    <dl class="mt-2 space-y-1 text-sm">
                        <div class="flex justify-between"><dt>Reserva Kangoo del mes ({{ money($p2['kangoo_mensual'], 'ARS', 0) }}, ya aportado {{ money($p2['kangoo_aportado'], 'ARS', 0) }})</dt><dd class="num">{{ money($p2['kangoo_asignado']) }}</dd></div>
                        <div class="flex justify-between"><dt>Fondo de emergencia: meta {{ num($p2['fondo_meses'], 0) }} meses = {{ money($p2['fondo_meta'], 'ARS', 0) }}, actual {{ money($p2['fondo_actual'], 'ARS', 0) }}</dt><dd class="num">{{ money($p2['fondo_asignado']) }}</dd></div>
                    </dl>
                    @php $pctFondo = $p2['fondo_meta'] > 0 ? min(100, $p2['fondo_actual'] / $p2['fondo_meta'] * 100) : 100; @endphp
                    <div class="mt-2 flex justify-between text-xs text-slate-500"><span>Fondo de emergencia</span><span>{{ num($pctFondo, 0) }}%</span></div>
                    <div class="progress mt-1"><div class="bg-emerald-600!" style="width: {{ $pctFondo }}%"></div></div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if ($cuentaKangoo && $p2['kangoo_asignado'] > 0)
                            <a href="{{ route('carga.create', ['tab' => 'transferencia', 'monto' => num($p2['kangoo_asignado']), 'cuenta_destino_id' => $cuentaKangoo->id, 'nota' => 'Reserva Kangoo '.$periodo]) }}" class="btn btn-light btn-sm">Separar reserva Kangoo</a>
                        @endif
                        @if ($cuentaFondo && $p2['fondo_asignado'] > 0)
                            <a href="{{ route('carga.create', ['tab' => 'transferencia', 'monto' => num($p2['fondo_asignado']), 'cuenta_destino_id' => $cuentaFondo->id, 'nota' => 'Fondo de emergencia '.$periodo]) }}" class="btn btn-light btn-sm">Completar fondo de emergencia</a>
                        @endif
                    </div>
                </div>
            </div>
        </li>

        <li class="card card-pad ring-2 ring-emerald-300">
            <div class="flex items-start gap-3">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-600 font-bold text-white">3</span>
                <div class="flex-1">
                    <h2 class="font-semibold">Dolarizar el excedente</h2>
                    <p class="mt-1 text-3xl font-bold text-emerald-700">{{ money($p3['excedente_usd'], 'USD') }}</p>
                    <p class="text-sm text-slate-500">{{ money($p3['excedente_ars']) }} · incluye retiros propios de PampaFlow del mes por {{ money($p3['retiros_pampaflow_mes'], 'ARS', 0) }}</p>
                    @if ($p3['excedente_ars'] > 0)
                        @if ($p3['destino'] === 'precancelar')
                            <div class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
                                <p class="font-semibold">Sugerencia {{ substr($periodo, 0, 4) }}: precancelar deuda cara</p>
                                <ul class="mt-1 list-inside list-disc">
                                    @foreach ($p3['deudas_caras'] as $d)<li>{{ $d['acreedor'] }} · TNA {{ num($d['tasa'], 0) }}% · saldo {{ money($d['saldo'], $d['moneda'], 0) }}</li>@endforeach
                                </ul>
                            </div>
                        @else
                            <p class="mt-3 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900">Sugerencia: enviar al <strong>Balde 2 (Meta Terreno)</strong> o a Caja USD.</p>
                        @endif
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ route('carga.create', ['tab' => 'cambio', 'monto_origen' => num($p3['excedente_ars'])]) }}" class="btn btn-success btn-sm">Comprar USD con el excedente</a>
                            @if ($p3['destino'] === 'precancelar')<a href="{{ route('deudas.index') }}" class="btn btn-light btn-sm">Precancelar deuda</a>@endif
                            <a href="{{ route('inversiones.index') }}" class="btn btn-light btn-sm">Ir a inversiones</a>
                        </div>
                    @endif
                </div>
            </div>
        </li>
    </ol>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <form method="POST" action="{{ route('cierre.store') }}" class="card card-pad space-y-3">
            @csrf
            <input type="hidden" name="periodo" value="{{ $periodo }}">
            <h2 class="font-semibold">{{ $cierre ? 'Actualizar cierre guardado' : 'Guardar cierre del mes' }}</h2>
            <p class="text-sm text-slate-500">Guarda una foto de la cascada y del estado de resultados por unidad para comparar meses.
                @if ($cierre) Último guardado: {{ $cierre->updated_at->format('d/m/Y H:i') }}. @endif</p>
            <textarea name="nota" class="input" rows="2" placeholder="Notas del cierre">{{ $cierre?->datos['nota'] ?? '' }}</textarea>
            <button class="btn btn-primary">Guardar cierre</button>
        </form>
        <div class="card">
            <h2 class="p-4 pb-2 font-semibold">Historial de cierres</h2>
            <table class="tabla">
                <thead><tr><th>Período</th><th class="num">Disponible</th><th class="num">Excedente USD</th></tr></thead>
                <tbody>
                    @forelse ($historial as $h)
                        <tr>
                            <td><a class="link" href="{{ route('cierre.index', ['periodo' => $h->periodo]) }}">{{ periodo_label($h->periodo) }}</a></td>
                            <td class="num">{{ money($h->datos['cascada']['disponible'] ?? 0, 'ARS', 0) }}</td>
                            <td class="num font-semibold text-emerald-700">{{ money($h->datos['cascada']['paso3']['excedente_usd'] ?? 0, 'USD', 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center text-slate-400">Sin cierres guardados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
