@props(['name' => 'cuenta_id', 'cuentas', 'selected' => null, 'vacia' => null, 'moneda' => null, 'conSaldo' => true, 'autoUnidad' => false])
<select name="{{ $name }}" {{ $attributes->merge(['class' => 'input']) }} @if($autoUnidad) data-auto-unidad @endif>
    @if ($vacia !== null)<option value="">{{ $vacia }}</option>@endif
    @foreach ($cuentas as $c)
        @continue($moneda && $c->moneda->value !== $moneda)
        <option value="{{ $c->id }}" data-moneda="{{ $c->moneda->value }}" data-unidad="{{ $c->unidad_id }}" @selected((string) old($name, $selected) === (string) $c->id)>
            {{ $c->nombre }} · {{ $c->moneda->value }}@if($conSaldo && array_key_exists('movimientos_sum', $c->getAttributes())) ({{ money($c->saldo, $c->moneda, 0) }})@endif
        </option>
    @endforeach
</select>
