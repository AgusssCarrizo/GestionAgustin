<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('socios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidad_id')->constrained('unidades_negocio')->restrictOnDelete();
            $table->string('nombre', 80);
            $table->decimal('porcentaje_default', 5, 2);
            // titular = el usuario: su parte se registra como retiro_socio hacia la caja personal.
            $table->boolean('es_titular')->default(false);
            $table->decimal('saldo_pendiente_pago', 15, 2)->default(0);
            $table->char('moneda', 3)->default('ARS');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('proyectos_clientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidad_id')->constrained('unidades_negocio')->restrictOnDelete();
            $table->string('cliente', 100);
            $table->string('proyecto', 150);
            $table->char('moneda', 3);
            $table->decimal('monto_total', 15, 2);
            $table->decimal('monto_cobrado', 15, 2)->default(0);
            $table->string('estado', 20)->default('activo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proyectos_clientes');
        Schema::dropIfExists('socios');
    }
};
