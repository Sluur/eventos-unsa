<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disertante_evento', function (Blueprint $table) {
            $table->string('certificado_numero', 20)->nullable()->unique()->after('evento_id');
            $table->string('certificado_codigo', 12)->nullable()->unique()->after('certificado_numero');
        });
    }

    public function down(): void
    {
        Schema::table('disertante_evento', function (Blueprint $table) {
            $table->dropUnique(['certificado_numero']);
            $table->dropUnique(['certificado_codigo']);
            $table->dropColumn(['certificado_numero', 'certificado_codigo']);
        });
    }
};
