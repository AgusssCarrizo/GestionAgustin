<?php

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
    if (\App\Models\User::query()->exists()) {
        $this->info('El sistema ya está inicializado.');

        return 0;
    }
    $clave = (string) config('app.admin.password');
    if (app()->isProduction() && (strlen($clave) < 10 || $clave === 'cambiar-esta-clave')) {
        $this->error('Definí ADMIN_EMAIL y ADMIN_PASSWORD (10+ caracteres) antes de la primera instalación.');

        return 1;
    }
    $this->call('db:seed', ['--force' => true]);
    $this->info('Estructura base creada. Usuario: '.config('app.admin.email'));

    return 0;
})->purpose('Crea unidades, rubros, cajas, socios, parámetros y el usuario admin si la base está vacía');
