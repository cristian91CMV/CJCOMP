<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('datos_fiscales_venta', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('venta_id')->unique();
            $table->foreign('venta_id')->references('id')->on('ventas')->restrictOnDelete();
            $table->string('razon_social')->nullable();
            $table->string('nit', 30)->nullable();
            $table->timestamps();
        });

        DB::table('ventas')
            ->where(function ($query): void {
                $query->whereNotNull('razon_social')->orWhereNotNull('nit');
            })
            ->orderBy('id')
            ->chunkById(200, function ($ventas): void {
                $now = now();
                $datos = $ventas->map(fn ($venta) => [
                    'venta_id' => $venta->id,
                    'razon_social' => $venta->razon_social,
                    'nit' => $venta->nit,
                    'created_at' => $venta->created_at ?? $now,
                    'updated_at' => $venta->updated_at ?? $now,
                ])->all();

                DB::table('datos_fiscales_venta')->insert($datos);
            });

        DB::table('ventas')
            ->whereNotNull('comprobante')
            ->orderBy('id')
            ->chunkById(200, function ($ventas): void {
                foreach ($ventas as $venta) {
                    $alreadyCopied = DB::table('comprobantes')
                        ->where('id_compra', $venta->id)
                        ->where('imagen', $venta->comprobante)
                        ->exists();

                    if ($alreadyCopied) {
                        continue;
                    }

                    DB::table('comprobantes')->insert([
                        'id_compra' => $venta->id,
                        'imagen' => $venta->comprobante,
                        'fecha_envio' => $venta->fecha,
                        'estado' => match ($venta->estado) {
                            'confirmada' => 'aprobado',
                            'anulada' => 'rechazado',
                            default => 'pendiente',
                        },
                        'created_at' => $venta->created_at ?? now(),
                        'updated_at' => $venta->updated_at ?? now(),
                    ]);
                }
            });

        Schema::table('comprobantes', function (Blueprint $table): void {
            $table->dropForeign(['id_compra']);
            $table->dropIndex(['id_compra', 'estado']);
            $table->renameColumn('id_compra', 'venta_id');
        });

        Schema::table('comprobantes', function (Blueprint $table): void {
            $table->foreign('venta_id')->references('id')->on('ventas')->restrictOnDelete();
            $table->index(['venta_id', 'estado']);
        });

        Schema::table('ventas', function (Blueprint $table): void {
            $table->dropColumn([
                'cliente_nombre',
                'cliente_documento',
                'comprobante',
                'razon_social',
                'nit',
                'total',
            ]);
        });

        Schema::table('compras', function (Blueprint $table): void {
            $table->dropColumn('total');
        });

        Schema::table('kardex', function (Blueprint $table): void {
            $table->renameColumn('cantidad', 'cantidad_movimiento');
            $table->renameColumn('costo_unitario', 'costo_movimiento');
        });
    }

    public function down(): void
    {
        Schema::table('kardex', function (Blueprint $table): void {
            $table->renameColumn('cantidad_movimiento', 'cantidad');
            $table->renameColumn('costo_movimiento', 'costo_unitario');
        });

        Schema::table('ventas', function (Blueprint $table): void {
            $table->string('cliente_nombre')->nullable();
            $table->string('cliente_documento', 30)->nullable();
            $table->string('comprobante')->nullable();
            $table->string('razon_social')->nullable();
            $table->string('nit', 30)->nullable();
            $table->decimal('total', 14, 2)->default(0);
        });

        Schema::table('compras', function (Blueprint $table): void {
            $table->decimal('total', 14, 2)->default(0);
        });

        DB::table('ventas')
            ->orderBy('id')
            ->chunkById(200, function ($ventas): void {
                foreach ($ventas as $venta) {
                    $cliente = $venta->cliente_id === null ? null : DB::table('clientes')
                        ->leftJoin('users', 'users.id', '=', 'clientes.user_id')
                        ->where('clientes.id', $venta->cliente_id)
                        ->first(['clientes.nombre', 'clientes.apellido_paterno', 'clientes.apellido_materno', 'clientes.ci_nit', 'users.name as user_name']);
                    $datosFiscales = DB::table('datos_fiscales_venta')->where('venta_id', $venta->id)->first();
                    $comprobante = DB::table('comprobantes')->where('venta_id', $venta->id)
                        ->orderBy('id_comprobante')
                        ->value('imagen');
                    $total = DB::table('detalle_venta')
                        ->where('venta_id', $venta->id)
                        ->selectRaw('COALESCE(ROUND(SUM(cantidad * precio_unitario), 2), 0) AS total')
                        ->value('total');

                    DB::table('ventas')->where('id', $venta->id)->update([
                        'cliente_nombre' => $cliente?->user_name
                            ?? trim(implode(' ', array_filter([
                                $cliente?->nombre,
                                $cliente?->apellido_paterno,
                                $cliente?->apellido_materno,
                            ]))),
                        'cliente_documento' => $cliente?->ci_nit,
                        'razon_social' => $datosFiscales?->razon_social,
                        'nit' => $datosFiscales?->nit,
                        'comprobante' => $comprobante,
                        'total' => $total ?? 0,
                    ]);
                }
            });

        Schema::table('comprobantes', function (Blueprint $table): void {
            $table->dropForeign(['venta_id']);
            $table->dropIndex(['venta_id', 'estado']);
            $table->renameColumn('venta_id', 'id_compra');
        });

        Schema::table('comprobantes', function (Blueprint $table): void {
            $table->foreign('id_compra')->references('id')->on('ventas')->restrictOnDelete();
            $table->index(['id_compra', 'estado']);
        });

        Schema::dropIfExists('datos_fiscales_venta');
    }
};
