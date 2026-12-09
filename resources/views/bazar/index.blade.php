@use('App\Enums\TipoMovimiento', 'T')
<x-layouts.app :titulo="$bazar->nombre">
    @php
        $hoy = now()->toDateString();
        $ultimo = session('bazar_ultimo', []);
        $tipoSel = old('tipo', $ultimo['tipo'] ?? T::Ingreso->value);
        $cajaDefault = $ultimo['cuenta_id'] ?? $cuentasBazar->first()?->id;
        $catsJson = $categorias->map(fn ($c) => ['id' => $c->id, 'unidad_id' => $c->unidad_id, 'nombre' => $c->nombre, 'tipo_movimiento' => $c->tipo_movimiento->value])->values()->toJson();
        $ventas = $r['ingresos'] ?? 0;
        $stock = $r['reposicion'] ?? 0;
        $gastos = ($r['fijos'] ?? 0) + ($r['variables'] ?? 0);
        $resultado = $r['resultado_operativo'] ?? 0;
        $margen = $ventas > 0 ? ($ventas + $stock) / $ventas * 100 : null;
        $anterior = $historia[count($historia) - 2] ?? null;
        $var = ($anterior && $anterior['ventas'] > 0) ? ($ventas / $anterior['ventas'] - 1) * 100 : null;
        $maxHist = max(1, collect($historia)->max(fn ($h) => max($h['ventas'], abs($h['stock']) + abs($h['gastos']))));
        $vencPend = $vencimientos->reject->estaPagado();
        $labelsTipo = [T::Ingreso->value => 'Venta', T::ReposicionStock->value => 'Compra mercadería', T::GastoVariable->value => 'Gasto variable', T::GastoFijo->value => 'Gasto fijo'];
    @endphp

    <x-page-header :titulo="$bazar->nombre" subtitulo="Ventas, mercadería, gastos y cajas del local">
        <x-periodo-nav :periodo="$periodo" ruta="bazar.index" />
        <a href="{{ route('unidades.reporte', [$bazar, 'periodo' => $periodo]) }}" class="btn btn-light btn-sm">Estado de resultados</a>
        <a href="#cargar" class="btn btn-primary btn-sm">＋ Cargar</a>
    </x-page-header>

    {{-- Cajas del Bazar --}}
    <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ($cuentasBazar as $c)
            <div class="card card-pad"><p class="card-title">{{ $c->nombre }}</p><p class="text-xl font-bold">{{ money($c->saldo, $c->moneda, 0) }}</p><p class="text-xs text-slate-500">Saldo actual</p></div>
        @endforeach
        <div class="card card-pad">
            <p class="card-title">Vencimientos pendientes</p>
            <p class="text-xl font-bold {{ $vencPend->isNotEmpty() ? 'text-amber-700' : 'text-slate-400' }}">{{ money($vencPend->sum(fn ($p) => (float) $p->monto_estimado), 'ARS', 0) }}</p>
            <p class="text-xs text-slate-500">{{ $vencPend->count() }} de {{ $vencimientos->count() }} sin pagar en {{ periodo_label($periodo) }}</p>
        </div>
    </div>

    {{-- Resumen del mes --}}
    <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-5">
        <div class="card card-pad">
            <p class="card-title">Ventas</p>
            <p class="text-xl font-bold text-emerald-700">{{ money($ventas, 'ARS', 0) }}</p>
            <p class="text-xs text-slate-500">
                @if ($var !== null)<span class="{{ $var >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $var >= 0 ? '▲' : '▼' }} {{ num(abs($var), 1) }}%</span> vs mes anterior
                @else Sin comparación @endif
            </p>
        </div>
        <div class="card card-pad"><p class="card-title">Mercadería</p><p class="text-xl font-bold">{{ money($stock, 'ARS', 0) }}</p><p class="text-xs text-slate-500">Reposición de stock</p></div>
        <div class="card card-pad"><p class="card-title">Gastos</p><p class="text-xl font-bold">{{ money($gastos, 'ARS', 0) }}</p><p class="text-xs text-slate-500">Fijos {{ money($r['fijos'] ?? 0, 'ARS', 0) }} · var. {{ money($r['variables'] ?? 0, 'ARS', 0) }}</p></div>
        <div class="card card-pad"><p class="card-title">Margen sobre mercadería</p><p class="text-xl font-bold">{{ $margen === null ? '—' : num($margen, 1).'%' }}</p><p class="text-xs text-slate-500">(Ventas − mercadería) / ventas</p></div>
        <div class="card card-pad col-span-2 md:col-span-1">
            <p class="card-title">Resultado del mes</p>
            <p class="text-xl font-bold {{ color_signo($resultado) }}">{{ money($resultado, 'ARS', 0) }}</p>
            @if ($r && $r['tiene_movimientos'])
                @if ($r['extra']['autosustentable'])
                    <span class="badge bg-emerald-100 text-emerald-800">Autosustentable</span>
                @else
                    <span class="badge bg-rose-100 text-rose-800">Necesita subsidio</span>
                @endif
            @endif
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-1">
            {{-- Carga rápida del Bazar --}}
            <form id="cargar" method="POST" action="{{ route('bazar.movimiento') }}" class="card card-pad space-y-3 scroll-mt-20">
                @csrf
                <h2 class="font-semibold">Cargar en el Bazar</h2>
                <input type="hidden" name="unidad_id" value="{{ $bazar->id }}">
                <div class="flex flex-wrap gap-2">
                    @foreach ($tipos as $t)
                        <label><input type="radio" name="tipo" value="{{ $t->value }}" class="chip-input sr-only" @checked($tipoSel === $t->value)><span class="chip">{{ $labelsTipo[$t->value] }}</span></label>
                    @endforeach
                </div>
                <div>
                    <label class="label" for="b-monto">Monto</label>
                    <input id="b-monto" name="monto" inputmode="decimal" autocomplete="off" placeholder="0,00" value="{{ old('monto') }}" required class="input input-lg">
                </div>
                <div>
                    <label class="label">Rubro</label>
                    <select name="categoria_id" class="input" data-categorias="{{ $catsJson }}" data-selected="{{ old('categoria_id', $ultimo['categoria_id'] ?? '') }}"></select>
                </div>
                <div>
                    <label class="label">Caja</label>
                    <x-select-cuenta :cuentas="$cuentas" :selected="$cajaDefault" />
                    <p class="mt-1 text-xs text-slate-500">Si pagás con una caja de otra unidad (ej. Banco Campo), se registra solo el subsidio al Bazar.</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">Fecha</label><input type="date" name="fecha" value="{{ old('fecha', $hoy) }}" class="input"></div>
                    <div class="flex items-end pb-2"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="es_facturado" value="1" @checked(old('es_facturado')) class="rounded"> Facturado</label></div>
                </div>
                <div><label class="label">Nota (opcional)</label><input name="nota" class="input" maxlength="255" value="{{ old('nota') }}" placeholder="Ej: cierre de caja del sábado"></div>
                <button class="btn btn-primary w-full py-3 text-base">Registrar</button>
                <p class="text-xs text-slate-500">Tip: podés cargar el total diario o semanal que te da el sistema del local; no hace falta cada venta.</p>
            </form>

            @if ($r)
                @include('partials.er-unidad', ['r' => $r, 'abierto' => false])
            @endif
        </div>

        <div class="space-y-4 lg:col-span-2">
            {{-- Evolución --}}
            <section class="card overflow-x-auto">
                <h2 class="p-4 pb-2 font-semibold">Últimos {{ count($historia) }} meses</h2>
                <table class="tabla">
                    <thead class="bg-slate-50"><tr><th>Mes</th><th class="w-1/3"></th><th class="num">Ventas</th><th class="num">Mercadería</th><th class="num">Gastos</th><th class="num">Resultado</th></tr></thead>
                    <tbody>
                        @foreach (array_reverse($historia) as $h)
                            <tr @class(['bg-indigo-50/50' => $h['periodo'] === $periodo])>
                                <td class="whitespace-nowrap"><a class="link" href="{{ route('bazar.index', ['periodo' => $h['periodo']]) }}">{{ periodo_label($h['periodo']) }}</a></td>
                                <td>
                                    <div class="flex h-1.5 overflow-hidden rounded bg-slate-100" title="Ventas"><div class="bg-emerald-500" style="width: {{ round($h['ventas'] / $maxHist * 100, 1) }}%"></div></div>
                                    <div class="mt-0.5 flex h-1.5 overflow-hidden rounded bg-slate-100" title="Mercadería + gastos">
                                        <div class="bg-amber-400" style="width: {{ round(abs($h['stock']) / $maxHist * 100, 1) }}%"></div>
                                        <div class="bg-rose-400" style="width: {{ round(abs($h['gastos']) / $maxHist * 100, 1) }}%"></div>
                                    </div>
                                </td>
                                <td class="num">{{ money($h['ventas'], 'ARS', 0) }}</td>
                                <td class="num">{{ money($h['stock'], 'ARS', 0) }}</td>
                                <td class="num">{{ money($h['gastos'], 'ARS', 0) }}</td>
                                <td class="num font-semibold {{ color_signo($h['resultado']) }}">{{ money($h['resultado'], 'ARS', 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="px-4 py-2 text-xs text-slate-500"><span class="text-emerald-600">■</span> ventas · <span class="text-amber-500">■</span> mercadería · <span class="text-rose-500">■</span> gastos</p>
            </section>

            {{-- Vencimientos del local --}}
            @if ($vencimientos->isNotEmpty())
                <section class="card">
                    <div class="flex items-center justify-between p-4 pb-2">
                        <h2 class="font-semibold">Vencimientos del local</h2>
                        <a href="{{ route('vencimientos.index', ['periodo' => $periodo]) }}" class="link text-xs">Ir a vencimientos →</a>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($vencimientos as $p)
                            <li class="flex items-center gap-3 px-4 py-2 text-sm">
                                <x-semaforo :estado="$p->semaforo()" class="h-3 w-3" />
                                <span class="flex-1">{{ $p->gastoFijo->nombre }} <span class="text-xs text-slate-500">· vence {{ $p->fecha_vencimiento->format('d/m') }}</span></span>
                                @if ($p->estaPagado())
                                    <span class="text-emerald-700">Pagado {{ money(abs($p->movimiento?->monto ?? 0), $p->movimiento?->moneda, 0) }}</span>
                                @else
                                    <span class="num">{{ money($p->monto_estimado, $p->gastoFijo->moneda, 0) }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Movimientos --}}
            <section class="card overflow-x-auto">
                <div class="flex flex-wrap items-center justify-between gap-2 p-4 pb-2">
                    <h2 class="font-semibold">Movimientos de {{ periodo_label($periodo) }}</h2>
                    <div class="flex flex-wrap gap-1 text-xs">
                        <a href="{{ route('bazar.index', ['periodo' => $periodo]) }}" @class(['chip py-1 text-xs', 'bg-indigo-600 text-white' => ! $tipo])>Todos</a>
                        @foreach ($labelsTipo + [T::TransferenciaEntrada->value => 'Subsidios', T::TransferenciaSalida->value => 'Transf. enviadas'] as $valor => $lbl)
                            <a href="{{ route('bazar.index', ['periodo' => $periodo, 'tipo' => $valor]) }}" @class(['chip py-1 text-xs', 'bg-indigo-600 text-white' => $tipo?->value === $valor])>{{ $lbl }}</a>
                        @endforeach
                    </div>
                </div>
                <table class="tabla">
                    <thead class="bg-slate-50"><tr><th>Fecha</th><th>Tipo</th><th>Rubro</th><th>Caja</th><th>Nota</th><th class="num">Monto</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($movimientos as $m)
                            <tr>
                                <td class="whitespace-nowrap">{{ $m->fecha->format('d/m') }}</td>
                                <td class="text-xs">{{ $m->tipo->corto() }}</td>
                                <td>{{ $m->categoria?->nombre }}</td>
                                <td class="whitespace-nowrap">{{ $m->cuenta->nombre }}</td>
                                <td class="text-xs text-slate-500">{{ $m->nota }}</td>
                                <td class="num font-medium {{ color_signo($m->monto) }}">{{ money($m->monto, $m->moneda) }}</td>
                                <td class="text-right"><a href="{{ route('movimientos.edit', $m->grupo_id) }}" class="link text-xs">Editar</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-6 text-center text-slate-400">Sin movimientos{{ $tipo ? ' de este tipo' : '' }} en el período.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($movimientos->isNotEmpty())
                        <tfoot><tr class="bg-slate-50 font-semibold"><td colspan="5" class="text-xs text-slate-500">{{ $movimientos->count() }} movimientos · neto en ARS</td>
                            @php $neto = $movimientos->sum(fn ($m) => $m->moneda->value === 'USD' ? (float) $m->monto * (float) $m->tc_referencia : (float) $m->monto); @endphp
                            <td class="num {{ color_signo($neto) }}">{{ money($neto, 'ARS', 0) }}</td><td></td></tr></tfoot>
                    @endif
                </table>
            </section>
        </div>
    </div>
</x-layouts.app>
