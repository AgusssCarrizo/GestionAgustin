<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidad_id')->constrained('unidades_negocio')->restrictOnDelete();
            $table->string('nombre', 80);
            $table->string('tipo_movimiento', 30);
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->unique(['unidad_id', 'nombre', 'tipo_movimiento']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
