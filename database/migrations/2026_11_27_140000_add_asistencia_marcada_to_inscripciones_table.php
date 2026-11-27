<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscripciones', function (Blueprint $table) {
            $table->dateTime('asistencia_marcada_at')->nullable()->after('asistio');
            $table->string('asistencia_via', 10)->nullable()->after('asistencia_marcada_at');
        });
    }

    public function down(): void
    {
        Schema::table('inscripciones', function (Blueprint $table) {
            $table->dropColumn(['asistencia_marcada_at', 'asistencia_via']);
        });
    }
};
