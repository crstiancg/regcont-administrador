<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Clave generada por el sistema, cifrada con APP_KEY, para poder
            // reenviarla al personero. Se borra si la persona la cambia.
            $table->text('clave_inicial')->nullable()->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('clave_inicial');
        });
    }
};
