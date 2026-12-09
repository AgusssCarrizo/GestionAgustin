<x-layouts.app titulo="Editar cuenta">
    <x-page-header :titulo="'Editar cuenta · '.$cuenta->nombre">
        <a href="{{ route('config.cuentas.index') }}" class="btn btn-light btn-sm">← Volver</a>
    </x-page-header>
    <div class="card card-pad">
        @include('config._cuenta-form', ['action' => route('config.cuentas.update', $cuenta), 'method' => 'PUT'])
    </div>
    <form method="POST" action="{{ route('config.cuentas.destroy', $cuenta) }}" class="mt-4" data-confirm="¿Eliminar la cuenta?">
        @csrf @method('DELETE')
        <button class="btn btn-light btn-sm text-rose-600">Eliminar (solo si no tiene movimientos)</button>
    </form>
</x-layouts.app>
