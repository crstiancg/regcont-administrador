<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procesos_electorales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('cargo');
            $table->string('ambito');
            $table->date('fecha_eleccion');
            $table->string('oficina')->nullable();
            $table->string('responsable')->nullable();
            $table->boolean('activo')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('organizaciones_politicas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->string('sigla', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('candidatos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proceso_electoral_id')->constrained('procesos_electorales')->cascadeOnDelete();
            $table->foreignId('organizacion_politica_id')->constrained('organizaciones_politicas')->restrictOnDelete();
            $table->string('codigo', 10)->comment('C1, C2...');
            $table->string('nombre');
            $table->string('color', 9)->nullable()->comment('Hex, para gráficos');
            $table->unsignedTinyInteger('orden')->default(1);
            $table->timestamps();

            $table->unique(['proceso_electoral_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidatos');
        Schema::dropIfExists('organizaciones_politicas');
        Schema::dropIfExists('procesos_electorales');
    }
};
