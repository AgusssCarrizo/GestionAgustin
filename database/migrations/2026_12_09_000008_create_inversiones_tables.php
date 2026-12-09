<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activos_inversion', function (Blueprint $table) {
            $table->id();
            $table->string('ticker', 20)->unique();
            $table->string('nombre', 100);
            $table->string('balde', 20); // liquidez | renta_fija_usd | crecimiento
            $table->char('moneda', 3);
            $table->string('plataforma', 60)->nullable();
            $table->decimal('cantidad_actual', 18, 6)->default(0);
            $table->decimal('precio_promedio', 15, 4)->default(0);
            $table->decimal('precio_mercado', 15, 4)->default(0);
            $table->timestamp('precio_actualizado_at')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('operaciones_inversion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activo_id')->constrained('activos_inversion')->restrictOnDelete();
            $table->string('tipo', 20); // compra | venta | renta_cupon
            $table->decimal('cantidad', 18, 6)->default(0);
            $table->decimal('precio_unitario', 15, 4)->default(0);
            $table->decimal('comision', 15, 2)->default(0);
            $table->decimal('resultado_realizado', 15, 2)->nullable();
            $table->date('fecha');
            $table->foreignId('movimiento_id')->nullable()->constrained('movimientos')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operaciones_inversion');
        Schema::dropIfExists('activos_inversion');
    }
};
