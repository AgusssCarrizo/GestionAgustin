@props(['estado'])
@php
    $c = ['verde' => 'bg-emerald-500', 'amarillo' => 'bg-amber-400', 'rojo' => 'bg-rose-500', 'gris' => 'bg-slate-300'][$estado] ?? 'bg-slate-300';
    $t = ['verde' => 'Pagado', 'amarillo' => 'Vence pronto', 'rojo' => 'Vencido', 'gris' => 'Pendiente'][$estado] ?? '';
@endphp
<span {{ $attributes->merge(['class' => 'inline-block h-3 w-3 shrink-0 rounded-full '.$c]) }} title="{{ $t }}"></span>
