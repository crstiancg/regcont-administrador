<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mesas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proceso_electoral_id')->constrained('procesos_electorales')->cascadeOnDelete();
            $table->foreignId('local_votacion_id')->constrained('locales_votacion')->restrictOnDelete();
            $table->char('numero', 6);
            $table->unsignedSmallInteger('electores_habiles')->nullable();
            $table->timestamps();

            $table->unique(['proceso_electoral_id', 'numero']);
        });

        Schema::create('personas', function (Blueprint $table) {
            $table->id();
            $table->char('dni', 8)->unique();
            $table->string('nombres');
            $table->string('apellidos');
            $table->char('celular', 9)->nullable();
            $table->timestamps();
        });

        // Un coordinador (responsable de la I.E.) por local y proceso
        Schema::create('coordinadores_local', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proceso_electoral_id')->constrained('procesos_electorales')->cascadeOnDelete();
            $table->foreignId('local_votacion_id')->constrained('locales_votacion')->restrictOnDelete();
            $table->foreignId('persona_id')->constrained('personas')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['proceso_electoral_id', 'local_votacion_id'], 'coord_local_proceso_local_uq');
        });

        Schema::create('personeros_mesa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mesa_id')->constrained('mesas')->cascadeOnDelete();
            $table->foreignId('persona_id')->constrained('personas')->restrictOnDelete();
            $table->enum('tipo', ['titular', 'alterno'])->default('titular');
            $table->timestamps();

            $table->unique(['mesa_id', 'tipo']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('persona_id')->nullable()->after('id')->constrained('personas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('persona_id');
        });
        Schema::dropIfExists('personeros_mesa');
        Schema::dropIfExists('coordinadores_local');
        Schema::dropIfExists('personas');
        Schema::dropIfExists('mesas');
    }
};
