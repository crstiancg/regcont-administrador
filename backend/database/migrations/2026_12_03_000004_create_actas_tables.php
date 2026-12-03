<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estados_acta', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique();
            $table->boolean('computa')->default(true)->comment('Si suma a los resultados');
            $table->string('descripcion')->nullable();
            $table->string('color', 9)->nullable();
            $table->unsignedTinyInteger('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('actas', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->comment('Generado en el dispositivo: sincronización idempotente');
            $table->foreignId('mesa_id')->unique()->constrained('mesas')->cascadeOnDelete();
            $table->foreignId('estado_acta_id')->constrained('estados_acta')->restrictOnDelete();
            $table->unsignedSmallInteger('votos_blancos')->default(0);
            $table->unsignedSmallInteger('votos_nulos')->default(0);
            $table->unsignedSmallInteger('votos_impugnados')->default(0);
            $table->text('observaciones')->nullable();
            $table->enum('origen', ['campo', 'oficina', 'sms', 'importacion'])->default('oficina');
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('capturado_en')->nullable()->comment('Hora en el dispositivo');
            $table->dateTime('sincronizado_en')->nullable()->comment('Hora de llegada al servidor');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index('estado_acta_id');
        });

        Schema::create('acta_votos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acta_id')->constrained('actas')->cascadeOnDelete();
            $table->foreignId('candidato_id')->constrained('candidatos')->restrictOnDelete();
            $table->unsignedSmallInteger('votos')->default(0);
            $table->timestamps();

            $table->unique(['acta_id', 'candidato_id']);
        });

        Schema::create('acta_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acta_id')->constrained('actas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('accion', 20)->comment('creada, actualizada');
            $table->string('origen', 20);
            $table->json('datos_anteriores')->nullable();
            $table->json('datos_nuevos');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acta_historial');
        Schema::dropIfExists('acta_votos');
        Schema::dropIfExists('actas');
        Schema::dropIfExists('estados_acta');
    }
};
