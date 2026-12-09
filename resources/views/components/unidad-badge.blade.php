@props(['unidad'])
@php
    $colores = [
        'amber' => 'bg-amber-100 text-amber-800', 'violet' => 'bg-violet-100 text-violet-800', 'sky' => 'bg-sky-100 text-sky-800',
        'emerald' => 'bg-emerald-100 text-emerald-800', 'slate' => 'bg-slate-200 text-slate-700', 'teal' => 'bg-teal-100 text-teal-800',
        'rose' => 'bg-rose-100 text-rose-800', 'orange' => 'bg-orange-100 text-orange-800', 'indigo' => 'bg-indigo-100 text-indigo-800',
    ];
@endphp
@if ($unidad)
    <span {{ $attributes->merge(['class' => 'badge '.($colores[$unidad->color] ?? $colores['slate'])]) }}>{{ $unidad->nombre }}</span>
@endif
