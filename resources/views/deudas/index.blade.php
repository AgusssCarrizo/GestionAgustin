<x-layouts.app titulo="Deudas 2027">
    <x-page-header titulo="Deudas 2027" subtitulo="Foco del año: cancelar deudas. Ordenadas por tasa (las más caras primero).">
    </x-page-header>

    @php $pct = $totalInicialArs > 0 ? max(0, min(100, ($totalInicialArs - $totalPendienteArs) / $totalInicialArs * 100)) : 0; @endphp
    <div class="card card-pad mb-4">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div><p class="card-title">Saldo total pendiente</p><p class="text-2xl font-bold">{{ money($totalPendienteArs, 'ARS', 0) }}</p></div>
            <p class="text-sm text-slate-500">Cancelado {{ num($pct, 1) }}% del capital (USD a TC {{ num($tc, 0) }})</p>
        </div>
        <div class="progress mt-3"><div style="width: {{ $pct }}%" class="bg-emerald-600!"></div></div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($deudas as $d)
            <div @class(['card card-pad', 'opacity-60' => $d->estaCancelada()])>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold">{{ $d->acreedor }}</h2>
                        <p class="text-xs text-slate-500"><x-unidad-badge :unidad="$d->unidad" />
                            @if ($d->tasa_anual !== null) TNA {{ num($d->tasa_anual, 1) }}% · @endif
                            @if ($d->dia_vencimiento) vence el día {{ $d->dia_vencimiento }} @endif
                        </p>
                    </div>
                    <a href="{{ route('deudas.edit', $d) }}" class="link text-xs">Editar</a>
                </div>
                <dl class="mt-3 grid grid-cols-3 gap-2 text-sm">
                    <div><dt class="text-xs text-slate-500">Capital inicial</dt><dd class="font-medium tabular-nums">{{ money($d->capital_inicial, $d->moneda, 0) }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Saldo pendiente</dt><dd class="font-bold tabular-nums text-rose-700">{{ money($d->saldo_pendiente, $d->moneda, 0) }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Cuota estimada</dt><dd class="font-medium tabular-nums">{{ money($d->cuotaEstimada(), $d->moneda, 0) }}</dd></div>
                </dl>
                <div class="mt-3">
                    <div class="flex justify-between text-xs text-slate-500"><span>Cuotas {{ $d->cuotas_pagas }} / {{ $d->cuotas_totales }}</span><span>{{ num($d->progresoCuotas(), 0) }}%</span></div>
                    <div class="progress mt-1"><div style="width: {{ $d->progresoCuotas() }}%"></div></div>
                    <div class="mt-2 flex justify-between text-xs text-slate-500"><span>Capital cancelado</span><span>{{ num($d->progresoCapital(), 0) }}%</span></div>
                    <div class="progress mt-1"><div class="bg-emerald-600!" style="width: {{ $d->progresoCapital() }}%"></div></div>
                </div>

                @if ($d->estaCancelada())
                    <p class="mt-3 badge bg-emerald-100 text-emerald-800">✓ Cancelada</p>
                @else
                    <details class="mt-4" @if($errors->any() && old('deuda_id') == $d->id) open @endif>
                        <summary class="btn btn-primary w-full list-none">Registrar pago</summary>
                        <form method="POST" action="{{ route('deudas.pagar', $d) }}" class="mt-3 grid grid-cols-2 gap-3">
                            @csrf
                            <input type="hidden" name="deuda_id" value="{{ $d->id }}">
                            <div><label class="label">Monto pagado</label><input name="monto" inputmode="decimal" class="input" value="{{ num($d->cuotaEstimada()) }}" required></div>
                            <div><label class="label">Desde la cuenta</label><x-select-cuenta :cuentas="$cuentas" :selected="$d->cuenta_id" /></div>
                            <div><label class="label">Capital que cancela ({{ $d->moneda->value }})</label><input name="monto_capital" inputmode="decimal" class="input" placeholder="= monto (convertido)"></div>
                            <div><label class="label">Fecha</label><input type="date" name="fecha" class="input" value="{{ now()->toDateString() }}"></div>
                            <label class="col-span-2 flex items-center gap-2 text-sm"><input type="checkbox" name="cuenta_cuota" value="1" checked class="rounded"> Cuenta como cuota (desmarcar si es precancelación parcial)</label>
                            <input name="nota" class="input col-span-2" placeholder="Nota (opcional)">
                            <button class="btn btn-success col-span-2">Confirmar pago</button>
                        </form>
                    </details>
                @endif

                @if ($d->pagos->isNotEmpty())
                    <details class="mt-3 text-sm">
                        <summary class="cursor-pointer text-slate-500">Historial de pagos ({{ $d->pagos->count() }})</summary>
                        <ul class="mt-2 divide-y divide-slate-100">
                            @foreach ($d->pagos->sortByDesc('id') as $pago)
                                <li class="flex items-center justify-between gap-2 py-1.5">
                                    <span>{{ $pago->movimiento?->fecha->format('d/m/Y') }} · {{ $pago->movimiento?->cuenta?->nombre }}</span>
                                    <span class="num">{{ money(abs($pago->movimiento?->monto ?? 0), $pago->movimiento?->moneda) }}</span>
                                    @if ($pago->movimiento)
                                        <form method="POST" action="{{ route('movimientos.destroy', $pago->movimiento->grupo_id) }}" data-confirm="¿Anular este pago?">
                                            @csrf @method('DELETE')<input type="hidden" name="volver" value="{{ url()->full() }}">
                                            <button class="text-xs text-rose-600 hover:underline">Anular</button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </div>
        @endforeach
    </div>

    <details class="card card-pad mt-6" @if($errors->any() && ! old('deuda_id')) open @endif>
        <summary class="cursor-pointer font-semibold">＋ Agregar deuda</summary>
        @include('deudas._form', ['deuda' => null, 'action' => route('deudas.store'), 'method' => 'POST'])
    </details>
</x-layouts.app>
