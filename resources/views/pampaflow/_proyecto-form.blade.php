<form method="POST" action="{{ $action }}" class="mt-3 grid grid-cols-2 gap-3">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div><label class="label">Cliente</label><input name="cliente" class="input" required value="{{ old('cliente', $proyecto?->cliente) }}"></div>
    <div><label class="label">Proyecto</label><input name="proyecto" class="input" required value="{{ old('proyecto', $proyecto?->proyecto) }}"></div>
    <div><label class="label">Moneda</label>
        <select name="moneda" class="input">@foreach (['ARS', 'USD'] as $m)<option @selected(old('moneda', $proyecto?->moneda?->value) === $m)>{{ $m }}</option>@endforeach</select></div>
    <div><label class="label">Monto total</label><input name="monto_total" inputmode="decimal" class="input" required value="{{ old('monto_total', $proyecto ? num($proyecto->monto_total) : '') }}"></div>
    <div><label class="label">Estado</label>
        <select name="estado" class="input">@foreach (['activo', 'finalizado'] as $e)<option @selected(old('estado', $proyecto?->estado ?? 'activo') === $e)>{{ $e }}</option>@endforeach</select></div>
    <div class="col-span-2"><button class="btn btn-primary">{{ $proyecto ? 'Guardar' : 'Agregar proyecto' }}</button></div>
</form>
