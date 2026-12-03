<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provincias', function (Blueprint $table) {
            $table->id();
            $table->char('ubigeo', 4)->unique();
            $table->string('nombre');
            $table->string('departamento');
            $table->timestamps();
        });

        Schema::create('distritos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provincia_id')->constrained('provincias')->restrictOnDelete();
            $table->char('ubigeo', 6)->unique();
            $table->string('nombre');
            $table->timestamps();
        });

        Schema::create('locales_votacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distrito_id')->constrained('distritos')->restrictOnDelete();
            $table->string('codigo_onpe', 10)->nullable()->unique();
            $table->string('nombre');
            $table->string('direccion')->nullable();
            $table->decimal('latitud', 10, 7)->nullable();
            $table->decimal('longitud', 10, 7)->nullable();
            $table->timestamps();

            $table->unique(['distrito_id', 'nombre']);
        });

        // Datos oficiales ONPE por distrito y proceso (base para avance y comparación con 1.ª vuelta)
        Schema::create('referencias_distrito', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proceso_electoral_id')->constrained('procesos_electorales')->cascadeOnDelete();
            $table->foreignId('distrito_id')->constrained('distritos')->restrictOnDelete();
            $table->unsignedInteger('mesas_onpe')->default(0);
            $table->unsignedInteger('electores_onpe')->default(0);
            $table->unsignedInteger('votos_validos_1v')->nullable();
            $table->timestamps();

            $table->unique(['proceso_electoral_id', 'distrito_id'], 'ref_dist_proceso_dist_uq');
        });

        Schema::create('referencia_votos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referencia_distrito_id')->constrained('referencias_distrito')->cascadeOnDelete();
            $table->foreignId('candidato_id')->constrained('candidatos')->cascadeOnDelete();
            $table->unsignedInteger('votos')->default(0);
            $table->timestamps();

            $table->unique(['referencia_distrito_id', 'candidato_id'], 'ref_votos_ref_cand_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referencia_votos');
        Schema::dropIfExists('referencias_distrito');
        Schema::dropIfExists('locales_votacion');
        Schema::dropIfExists('distritos');
        Schema::dropIfExists('provincias');
    }
};
