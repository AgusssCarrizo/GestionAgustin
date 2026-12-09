<x-layouts.app titulo="Vencimientos">
    <x-page-header titulo="Vencimientos del mes" subtitulo="Generados automáticamente desde la plantilla de gastos fijos">
        <x-periodo-nav :periodo="$periodo" ruta="vencimientos.index" />
        <a href="{{ route('config.gastos-fijos.index') }}" class="btn btn-light btn-sm">Plantilla</a>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach (['rojo' => 'Vencidos', 'amarillo' => 'Vencen en ≤ 5 días', 'gris' => 'Más adelante', 'verde' => 'Pagados'] as $k => $t)
            <div class="card flex items-center gap-3 p-3">
                <x-semaforo :estado="$k" class="h-4 w-4" />
                <div><p class="text-lg font-bold leading-none">{{ $semaforo['conteo'][$k] }}</p><p class="text-xs text-slate-500">{{ $t }}</p></div>
            </div>
        @endforeach
    </div>
    <p class="mb-3 text-sm text-slate-600">Total pendiente: <strong>{{ money($semaforo['pendiente_ars']) }}</strong></p>

    <div class="space-y-2">
        @forelse ($items as $p)
            @php $g = $p->gastoFijo; @endphp
            <div class="card p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <x-semaforo :estado="$p->semaforo()" class="h-4 w-4" />
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $g->nombre }}</p>
                        <p class="text-xs text-slate-500"><x-unidad-badge :unidad="$g->unidad" /> Vence {{ $p->fecha_vencimiento->translatedFormat('D d/m') }} · estimado {{ money($p->monto_estimado, $g->moneda) }}</p>
                    </div>
                    @if ($p->estaPagado())
                        <div class="text-right text-sm">
                            <p class="font-semibold text-emerald-700">Pagado {{ money(abs($p->movimiento?->monto ?? 0), $p->movimiento?->moneda) }}</p>
                            <p class="text-xs text-slate-500">{{ $p->movimiento?->fecha->format('d/m') }} · {{ $p->movimiento?->cuenta?->nombre }}</p>
                        </div>
                        @if ($p->movimiento)
                            <form method="POST" action="{{ route('movimientos.destroy', $p->movimiento->grupo_id) }}" data-confirm="¿Deshacer el pago de {{ $g->nombre }}?">
                                @csrf @method('DELETE')<input type="hidden" name="volver" value="{{ url()->full() }}">
                                <button class="btn btn-light btn-sm">Deshacer</button>
                            </form>
                        @endif
                    @endif
                </div>
                @unless ($p->estaPagado())
                    <form method="POST" action="{{ route('vencimientos.pagar', $p) }}" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-[1fr_2fr_1fr_auto]">
                        @csrf
                        <input name="monto" inputmode="decimal" class="input" value="{{ num($p->monto_estimado) }}" aria-label="Monto">
                        <x-select-cuenta :cuentas="$cuentas" :selected="$g->cuenta_id" class="col-span-2 sm:col-span-1" />
                        <input type="date" name="fecha" class="input" value="{{ now()->toDateString() }}" aria-label="Fecha">
                        <button class="btn btn-success">✓ Pagado</button>
                    </form>
                @endunless
            </div>
        @empty
            <div class="card card-pad text-center text-sm text-slate-500">
                No hay gastos fijos cargados. <a href="{{ route('config.gastos-fijos.index') }}" class="link">Crear la plantilla</a>.
            </div>
        @endforelse
    </div>
</x-layouts.app>
