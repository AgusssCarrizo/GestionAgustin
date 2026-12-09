<x-layouts.app titulo="Libro mayor">
    <x-page-header titulo="Libro mayor" subtitulo="Todas las operaciones del sistema, agrupadas por asiento (grupo_id)">
        @unless (isset($filtros['grupo']))
            <x-periodo-nav :periodo="$periodo" ruta="movimientos.index" :params="collect($filtros)->except('periodo')->all()" />
        @endunless
        <a href="{{ route('carga.create') }}" class="btn btn-primary btn-sm">＋ Cargar</a>
    </x-page-header>

    <form method="GET" class="card card-pad mb-4 grid grid-cols-2 gap-3 md:grid-cols-6">
        <input type="hidden" name="periodo" value="{{ $periodo }}">
        <select name="unidad_id" class="input"><option value="">Todas las unidades</option>
            @foreach ($unidades as $u)<option value="{{ $u->id }}" @selected(($filtros['unidad_id'] ?? null) == $u->id)>{{ $u->nombre }}</option>@endforeach
        </select>
        <select name="cuenta_id" class="input"><option value="">Todas las cuentas</option>
            @foreach ($cuentas as $c)<option value="{{ $c->id }}" @selected(($filtros['cuenta_id'] ?? null) == $c->id)>{{ $c->nombre }}</option>@endforeach
        </select>
        <select name="tipo" class="input"><option value="">Todos los tipos</option>
            @foreach (\App\Enums\TipoMovimiento::cases() as $t)<option value="{{ $t->value }}" @selected(($filtros['tipo'] ?? null) === $t->value)>{{ $t->label() }}</option>@endforeach
        </select>
        <select name="categoria_id" class="input"><option value="">Todos los rubros</option>
            @foreach ($categorias->groupBy(fn ($c) => $c->unidad->nombre) as $un => $cats)
                <optgroup label="{{ $un }}">@foreach ($cats as $c)<option value="{{ $c->id }}" @selected(($filtros['categoria_id'] ?? null) == $c->id)>{{ $c->nombre }} ({{ $c->tipo_movimiento->corto() }})</option>@endforeach</optgroup>
            @endforeach
        </select>
        <input name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Buscar en nota" class="input">
        <div class="flex gap-2"><button class="btn btn-primary flex-1">Filtrar</button><a href="{{ route('movimientos.index') }}" class="btn btn-light">✕</a></div>
    </form>

    @if (isset($filtros['grupo']))
        <p class="mb-3 text-sm text-slate-600">Mostrando el asiento <code class="rounded bg-slate-200 px-1 text-xs">{{ $filtros['grupo'] }}</code> · <a class="link" href="{{ route('movimientos.index') }}">ver todos</a></p>
    @endif

    <div class="mb-3 flex flex-wrap gap-4 text-sm text-slate-600">
        <span>{{ $movimientos->total() }} líneas</span>
        <span>Neto: <strong class="{{ color_signo($totales->ars) }}">{{ money($totales->ars ?? 0, 'ARS', 0) }}</strong></span>
        <span>≈ <strong>{{ money($totales->usd ?? 0, 'USD', 0) }}</strong></span>
    </div>

    <div class="card overflow-hidden">
        {{-- Móvil: tarjetas --}}
        <ul class="divide-y divide-slate-100 md:hidden">
            @forelse ($movimientos as $m)
                <li class="px-4 py-3 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-medium">{{ $m->categoria?->nombre ?? $m->tipo->label() }}</p>
                            <p class="text-xs text-slate-500">{{ $m->fecha->format('d/m/Y') }} · {{ $m->cuenta->nombre }} · {{ $m->tipo->corto() }}</p>
                            <p class="mt-1"><x-unidad-badge :unidad="$m->unidad" /> <span class="text-xs text-slate-500">{{ $m->nota }}</span></p>
                        </div>
                        <div class="text-right">
                            <p class="num font-semibold {{ color_signo($m->monto) }}">{{ money($m->monto, $m->moneda) }}</p>
                            <a href="{{ route('movimientos.edit', $m->grupo_id) }}" class="link text-xs">Asiento</a>
                        </div>
                    </div>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-slate-400">Sin movimientos para estos filtros.</li>
            @endforelse
        </ul>
        {{-- Escritorio: tabla --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="tabla">
                <thead class="bg-slate-50"><tr><th>Fecha</th><th>Tipo</th><th>Unidad</th><th>Rubro</th><th>Cuenta</th><th>Nota</th><th class="num">Monto</th><th class="num">USD eq.</th><th></th></tr></thead>
                <tbody>
                    @php $grupoPrevio = null; @endphp
                    @forelse ($movimientos as $m)
                        <tr @class(['bg-slate-50/60' => $m->grupo_id === $grupoPrevio])>
                            <td class="whitespace-nowrap">{{ $m->fecha->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $m->tipo->label() }} @if($m->es_facturado)<span class="badge bg-sky-100 text-sky-800">F</span>@endif</td>
                            <td><x-unidad-badge :unidad="$m->unidad" /></td>
                            <td>{{ $m->categoria?->nombre }}</td>
                            <td class="whitespace-nowrap">{{ $m->cuenta->nombre }}</td>
                            <td class="max-w-64 truncate text-xs text-slate-500" title="{{ $m->nota }}">{{ $m->nota }}</td>
                            <td class="num font-medium {{ color_signo($m->monto) }}">{{ money($m->monto, $m->moneda) }}</td>
                            <td class="num text-xs text-slate-500">{{ money($m->monto_usd_eq, 'USD') }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if ($m->grupo_id !== $grupoPrevio)<a href="{{ route('movimientos.edit', $m->grupo_id) }}" class="link text-xs">Asiento</a>@endif
                            </td>
                        </tr>
                        @php $grupoPrevio = $m->grupo_id; @endphp
                    @empty
                        <tr><td colspan="9" class="py-8 text-center text-slate-400">Sin movimientos para estos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $movimientos->links() }}</div>
</x-layouts.app>
