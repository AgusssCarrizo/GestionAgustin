<x-layouts.app titulo="Editar socio">
    <x-page-header :titulo="'Editar socio · '.$socio->nombre">
        <a href="{{ route('pampaflow.index') }}" class="btn btn-light btn-sm">← Volver</a>
    </x-page-header>
    <div class="card card-pad max-w-xl">
        <p class="text-sm text-slate-500">Saldo pendiente de pago: <strong>{{ money($socio->saldo_pendiente_pago, $socio->moneda) }}</strong></p>
        @include('pampaflow._socio-form', ['action' => route('pampaflow.socios.update', $socio), 'method' => 'PUT'])
    </div>
</x-layouts.app>
