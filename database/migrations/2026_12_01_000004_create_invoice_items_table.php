<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->unsignedInteger('num_item')->default(1);
            $table->unsignedTinyInteger('tipo_item')->default(2); // CAT-011: 1 Bienes, 2 Servicios, 3 Ambos
            $table->string('codigo', 25)->nullable();
            $table->string('uni_medida', 4)->default('59'); // CAT-014: 59 Unidad, 99 Otra
            $table->string('descripcion', 1000);
            $table->decimal('cantidad', 12, 4)->default(1);
            $table->decimal('precio_uni', 12, 4)->default(0);
            $table->decimal('monto_descu', 12, 2)->default(0);
            $table->string('tipo_venta', 15)->default('gravada'); // gravada, exenta, no_sujeta
            $table->decimal('venta_no_suj', 12, 2)->default(0);
            $table->decimal('venta_exenta', 12, 2)->default(0);
            $table->decimal('venta_gravada', 12, 2)->default(0);
            $table->decimal('iva_item', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
