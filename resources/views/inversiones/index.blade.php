<x-layouts.app titulo="Inversiones y Meta 2028">
    <x-page-header titulo="Inversiones y Meta {{ \App\Models\Parametro::valor('anio_fase_terreno', 2028) }}" subtitulo="Capital invertido separado de la caja operativa, en tres baldes según horizonte de uso">
        <a href="{{ route('carga.create', ['tab' => 'transferencia']) }}" class="btn btn-light btn-sm">Transferir al broker</a>
    </x-page-header>

    {{-- Termómetro de meta --}}
    <div class="card card-pad mb-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="card-title">Meta terreno</p>
                <p class="text-3xl font-bold tabular-nums">{{ money($meta['actual'], 'USD', 0) }} <span class="text-base font-medium text-slate-400">/ {{ money($meta['meta'], 'USD', 0) }}</span></p>
                <p class="text-sm text-slate-500">Caja USD {{ money($meta['caja_usd'], 'USD', 0) }} + Balde 2 {{ money($meta['balde2'], 'USD', 0) }} · faltan {{ money($meta['faltante'], 'USD', 0) }}</p>
            </div>
            <p class="text-4xl font-black text-indigo-600">{{ num($meta['porcentaje'], 1) }}%</p>
        </div>
        <div class="mt-3 h-5 w-full overflow-hidden rounded-full bg-slate-200">
            <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-emerald-500" style="width: {{ $meta['porcentaje'] }}%"></div>
        </div>
        <a href="{{ route('config.parametros.edit') }}" class="link mt-2 inline-block text-xs">Cambiar valor objetivo</a>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-5">
        <div class="card card-pad"><p class="card-title">Patrimonio total</p><p class="text-xl font-bold">{{ money($patrimonio['total_usd'], 'USD', 0) }}</p></div>
        <div class="card card-pad"><p class="card-title">Cartera</p><p class="text-xl font-bold">{{ money($cartera['total_usd'], 'USD', 0) }}</p></div>
        <div class="card card-pad"><p class="card-title">No realizado</p><p class="text-xl font-bold {{ color_signo(array_sum(array_column($cartera['baldes'], 'no_realizado_usd'))) }}">{{ money(array_sum(array_column($cartera['baldes'], 'no_realizado_usd')), 'USD', 0) }}</p></div>
        <div class="card card-pad"><p class="card-title">Rentas cobradas</p><p class="text-xl font-bold text-emerald-700">{{ money($rentas, 'USD', 0) }}</p></div>
        <div class="card card-pad"><p class="card-title">Realizado (ventas)</p><p class="text-xl font-bold {{ color_signo($realizado) }}">{{ money($realizado, 'USD', 0) }}</p></div>
    </div>

    {{-- Baldes --}}
    <div class="mb-4 grid gap-3 md:grid-cols-3">
        @foreach ($cartera['baldes'] as $b)
            @php $pct = $cartera['total_usd'] > 0 ? $b['valor_usd'] / $cartera['total_usd'] * 100 : 0; @endphp
            <div class="card card-pad">
                <p class="text-sm font-semibold">{{ $b['balde']->label() }}</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ money($b['valor_usd'], 'USD', 0) }}</p>
                <p class="text-xs text-slate-500">{{ num($pct, 1) }}% de la cartera · G/P {{ money($b['no_realizado_usd'], 'USD', 0) }}</p>
                <div class="progress mt-2"><div style="width: {{ $pct }}%"></div></div>
            </div>
        @endforeach
    </div>

    {{-- Tenencias --}}
    <form method="POST" action="{{ route('inversiones.precios') }}" class="card mb-4 overflow-hidden">
        @csrf
        <div class="flex items-center justify-between p-4 pb-2">
            <h2 class="font-semibold">Tenencias</h2>
            <button class="btn btn-light btn-sm">Guardar precios de mercado</button>
        </div>
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead class="bg-slate-50"><tr><th>Activo</th><th>Balde</th><th class="num">Cantidad</th><th class="num">P. promedio</th><th class="num">P. mercado</th><th class="num">Valor</th><th class="num">G/P no realizada</th><th></th></tr></thead>
                <tbody>
                    @forelse ($cartera['activos'] as $a)
                        @php $gp = $a->resultadoNoRealizado(); $costo = $a->costo(); @endphp
                        <tr>
                            <td><p class="font-semibold">{{ $a->ticker }}</p><p class="text-xs text-slate-500">{{ $a->nombre }} · {{ $a->plataforma }}</p></td>
                            <td class="text-xs">{{ $a->balde->corto() }}</td>
                            <td class="num">{{ rtrim(rtrim(num($a->cantidad_actual, 6), '0'), ',') }}</td>
                            <td class="num">{{ money($a->precio_promedio, $a->moneda, 4) }}</td>
                            <td class="num"><input name="precios[{{ $a->id }}]" value="{{ num($a->precio_mercado, 4) }}" inputmode="decimal" class="input w-28 py-1 text-right text-sm"></td>
                            <td class="num font-medium">{{ money($a->valorMercado(), $a->moneda) }}</td>
                            <td class="num {{ color_signo($gp) }}">{{ money($gp, $a->moneda) }}<br><span class="text-xs">{{ $costo > 0 ? num($gp / $costo * 100, 1).'%' : '' }}</span></td>
                            <td><a href="{{ route('inversiones.activos.edit', $a) }}" class="link text-xs">Editar</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-6 text-center text-slate-400">Agregá un activo para empezar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    <div class="grid gap-4 lg:grid-cols-2">
        {{-- Compra / Venta / Renta --}}
        <form method="POST" action="{{ route('inversiones.operar') }}" class="card card-pad space-y-3">
            @csrf
            <h2 class="font-semibold">Compra / Venta / Renta</h2>
            <div class="flex gap-2">
                @foreach (\App\Enums\TipoOperacion::cases() as $t)
                    <label><input type="radio" name="tipo" value="{{ $t->value }}" class="chip-input sr-only" @checked(old('tipo', 'compra') === $t->value)><span class="chip">{{ $t->label() }}</span></label>
                @endforeach
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2"><label class="label">Activo</label>
                    <select name="activo_id" class="input" required>@foreach ($cartera['activos'] as $a)<option value="{{ $a->id }}" @selected(old('activo_id') == $a->id)>{{ $a->ticker }} · {{ $a->nombre }} ({{ $a->moneda->value }})</option>@endforeach</select></div>
                <div class="col-span-2"><label class="label">Cuenta (débito o crédito)</label><x-select-cuenta :cuentas="$cuentas" :selected="$cuentas->firstWhere('rol', \App\Enums\RolCuenta::Broker)?->id" /></div>
                <div><label class="label">Cantidad</label><input name="cantidad" inputmode="decimal" class="input" value="{{ old('cantidad') }}"></div>
                <div><label class="label">Precio unitario</label><input name="precio_unitario" inputmode="decimal" class="input" value="{{ old('precio_unitario') }}"></div>
                <div><label class="label">Comisión</label><input name="comision" inputmode="decimal" class="input" value="{{ old('comision') }}" placeholder="0"></div>
                <div><label class="label">Monto cobrado (solo renta)</label><input name="monto" inputmode="decimal" class="input" value="{{ old('monto') }}"></div>
                <div><label class="label">Fecha</label><input type="date" name="fecha" class="input" value="{{ old('fecha', now()->toDateString()) }}"></div>
                <div><label class="label">Nuevo precio de mercado</label><input name="precio_mercado" inputmode="decimal" class="input" placeholder="opcional"></div>
            </div>
            <p class="text-xs text-slate-500">Compra = aporte a inversión (sale de la cuenta, entra a la cartera: el patrimonio no cambia). Venta = rescate. Renta = rendimiento cobrado.</p>
            <button class="btn btn-primary w-full">Registrar operación</button>
        </form>

        <div class="space-y-4">
            <details class="card card-pad" @if($errors->has('ticker')) open @endif>
                <summary class="cursor-pointer font-semibold">＋ Nuevo activo</summary>
                @include('inversiones._activo-form', ['activo' => null, 'action' => route('inversiones.activos.store'), 'method' => 'POST'])
            </details>

            <div class="card">
                <h2 class="p-4 pb-2 font-semibold">Últimas operaciones</h2>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($operaciones as $o)
                        <li class="flex items-center gap-3 px-4 py-2">
                            <span class="badge {{ ['compra' => 'bg-indigo-100 text-indigo-800', 'venta' => 'bg-amber-100 text-amber-800', 'renta_cupon' => 'bg-emerald-100 text-emerald-800'][$o->tipo->value] }}">{{ $o->tipo->label() }}</span>
                            <span class="flex-1">{{ $o->activo->ticker }} <span class="text-xs text-slate-500">{{ $o->fecha->format('d/m/Y') }}
                                @if ($o->tipo->value !== 'renta_cupon') · {{ rtrim(rtrim(num($o->cantidad, 6), '0'), ',') }} × {{ num($o->precio_unitario, 4) }} @endif
                                @if ($o->resultado_realizado !== null) · resultado {{ money($o->resultado_realizado, $o->activo->moneda) }} @endif</span></span>
                            <span class="num font-medium {{ color_signo($o->movimiento?->monto) }}">{{ money($o->movimiento?->monto, $o->movimiento?->moneda) }}</span>
                            @if ($o->movimiento)
                                <form method="POST" action="{{ route('movimientos.destroy', $o->movimiento->grupo_id) }}" data-confirm="¿Anular esta operación? Se recalcula la tenencia.">
                                    @csrf @method('DELETE')<input type="hidden" name="volver" value="{{ url()->full() }}">
                                    <button class="text-xs text-rose-600 hover:underline">Anular</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-slate-400">Sin operaciones.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-layouts.app>
