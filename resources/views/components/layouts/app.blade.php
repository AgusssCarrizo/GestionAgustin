@props(['titulo' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <title>{{ isset($titulo) ? $titulo.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen pb-24 lg:pb-0">
@php
    $u = auth()->user();
    $nav = $u->esAdmin() ? [
        ['dashboard', 'Tablero', '▦'],
        ['carga.create', 'Carga rápida', '＋'],
        ['vencimientos.index', 'Vencimientos', '◷'],
        ['deudas.index', 'Deudas 2027', '◔'],
        ['inversiones.index', 'Inversiones 2028', '◆'],
        ['movimientos.index', 'Libro mayor', '≡'],
        ['cierre.index', 'Cierre mensual', '⇣'],
        ['bazar.index', 'Bazar', '◈'],
        ['pampaflow.index', 'PampaFlow', '⌘'],
        ['config.index', 'Configuración', '⚙'],
    ] : [];
    $activo = fn ($r) => request()->routeIs(\Illuminate\Support\Str::before($r, '.').'*');
@endphp

{{-- Barra superior --}}
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
    <div class="mx-auto flex h-14 max-w-7xl items-center gap-3 px-4">
        <a href="{{ $u->esAdmin() ? route('dashboard') : route('unidades.reporte', $u->unidad_id) }}" class="flex items-center gap-2 font-bold text-slate-900">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-indigo-600 text-sm text-white">$</span>
            <span class="hidden sm:inline">{{ config('app.name') }}</span>
        </a>
        <div class="flex-1"></div>
        @if ($u->esAdmin())
            <a href="{{ route('config.parametros.edit') }}" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-200" title="Tipo de cambio de referencia">
                TC {{ money(\App\Models\Parametro::tc(), 'ARS', 0) }}
            </a>
        @endif
        <details class="relative">
            <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg px-2 py-1 text-sm text-slate-700 hover:bg-slate-100">
                <span class="grid h-8 w-8 place-items-center rounded-full bg-slate-200 font-semibold">{{ mb_substr($u->name, 0, 1) }}</span>
                <span class="hidden sm:inline">{{ $u->name }}</span>
            </summary>
            <div class="absolute right-0 mt-2 w-56 rounded-xl bg-white p-1 shadow-lg ring-1 ring-slate-200">
                @foreach ($nav as [$r, $t, $i])
                    <a href="{{ route($r) }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-100 lg:hidden">{{ $i }} {{ $t }}</a>
                @endforeach
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="w-full rounded-lg px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50">Cerrar sesión</button>
                </form>
            </div>
        </details>
    </div>
</header>

<div class="mx-auto flex max-w-7xl gap-6 px-4 lg:px-4">
    {{-- Menú lateral (escritorio) --}}
    @if ($nav)
        <nav class="sticky top-14 hidden h-[calc(100vh-3.5rem)] w-56 shrink-0 overflow-y-auto py-6 lg:block">
            @foreach ($nav as [$r, $t, $i])
                <a href="{{ route($r) }}" @class([
                    'mb-1 flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium',
                    'bg-indigo-600 text-white' => $activo($r),
                    'text-slate-600 hover:bg-white' => ! $activo($r),
                ])><span class="w-4 text-center">{{ $i }}</span>{{ $t }}</a>
            @endforeach
        </nav>
    @endif

    <main class="min-w-0 flex-1 py-5 lg:py-6">
        @if (session('ok'))
            <div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">
                <span class="font-semibold">✓</span><span class="flex-1">{{ session('ok') }}</span>
                @if (session('grupo'))
                    <a class="link text-xs" href="{{ route('movimientos.index', ['grupo' => session('grupo')]) }}">Ver asiento</a>
                    <form method="POST" action="{{ route('movimientos.destroy', session('grupo')) }}" data-confirm="¿Deshacer esta operación completa?">
                        @csrf @method('DELETE')
                        <input type="hidden" name="volver" value="{{ url()->full() }}">
                        <button class="text-xs font-semibold text-rose-700 underline">Deshacer</button>
                    </form>
                @endif
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-200">
                <p class="font-semibold">Revisá los datos:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>
</div>

{{-- Barra inferior (móvil) --}}
@if ($nav)
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden">
        <div class="mx-auto grid max-w-md grid-cols-5 text-[11px] font-medium">
            @foreach ([['dashboard', 'Tablero', '▦'], ['vencimientos.index', 'Vencim.', '◷'], ['carga.create', 'Cargar', '＋'], ['deudas.index', 'Deudas', '◔'], ['inversiones.index', 'Invers.', '◆']] as [$r, $t, $i])
                @if ($r === 'carga.create')
                    <a href="{{ route($r) }}" class="-mt-5 flex flex-col items-center">
                        <span class="grid h-14 w-14 place-items-center rounded-full bg-indigo-600 text-2xl text-white shadow-lg ring-4 ring-white">＋</span>
                        <span class="mt-0.5 text-indigo-700">{{ $t }}</span>
                    </a>
                @else
                    <a href="{{ route($r) }}" @class(['flex flex-col items-center gap-0.5 py-2', 'text-indigo-700' => $activo($r), 'text-slate-500' => ! $activo($r)])>
                        <span class="text-lg leading-none">{{ $i }}</span>{{ $t }}
                    </a>
                @endif
            @endforeach
        </div>
    </nav>
@endif
</body>
</html>
