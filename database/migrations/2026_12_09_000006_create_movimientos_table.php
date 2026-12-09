<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->string('tipo', 30);
            $table->foreignId('unidad_id')->constrained('unidades_negocio')->restrictOnDelete();
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->restrictOnDelete();
            $table->foreignId('cuenta_id')->constrained('cuentas')->restrictOnDelete();
            // Con signo: positivo entra a la cuenta, negativo sale. Saldo = saldo_inicial + SUM(monto).
            $table->decimal('monto', 15, 2);
            $table->char('moneda', 3);
            $table->decimal('tc_referencia', 12, 4);
            $table->decimal('monto_usd_eq', 15, 2);
            $table->uuid('grupo_id')->index();
            $table->boolean('es_facturado')->default(false);
            $table->string('nota', 255)->nullable();
            // Trazabilidad hacia las entidades afectadas por la operación.
            $table->foreignId('deuda_id')->nullable()->constrained('deudas')->restrictOnDelete();
            $table->foreignId('socio_id')->nullable()->constrained('socios')->restrictOnDelete();
            $table->foreignId('proyecto_id')->nullable()->constrained('proyectos_clientes')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['fecha', 'unidad_id']);
            $table->index(['cuenta_id', 'fecha']);
            $table->index(['tipo', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};
