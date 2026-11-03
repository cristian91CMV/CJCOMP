<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Agregar columnas y actualizar enum 'estado' para incluir 'finalizado'
        Schema::table('servicios', function (Blueprint $table) {
            if (!Schema::hasColumn('servicios', 'fecha_estimada_entrega')) {
                $table->date('fecha_estimada_entrega')->nullable()->after('fecha_agendada');
            }
            if (!Schema::hasColumn('servicios', 'fecha_finalizacion')) {
                $table->dateTime('fecha_finalizacion')->nullable()->after('fecha_estimada_entrega');
            }
        });

        // Modificar enum (MySQL). Si usas otra DB adapta la sentencia.
        Schema::table('servicios', function (Blueprint $table) {
            $table->enum('estado', ['pendiente', 'iniciado', 'en_progreso', 'completado', 'finalizado'])
                ->default('pendiente')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revertir enum y eliminar columnas
        if (DB::table('servicios')->where('estado', 'finalizado')->exists()) {
            throw new RuntimeException('Existen servicios finalizados; no se puede retirar este estado.');
        }
        Schema::table('servicios', function (Blueprint $table) {
            $table->enum('estado', ['pendiente', 'iniciado', 'en_progreso', 'completado'])
                ->default('pendiente')->change();
        });

        Schema::table('servicios', function (Blueprint $table) {
            if (Schema::hasColumn('servicios', 'fecha_finalizacion')) {
                $table->dropColumn('fecha_finalizacion');
            }
            if (Schema::hasColumn('servicios', 'fecha_estimada_entrega')) {
                $table->dropColumn('fecha_estimada_entrega');
            }
        });
    }
};
