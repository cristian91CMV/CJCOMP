<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producto_imagenes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('producto_id');
            $table->foreign('producto_id')->references('id')->on('productos')->cascadeOnDelete();
            $table->string('ruta');
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
            $table->index(['producto_id', 'orden']);
        });

        DB::table('productos')->whereNotNull('imagen')->orderBy('id')->chunkById(100, function ($productos) {
            foreach ($productos as $producto) {
                if ($producto->imagen !== '') {
                    DB::table('producto_imagenes')->insert([
                        'producto_id' => $producto->id, 'ruta' => $producto->imagen,
                        'orden' => 0, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
        Schema::table('productos', fn (Blueprint $table) => $table->dropColumn('imagen'));
    }

    public function down(): void
    {
        if (DB::table('producto_imagenes')->select('producto_id')->groupBy('producto_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('La galería contiene múltiples imágenes; revertir perdería información.');
        }
        Schema::table('productos', fn (Blueprint $table) => $table->string('imagen')->nullable());
        DB::table('producto_imagenes')->orderBy('id')->chunkById(100, function ($imagenes) {
            foreach ($imagenes as $imagen) {
                DB::table('productos')->where('id', $imagen->producto_id)->update(['imagen' => $imagen->ruta]);
            }
        });
        Schema::dropIfExists('producto_imagenes');
    }
};
