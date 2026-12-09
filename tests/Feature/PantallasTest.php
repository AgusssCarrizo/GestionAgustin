<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Deuda;
use App\Models\GastoFijo;
use App\Models\Movimiento;
use App\Models\PagoFijoMes;
use App\Models\UnidadNegocio;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PantallasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        $this->admin = User::where('rol', 'admin')->first();
    }

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Ingresar');
    }

    public function test_login_con_credenciales_del_seeder(): void
    {
        $this->post('/login', ['email' => 'admin@gestion.local', 'password' => 'cambiar-esta-clave'])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_login_no_distingue_mayusculas_en_el_email(): void
    {
        User::create(['name' => 'Agus', 'email' => 'Agus@Gestion.com', 'password' => 'clave-segura-123', 'rol' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'agus@gestion.com']);
        $this->post('/login', ['email' => 'AGUS@gestion.COM ', 'password' => 'clave-segura-123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_login_incorrecto(): void
    {
        $this->post('/login', ['email' => 'admin@gestion.local', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_todas_las_pantallas_cargan(): void
    {
        $grupo = Movimiento::first()->grupo_id;
        $urls = [
            '/', '/?periodo=2020-01', '/cargar', '/cargar?tab=cobro', '/cargar?tab=cambio', '/cargar?tab=transferencia',
            '/movimientos', '/movimientos?grupo='.$grupo, "/movimientos/{$grupo}/editar",
            '/vencimientos', '/deudas', '/deudas/'.Deuda::first()->id.'/editar', '/inversiones', '/inversiones/activos/1/editar',
            '/cierre', '/bazar', '/bazar?periodo=2020-01&tipo=ingreso', '/pampaflow', '/pampaflow?periodo=2020-01', '/pampaflow/socios/1/editar', '/pampaflow/proyectos/1/editar',
            '/unidades/'.UnidadNegocio::idPorSlug('bazar').'/reporte',
            '/config', '/config/cuentas', '/config/cuentas/1/edit', '/config/unidades', '/config/unidades/1/edit',
            '/config/categorias', '/config/categorias/1/edit', '/config/gastos-fijos', '/config/gastos-fijos/1/edit',
            '/config/parametros', '/config/usuarios', '/config/usuarios/1/edit',
        ];
        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_carga_rapida_acepta_formato_argentino(): void
    {
        $caja = Cuenta::where('nombre', 'Caja Bazar')->first();
        $antes = $caja->saldo;
        $this->actingAs($this->admin)->post('/cargar/movimiento', [
            'monto' => '1.234,56', 'tipo' => 'gasto_variable', 'unidad_id' => $caja->unidad_id, 'cuenta_id' => $caja->id,
        ])->assertRedirect()->assertSessionHas('ok');
        $this->assertEqualsWithDelta($antes - 1234.56, $caja->fresh()->saldo, 0.001);

        $this->actingAs($this->admin)->post('/cargar/movimiento', [
            'monto' => '30.000', 'tipo' => 'ingreso', 'unidad_id' => $caja->unidad_id, 'cuenta_id' => $caja->id,
        ]);
        $this->assertEqualsWithDelta($antes - 1234.56 + 30000, $caja->fresh()->saldo, 0.001);
    }

    public function test_carga_desde_la_pantalla_del_bazar(): void
    {
        $caja = Cuenta::where('nombre', 'Caja Bazar')->first();
        $antes = $caja->saldo;
        $this->actingAs($this->admin)->post('/bazar/movimiento', [
            'monto' => '25.000', 'tipo' => 'ingreso', 'unidad_id' => $caja->unidad_id, 'cuenta_id' => $caja->id, 'fecha' => now()->toDateString(),
        ])->assertRedirect(route('bazar.index', ['periodo' => now()->format('Y-m')]))->assertSessionHas('grupo');
        $this->assertEqualsWithDelta($antes + 25000, $caja->fresh()->saldo, 0.001);
        $this->actingAs($this->admin)->get('/bazar')->assertOk()->assertSee('Caja Bazar')->assertSee('Cargar en el Bazar');

        // Solo acepta movimientos de la unidad Bazar.
        $this->actingAs($this->admin)->post('/bazar/movimiento', [
            'monto' => '10', 'tipo' => 'ingreso', 'unidad_id' => UnidadNegocio::idPorSlug('pampaflow'), 'cuenta_id' => $caja->id,
        ])->assertStatus(422);
    }

    public function test_gasto_de_pampaflow_con_rubro_nuevo(): void
    {
        $caja = Cuenta::where('nombre', 'Caja PampaFlow')->first();
        $antes = $caja->saldo;
        $this->actingAs($this->admin)->post('/pampaflow/gastos', [
            'monto' => '15.000', 'tipo' => 'gasto_variable', 'unidad_id' => $caja->unidad_id, 'cuenta_id' => $caja->id,
            'rubro_nuevo' => '  Dominios  ', 'fecha' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHas('grupo');

        $cat = Categoria::where('unidad_id', $caja->unidad_id)->where('nombre', 'Dominios')->where('tipo_movimiento', 'gasto_variable')->first();
        $this->assertNotNull($cat);
        $this->assertSame($cat->id, Movimiento::where('categoria_id', $cat->id)->value('categoria_id'));
        $this->assertEqualsWithDelta($antes - 15000, $caja->fresh()->saldo, 0.001);
        $this->actingAs($this->admin)->get('/pampaflow')->assertOk()->assertSee('Dominios')->assertSee('Cargar gasto');

        // Solo gastos (no ingresos) y solo de PampaFlow.
        $this->actingAs($this->admin)->post('/pampaflow/gastos', [
            'monto' => '10', 'tipo' => 'ingreso', 'unidad_id' => $caja->unidad_id, 'cuenta_id' => $caja->id,
        ])->assertSessionHasErrors('tipo');
        $this->actingAs($this->admin)->post('/pampaflow/gastos', [
            'monto' => '10', 'tipo' => 'gasto_variable', 'unidad_id' => UnidadNegocio::idPorSlug('bazar'), 'cuenta_id' => $caja->id,
        ])->assertStatus(422);
    }

    public function test_servicio_mensual_de_pampaflow_crea_vencimiento_pagado(): void
    {
        $caja = Cuenta::where('nombre', 'Caja PampaFlow')->first();
        $datos = [
            'monto' => '8.500', 'tipo' => 'gasto_variable', 'unidad_id' => $caja->unidad_id, 'cuenta_id' => $caja->id,
            'rubro_nuevo' => 'Hosting', 'fecha' => '2027-03-12', 'mensual' => '1',
        ];
        $this->actingAs($this->admin)->post('/pampaflow/gastos', $datos)->assertRedirect()->assertSessionHasNoErrors();

        $gasto = GastoFijo::where('nombre', 'Hosting')->first();
        $this->assertNotNull($gasto);
        $this->assertSame(12, (int) $gasto->dia_vencimiento);
        $this->assertSame('gasto_fijo', $gasto->categoria->tipo_movimiento->value);
        $pago = PagoFijoMes::where('gasto_fijo_id', $gasto->id)->where('periodo', '2027-03')->first();
        $this->assertSame('pagado', $pago->estado);
        $this->assertEqualsWithDelta(-8500, (float) $pago->movimiento->monto, 0.001);

        // Un segundo pago del mismo servicio en el mes no duplica la plantilla.
        $this->actingAs($this->admin)->post('/pampaflow/gastos', $datos)->assertSessionHasNoErrors();
        $this->assertSame(1, GastoFijo::where('nombre', 'Hosting')->count());
        $this->assertSame(2, Movimiento::where('categoria_id', $gasto->categoria_id)->count());
    }

    public function test_categoria_de_otra_unidad_es_rechazada(): void
    {
        $caja = Cuenta::where('nombre', 'Caja Bazar')->first();
        $catPf = Categoria::where('unidad_id', UnidadNegocio::idPorSlug('pampaflow'))->where('tipo_movimiento', 'gasto_variable')->first();
        $this->actingAs($this->admin)->post('/cargar/movimiento', [
            'monto' => '10', 'tipo' => 'gasto_variable', 'unidad_id' => $caja->unidad_id, 'cuenta_id' => $caja->id, 'categoria_id' => $catPf->id,
        ])->assertSessionHasErrors('categoria_id');
    }

    public function test_marcar_vencimiento_pagado_desde_la_pantalla(): void
    {
        $pago = PagoFijoMes::where('estado', 'pendiente')->first();
        $this->actingAs($this->admin)->post("/vencimientos/{$pago->id}/pagar", [
            'cuenta_id' => $pago->gastoFijo->cuenta_id, 'monto' => '1.000,00', 'fecha' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertSame('pagado', $pago->fresh()->estado);
    }

    public function test_anular_asiento_desde_libro_mayor(): void
    {
        $grupo = Movimiento::where('tipo', 'ingreso')->first()->grupo_id;
        $this->actingAs($this->admin)->delete("/movimientos/{$grupo}")->assertRedirect();
        $this->assertSame(0, Movimiento::where('grupo_id', $grupo)->count());
    }

    public function test_rol_lector_solo_ve_su_unidad(): void
    {
        $pf = UnidadNegocio::idPorSlug('pampaflow');
        $socio = User::create(['name' => 'Compa', 'email' => 'compa@test.local', 'password' => 'secreto123', 'rol' => 'lector_unidad', 'unidad_id' => $pf]);

        $this->actingAs($socio)->get('/')->assertRedirect(route('unidades.reporte', $pf));
        $this->actingAs($socio)->get('/movimientos')->assertRedirect(route('unidades.reporte', $pf));
        $this->actingAs($socio)->get(route('unidades.reporte', $pf))->assertOk()->assertSee('PampaFlow')->assertDontSee('Caja Bazar');
        $this->actingAs($socio)->get(route('unidades.reporte', UnidadNegocio::idPorSlug('bazar')))->assertForbidden();
        $this->actingAs($socio)->post('/cargar/movimiento', ['monto' => 1])->assertForbidden();
    }
}
