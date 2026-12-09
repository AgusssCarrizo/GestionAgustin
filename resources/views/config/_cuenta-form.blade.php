<form method="POST" action="{{ $action }}" class="grid grid-cols-2 gap-3 md:grid-cols-4">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div class="col-span-2"><label class="label">Nombre</label><input name="nombre" class="input" required value="{{ old('nombre', $cuenta?->nombre) }}"></div>
    <div><label class="label">Moneda</label>
        <select name="moneda" class="input">@foreach ($monedas as $m)<option value="{{ $m->value }}" @selected(old('moneda', $cuenta?->moneda?->value) === $m->value)>{{ $m->value }}</option>@endforeach</select></div>
    <div><label class="label">Saldo inicial</label><input name="saldo_inicial" inputmode="decimal" class="input" value="{{ old('saldo_inicial', $cuenta ? num($cuenta->saldo_inicial) : '0') }}"></div>
    <div><label class="label">Unidad dueña</label>
        <select name="unidad_id" class="input"><option value="">Compartida</option>@foreach ($unidades as $u)<option value="{{ $u->id }}" @selected(old('unidad_id', $cuenta?->unidad_id) == $u->id)>{{ $u->nombre }}</option>@endforeach</select></div>
    <div><label class="label">Rol</label>
        <select name="rol" class="input">@foreach ($roles as $r)<option value="{{ $r->value }}" @selected(old('rol', $cuenta?->rol?->value ?? 'operativa') === $r->value)>{{ $r->label() }}</option>@endforeach</select></div>
    <div><label class="label">Orden</label><input name="orden" type="number" min="0" class="input" value="{{ old('orden', $cuenta?->orden ?? 0) }}"></div>
    <div class="flex flex-col justify-end gap-1 text-sm">
        <label class="flex items-center gap-2"><input type="checkbox" name="activa" value="1" @checked(old('activa', $cuenta?->activa ?? true)) class="rounded"> Activa</label>
    </div>
    <label class="col-span-2 flex items-center gap-2 text-sm"><input type="checkbox" name="computa_excedente" value="1" @checked(old('computa_excedente', $cuenta?->computa_excedente)) class="rounded"> Computa en el excedente dolarizable personal</label>
    <label class="col-span-2 flex items-center gap-2 text-sm"><input type="checkbox" name="computa_meta" value="1" @checked(old('computa_meta', $cuenta?->computa_meta)) class="rounded"> Suma a la meta del terreno (Caja USD)</label>
    <div class="col-span-2 md:col-span-4"><button class="btn btn-primary">{{ $cuenta ? 'Guardar' : 'Crear cuenta' }}</button></div>
</form>
