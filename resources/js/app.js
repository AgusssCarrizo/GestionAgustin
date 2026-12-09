// Interacciones mínimas sin frameworks: filtro de categorías, chips, cálculos en vivo.

const parseNum = (v) => {
    if (v === null || v === undefined) return NaN;
    let s = String(v).replace(/[$\sUS]/g, '');
    if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
    else if ((s.match(/\./g) || []).length > 1 || /^-?[1-9]\d{0,2}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
    return parseFloat(s);
};
const fmt = (n, dec = 2) =>
    isFinite(n) ? n.toLocaleString('es-AR', { minimumFractionDigits: dec, maximumFractionDigits: dec }) : '—';

window.parseNum = parseNum;
window.fmt = fmt;

// Filtra un <select data-categorias> según la unidad y el tipo elegidos en el mismo formulario.
function initCategorias(form) {
    const sel = form.querySelector('select[data-categorias]');
    if (!sel) return;
    const todas = JSON.parse(sel.dataset.categorias);
    const actual = sel.dataset.selected || sel.value;
    const valor = (name) => {
        const el =
            form.querySelector(`[name="${name}"]:checked`) ||
            form.querySelector(`select[name="${name}"], input[type="hidden"][name="${name}"]`);
        return el ? el.value : null;
    };
    const tipoFijo = sel.dataset.tipo || null;
    const render = (keep) => {
        const unidad = valor('unidad_id');
        const tipo = tipoFijo || valor('tipo');
        const opciones = todas.filter(
            (c) => String(c.unidad_id) === String(unidad) && (!tipo || c.tipo_movimiento === tipo),
        );
        sel.innerHTML = '<option value="">— Sin rubro —</option>';
        opciones.forEach((c) => {
            const o = document.createElement('option');
            o.value = c.id;
            o.textContent = c.nombre;
            if (String(c.id) === String(keep)) o.selected = true;
            sel.appendChild(o);
        });
        if (opciones.length === 1 && !keep) sel.value = opciones[0].id;
    };
    render(actual);
    form.addEventListener('change', (e) => {
        if (['unidad_id', 'tipo'].includes(e.target.name)) render(null);
    });
}

// Al elegir cuenta, sugiere la unidad dueña de esa caja (si el usuario aún no tocó la unidad).
function initCuentaUnidad(form) {
    const cuenta = form.querySelector('select[name="cuenta_id"][data-auto-unidad]');
    if (!cuenta) return;
    let tocada = false;
    form.querySelectorAll('[name="unidad_id"]').forEach((el) => el.addEventListener('change', () => (tocada = true)));
    cuenta.addEventListener('change', () => {
        const u = cuenta.selectedOptions[0]?.dataset.unidad;
        if (tocada || !u) return;
        const radio = form.querySelector(`[name="unidad_id"][value="${u}"]`);
        if (radio) {
            radio.checked = true;
            radio.dispatchEvent(new Event('change', { bubbles: true }));
            tocada = false;
        }
    });
}

// Muestra el TC efectivo en el formulario de cambio de divisa.
function initCambio(form) {
    const o = form.querySelector('[name="monto_origen"]');
    const d = form.querySelector('[name="monto_destino"]');
    const out = form.querySelector('[data-tc-efectivo]');
    const so = form.querySelector('[name="cuenta_origen_id"]');
    if (!o || !d || !out) return;
    const calc = () => {
        const a = parseNum(o.value);
        const b = parseNum(d.value);
        const monOrigen = so?.selectedOptions[0]?.dataset.moneda;
        if (!(a > 0 && b > 0)) return (out.textContent = '—');
        const tc = monOrigen === 'USD' ? b / a : a / b;
        out.textContent = '$ ' + fmt(tc) + ' por US$';
    };
    form.addEventListener('input', calc);
    form.addEventListener('change', calc);
    calc();
}

// Vista previa del reparto de PampaFlow.
function initCobro(form) {
    const monto = form.querySelector('[name="monto"]');
    if (!monto) return;
    const pcts = [...form.querySelectorAll('[data-pct]')];
    const remanente = form.querySelector('[data-remanente]');
    const calc = () => {
        const m = parseNum(monto.value) || 0;
        let total = 0;
        pcts.forEach((inp) => {
            const p = parseNum(inp.value) || 0;
            total += p;
            const out = form.querySelector(`[data-parte="${inp.dataset.pct}"]`);
            if (out) out.textContent = '$ ' + fmt((m * p) / 100);
        });
        if (remanente) {
            remanente.textContent = '$ ' + fmt((m * (100 - total)) / 100) + ` (${fmt(100 - total, 1)}%)`;
            remanente.classList.toggle('text-rose-600', total > 100);
        }
    };
    form.addEventListener('input', calc);
    calc();
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form').forEach((form) => {
        initCategorias(form);
        initCuentaUnidad(form);
        if (form.matches('[data-cambio]')) initCambio(form);
        if (form.matches('[data-cobro]')) initCobro(form);
        // «Servicio mensual» implica gasto fijo.
        form.querySelector('[data-mensual]')?.addEventListener('change', (e) => {
            const fijo = form.querySelector('[name="tipo"][value="gasto_fijo"]');
            if (e.target.checked && fijo && !fijo.checked) {
                fijo.checked = true;
                fijo.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });

    // Confirmaciones de acciones destructivas.
    document.querySelectorAll('form[data-confirm]').forEach((f) =>
        f.addEventListener('submit', (e) => {
            if (!window.confirm(f.dataset.confirm)) e.preventDefault();
        }),
    );

    // Evita doble envío.
    document.querySelectorAll('form').forEach((f) =>
        f.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            f.querySelectorAll('button[type="submit"], button:not([type])').forEach((b) => setTimeout(() => (b.disabled = true), 0));
        }),
    );

    // Navegación de pestañas simples.
    document.querySelectorAll('[data-tabs]').forEach((cont) => {
        const botones = cont.querySelectorAll('[data-tab]');
        botones.forEach((b) =>
            b.addEventListener('click', (e) => {
                e.preventDefault();
                const id = b.dataset.tab;
                botones.forEach((x) => x.setAttribute('aria-selected', x === b ? 'true' : 'false'));
                document.querySelectorAll('[data-panel]').forEach((p) => p.classList.toggle('hidden', p.dataset.panel !== id));
                const url = new URL(window.location);
                url.searchParams.set('tab', id);
                history.replaceState(null, '', url);
                document.querySelector(`[data-panel="${id}"] input[autofocus], [data-panel="${id}"] .input-lg`)?.focus();
            }),
        );
    });
});
