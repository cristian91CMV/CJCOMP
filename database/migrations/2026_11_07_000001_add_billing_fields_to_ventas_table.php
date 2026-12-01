<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->string('razon_social')->nullable();
            $table->string('nit', 30)->nullable();
            $table->string('metodo_pago', 30)->nullable();
            $table->timestamp('facturada_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn(['razon_social', 'nit', 'metodo_pago', 'facturada_at']);
        });
    }
};
