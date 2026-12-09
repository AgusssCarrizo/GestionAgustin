<x-layouts.app titulo="Asiento">
    <x-page-header titulo="Asiento" subtitulo="Todas las líneas generadas por la misma operación (grupo_id)">
        <a href="{{ url()->previous() }}" class="btn btn-light btn-sm">← Volver</a>
    </x-page-header>

    <div class="card mb-4 overflow-x-auto">
        <table class="tabla">
            <thead class="bg-slate-50"><tr><th>Fecha</th><th>Tipo</th><th>Unidad</th><th>Rubro</th><th>Cuenta</th><th>Nota</th><th class="num">Monto</th><th class="num">TC</th></tr></thead>
            <tbody>
                @foreach ($movs as $m)
                    <tr>
                        <td>{{ $m->fecha->format('d/m/Y') }}</td>
                        <td class="text-xs">{{ $m->tipo->label() }}</td>
                        <td><x-unidad-badge :unidad="$m->unidad" /></td>
                        <td>{{ $m->categoria?->nombre }}</td>
                        <td>{{ $m->cuenta->nombre }}</td>
                        <td class="text-xs text-slate-500">{{ $m->nota }}</td>
                        <td class="num font-medium {{ color_signo($m->monto) }}">{{ money($m->monto, $m->moneda) }}</td>
                        <td class="num text-xs">{{ num($m->tc_referencia) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="px-4 py-2 text-xs text-slate-500">Grupo {{ $grupo }} · cargado {{ $movs->first()->created_at?->format('d/m/Y H:i') }}</p>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        @if ($editable && $principal)
            @php $catsJson = $categorias->map(fn ($c) => ['id' => $c->id, 'unidad_id' => $c->unidad_id, 'nombre' => $c->nombre, 'tipo_movimiento' => $c->tipo_movimiento->value])->values()->toJson(); @endphp
            <form method="POST" action="{{ route('movimientos.update', $grupo) }}" class="card card-pad space-y-4 lg:col-span-2">
                @csrf @method('PUT')
                <h2 class="font-semibold">Editar movimiento</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label">Monto</label><input name="monto" inputmode="decimal" class="input input-lg" value="{{ old('monto', num(abs($principal->monto))) }}"></div>
                    <div><label class="label">Fecha</label><input type="date" name="fecha" class="input" value="{{ old('fecha', $principal->fecha->toDateString()) }}"></div>
                    <div><label class="label">Tipo</label>
                        <select name="tipo" class="input">@foreach ($tipos as $t)<option value="{{ $t->value }}" @selected(old('tipo', $principal->tipo->value) === $t->value)>{{ $t->label() }}</option>@endforeach</select></div>
                    <div><label class="label">Unidad</label>
                        <select name="unidad_id" class="input">@foreach ($unidades as $u)<option value="{{ $u->id }}" @selected(old('unidad_id', $principal->unidad_id) == $u->id)>{{ $u->nombre }}</option>@endforeach</select></div>
                    <div><label class="label">Rubro</label><select name="categoria_id" class="input" data-categorias="{{ $catsJson }}" data-selected="{{ old('categoria_id', $principal->categoria_id) }}"></select></div>
                    <div><label class="label">Cuenta</label><x-select-cuenta :cuentas="$cuentas" :selected="$principal->cuenta_id" :con-saldo="false" /></div>
                    <div class="sm:col-span-2"><label class="label">Nota</label><input name="nota" class="input" value="{{ old('nota', $principal->nota) }}"></div>
                    <div><label class="label">TC de referencia</label><input name="tc" inputmode="decimal" class="input" value="{{ old('tc', num($principal->tc_referencia, 4)) }}"></div>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="es_facturado" value="1" @checked(old('es_facturado', $principal->es_facturado)) class="rounded"> Facturado</label>
                </div>
                <button class="btn btn-primary">Guardar cambios</button>
            </form>
        @else
            <div class="card card-pad text-sm text-slate-600 lg:col-span-2">
                Esta es una operación compuesta (vencimiento, deuda, cobro, cambio, transferencia o inversión).
                Para corregirla, anulala completa y volvé a cargarla: al anular se revierten también sus efectos
                (vencimiento vuelve a pendiente, saldo de deuda, cuenta corriente del socio, proyecto y tenencias).
            </div>
        @endif

        <form method="POST" action="{{ route('movimientos.destroy', $grupo) }}" class="card card-pad space-y-3" data-confirm="¿Anular la operación completa? Se eliminarán {{ $movs->count() }} líneas.">
            @csrf @method('DELETE')
            <h2 class="font-semibold text-rose-700">Anular operación</h2>
            <p class="text-sm text-slate-600">Elimina las {{ $movs->count() }} líneas del asiento y revierte sus efectos.</p>
            <button class="btn btn-danger w-full">Anular</button>
        </form>
    </div>
</x-layouts.app>
