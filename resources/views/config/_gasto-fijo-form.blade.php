@php $catsJson = $categorias->map(fn ($c) => ['id' => $c->id, 'unidad_id' => $c->unidad_id, 'nombre' => $c->nombre, 'tipo_movimiento' => $c->tipo_movimiento->value])->values()->toJson(); @endphp
<form method="POST" action="{{ $action }}" class="grid grid-cols-2 gap-3 md:grid-cols-4">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div class="col-span-2"><label class="label">Nombre</label><input name="nombre" class="input" required value="{{ old('nombre', $gasto?->nombre) }}" placeholder="Ej: Alquiler local"></div>
    <div><label class="label">Unidad</label>
        <select name="unidad_id" class="input">@foreach ($unidades as $u)<option value="{{ $u->id }}" @selected(old('unidad_id', $gasto?->unidad_id) == $u->id)>{{ $u->nombre }}</option>@endforeach</select></div>
    <div><label class="label">Rubro</label><select name="categoria_id" class="input" data-categorias="{{ $catsJson }}" data-tipo="gasto_fijo" data-selected="{{ old('categoria_id', $gasto?->categoria_id) }}"></select></div>
    <div><label class="label">Monto estimado</label><input name="monto_estimado" inputmode="decimal" class="input" required value="{{ old('monto_estimado', $gasto ? num($gasto->monto_estimado) : '') }}"></div>
    <div><label class="label">Moneda</label>
        <select name="moneda" class="input">@foreach ($monedas as $m)<option value="{{ $m->value }}" @selected(old('moneda', $gasto?->moneda?->value) === $m->value)>{{ $m->value }}</option>@endforeach</select></div>
    <div><label class="label">Día de vencimiento</label><input name="dia_vencimiento" type="number" min="1" max="31" class="input" required value="{{ old('dia_vencimiento', $gasto?->dia_vencimiento ?? 10) }}"></div>
    <div><label class="label">Cuenta habitual de pago</label><x-select-cuenta :cuentas="$cuentas" :selected="$gasto?->cuenta_id" vacia="—" :con-saldo="false" /></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="activo" value="1" @checked(old('activo', $gasto?->activo ?? true)) class="rounded"> Activo</label>
    <div class="col-span-2 md:col-span-4"><button class="btn btn-primary">{{ $gasto ? 'Guardar' : 'Agregar gasto fijo' }}</button>
        <span class="ml-2 text-xs text-slate-500">Si la cuenta es de otra unidad (ej. Banco Campo paga el alquiler del local), al pagar se registra la transferencia interna.</span></div>
</form>
