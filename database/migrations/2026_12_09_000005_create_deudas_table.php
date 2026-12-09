<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deudas', function (Blueprint $table) {
            $table->id();
            $table->string('acreedor', 100);
            $table->foreignId('unidad_id')->constrained('unidades_negocio')->restrictOnDelete();
            $table->char('moneda', 3);
            $table->decimal('capital_inicial', 15, 2);
            $table->decimal('saldo_pendiente', 15, 2);
            $table->unsignedSmallInteger('cuotas_totales')->default(1);
            $table->unsignedSmallInteger('cuotas_pagas')->default(0);
            $table->unsignedTinyInteger('dia_vencimiento')->nullable();
            // TNA de referencia para priorizar la precancelación de deuda cara.
            $table->decimal('tasa_anual', 6, 2)->nullable();
            $table->foreignId('cuenta_id')->nullable()->constrained('cuentas')->nullOnDelete();
            $table->text('nota')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deudas');
    }
};
