<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60)->unique();
            $table->char('moneda', 3);
            $table->decimal('saldo_inicial', 15, 2)->default(0);
            // Unidad dueña de la caja (null = cuenta compartida). Si se usa para otra unidad se genera el par de transferencia.
            $table->foreignId('unidad_id')->nullable()->constrained('unidades_negocio')->nullOnDelete();
            // operativa | reserva_kangoo | fondo_emergencia | broker
            $table->string('rol', 30)->default('operativa');
            // Suma al excedente dolarizable personal (cascada de cierre).
            $table->boolean('computa_excedente')->default(false);
            // Suma al termómetro de la meta del terreno (Caja USD).
            $table->boolean('computa_meta')->default(false);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuentas');
    }
};
