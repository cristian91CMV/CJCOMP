<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(0);
        });

        DB::table('productos')->update(['stock' => DB::raw('stock_fisico')]);

        Schema::table('compras', function (Blueprint $table) {
            $table->renameColumn('proveedor_nombre', 'razon_social');
            $table->renameColumn('proveedor_nit', 'nit');
        });

        Schema::table('detalle_compra', function (Blueprint $table) {
            $table->renameColumn('cantidad', 'cantidad_compra');
            $table->renameColumn('costo_unitario', 'costo_compra');
        });

        Schema::table('productos_items', function (Blueprint $table) {
            $table->decimal('costo_unitario', 14, 4)->nullable();
        });

        Schema::table('detalle_venta', function (Blueprint $table) {
            $table->decimal('costo_unitario', 14, 4)->nullable()->change();
        });

        foreach (DB::table('productos')->select('id', 'costo_pmp')->orderBy('id')->get() as $producto) {
            if ($producto->costo_pmp > 0) {
                DB::table('productos_items')
                    ->where('producto_id', $producto->id)
                    ->whereNull('costo_unitario')
                    ->update(['costo_unitario' => $producto->costo_pmp]);
            }
        }

        Schema::create('kardex', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('producto_id');
            $table->foreign('producto_id')->references('id')->on('productos')->restrictOnDelete();
            $table->dateTime('fecha');
            $table->enum('tipo_movimiento', ['entrada', 'salida', 'ajuste']);
            $table->unsignedInteger('cantidad');
            $table->decimal('costo_unitario', 14, 4)->nullable();
            $table->unsignedBigInteger('compra_id')->nullable();
            $table->foreign('compra_id')->references('id')->on('compras')->restrictOnDelete();
            $table->unsignedBigInteger('venta_id')->nullable();
            $table->foreign('venta_id')->references('id')->on('ventas')->restrictOnDelete();
            $table->timestamps();
            $table->index(['producto_id', 'fecha']);
        });

        $now = now();
        foreach (DB::table('productos')->where('stock', '>', 0)->orderBy('id')->get() as $producto) {
            DB::table('kardex')->insert([
                'producto_id' => $producto->id,
                'fecha' => $producto->created_at ?? $now,
                'tipo_movimiento' => 'entrada',
                'cantidad' => $producto->stock,
                'costo_unitario' => $producto->costo_pmp > 0 ? $producto->costo_pmp : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('productos', function (Blueprint $table) {
            $table->dropUnique('productos_sku_unique');
            $table->dropColumn([
                'sku',
                'descripcion',
                'modelo',
                'costo_pmp',
                'stock_fisico',
                'stock_seguridad',
                'punto_reorden',
                'categoria_abc',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('sku')->nullable();
            $table->text('descripcion')->nullable();
            $table->string('modelo')->nullable();
            $table->decimal('costo_pmp', 10, 2)->default(0);
            $table->unsignedInteger('stock_fisico')->default(0);
            $table->unsignedInteger('stock_seguridad')->default(0);
            $table->unsignedInteger('punto_reorden')->default(0);
            $table->char('categoria_abc', 1)->nullable();
        });

        foreach (DB::table('productos')->select('id', 'stock')->orderBy('id')->get() as $producto) {
            DB::table('productos')->where('id', $producto->id)->update([
                'sku' => 'LEGACY-'.$producto->id,
                'stock_fisico' => $producto->stock,
            ]);
        }

        Schema::table('productos', function (Blueprint $table) {
            $table->unique('sku');
            $table->dropColumn('stock');
        });

        Schema::dropIfExists('kardex');

        Schema::table('productos_items', function (Blueprint $table) {
            $table->dropColumn('costo_unitario');
        });

        Schema::table('detalle_compra', function (Blueprint $table) {
            $table->renameColumn('cantidad_compra', 'cantidad');
            $table->renameColumn('costo_compra', 'costo_unitario');
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->renameColumn('razon_social', 'proveedor_nombre');
            $table->renameColumn('nit', 'proveedor_nit');
        });
    }
};
