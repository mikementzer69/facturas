<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issuer_settings', function (Blueprint $table) {
            $table->id();
            $table->string('nit', 20)->default('');
            $table->string('nrc', 20)->default('');
            $table->string('nombre', 250)->default('Mi Negocio Personal');
            $table->string('nombre_comercial', 150)->nullable();
            $table->string('cod_actividad', 10)->default('62010');
            $table->string('desc_actividad', 150)->default('Programación informática');
            $table->string('tipo_establecimiento', 2)->default('02'); // 01 Sucursal, 02 Casa Matriz
            $table->string('departamento', 2)->default('06'); // 06 San Salvador
            $table->string('municipio', 2)->default('14'); // 14 San Salvador Centro / San Salvador
            $table->string('complemento_direccion', 200)->default('San Salvador, El Salvador');
            $table->string('telefono', 30)->nullable();
            $table->string('correo', 100)->nullable();
            $table->string('cod_estable_mh', 4)->default('M001');
            $table->string('cod_punto_venta_mh', 4)->default('P001');
            $table->string('ambiente', 2)->default('00'); // 00 Pruebas, 01 Producción
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issuer_settings');
    }
};
