<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametros', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->string('valor', 255)->nullable();
            $table->string('descripcion', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('cierres_mensuales', function (Blueprint $table) {
            $table->id();
            $table->char('periodo', 7)->unique();
            $table->json('datos');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cierres_mensuales');
        Schema::dropIfExists('parametros');
    }
};
