<x-layouts.app titulo="Tablero">
    <x-page-header titulo="Tablero" subtitulo="Saldos, resultados del mes y excedente dolarizable">
        <x-periodo-nav :periodo="$periodo" ruta="dashboard" />
    </x-page-header>

    {{-- KPIs --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card card-pad">
            <p class="card-title">Patrimonio neto</p>
            <p class="mt-1 text-xl font-bold tabular-nums sm:text-2xl">{{ money($patrimonio['total_usd'], 'USD', 0) }}</p>
            <p class="text-xs text-slate-500">Cuentas {{ money($patrimonio['cuentas_usd'], 'USD', 0) }} · Cartera {{ money($patrimonio['cartera_usd'], 'USD', 0) }}</p>
        </div>
        <div class="card card-pad">
            <p class="card-title">Liquidez</p>
            <p class="mt-1 text-xl font-bold tabular-nums sm:text-2xl">{{ money($totales['ars'], 'ARS', 0) }}</p>
            <p class="text-xs text-slate-500">+ {{ money($totales['usd'], 'USD', 0) }} en cuentas USD</p>
        </div>
        <a href="{{ route('cierre.index', ['periodo' => $periodo]) }}" class="card card-pad block hover:ring-indigo-300">
            <p class="card-title">Excedente dolarizable</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-emerald-700 sm:text-2xl">{{ money($cascada['paso3']['excedente_usd'], 'USD', 0) }}</p>
            <p class="text-xs text-slate-500">{{ money($cascada['paso3']['excedente_ars'], 'ARS', 0) }} tras la cascada de cierre</p>
        </a>
        <a href="{{ route('inversiones.index') }}" class="card card-pad block hover:ring-indigo-300">
            <p class="card-title">Meta terreno {{ \App\Models\Parametro::valor('anio_fase_terreno', 2028) }}</p>
            <p class="mt-1 text-xl font-bold tabular-nums sm:text-2xl">{{ num($meta['porcentaje'], 1) }}%</p>
            <div class="progress mt-2"><div style="width: {{ $meta['porcentaje'] }}%"></div></div>
            <p class="mt-1 text-xs text-slate-500">{{ money($meta['actual'], 'USD', 0) }} de {{ money($meta['meta'], 'USD', 0) }}</p>
        </a>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        {{-- Columna izquierda: resultados --}}
        <div class="space-y-4 lg:col-span-2">
            <section>
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="font-semibold">Estado de resultados · {{ periodo_label($periodo) }}</h2>
                    <span class="text-xs text-slate-500">Tocá una unidad para ver sus rubros</span>
                </div>
                <div class="space-y-2">
                    @foreach ($er as $r)
                        @include('partials.er-unidad', ['r' => $r, 'abierto' => (string) $detalleUnidad === (string) $r['unidad']->id])
                    @endforeach
                </div>
            </section>

            <section class="card">
                <div class="flex items-center justify-between p-4 pb-2">
                    <h2 class="font-semibold">Últimos movimientos</h2>
                    <a href="{{ route('movimientos.index') }}" class="link text-sm">Libro mayor →</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($ultimos as $m)
                        <li class="flex items-center gap-3 px-4 py-2.5 text-sm">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">{{ $m->categoria?->nombre ?? $m->tipo->label() }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $m->fecha->format('d/m') }} · {{ $m->cuenta->nombre }} · <x-unidad-badge :unidad="$m->unidad" /> {{ $m->nota }}</p>
                            </div>
                            <span class="num font-semibold {{ color_signo($m->monto) }}">{{ money($m->monto, $m->moneda, 0) }}</span>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-slate-400">Todavía no hay movimientos. <a href="{{ route('carga.create') }}" class="link">Cargá el primero</a>.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        {{-- Columna derecha --}}
        <div class="space-y-4">
            <section class="card card-pad">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Gastos fijos del mes</h2>
                    <a href="{{ route('vencimientos.index', ['periodo' => $periodo]) }}" class="link text-sm">Ver todos</a>
                </div>
                <div class="mt-3 grid grid-cols-4 gap-2 text-center text-xs">
                    @foreach (['rojo' => 'Vencidos', 'amarillo' => '≤ 5 días', 'gris' => 'Más adelante', 'verde' => 'Pagados'] as $k => $t)
                        <div class="rounded-xl bg-slate-50 p-2">
                            <x-semaforo :estado="$k" class="mx-auto" />
                            <p class="mt-1 text-lg font-bold">{{ $semaforo['conteo'][$k] }}</p>
                            <p class="text-slate-500">{{ $t }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-sm text-slate-600">Pendiente: <strong>{{ money($semaforo['pendiente_ars'], 'ARS', 0) }}</strong></p>
                <ul class="mt-2 space-y-1.5">
                    @foreach ($semaforo['items']->reject->estaPagado()->take(6) as $p)
                        <li class="flex items-center gap-2 text-sm">
                            <x-semaforo :estado="$p->semaforo()" />
                            <span class="flex-1 truncate">{{ $p->gastoFijo->nombre }}</span>
                            <span class="text-xs text-slate-500">{{ $p->fecha_vencimiento->format('d/m') }}</span>
                            <span class="num text-xs font-medium">{{ money($p->monto_estimado, $p->gastoFijo->moneda, 0) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="card card-pad">
                <h2 class="font-semibold">Excedente dolarizable personal</h2>
                <p class="text-xs text-slate-500">No incluye lo retenido en Bazar y PampaFlow ({{ money($cascada['retenido_empresas'], 'ARS', 0) }}).</p>
                <dl class="mt-3 space-y-1 text-sm">
                    <div class="flex justify-between"><dt>Disponible personal</dt><dd class="num">{{ money($cascada['disponible'], 'ARS', 0) }}</dd></div>
                    <div class="flex justify-between text-slate-600"><dt>1 · Fijos + cuotas</dt><dd class="num">− {{ money($cascada['paso1']['asignado'], 'ARS', 0) }}</dd></div>
                    <div class="flex justify-between text-slate-600"><dt>2 · Kangoo + fondo emergencia</dt><dd class="num">− {{ money($cascada['paso2']['kangoo_asignado'] + $cascada['paso2']['fondo_asignado'], 'ARS', 0) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-1 font-semibold"><dt>3 · Excedente</dt><dd class="num text-emerald-700">{{ money($cascada['paso3']['excedente_ars'], 'ARS', 0) }}</dd></div>
                </dl>
                @if ($cascada['paso1']['faltante'] > 0)
                    <p class="mt-2 rounded-lg bg-rose-50 p-2 text-xs text-rose-700">Faltan {{ money($cascada['paso1']['faltante'], 'ARS', 0) }} para cubrir los fijos y cuotas del mes.</p>
                @endif
                <a href="{{ route('cierre.index', ['periodo' => $periodo]) }}" class="btn btn-light btn-sm mt-3 w-full">Ver cascada de cierre</a>
            </section>

            <section class="card card-pad">
                <h2 class="font-semibold">Saldos por cuenta</h2>
                <ul class="mt-2 divide-y divide-slate-100 text-sm">
                    @foreach ($cuentas->groupBy(fn ($c) => $c->unidad?->nombre ?? 'Compartidas') as $unidad => $grupo)
                        <li class="pt-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $unidad }}</li>
                        @foreach ($grupo as $c)
                            <li class="flex items-center justify-between py-1.5">
                                <a href="{{ route('movimientos.index', ['cuenta_id' => $c->id, 'periodo' => $periodo]) }}" class="hover:underline">{{ $c->nombre }}</a>
                                <span class="num font-medium {{ $c->saldo < 0 ? 'text-rose-700' : '' }}">{{ money($c->saldo, $c->moneda, 0) }}</span>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            </section>

            @if ($deudas->isNotEmpty())
                <section class="card card-pad">
                    <div class="flex items-center justify-between"><h2 class="font-semibold">Deudas</h2><a href="{{ route('deudas.index') }}" class="link text-sm">Ver</a></div>
                    <ul class="mt-2 space-y-2 text-sm">
                        @foreach ($deudas as $d)
                            <li>
                                <div class="flex justify-between"><span>{{ $d->acreedor }}</span><span class="num">{{ money($d->saldo_pendiente, $d->moneda, 0) }}</span></div>
                                <div class="progress mt-1"><div style="width: {{ $d->progresoCapital() }}%"></div></div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($pendienteSocios->isNotEmpty())
                <section class="card card-pad">
                    <h2 class="font-semibold">Pendiente de transferir a socios</h2>
                    @foreach ($pendienteSocios as $s)
                        <div class="mt-2 flex justify-between text-sm"><span>{{ $s->nombre }}</span><span class="num font-semibold text-amber-700">{{ money($s->saldo_pendiente_pago, $s->moneda, 0) }}</span></div>
                    @endforeach
                    <a href="{{ route('pampaflow.index') }}" class="link mt-2 inline-block text-sm">Registrar transferencia →</a>
                </section>
            @endif
        </div>
    </div>
</x-layouts.app>
