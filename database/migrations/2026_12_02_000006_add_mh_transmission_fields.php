<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issuer_settings', function (Blueprint $table) {
            $table->text('token_cache')->nullable()->after('mh_password');
            $table->timestamp('token_expires_at')->nullable()->after('token_cache');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('estado_mh', 25)->default('PENDIENTE')->index()->after('estado');
            $table->string('fh_procesamiento', 40)->nullable()->after('sello_recibido');
            $table->json('observaciones_mh')->nullable()->after('fh_procesamiento');
            $table->json('respuesta_mh')->nullable()->after('observaciones_mh');
            $table->longText('jws_firmado')->nullable()->after('respuesta_mh');
            $table->longText('dte_json')->nullable()->after('jws_firmado');
        });
    }

    public function down(): void
    {
        Schema::table('issuer_settings', function (Blueprint $table) {
            $table->dropColumn(['token_cache', 'token_expires_at']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'estado_mh',
                'fh_procesamiento',
                'observaciones_mh',
                'respuesta_mh',
                'jws_firmado',
                'dte_json',
            ]);
        });
    }
};
