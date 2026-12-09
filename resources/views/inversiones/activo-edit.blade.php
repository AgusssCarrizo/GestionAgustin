<x-layouts.app titulo="Editar activo">
    <x-page-header :titulo="'Editar activo · '.$activo->ticker" subtitulo="Cantidad y precio promedio se calculan desde las operaciones.">
        <a href="{{ route('inversiones.index') }}" class="btn btn-light btn-sm">← Volver</a>
    </x-page-header>
    <div class="card card-pad max-w-2xl">
        @include('inversiones._activo-form', ['action' => route('inversiones.activos.update', $activo), 'method' => 'PUT'])
    </div>
    <form method="POST" action="{{ route('inversiones.activos.destroy', $activo) }}" class="mt-4" data-confirm="¿Eliminar el activo?">
        @csrf @method('DELETE')
        <button class="btn btn-light btn-sm text-rose-600">Eliminar activo</button>
    </form>
</x-layouts.app>
