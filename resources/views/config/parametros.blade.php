<x-layouts.app titulo="Parámetros">
    <x-page-header titulo="Parámetros" subtitulo="Valores de referencia que usan la cascada de cierre, la meta y las conversiones">
        <a href="{{ route('config.index') }}" class="btn btn-light btn-sm">← Configuración</a>
    </x-page-header>
    <form method="POST" action="{{ route('config.parametros.update') }}" class="card card-pad max-w-2xl space-y-4">
        @csrf @method('PUT')
        @foreach ([
            'tc_referencia' => 'TC de referencia (ARS por USD)',
            'meta_terreno_usd' => 'Meta del terreno (USD)',
            'reserva_kangoo_mensual' => 'Reserva mensual Kangoo (ARS)',
            'fondo_emergencia_meses' => 'Fondo de emergencia (meses de gastos fijos)',
            'tasa_deuda_cara' => 'Deuda cara desde TNA (%)',
            'anio_fase_terreno' => 'Año de la fase terreno',
        ] as $clave => $label)
            <div>
                <label class="label" for="{{ $clave }}">{{ $label }}</label>
                <input id="{{ $clave }}" name="{{ $clave }}" inputmode="decimal" class="input" value="{{ old($clave, $clave === 'anio_fase_terreno' ? ($p[$clave] ?? '') : num($p[$clave] ?? 0, 2)) }}">
                @if (! empty($desc[$clave]))<p class="mt-1 text-xs text-slate-500">{{ $desc[$clave] }}</p>@endif
            </div>
        @endforeach
        <button class="btn btn-primary">Guardar parámetros</button>
    </form>
</x-layouts.app>
