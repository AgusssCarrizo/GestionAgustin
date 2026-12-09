<x-layouts.app titulo="Editar proyecto">
    <x-page-header :titulo="'Proyecto · '.$proyecto->proyecto" :subtitulo="$proyecto->cliente">
        <a href="{{ route('pampaflow.index') }}" class="btn btn-light btn-sm">← Volver</a>
    </x-page-header>
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card card-pad">
            @include('pampaflow._proyecto-form', ['action' => route('pampaflow.proyectos.update', $proyecto), 'method' => 'PUT'])
        </div>
        <div class="card">
            <h2 class="p-4 pb-2 font-semibold">Cobros</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($proyecto->movimientos->where('tipo', \App\Enums\TipoMovimiento::Ingreso) as $m)
                    <li class="flex justify-between px-4 py-2"><span>{{ $m->fecha->format('d/m/Y') }} · {{ $m->cuenta->nombre }}</span><a href="{{ route('movimientos.edit', $m->grupo_id) }}" class="num link">{{ money($m->monto, $m->moneda) }}</a></li>
                @empty
                    <li class="px-4 py-6 text-center text-slate-400">Sin cobros.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <form method="POST" action="{{ route('pampaflow.proyectos.destroy', $proyecto) }}" class="mt-4" data-confirm="¿Eliminar el proyecto?">
        @csrf @method('DELETE')
        <button class="btn btn-light btn-sm text-rose-600">Eliminar proyecto</button>
    </form>
</x-layouts.app>
