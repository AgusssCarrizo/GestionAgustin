<form method="POST" action="{{ $action }}" class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div class="col-span-2"><label class="label">Acreedor</label><input name="acreedor" class="input" required value="{{ old('acreedor', $deuda?->acreedor) }}"></div>
    <div><label class="label">Unidad</label>
        <select name="unidad_id" class="input">@foreach ($unidades as $u)<option value="{{ $u->id }}" @selected(old('unidad_id', $deuda?->unidad_id ?? $unidades->firstWhere('slug', 'personal')?->id) == $u->id)>{{ $u->nombre }}</option>@endforeach</select></div>
    <div><label class="label">Moneda</label>
        <select name="moneda" class="input">@foreach (['ARS', 'USD'] as $m)<option @selected(old('moneda', $deuda?->moneda?->value) === $m)>{{ $m }}</option>@endforeach</select></div>
    <div><label class="label">Capital inicial</label><input name="capital_inicial" inputmode="decimal" class="input" required value="{{ old('capital_inicial', $deuda ? num($deuda->capital_inicial) : '') }}"></div>
    <div><label class="label">Cuotas totales</label><input name="cuotas_totales" type="number" min="1" class="input" required value="{{ old('cuotas_totales', $deuda?->cuotas_totales ?? 1) }}"></div>
    <div><label class="label">Día de vencimiento</label><input name="dia_vencimiento" type="number" min="1" max="31" class="input" value="{{ old('dia_vencimiento', $deuda?->dia_vencimiento) }}"></div>
    <div><label class="label">TNA % (opcional)</label><input name="tasa_anual" inputmode="decimal" class="input" value="{{ old('tasa_anual', $deuda?->tasa_anual !== null ? num($deuda?->tasa_anual) : '') }}"></div>
    <div class="col-span-2"><label class="label">Cuenta habitual de pago</label><x-select-cuenta :cuentas="$cuentas" :selected="$deuda?->cuenta_id" vacia="—" :con-saldo="false" /></div>
    <div class="col-span-2"><label class="label">Nota</label><input name="nota" class="input" value="{{ old('nota', $deuda?->nota) }}"></div>
    <div class="col-span-2 md:col-span-4"><button class="btn btn-primary">{{ $deuda ? 'Guardar' : 'Agregar deuda' }}</button></div>
</form>
