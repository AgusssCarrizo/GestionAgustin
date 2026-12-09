<x-layouts.app titulo="PampaFlow">
    <x-page-header titulo="PampaFlow" subtitulo="Cuenta corriente de socios y proyectos / clientes">
        <a href="{{ route('unidades.reporte', $pf) }}" class="btn btn-light btn-sm">Estado de resultados</a>
        <a href="#gastos" class="btn btn-light btn-sm">＋ Gasto</a>
        <a href="{{ route('carga.create', ['tab' => 'cobro']) }}" class="btn btn-primary btn-sm">Cobrar y repartir</a>
    </x-page-header>

    @php $pendiente = $socios->where('es_titular', false)->sum(fn ($s) => (float) $s->saldo_pendiente_pago); @endphp
    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        @foreach ($cuentas as $c)
            <div class="card card-pad"><p class="card-title">{{ $c->nombre }}</p><p class="text-xl font-bold">{{ money($c->saldo, $c->moneda, 0) }}</p><p class="text-xs text-slate-500">Fondo de la empresa (no es excedente personal)</p></div>
        @endforeach
        <div class="card card-pad"><p class="card-title">Pendiente a socios</p><p class="text-xl font-bold text-amber-700">{{ money($pendiente, 'ARS', 0) }}</p><p class="text-xs text-slate-500">Ya descontado de la caja de la empresa; queda físicamente en la cuenta hasta transferirlo.</p></div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card">
            <h2 class="p-4 pb-2 font-semibold">Socios</h2>
            <table class="tabla">
                <thead><tr><th>Socio</th><th class="num">% default</th><th class="num">Pendiente</th><th></th></tr></thead>
                <tbody>
                    @foreach ($socios as $s)
                        <tr>
                            <td>{{ $s->nombre }} @if($s->es_titular)<span class="badge bg-indigo-100 text-indigo-800">titular</span>@endif @unless($s->activo)<span class="badge bg-slate-200">inactivo</span>@endunless</td>
                            <td class="num">{{ num($s->porcentaje_default, 1) }}%</td>
                            <td class="num font-semibold {{ (float) $s->saldo_pendiente_pago > 0 ? 'text-amber-700' : 'text-slate-400' }}">{{ $s->es_titular ? '—' : money($s->saldo_pendiente_pago, $s->moneda, 0) }}</td>
                            <td class="text-right"><a href="{{ route('pampaflow.socios.edit', $s) }}" class="link text-xs">Editar</a></td>
                        </tr>
                        @if (! $s->es_titular && (float) $s->saldo_pendiente_pago > 0)
                            <tr><td colspan="4">
                                <form method="POST" action="{{ route('pampaflow.socios.transferencia', $s) }}" class="flex gap-2">
                                    @csrf
                                    <input name="monto" inputmode="decimal" class="input py-1.5" value="{{ num($s->saldo_pendiente_pago) }}">
                                    <button class="btn btn-success btn-sm whitespace-nowrap">Transferido</button>
                                </form>
                            </td></tr>
                        @endif
                    @endforeach
                    <tr class="bg-slate-50"><td class="text-xs text-slate-500">Fondo retenido en la empresa</td><td class="num text-xs">{{ num(100 - $socios->where('activo', true)->sum(fn ($s) => (float) $s->porcentaje_default), 1) }}%</td><td colspan="2"></td></tr>
                </tbody>
            </table>
            <details class="p-4">
                <summary class="cursor-pointer text-sm font-semibold">＋ Agregar socio</summary>
                @include('pampaflow._socio-form', ['socio' => null, 'action' => route('pampaflow.socios.store'), 'method' => 'POST'])
            </details>
        </section>

        <section class="card">
            <h2 class="p-4 pb-2 font-semibold">Proyectos / clientes</h2>
            <ul class="divide-y divide-slate-100">
                @forelse ($proyectos as $p)
                    <li class="px-4 py-3 text-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div><p class="font-semibold">{{ $p->proyecto }}</p><p class="text-xs text-slate-500">{{ $p->cliente }}</p></div>
                            <div class="text-right">
                                <span @class(['badge', 'bg-emerald-100 text-emerald-800' => $p->estado === 'activo', 'bg-slate-200 text-slate-600' => $p->estado !== 'activo'])>{{ $p->estado }}</span>
                                <a href="{{ route('pampaflow.proyectos.edit', $p) }}" class="link ml-2 text-xs">Editar</a>
                            </div>
                        </div>
                        <div class="mt-2 flex justify-between text-xs text-slate-500"><span>Cobrado {{ money($p->monto_cobrado, $p->moneda, 0) }} de {{ money($p->monto_total, $p->moneda, 0) }}</span><span>Resta {{ money($p->saldoPorCobrar(), $p->moneda, 0) }}</span></div>
                        <div class="progress mt-1"><div style="width: {{ $p->porcentajeCobrado() }}%"></div></div>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-sm text-slate-400">Sin proyectos.</li>
                @endforelse
            </ul>
            <details class="p-4" @if($errors->has('cliente') || $errors->has('proyecto')) open @endif>
                <summary class="cursor-pointer text-sm font-semibold">＋ Agregar proyecto</summary>
                @include('pampaflow._proyecto-form', ['proyecto' => null, 'action' => route('pampaflow.proyectos.store'), 'method' => 'POST'])
            </details>
        </section>
    </div>

    {{-- Gastos y servicios --}}
    @php
        $hoy = now()->toDateString();
        $catsJson = $categoriasGasto->map(fn ($c) => ['id' => $c->id, 'unidad_id' => $c->unidad_id, 'nombre' => $c->nombre, 'tipo_movimiento' => $c->tipo_movimiento->value])->values()->toJson();
        $tipoGasto = old('tipo', 'gasto_fijo');
        $cajaDefault = $cuentas->first(fn ($c) => $c->moneda === \App\Enums\Moneda::ARS)?->id ?? $cuentas->first()?->id;
        $totalGastos = $gastos->sum(fn ($m) => $m->moneda === \App\Enums\Moneda::USD ? (float) $m->monto * (float) $m->tc_referencia : (float) $m->monto);
        $porRubro = $gastos->groupBy(fn ($m) => $m->categoria?->nombre ?? 'Sin rubro')
            ->map(fn ($g) => $g->sum(fn ($m) => $m->moneda === \App\Enums\Moneda::USD ? (float) $m->monto * (float) $m->tc_referencia : (float) $m->monto))
            ->sort();
        $servPend = $servicios->reject->estaPagado();
    @endphp
    <div id="gastos" class="mt-6 mb-3 flex flex-wrap items-end justify-between gap-3 scroll-mt-20">
        <div>
            <h2 class="text-lg font-bold">Gastos y servicios</h2>
            <p class="text-sm text-slate-500">Servidores, licencias, contador, comisiones y demás gastos de PampaFlow</p>
        </div>
        <x-periodo-nav :periodo="$periodo" ruta="pampaflow.index" />
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <form method="POST" action="{{ route('pampaflow.gastos.store') }}" class="card card-pad space-y-3 lg:col-span-1">
            @csrf
            <h3 class="font-semibold">Cargar gasto</h3>
            <input type="hidden" name="unidad_id" value="{{ $pf->id }}">
            <div class="flex flex-wrap gap-2">
                <label><input type="radio" name="tipo" value="gasto_fijo" class="chip-input sr-only" @checked($tipoGasto === 'gasto_fijo')><span class="chip">Servicio / fijo</span></label>
                <label><input type="radio" name="tipo" value="gasto_variable" class="chip-input sr-only" @checked($tipoGasto === 'gasto_variable')><span class="chip">Gasto variable</span></label>
            </div>
            <div>
                <label class="label" for="g-monto">Monto</label>
                <input id="g-monto" name="monto" inputmode="decimal" autocomplete="off" placeholder="0,00" value="{{ old('monto') }}" required class="input input-lg">
            </div>
            <div>
                <label class="label">Rubro</label>
                <select name="categoria_id" class="input" data-categorias="{{ $catsJson }}" data-selected="{{ old('categoria_id') }}"></select>
                <input name="rubro_nuevo" class="input mt-2" maxlength="80" value="{{ old('rubro_nuevo') }}" placeholder="…o escribí un rubro nuevo (ej: Hosting, Dominio)">
            </div>
            <div>
                <label class="label">Caja</label>
                <x-select-cuenta :cuentas="$todasLasCuentas" :selected="$cajaDefault" />
                <p class="mt-1 text-xs text-slate-500">Si lo pagás con una caja personal, queda como aporte a PampaFlow.</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Fecha</label><input type="date" name="fecha" value="{{ old('fecha', $hoy) }}" class="input"></div>
                <div class="flex items-end pb-2"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="es_facturado" value="1" @checked(old('es_facturado')) class="rounded"> Facturado</label></div>
            </div>
            <div><label class="label">Nota (opcional)</label><input name="nota" class="input" maxlength="255" value="{{ old('nota') }}" placeholder="Ej: plan anual, factura 0001-…"></div>
            <label class="flex items-start gap-2 rounded-xl bg-slate-50 p-3 text-sm">
                <input type="checkbox" name="mensual" value="1" data-mensual @checked(old('mensual')) class="mt-0.5 rounded">
                <span><strong>Servicio mensual</strong><br><span class="text-xs text-slate-500">Se repite todos los meses: aparece en Vencimientos con este monto y día, y este mes queda pagado.</span></span>
            </label>
            <button class="btn btn-primary w-full py-3 text-base">Registrar gasto</button>
        </form>

        <div class="space-y-4 lg:col-span-2">
            <div class="grid grid-cols-2 gap-3">
                <div class="card card-pad"><p class="card-title">Gastos de {{ periodo_label($periodo) }}</p><p class="text-xl font-bold {{ color_signo($totalGastos) }}">{{ money($totalGastos, 'ARS', 0) }}</p><p class="text-xs text-slate-500">{{ $gastos->count() }} movimientos</p></div>
                <div class="card card-pad"><p class="card-title">Servicios sin pagar</p><p class="text-xl font-bold {{ $servPend->isNotEmpty() ? 'text-amber-700' : 'text-slate-400' }}">{{ $servPend->count() }} de {{ $servicios->count() }}</p><p class="text-xs text-slate-500">Estimado {{ money($servPend->sum(fn ($p) => (float) $p->monto_estimado), 'ARS', 0) }}</p></div>
            </div>

            <section class="card">
                <div class="flex items-center justify-between p-4 pb-2">
                    <h3 class="font-semibold">Servicios mensuales</h3>
                    <a href="{{ route('config.gastos-fijos.index') }}" class="link text-xs">Editar plantilla →</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($servicios as $p)
                        @php $g = $p->gastoFijo; @endphp
                        <li class="px-4 py-2 text-sm">
                            <div class="flex items-center gap-3">
                                <x-semaforo :estado="$p->semaforo()" class="h-3 w-3" />
                                <span class="flex-1">{{ $g->nombre }} <span class="text-xs text-slate-500">· vence {{ $p->fecha_vencimiento->format('d/m') }}</span></span>
                                @if ($p->estaPagado())
                                    <span class="text-emerald-700">Pagado {{ money(abs($p->movimiento?->monto ?? 0), $p->movimiento?->moneda, 0) }}</span>
                                @else
                                    <span class="num">{{ money($p->monto_estimado, $g->moneda, 0) }}</span>
                                @endif
                            </div>
                            @unless ($p->estaPagado())
                                <form method="POST" action="{{ route('vencimientos.pagar', $p) }}" class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-[1fr_2fr_1fr_auto]">
                                    @csrf
                                    <input name="monto" inputmode="decimal" class="input py-1.5" value="{{ num($p->monto_estimado) }}" aria-label="Monto">
                                    <x-select-cuenta :cuentas="$todasLasCuentas" :selected="$g->cuenta_id" class="col-span-2 py-1.5 sm:col-span-1" />
                                    <input type="date" name="fecha" class="input py-1.5" value="{{ $hoy }}" aria-label="Fecha">
                                    <button class="btn btn-success btn-sm">✓ Pagado</button>
                                </form>
                            @endunless
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-slate-400">Sin servicios mensuales. Cargá un gasto marcando «Servicio mensual».</li>
                    @endforelse
                </ul>
            </section>

            <section class="card overflow-x-auto">
                <h3 class="p-4 pb-2 font-semibold">Gastos de {{ periodo_label($periodo) }}</h3>
                @if ($porRubro->isNotEmpty())
                    <div class="flex flex-wrap gap-2 px-4 pb-3 text-xs">
                        @foreach ($porRubro as $rubro => $monto)
                            <span class="rounded-lg bg-slate-100 px-2 py-1">{{ $rubro }} <strong>{{ money($monto, 'ARS', 0) }}</strong></span>
                        @endforeach
                    </div>
                @endif
                <table class="tabla">
                    <thead class="bg-slate-50"><tr><th>Fecha</th><th>Tipo</th><th>Rubro</th><th>Caja</th><th>Nota</th><th class="num">Monto</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($gastos as $m)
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
                            <tr><td colspan="7" class="py-6 text-center text-slate-400">Sin gastos en el período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-layouts.app>
