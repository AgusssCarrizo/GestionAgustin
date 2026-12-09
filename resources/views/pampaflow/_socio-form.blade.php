<form method="POST" action="{{ $action }}" class="mt-3 grid grid-cols-2 gap-3">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <input type="hidden" name="unidad_id" value="{{ $socio?->unidad_id ?? \App\Models\UnidadNegocio::idPorSlug('pampaflow') }}">
    <div class="col-span-2"><label class="label">Nombre</label><input name="nombre" class="input" required value="{{ old('nombre', $socio?->nombre) }}"></div>
    <div><label class="label">% por defecto</label><input name="porcentaje_default" inputmode="decimal" class="input" required value="{{ old('porcentaje_default', $socio ? num($socio->porcentaje_default) : '') }}"></div>
    <div><label class="label">Moneda de su cuenta corriente</label>
        <select name="moneda" class="input">@foreach (['ARS', 'USD'] as $m)<option @selected(old('moneda', $socio?->moneda?->value ?? 'ARS') === $m)>{{ $m }}</option>@endforeach</select></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="es_titular" value="1" @checked(old('es_titular', $socio?->es_titular)) class="rounded"> Soy yo (titular: su parte va a mi caja personal)</label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="activo" value="1" @checked(old('activo', $socio?->activo ?? true)) class="rounded"> Activo</label>
    <div class="col-span-2"><button class="btn btn-primary">{{ $socio ? 'Guardar' : 'Agregar socio' }}</button></div>
</form>
