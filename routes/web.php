<?php

use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\BazarController;
use App\Http\Controllers\CargaController;
use App\Http\Controllers\CierreController;
use App\Http\Controllers\Config;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeudaController;
use App\Http\Controllers\InversionController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\PampaFlowController;
use App\Http\Controllers\UnidadReporteController;
use App\Http\Controllers\VencimientoController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [SesionController::class, 'create'])->name('login');
    Route::post('/login', [SesionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SesionController::class, 'destroy'])->name('logout');

    // Accesible también para el rol restringido (solo su propia unidad).
    Route::get('/unidades/{unidad}/reporte', UnidadReporteController::class)->name('unidades.reporte');

    Route::middleware('admin')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        // Carga rápida
        Route::get('/cargar', [CargaController::class, 'create'])->name('carga.create');
        Route::post('/cargar/movimiento', [CargaController::class, 'storeMovimiento'])->name('carga.movimiento');
        Route::post('/cargar/transferencia', [CargaController::class, 'storeTransferencia'])->name('carga.transferencia');
        Route::post('/cargar/cambio', [CargaController::class, 'storeCambio'])->name('carga.cambio');
        Route::post('/cargar/cobro', [CargaController::class, 'storeCobro'])->name('carga.cobro');

        // Libro mayor
        Route::get('/movimientos', [MovimientoController::class, 'index'])->name('movimientos.index');
        Route::get('/movimientos/{grupo}/editar', [MovimientoController::class, 'edit'])->name('movimientos.edit')->whereUuid('grupo');
        Route::put('/movimientos/{grupo}', [MovimientoController::class, 'update'])->name('movimientos.update')->whereUuid('grupo');
        Route::delete('/movimientos/{grupo}', [MovimientoController::class, 'destroy'])->name('movimientos.destroy')->whereUuid('grupo');

        // Vencimientos del mes
        Route::get('/vencimientos', [VencimientoController::class, 'index'])->name('vencimientos.index');
        Route::post('/vencimientos/{pago}/pagar', [VencimientoController::class, 'pagar'])->name('vencimientos.pagar');

        // Deudas 2027
        Route::get('/deudas', [DeudaController::class, 'index'])->name('deudas.index');
        Route::post('/deudas', [DeudaController::class, 'store'])->name('deudas.store');
        Route::get('/deudas/{deuda}/editar', [DeudaController::class, 'edit'])->name('deudas.edit');
        Route::put('/deudas/{deuda}', [DeudaController::class, 'update'])->name('deudas.update');
        Route::delete('/deudas/{deuda}', [DeudaController::class, 'destroy'])->name('deudas.destroy');
        Route::post('/deudas/{deuda}/pagar', [DeudaController::class, 'pagar'])->name('deudas.pagar');

        // Inversiones y Meta 2028
        Route::get('/inversiones', [InversionController::class, 'index'])->name('inversiones.index');
        Route::post('/inversiones/operar', [InversionController::class, 'operar'])->name('inversiones.operar');
        Route::post('/inversiones/precios', [InversionController::class, 'precios'])->name('inversiones.precios');
        Route::post('/inversiones/activos', [InversionController::class, 'storeActivo'])->name('inversiones.activos.store');
        Route::get('/inversiones/activos/{activo}/editar', [InversionController::class, 'editActivo'])->name('inversiones.activos.edit');
        Route::put('/inversiones/activos/{activo}', [InversionController::class, 'updateActivo'])->name('inversiones.activos.update');
        Route::delete('/inversiones/activos/{activo}', [InversionController::class, 'destroyActivo'])->name('inversiones.activos.destroy');

        // Cierre mensual (cascada)
        Route::get('/cierre', [CierreController::class, 'index'])->name('cierre.index');
        Route::post('/cierre', [CierreController::class, 'store'])->name('cierre.store');

        // Bazar (Decobazar): tablero y carga de la unidad
        Route::get('/bazar', [BazarController::class, 'index'])->name('bazar.index');
        Route::post('/bazar/movimiento', [BazarController::class, 'storeMovimiento'])->name('bazar.movimiento');

        // PampaFlow: socios y proyectos
        Route::get('/pampaflow', [PampaFlowController::class, 'index'])->name('pampaflow.index');
        Route::post('/pampaflow/gastos', [PampaFlowController::class, 'storeGasto'])->name('pampaflow.gastos.store');
        Route::post('/pampaflow/socios', [PampaFlowController::class, 'storeSocio'])->name('pampaflow.socios.store');
        Route::get('/pampaflow/socios/{socio}/editar', [PampaFlowController::class, 'editSocio'])->name('pampaflow.socios.edit');
        Route::put('/pampaflow/socios/{socio}', [PampaFlowController::class, 'updateSocio'])->name('pampaflow.socios.update');
        Route::post('/pampaflow/socios/{socio}/transferencia', [PampaFlowController::class, 'transferenciaSocio'])->name('pampaflow.socios.transferencia');
        Route::post('/pampaflow/proyectos', [PampaFlowController::class, 'storeProyecto'])->name('pampaflow.proyectos.store');
        Route::get('/pampaflow/proyectos/{proyecto}/editar', [PampaFlowController::class, 'editProyecto'])->name('pampaflow.proyectos.edit');
        Route::put('/pampaflow/proyectos/{proyecto}', [PampaFlowController::class, 'updateProyecto'])->name('pampaflow.proyectos.update');
        Route::delete('/pampaflow/proyectos/{proyecto}', [PampaFlowController::class, 'destroyProyecto'])->name('pampaflow.proyectos.destroy');

        // Configuración
        Route::prefix('config')->name('config.')->group(function () {
            Route::view('/', 'config.index')->name('index');
            Route::resource('cuentas', Config\CuentaController::class)->except(['show', 'create'])->parameters(['cuentas' => 'cuenta']);
            Route::resource('unidades', Config\UnidadController::class)->only(['index', 'store', 'edit', 'update'])->parameters(['unidades' => 'unidad']);
            Route::resource('categorias', Config\CategoriaController::class)->except(['show', 'create'])->parameters(['categorias' => 'categoria']);
            Route::resource('gastos-fijos', Config\GastoFijoController::class)->except(['show', 'create'])->parameters(['gastos-fijos' => 'gastoFijo']);
            Route::resource('usuarios', Config\UsuarioController::class)->except(['show', 'create'])->parameters(['usuarios' => 'usuario']);
            Route::get('/parametros', [Config\ParametroController::class, 'edit'])->name('parametros.edit');
            Route::put('/parametros', [Config\ParametroController::class, 'update'])->name('parametros.update');
        });
    });
});
