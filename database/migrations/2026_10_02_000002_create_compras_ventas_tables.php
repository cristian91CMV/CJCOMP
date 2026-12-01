<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->string('proveedor_nombre');
            $table->string('proveedor_nit', 30)->nullable();
            $table->string('comprobante')->nullable();
            $table->dateTime('fecha');
            $table->enum('estado', ['borrador', 'confirmada', 'anulada'])->default('borrador');
            $table->decimal('total', 14, 2)->default(0);
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->index(['estado', 'fecha']);
        });

        Schema::create('ventas', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->unsignedInteger('cliente_id')->nullable();
            $table->foreign('cliente_id')->references('id')->on('clientes')->restrictOnDelete();
            $table->string('cliente_nombre')->nullable();
            $table->string('cliente_documento', 30)->nullable();
            $table->string('comprobante')->nullable();
            $table->dateTime('fecha');
            $table->enum('estado', ['borrador', 'confirmada', 'anulada'])->default('borrador');
            $table->decimal('total', 14, 2)->default(0);
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->index(['estado', 'fecha']);
        });

        Schema::create('detalle_compra', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('compra_id');
            $table->foreign('compra_id')->references('id')->on('compras')->restrictOnDelete();
            $table->unsignedInteger('producto_id');
            $table->foreign('producto_id')->references('id')->on('productos')->restrictOnDelete();
            $table->string('descripcion');
            $table->unsignedInteger('cantidad');
            $table->decimal('costo_unitario', 14, 4);
            $table->timestamps();
        });

        Schema::create('detalle_venta', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('venta_id');
            $table->foreign('venta_id')->references('id')->on('ventas')->restrictOnDelete();
            $table->unsignedInteger('producto_id');
            $table->foreign('producto_id')->references('id')->on('productos')->restrictOnDelete();
            $table->string('descripcion');
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unitario', 14, 2);
            $table->decimal('costo_unitario', 14, 4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_venta');
        Schema::dropIfExists('detalle_compra');
        Schema::dropIfExists('ventas');
        Schema::dropIfExists('compras');
    }
};
