<x-layouts.app titulo="Plan de cuentas">
    <x-page-header titulo="Plan de cuentas" subtitulo="Rubros por unidad: alimentan el estado de resultados mensual de cada negocio">
        <a href="{{ route('config.index') }}" class="btn btn-light btn-sm">← Configuración</a>
    </x-page-header>
    <div class="card card-pad mb-4"><h2 class="mb-3 font-semibold">Nuevo rubro</h2>@include('config._categoria-form', ['categoria' => null, 'action' => route('config.categorias.store'), 'method' => 'POST'])</div>
    <div class="mb-3 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('config.categorias.index') }}" @class(['chip', 'bg-indigo-600! text-white!' => ! $unidadFiltro])>Todas</a>
        @foreach ($unidades as $u)
            <a href="{{ route('config.categorias.index', ['unidad_id' => $u->id]) }}" @class(['chip', 'bg-indigo-600! text-white!' => $unidadFiltro == $u->id])>{{ $u->nombre }}</a>
        @endforeach
    </div>
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($categorias as $unidadId => $cats)
            <div class="card">
                <h2 class="p-4 pb-1"><x-unidad-badge :unidad="$cats->first()->unidad" /></h2>
                @foreach ($cats->groupBy(fn ($c) => $c->tipo_movimiento->label()) as $tipo => $grupo)
                    <p class="px-4 pt-2 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $tipo }}</p>
                    <ul class="px-4 pb-2 text-sm">
                        @foreach ($grupo as $c)
                            <li class="flex items-center justify-between py-1 @unless($c->activa) opacity-50 @endunless">
                                <span>{{ $c->nombre }}</span>
                                <span class="flex gap-3">
                                    <a href="{{ route('config.categorias.edit', $c) }}" class="link text-xs">Editar</a>
                                    <form method="POST" action="{{ route('config.categorias.destroy', $c) }}" data-confirm="¿Eliminar el rubro {{ $c->nombre }}?">@csrf @method('DELETE')<button class="text-xs text-rose-600 hover:underline">Eliminar</button></form>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        @endforeach
    </div>
</x-layouts.app>
