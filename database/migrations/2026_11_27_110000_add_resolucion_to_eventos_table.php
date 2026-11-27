<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->string('resolucion_numero', 100)->nullable()->after('motivo_cancelacion');
            $table->string('resolucion_archivo')->nullable()->after('resolucion_numero');
        });
    }

    public function down(): void
    {
        Schema::table('eventos', function (Blueprint $table) {
            $table->dropColumn(['resolucion_numero', 'resolucion_archivo']);
        });
    }
};
