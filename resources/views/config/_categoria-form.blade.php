<form method="POST" action="{{ $action }}" class="grid grid-cols-2 gap-3 md:grid-cols-4">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div><label class="label">Unidad</label>
        <select name="unidad_id" class="input">@foreach ($unidades as $u)<option value="{{ $u->id }}" @selected(old('unidad_id', $categoria?->unidad_id ?? $unidadFiltro ?? null) == $u->id)>{{ $u->nombre }}</option>@endforeach</select></div>
    <div><label class="label">Tipo de movimiento</label>
        <select name="tipo_movimiento" class="input">@foreach ($tipos as $t)<option value="{{ $t->value }}" @selected(old('tipo_movimiento', $categoria?->tipo_movimiento?->value ?? 'gasto_variable') === $t->value)>{{ $t->label() }}</option>@endforeach</select></div>
    <div><label class="label">Nombre del rubro</label><input name="nombre" class="input" required value="{{ $categoria ? old('nombre', $categoria->nombre) : '' }}"></div>
    <div class="flex items-end gap-3">
        <label class="flex items-center gap-2 pb-2 text-sm"><input type="checkbox" name="activa" value="1" @checked(old('activa', $categoria?->activa ?? true)) class="rounded"> Activa</label>
        <button class="btn btn-primary flex-1">{{ $categoria ? 'Guardar' : 'Agregar' }}</button>
    </div>
</form>
