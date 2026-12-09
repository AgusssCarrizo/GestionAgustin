<x-layouts.app titulo="Carga rápida">
    @php
        $tabs = ['movimiento' => 'Movimiento', 'transferencia' => 'Transferir', 'cambio' => 'Comprar USD', 'cobro' => 'Cobrar y repartir'];
        $tab = array_key_exists($tab, $tabs) ? $tab : 'movimiento';
        $hoy = now()->toDateString();
        $catsJson = $categorias->map(fn ($c) => ['id' => $c->id, 'unidad_id' => $c->unidad_id, 'nombre' => $c->nombre, 'tipo_movimiento' => $c->tipo_movimiento->value])->values()->toJson();
        $tipoSel = old('tipo', $ultima['tipo'] ?? 'gasto_variable');
        $unidadSel = old('unidad_id', $ultima['unidad_id'] ?? $unidades->first()?->id);
    @endphp

    <div class="mx-auto max-w-xl">
        <div data-tabs class="mb-4 grid grid-cols-4 gap-1 rounded-2xl bg-slate-200 p-1 text-xs font-semibold sm:text-sm">
            @foreach ($tabs as $id => $t)
                <button type="button" data-tab="{{ $id }}" aria-selected="{{ $tab === $id ? 'true' : 'false' }}"
                    class="rounded-xl px-1 py-2 text-slate-600 aria-selected:bg-white aria-selected:text-indigo-700 aria-selected:shadow-sm">{{ $t }}</button>
            @endforeach
        </div>

        {{-- 1. Movimiento simple --}}
        <form data-panel="movimiento" method="POST" action="{{ route('carga.movimiento') }}" @class(['card card-pad space-y-4', 'hidden' => $tab !== 'movimiento'])>
            @csrf
            <div>
                <label class="label" for="m-monto">Monto</label>
                <input id="m-monto" name="monto" inputmode="decimal" autocomplete="off" placeholder="0,00" value="{{ old('monto') }}" required
                    class="input input-lg" @if($tab === 'movimiento') autofocus @endif>
            </div>
            <div>
                <span class="label">Tipo</span>
                <div class="flex flex-wrap gap-2">
                    @foreach ($tipos as $t)
                        <label><input type="radio" name="tipo" value="{{ $t->value }}" class="chip-input sr-only" @checked($tipoSel === $t->value)><span class="chip">{{ $t->label() }}</span></label>
                    @endforeach
                </div>
            </div>
            <div>
                <span class="label">Unidad</span>
                <div class="flex flex-wrap gap-2">
                    @foreach ($unidades as $u)
                        <label><input type="radio" name="unidad_id" value="{{ $u->id }}" class="chip-input sr-only" @checked((string) $unidadSel === (string) $u->id)><span class="chip">{{ $u->nombre }}</span></label>
                    @endforeach
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Categoría / rubro</label>
                    <select name="categoria_id" class="input" data-categorias="{{ $catsJson }}" data-selected="{{ old('categoria_id', $ultima['categoria_id'] ?? '') }}"></select>
                </div>
                <div>
                    <label class="label">Cuenta</label>
                    <x-select-cuenta :cuentas="$cuentas" :selected="$ultima['cuenta_id'] ?? null" auto-unidad />
                </div>
            </div>
            <div>
                <label class="label">Nota (opcional)</label>
                <input name="nota" class="input" maxlength="255" value="{{ old('nota') }}" placeholder="Detalle">
            </div>
            <details class="text-sm">
                <summary class="cursor-pointer text-slate-500">Más opciones</summary>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div><label class="label">Fecha</label><input type="date" name="fecha" value="{{ old('fecha', $hoy) }}" class="input"></div>
                    <div><label class="label">TC de referencia</label><input name="tc" inputmode="decimal" class="input" placeholder="{{ num($tc) }}" value="{{ old('tc') }}"></div>
                    <label class="flex items-center gap-2"><input type="checkbox" name="es_facturado" value="1" @checked(old('es_facturado')) class="rounded"> Facturado</label>
                </div>
                <p class="mt-2 text-xs text-slate-500">Si la cuenta pertenece a otra unidad, se genera automáticamente el par de transferencia interna (subsidio).</p>
            </details>
            <button class="btn btn-primary w-full py-3 text-base">Registrar</button>
        </form>

        {{-- 2. Transferir entre cajas --}}
        <form data-panel="transferencia" method="POST" action="{{ route('carga.transferencia') }}" @class(['card card-pad space-y-4', 'hidden' => $tab !== 'transferencia'])>
            @csrf
            <p class="text-sm text-slate-500">Genera un par <em>transferencia_salida / transferencia_entrada</em> con el mismo grupo. Hacia el broker se registra como aporte a inversión.</p>
            <div>
                <label class="label">Monto</label>
                <input name="monto" inputmode="decimal" autocomplete="off" placeholder="0,00" required class="input input-lg" value="{{ old('monto', $prefill['monto'] ?? '') }}" @if($tab === 'transferencia') autofocus @endif>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label">Desde</label><x-select-cuenta name="cuenta_origen_id" :cuentas="$cuentas" :selected="$prefill['cuenta_origen_id'] ?? null" /></div>
                <div><label class="label">Hacia</label><x-select-cuenta name="cuenta_destino_id" :cuentas="$cuentas" :selected="$prefill['cuenta_destino_id'] ?? null" /></div>
            </div>
            <div><label class="label">Nota</label><input name="nota" class="input" value="{{ old('nota', $prefill['nota'] ?? '') }}" placeholder="Ej: Campo cubre alquiler del local"></div>
            <details class="text-sm">
                <summary class="cursor-pointer text-slate-500">Más opciones (fecha, unidades)</summary>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <div><label class="label">Fecha</label><input type="date" name="fecha" value="{{ old('fecha', $hoy) }}" class="input"></div>
                    <div><label class="label">Unidad origen</label>
                        <select name="unidad_origen_id" class="input"><option value="">Dueña de la caja</option>@foreach ($unidades as $u)<option value="{{ $u->id }}">{{ $u->nombre }}</option>@endforeach</select></div>
                    <div><label class="label">Unidad destino</label>
                        <select name="unidad_destino_id" class="input"><option value="">Dueña de la caja</option>@foreach ($unidades as $u)<option value="{{ $u->id }}">{{ $u->nombre }}</option>@endforeach</select></div>
                </div>
            </details>
            <button class="btn btn-primary w-full py-3 text-base">Transferir</button>
        </form>

        {{-- 3. Comprar USD --}}
        <form data-panel="cambio" data-cambio method="POST" action="{{ route('carga.cambio') }}" @class(['card card-pad space-y-4', 'hidden' => $tab !== 'cambio'])>
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Sale de</label>
                    <x-select-cuenta name="cuenta_origen_id" :cuentas="$cuentas" :selected="$prefill['cuenta_origen_id'] ?? null" />
                    <label class="label mt-3">Monto que sale</label>
                    <input name="monto_origen" inputmode="decimal" required class="input input-lg" placeholder="0,00" value="{{ old('monto_origen', $prefill['monto_origen'] ?? '') }}">
                </div>
                <div>
                    <label class="label">Entra a</label>
                    <x-select-cuenta name="cuenta_destino_id" :cuentas="$cuentas" moneda="USD" />
                    <label class="label mt-3">Monto que entra</label>
                    <input name="monto_destino" inputmode="decimal" required class="input input-lg" placeholder="0,00" value="{{ old('monto_destino') }}">
                </div>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm">
                <span class="text-slate-500">TC efectivo</span><strong data-tc-efectivo>—</strong>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="label">Fecha</label><input type="date" name="fecha" value="{{ old('fecha', $hoy) }}" class="input"></div>
                <div><label class="label">Nota</label><input name="nota" class="input" value="{{ old('nota') }}" placeholder="MEP, cueva, banco…"></div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="actualizar_tc" value="1" checked class="rounded"> Usar este TC como referencia del sistema (hoy {{ money($tc) }})</label>
            <button class="btn btn-success w-full py-3 text-base">Registrar cambio de divisa</button>
        </form>

        {{-- 4. Cobrar y repartir (PampaFlow) --}}
        <form data-panel="cobro" data-cobro method="POST" action="{{ route('carga.cobro') }}" @class(['card card-pad space-y-4', 'hidden' => $tab !== 'cobro'])>
            @csrf
            @if (! $pf)
                <p class="text-sm text-rose-600">No existe la unidad PampaFlow.</p>
            @else
                <input type="hidden" name="unidad_id" value="{{ $pf->id }}">
                <div>
                    <label class="label">Monto bruto cobrado</label>
                    <input name="monto" inputmode="decimal" required class="input input-lg" placeholder="0,00" value="{{ old('monto') }}" @if($tab === 'cobro') autofocus @endif>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label">Cobrado en</label>
                        <x-select-cuenta :cuentas="$cuentas->where('unidad_id', $pf->id)" /></div>
                    <div><label class="label">Proyecto / cliente</label>
                        <select name="proyecto_id" class="input">
                            <option value="">— Sin proyecto —</option>
                            @foreach ($proyectos as $p)
                                <option value="{{ $p->id }}" @selected(old('proyecto_id') == $p->id)>{{ $p->etiqueta() }} (resta {{ money($p->saldoPorCobrar(), $p->moneda, 0) }})</option>
                            @endforeach
                        </select></div>
                    <div><label class="label">Rubro de ingreso</label>
                        <select name="categoria_id" class="input">
                            @foreach ($categorias->where('unidad_id', $pf->id)->filter(fn ($c) => $c->tipo_movimiento->value === 'ingreso') as $c)
                                <option value="{{ $c->id }}">{{ $c->nombre }}</option>
                            @endforeach
                        </select></div>
                    <div><label class="label">Mi retiro va a</label>
                        <x-select-cuenta name="cuenta_personal_id" :cuentas="$cuentas->filter(fn ($c) => $c->unidad_id !== $pf->id)" :selected="$cuentaPersonalDefault" /></div>
                </div>

                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Reparto</p>
                    <table class="w-full text-sm">
                        @foreach ($socios as $s)
                            <tr>
                                <td class="py-1">{{ $s->nombre }} <span class="text-xs text-slate-500">{{ $s->es_titular ? '→ retiro propio' : '→ liquidación pendiente' }}</span></td>
                                <td class="w-24 py-1"><div class="flex items-center gap-1"><input name="porcentajes[{{ $s->id }}]" data-pct="{{ $s->id }}" value="{{ old('porcentajes.'.$s->id, num($s->porcentaje_default, 2)) }}" inputmode="decimal" class="input py-1.5 text-right">%</div></td>
                                <td class="num w-32 py-1 font-medium" data-parte="{{ $s->id }}"></td>
                            </tr>
                        @endforeach
                        <tr class="border-t border-slate-200">
                            <td class="pt-2 font-medium">Fondo retenido en PampaFlow</td><td></td>
                            <td class="num pt-2 font-semibold" data-remanente></td>
                        </tr>
                    </table>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="label">Fecha</label><input type="date" name="fecha" value="{{ old('fecha', $hoy) }}" class="input"></div>
                    <div><label class="label">Nota</label><input name="nota" class="input" value="{{ old('nota') }}" placeholder="Hito, factura nº…"></div>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="es_facturado" value="1" checked class="rounded"> Facturado</label>
                <button class="btn btn-primary w-full py-3 text-base">Cobrar y repartir</button>
            @endif
        </form>
    </div>
</x-layouts.app>
