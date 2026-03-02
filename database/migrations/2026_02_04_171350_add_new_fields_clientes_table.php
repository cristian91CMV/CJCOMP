<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('ci_nit', 20)->nullable()->after('apellido_materno');
            $table->enum('expedido', ['LP', 'SC', 'CB', 'OR', 'PT', 'CH', 'TJ', 'BE', 'PA', 'EXT'])
                ->nullable()
                ->after('ci_nit');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn(['ci_nit', 'expedido']);
        });
    }
};
