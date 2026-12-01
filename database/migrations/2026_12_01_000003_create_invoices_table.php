<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Identificación DTE (Ministerio de Hacienda El Salvador)
            $table->string('tipo_dte', 2)->default('01')->index(); // 01 FE, 03 CCF, 05 NC, 14 FSE
            $table->string('codigo_generacion', 36)->unique();
            $table->string('numero_control', 31)->unique();
            $table->string('sello_recibido', 100)->nullable();
            $table->string('ambiente', 2)->default('00');
            $table->unsignedTinyInteger('tipo_modelo')->default(1); // 1 Previo, 2 Diferido
            $table->unsignedTinyInteger('tipo_operacion')->default(1); // 1 Normal, 2 Contingencia
            $table->date('fec_emi')->index();
            $table->time('hor_emi');
            $table->string('tipo_moneda', 3)->default('USD');

            // Documento relacionado (opcional, útil para Nota de Crédito 05)
            $table->string('doc_relacionado_tipo', 2)->nullable();
            $table->string('doc_relacionado_numero', 36)->nullable();
            $table->date('doc_relacionado_fecha')->nullable();

            // Condición y pago
            $table->unsignedTinyInteger('condicion_operacion')->default(1); // CAT-016: 1 Contado, 2 Crédito, 3 Otro
            $table->string('forma_pago', 2)->default('01'); // CAT-017: 01 Efectivo, 02 Débito, 03 Crédito, 05 Transferencia...
            $table->string('plazo', 2)->nullable(); // 01 Días, 02 Meses, 03 Años
            $table->unsignedInteger('periodo')->nullable();

            // Resumen de montos (USD)
            $table->decimal('total_no_suj', 12, 2)->default(0);
            $table->decimal('total_exenta', 12, 2)->default(0);
            $table->decimal('total_gravada', 12, 2)->default(0);
            $table->decimal('sub_total_ventas', 12, 2)->default(0);
            $table->decimal('descu_no_suj', 12, 2)->default(0);
            $table->decimal('descu_exenta', 12, 2)->default(0);
            $table->decimal('descu_gravada', 12, 2)->default(0);
            $table->decimal('total_descu', 12, 2)->default(0);
            $table->decimal('sub_total', 12, 2)->default(0);
            $table->decimal('total_iva', 12, 2)->default(0);
            $table->decimal('iva_rete1', 12, 2)->default(0);
            $table->decimal('rete_renta', 12, 2)->default(0);
            $table->decimal('monto_total_operacion', 12, 2)->default(0);
            $table->decimal('total_pagar', 12, 2)->default(0);
            $table->string('total_letras', 250)->default('');

            // Estado interno y observaciones
            $table->string('estado', 20)->default('Emitido')->index(); // Emitido, Pagado, Anulado
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
