<form method="POST" action="{{ $action }}" class="grid grid-cols-2 gap-3 md:grid-cols-5">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div class="col-span-2"><label class="label">Nombre</label><input name="nombre" class="input" required value="{{ old('nombre', $unidad?->nombre) }}"></div>
    <div><label class="label">Color</label>
        <select name="color" class="input">@foreach (['slate', 'amber', 'emerald', 'sky', 'violet', 'rose', 'teal', 'orange', 'indigo'] as $col)<option @selected(old('color', $unidad?->color ?? 'slate') === $col)>{{ $col }}</option>@endforeach</select></div>
    <div><label class="label">Orden</label><input name="orden" type="number" min="0" class="input" value="{{ old('orden', $unidad?->orden ?? 0) }}"></div>
    <div class="flex flex-col justify-end gap-1 text-sm">
        <label class="flex items-center gap-2"><input type="checkbox" name="es_empresa" value="1" @checked(old('es_empresa', $unidad?->es_empresa)) class="rounded"> Empresa</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="activa" value="1" @checked(old('activa', $unidad?->activa ?? true)) class="rounded"> Activa</label>
    </div>
    <div class="col-span-2 md:col-span-5"><button class="btn btn-primary">{{ $unidad ? 'Guardar' : 'Crear unidad' }}</button></div>
</form>
