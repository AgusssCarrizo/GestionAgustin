<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Primera instalación (se ejecuta en cada arranque del contenedor, pero solo siembra
 * la estructura base si la base está vacía: nunca pisa datos reales).
 */
Artisan::command('sistema:inicializar', function () {
    $original = (string) config('app.admin.password');
    // Tolerar errores típicos al cargar la variable en el panel: espacios o comillas alrededor.
    $clave = trim(trim($original), "\"'");
    config(['app.admin.password' => $clave]);
    if ($clave !== $original) {
        $this->warn('ADMIN_PASSWORD tenía espacios o comillas alrededor: se quitaron.');
    }
    $this->line('ADMIN_PASSWORD: '.mb_strlen($clave).' caracteres; empieza con mayúscula: '.(preg_match('/^\p{Lu}/u', $clave) ? 'sí' : 'no').'.');
    $claveValida = ! app()->isProduction() || (strlen($clave) >= 10 && $clave !== 'cambiar-esta-clave');

    if (User::query()->exists()) {
        if (config('app.admin.reset_password')) {
            if (! $claveValida) {
                $this->error('ADMIN_RESET_PASSWORD: ADMIN_PASSWORD debe tener 10+ caracteres. No se cambió nada.');

                return 0;
            }
            $email = mb_strtolower(trim((string) config('app.admin.email')));
            $user = User::firstOrNew(['email' => $email]);
            $user->fill(['name' => $user->name ?: config('app.admin.name'), 'password' => $clave, 'rol' => 'admin', 'unidad_id' => null])->save();
            $this->warn("Contraseña de {$email} restablecida desde ADMIN_PASSWORD. Quitá ADMIN_RESET_PASSWORD de las variables.");
        } else {
            $this->info('El sistema ya está inicializado.');
        }

        return 0;
    }
    if (! $claveValida) {
        $this->error('Definí ADMIN_EMAIL y ADMIN_PASSWORD (10+ caracteres) antes de la primera instalación.');

        return 1;
    }
    $this->call('db:seed', ['--force' => true]);
    $this->info('Estructura base creada. Usuario: '.config('app.admin.email'));

    return 0;
})->purpose('Crea unidades, rubros, cajas, socios, parámetros y el usuario admin si la base está vacía');
