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
        Schema::create('servicios', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nombre_servicio');
            $table->text('descripcion')->nullable();
            $table->enum('estado', [
                'pendiente',
                'iniciado',
                'en_progreso',
                'completado'
            ])->default('pendiente');
            $table->date('fecha_agendada');
            $table->decimal('costo_servicio', 10, 2)->default(0);
            $table->unsignedInteger('cliente_id');
            $table->foreign('cliente_id')->references('id')->on('clientes')
                ->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('servicios');
    }
};
