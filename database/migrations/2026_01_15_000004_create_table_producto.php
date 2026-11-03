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
        
        Schema::create('productos', function (Blueprint $table) {
            $table->increments('id');
            $table->string('sku')->unique();
            $table->string('imagen')->nullable();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->string('marca')->nullable();
            $table->string('modelo');
            $table->decimal('precio', 10, 2)->default(0);
            $table->decimal('costo_pmp', 10, 2)->default(0);
            $table->integer('stock_fisico')->default(0);
            $table->integer('stock_reservado')->default(0);
            $table->integer('stock_seguridad')->default(0);
            $table->integer('punto_reorden')->default(0);
            $table->char('categoria_abc', 1)->nullable(); // A, B, or C
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
