<x-layouts.app titulo="Editar rubro">
    <x-page-header :titulo="'Editar rubro · '.$categoria->nombre">
        <a href="{{ route('config.categorias.index') }}" class="btn btn-light btn-sm">← Volver</a>
    </x-page-header>
    <div class="card card-pad">@include('config._categoria-form', ['action' => route('config.categorias.update', $categoria), 'method' => 'PUT', 'unidadFiltro' => null])</div>
</x-layouts.app>
