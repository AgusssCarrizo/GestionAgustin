@props(['titulo', 'subtitulo' => null])
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold tracking-tight sm:text-2xl">{{ $titulo }}</h1>
        @if ($subtitulo)<p class="text-sm text-slate-500">{{ $subtitulo }}</p>@endif
    </div>
    <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
</div>
