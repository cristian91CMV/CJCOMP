<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobantes', function (Blueprint $table) {
            $table->bigIncrements('id_comprobante');
            $table->unsignedBigInteger('id_compra');
            $table->foreign('id_compra')->references('id')->on('ventas')->restrictOnDelete();
            $table->string('imagen');
            $table->timestamp('fecha_envio');
            $table->enum('estado', ['pendiente', 'aprobado', 'rechazado'])->default('pendiente');
            $table->timestamps();
            $table->index(['id_compra', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes');
    }
};
