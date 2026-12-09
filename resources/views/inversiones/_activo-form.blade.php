<form method="POST" action="{{ $action }}" class="mt-3 grid grid-cols-2 gap-3">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <div><label class="label">Ticker</label><input name="ticker" class="input uppercase" required value="{{ old('ticker', $activo?->ticker) }}"></div>
    <div><label class="label">Nombre</label><input name="nombre" class="input" required value="{{ old('nombre', $activo?->nombre) }}"></div>
    <div class="col-span-2"><label class="label">Balde</label>
        <select name="balde" class="input">@foreach (\App\Enums\Balde::cases() as $b)<option value="{{ $b->value }}" @selected(old('balde', $activo?->balde?->value) === $b->value)>{{ $b->label() }}</option>@endforeach</select></div>
    <div><label class="label">Moneda</label>
        <select name="moneda" class="input">@foreach (['ARS', 'USD'] as $m)<option @selected(old('moneda', $activo?->moneda?->value) === $m)>{{ $m }}</option>@endforeach</select></div>
    <div><label class="label">Plataforma</label><input name="plataforma" class="input" value="{{ old('plataforma', $activo?->plataforma) }}" placeholder="Broker, Mercado Pago…"></div>
    <div><label class="label">Precio de mercado</label><input name="precio_mercado" inputmode="decimal" class="input" value="{{ old('precio_mercado', $activo ? num($activo->precio_mercado, 4) : '') }}"></div>
    @if ($activo)
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" value="1" @checked(old('activo', $activo->activo)) class="rounded"> Activo (visible en cartera)</label>
    @endif
    <div class="col-span-2"><button class="btn btn-primary">{{ $activo ? 'Guardar' : 'Agregar activo' }}</button></div>
</form>
