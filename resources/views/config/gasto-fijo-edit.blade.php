<x-layouts.app titulo="Editar gasto fijo">
    <x-page-header :titulo="'Editar gasto fijo · '.$gasto->nombre" subtitulo="Los vencimientos pendientes se actualizan con el nuevo monto estimado.">
        <a href="{{ route('config.gastos-fijos.index') }}" class="btn btn-light btn-sm">← Volver</a>
    </x-page-header>
    <div class="card card-pad">@include('config._gasto-fijo-form', ['action' => route('config.gastos-fijos.update', $gasto), 'method' => 'PUT'])</div>
</x-layouts.app>
