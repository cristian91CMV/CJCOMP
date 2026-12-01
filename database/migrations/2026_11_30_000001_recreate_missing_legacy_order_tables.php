<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pedidos')) {
            Schema::create('pedidos', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('cliente_id');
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
                    'cancelado',
                ])->default('pendiente');
                $table->timestamps();
            });
        } elseif (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE pedidos MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
            DB::statement('ALTER TABLE pedidos MODIFY cliente_id BIGINT UNSIGNED NOT NULL');

            if (! collect(Schema::getForeignKeys('pedidos'))->contains(
                fn (array $foreignKey): bool => in_array('cliente_id', $foreignKey['columns'], true)
            )) {
                Schema::table('pedidos', function (Blueprint $table) {
                    $table->foreign('cliente_id')->references('id')->on('clientes')
                        ->cascadeOnDelete();
                });
            }
        }

        if (! Schema::hasTable('detalle_orden')) {
            Schema::create('detalle_orden', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('producto_id');
                $table->foreign('producto_id')->references('id')->on('productos')
                    ->cascadeOnDelete();
                $table->unsignedBigInteger('pedido_id');
                $table->foreign('pedido_id')->references('id')->on('pedidos')
                    ->cascadeOnDelete();
                $table->integer('cantidad')->default(1);
                $table->decimal('precio_unitario', 10, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_orden');
        Schema::dropIfExists('pedidos');
    }
};
