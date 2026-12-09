<x-layouts.app :titulo="$unidad->nombre">
    <x-page-header :titulo="'Contabilidad · '.$unidad->nombre" subtitulo="Estado de resultados y libro mayor de la unidad">
        <x-periodo-nav :periodo="$periodo" ruta="unidades.reporte" :params="['unidad' => $unidad->id]" />
    </x-page-header>

    @if ($cuentas->isNotEmpty())
        <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach ($cuentas as $c)
                <div class="card card-pad"><p class="card-title">{{ $c->nombre }}</p><p class="text-lg font-bold">{{ money($c->saldo, $c->moneda, 0) }}</p></div>
            @endforeach
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="lg:col-span-1">
            @if ($r)
                @include('partials.er-unidad', ['r' => $r, 'abierto' => true])
            @endif

            @if ($socios->isNotEmpty())
                <div class="card card-pad mt-4">
                    <h2 class="font-semibold">Socios</h2>
                    @foreach ($socios as $s)
                        <div class="mt-2 flex justify-between text-sm"><span>{{ $s->nombre }} ({{ num($s->porcentaje_default, 0) }}%)</span>
                            <span class="num">{{ $s->es_titular ? '' : 'pendiente '.money($s->saldo_pendiente_pago, $s->moneda, 0) }}</span></div>
                    @endforeach
                </div>
            @endif
            @if ($proyectos->isNotEmpty())
                <div class="card card-pad mt-4">
                    <h2 class="font-semibold">Proyectos</h2>
                    @foreach ($proyectos as $p)
                        <div class="mt-3 text-sm">
                            <div class="flex justify-between"><span>{{ $p->etiqueta() }}</span><span class="text-xs">{{ $p->estado }}</span></div>
                            <div class="progress mt-1"><div style="width: {{ $p->porcentajeCobrado() }}%"></div></div>
                            <p class="text-xs text-slate-500">{{ money($p->monto_cobrado, $p->moneda, 0) }} / {{ money($p->monto_total, $p->moneda, 0) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card overflow-x-auto lg:col-span-2">
            <h2 class="p-4 pb-2 font-semibold">Movimientos de {{ periodo_label($periodo) }}</h2>
            <table class="tabla">
                <thead class="bg-slate-50"><tr><th>Fecha</th><th>Tipo</th><th>Rubro</th><th>Cuenta</th><th>Nota</th><th class="num">Monto</th></tr></thead>
                <tbody>
                    @forelse ($movimientos as $m)
                        <tr>
                            <td class="whitespace-nowrap">{{ $m->fecha->format('d/m') }}</td>
                            <td class="text-xs">{{ $m->tipo->label() }}</td>
                            <td>{{ $m->categoria?->nombre }}</td>
                            <td class="whitespace-nowrap">{{ $m->cuenta->nombre }}</td>
                            <td class="text-xs text-slate-500">{{ $m->nota }}</td>
                            <td class="num font-medium {{ color_signo($m->monto) }}">{{ money($m->monto, $m->moneda) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-slate-400">Sin movimientos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
