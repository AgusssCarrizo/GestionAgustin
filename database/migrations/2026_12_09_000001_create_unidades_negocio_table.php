<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades_negocio', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60)->unique();
            $table->string('slug', 60)->unique();
            // empresa: su caja pertenece al negocio y nunca cuenta como excedente personal.
            $table->boolean('es_empresa')->default(false);
            $table->string('color', 20)->default('slate');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            // admin: acceso total. lector_unidad: solo ve la contabilidad de su unidad (ej. compañero en PampaFlow).
            $table->string('rol', 20)->default('admin')->after('password');
            $table->foreignId('unidad_id')->nullable()->after('rol')->constrained('unidades_negocio')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unidad_id');
            $table->dropColumn('rol');
        });
        Schema::dropIfExists('unidades_negocio');
    }
};
