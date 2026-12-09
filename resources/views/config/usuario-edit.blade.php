<x-layouts.app titulo="Editar usuario">
    <x-page-header :titulo="'Editar usuario · '.$usuario->name">
        <a href="{{ route('config.usuarios.index') }}" class="btn btn-light btn-sm">← Volver</a>
    </x-page-header>
    <div class="card card-pad">@include('config._usuario-form', ['action' => route('config.usuarios.update', $usuario), 'method' => 'PUT'])</div>
</x-layouts.app>
