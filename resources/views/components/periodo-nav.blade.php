@props(['periodo', 'ruta', 'params' => []])
<div {{ $attributes->merge(['class' => 'inline-flex items-center rounded-xl bg-white ring-1 ring-slate-200']) }}>
    <a href="{{ route($ruta, array_merge($params, ['periodo' => periodo_mover($periodo, -1)])) }}" class="px-3 py-1.5 text-slate-500 hover:text-slate-900" aria-label="Mes anterior">‹</a>
    <span class="min-w-32 text-center text-sm font-semibold">{{ periodo_label($periodo) }}</span>
    <a href="{{ route($ruta, array_merge($params, ['periodo' => periodo_mover($periodo, 1)])) }}" class="px-3 py-1.5 text-slate-500 hover:text-slate-900" aria-label="Mes siguiente">›</a>
</div>
