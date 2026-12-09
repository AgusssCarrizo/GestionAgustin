<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos_fijos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->foreignId('unidad_id')->constrained('unidades_negocio')->restrictOnDelete();
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->nullOnDelete();
            $table->foreignId('cuenta_id')->nullable()->constrained('cuentas')->nullOnDelete();
            $table->decimal('monto_estimado', 15, 2);
            $table->char('moneda', 3);
            $table->unsignedTinyInteger('dia_vencimiento');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('pagos_fijos_mes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gasto_fijo_id')->constrained('gastos_fijos')->cascadeOnDelete();
            $table->char('periodo', 7); // YYYY-MM
            $table->string('estado', 20)->default('pendiente');
            $table->decimal('monto_estimado', 15, 2);
            $table->date('fecha_vencimiento');
            $table->foreignId('movimiento_id')->nullable()->constrained('movimientos')->nullOnDelete();
            $table->timestamps();

            $table->unique(['gasto_fijo_id', 'periodo']);
        });

        Schema::create('pagos_deuda', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deuda_id')->constrained('deudas')->cascadeOnDelete();
            $table->foreignId('movimiento_id')->constrained('movimientos')->cascadeOnDelete();
            $table->decimal('monto_capital', 15, 2); // en la moneda de la deuda
            $table->boolean('cuenta_cuota')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_deuda');
        Schema::dropIfExists('pagos_fijos_mes');
        Schema::dropIfExists('gastos_fijos');
    }
};
