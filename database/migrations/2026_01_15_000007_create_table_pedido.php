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
        Schema::create('pedidos', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('cliente_id');
            $table->foreign('cliente_id')->references('id')->on('clientes')
                ->cascadeOnDelete();
            $table->text('notas_adicionales')->nullable();
            $table->timestamp('fecha_pedido')->useCurrent();
            $table->decimal('total', 10, 2)->default(0);
            $table->enum('estado', [
                'pendiente',
                'pagado',
                'enviado',
                'completado',
                'cancelado'
            ])->default('pendiente');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
