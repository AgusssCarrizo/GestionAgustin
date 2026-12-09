<x-layouts.app titulo="Configuración">
    <x-page-header titulo="Configuración" subtitulo="Datos maestros del sistema" />
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ([
            ['config.cuentas.index', 'Cuentas / cajas', 'Dónde está el dinero: cajas por unidad, bancos, Caja USD, broker. Saldos iniciales.'],
            ['config.gastos-fijos.index', 'Gastos fijos', 'Plantilla mensual de vencimientos (alquileres, sueldos, seguros, servicios).'],
            ['config.categorias.index', 'Plan de cuentas', 'Rubros por unidad y tipo de movimiento para el estado de resultados.'],
            ['config.unidades.index', 'Unidades de negocio', 'Bazar, PampaFlow, Remís, Campo, Personal, Inversiones.'],
            ['config.parametros.edit', 'Parámetros', 'TC de referencia, meta del terreno, reserva Kangoo, fondo de emergencia.'],
            ['config.usuarios.index', 'Usuarios', 'Accesos al sistema, incluido el rol restringido para el compañero de PampaFlow.'],
        ] as [$r, $t, $d])
            <a href="{{ route($r) }}" class="card card-pad block hover:ring-indigo-300">
                <p class="font-semibold">{{ $t }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $d }}</p>
            </a>
        @endforeach
    </div>
</x-layouts.app>
