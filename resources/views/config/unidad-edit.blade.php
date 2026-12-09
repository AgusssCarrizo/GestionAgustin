<x-layouts.app titulo="Editar unidad">
    <x-page-header :titulo="'Editar unidad · '.$unidad->nombre" subtitulo="El identificador interno (slug) no cambia.">
        <a href="{{ route('config.unidades.index') }}" class="btn btn-light btn-sm">← Volver</a>
    </x-page-header>
    <div class="card card-pad">@include('config._unidad-form', ['action' => route('config.unidades.update', $unidad), 'method' => 'PUT'])</div>
</x-layouts.app>
