<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issuer_settings', function (Blueprint $table) {
            // Códigos de establecimiento local (y hacer opcionales los MH)
            $table->string('cod_estable', 4)->default('M001')->after('correo');
            $table->string('cod_punto_venta', 4)->default('P001')->after('cod_estable');
            $table->string('cod_estable_mh', 4)->nullable()->change();
            $table->string('cod_punto_venta_mh', 4)->nullable()->change();

            // Credenciales API Ministerio de Hacienda y Certificado Digital (.crt)
            $table->string('mh_user', 30)->nullable()->after('ambiente');
            $table->text('mh_password')->nullable()->after('mh_user');
            $table->string('certificado_path', 255)->nullable()->after('mh_password');
            $table->text('certificado_password')->nullable()->after('certificado_path');

            // Correo saliente corporativo (SMTP propio por Emisor - Opcional)
            $table->string('smtp_host', 150)->nullable()->after('certificado_password');
            $table->unsignedInteger('smtp_port')->nullable()->after('smtp_host');
            $table->string('smtp_encryption', 10)->nullable()->after('smtp_port'); // tls, ssl, none
            $table->string('smtp_username', 150)->nullable()->after('smtp_encryption');
            $table->text('smtp_password')->nullable()->after('smtp_username');
            $table->string('smtp_from_address', 150)->nullable()->after('smtp_password');
            $table->string('smtp_from_name', 150)->nullable()->after('smtp_from_address');
        });
    }

    public function down(): void
    {
        Schema::table('issuer_settings', function (Blueprint $table) {
            $table->dropColumn([
                'cod_estable',
                'cod_punto_venta',
                'mh_user',
                'mh_password',
                'certificado_path',
                'certificado_password',
                'smtp_host',
                'smtp_port',
                'smtp_encryption',
                'smtp_username',
                'smtp_password',
                'smtp_from_address',
                'smtp_from_name',
            ]);
        });
    }
};
