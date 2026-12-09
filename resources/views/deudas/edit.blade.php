<x-layouts.app titulo="Editar deuda">
    <x-page-header :titulo="'Editar deuda · '.$deuda->acreedor" subtitulo="El saldo pendiente y las cuotas pagas se recalculan desde los pagos registrados.">
        <a href="{{ route('deudas.index') }}" class="btn btn-light btn-sm">← Volver</a>
    </x-page-header>
    <div class="card card-pad">
        @include('deudas._form', ['action' => route('deudas.update', $deuda), 'method' => 'PUT'])
    </div>
    <form method="POST" action="{{ route('deudas.destroy', $deuda) }}" class="mt-4" data-confirm="¿Eliminar la deuda?">
        @csrf @method('DELETE')
        <button class="btn btn-light btn-sm text-rose-600">Eliminar deuda</button>
    </form>
</x-layouts.app>
