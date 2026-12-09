<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InicializarTest extends TestCase
{
    use RefreshDatabase;

    public function test_primera_instalacion_crea_la_estructura_y_el_admin(): void
    {
        config(['app.admin.email' => 'Yo@Test.com', 'app.admin.password' => 'clave-larga-123']);
        $this->artisan('sistema:inicializar')->assertSuccessful();
        $this->assertTrue(Hash::check('clave-larga-123', User::where('email', 'yo@test.com')->value('password')));
    }

    public function test_no_toca_nada_si_ya_esta_inicializado(): void
    {
        $this->seed(DatabaseSeeder::class);
        $hash = User::first()->password;
        config(['app.admin.password' => 'otra-clave-distinta']);
        $this->artisan('sistema:inicializar')->assertSuccessful();
        $this->assertSame($hash, User::first()->fresh()->password);
    }

    public function test_quita_espacios_y_comillas_de_la_clave(): void
    {
        config(['app.admin.email' => 'yo@test.com', 'app.admin.password' => ' "clave-larga-123" ']);
        $this->artisan('sistema:inicializar')->assertSuccessful();
        $this->assertTrue(Hash::check('clave-larga-123', User::where('email', 'yo@test.com')->value('password')));
    }

    public function test_reset_de_contrasena_desde_variables(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['app.admin.email' => 'admin@gestion.local', 'app.admin.password' => 'nueva-clave-segura', 'app.admin.reset_password' => true]);
        $this->artisan('sistema:inicializar')->assertSuccessful();
        $this->assertTrue(Hash::check('nueva-clave-segura', User::where('email', 'admin@gestion.local')->value('password')));
        $this->post('/login', ['email' => 'admin@gestion.local', 'password' => 'nueva-clave-segura'])->assertRedirect('/');
    }
}
