<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->unsignedBigInteger('venta_id')->nullable()->unique()->after('producto_id');
            $table->foreign('venta_id')->references('id')->on('ventas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropForeign(['venta_id']);
            $table->dropUnique(['venta_id']);
            $table->dropColumn('venta_id');
        });
    }
};
