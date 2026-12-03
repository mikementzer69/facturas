<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issuer_settings', function (Blueprint $table) {
            $table->string('distrito', 2)->nullable()->after('municipio');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->string('distrito', 2)->nullable()->after('municipio');
        });
    }

    public function down(): void
    {
        Schema::table('issuer_settings', function (Blueprint $table) {
            $table->dropColumn('distrito');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('distrito');
        });
    }
};
