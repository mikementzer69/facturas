<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_documento', 2)->default('13'); // CAT-022: 36 NIT, 13 DUI, 02 Carnet, 03 Pasaporte, 37 Otro
            $table->string('num_documento', 30)->index();
            $table->string('nrc', 20)->nullable()->index();
            $table->string('nombre', 250);
            $table->string('nombre_comercial', 150)->nullable();
            $table->string('cod_actividad', 10)->nullable();
            $table->string('desc_actividad', 150)->nullable();
            $table->string('departamento', 2)->default('06');
            $table->string('municipio', 2)->default('14');
            $table->string('complemento_direccion', 200)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('correo', 100)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
