<x-layouts.app titulo="Usuarios">
    <x-page-header titulo="Usuarios" subtitulo="El rol «lector de unidad» solo ve la contabilidad de su unidad (ej. el compañero en PampaFlow)">
        <a href="{{ route('config.index') }}" class="btn btn-light btn-sm">← Configuración</a>
    </x-page-header>
    <div class="card mb-4 overflow-x-auto">
        <table class="tabla">
            <thead class="bg-slate-50"><tr><th>Nombre</th><th>Email</th><th>Rol</th><th>Unidad</th><th></th></tr></thead>
            <tbody>
                @foreach ($usuarios as $usr)
                    <tr>
                        <td>{{ $usr->name }}</td><td>{{ $usr->email }}</td>
                        <td class="text-xs">{{ $usr->rol->label() }}</td>
                        <td><x-unidad-badge :unidad="$usr->unidad" /></td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('config.usuarios.edit', $usr) }}" class="link text-xs">Editar</a>
                            @unless ($usr->is(auth()->user()))
                                <form method="POST" action="{{ route('config.usuarios.destroy', $usr) }}" class="inline" data-confirm="¿Eliminar a {{ $usr->name }}?">@csrf @method('DELETE')<button class="ml-2 text-xs text-rose-600 hover:underline">Eliminar</button></form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card card-pad"><h2 class="mb-3 font-semibold">Nuevo usuario</h2>@include('config._usuario-form', ['usuario' => null, 'action' => route('config.usuarios.store'), 'method' => 'POST'])</div>
</x-layouts.app>
