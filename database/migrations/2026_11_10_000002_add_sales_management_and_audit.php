<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table): void {
            if (!Schema::hasColumn('ventas', 'anulado_at')) {
                $table->timestamp('anulado_at')->nullable();
            }
            if (!Schema::hasColumn('ventas', 'motivo_anulacion')) {
                $table->string('motivo_anulacion', 80)->nullable();
            }
            if (!Schema::hasColumn('ventas', 'observaciones_anulacion')) {
                $table->text('observaciones_anulacion')->nullable();
            }
            if (!Schema::hasColumn('ventas', 'entregada_at')) {
                $table->timestamp('entregada_at')->nullable();
            }
            if (!Schema::hasColumn('ventas', 'devuelta_at')) {
                $table->timestamp('devuelta_at')->nullable();
            }
            if (!Schema::hasColumn('ventas', 'observaciones_devolucion')) {
                $table->text('observaciones_devolucion')->nullable();
            }
            if (!Schema::hasColumn('ventas', 'reembolso_estado')) {
                $table->enum('reembolso_estado', ['no_aplica', 'pendiente', 'procesado'])->default('no_aplica');
            }
            if (!Schema::hasColumn('ventas', 'reembolso_observaciones')) {
                $table->text('reembolso_observaciones')->nullable();
            }
        });

        $this->ensureNullableUserReference('ventas', 'anulado_por');
        $this->ensureNullableUserReference('ventas', 'devuelta_por');

        Schema::table('comprobantes', function (Blueprint $table): void {
            if (!Schema::hasColumn('comprobantes', 'motivo_rechazo')) {
                $table->text('motivo_rechazo')->nullable();
            }
        });

        if (!Schema::hasColumn('reservas', 'cantidad')) {
            Schema::table('reservas', function (Blueprint $table): void {
                $table->unsignedInteger('cantidad')->default(1);
            });
        }
        if (!Schema::hasIndex('reservas', ['venta_id', 'producto_id'], 'unique')) {
            Schema::table('reservas', function (Blueprint $table): void {
                $table->unique(['venta_id', 'producto_id']);
            });
        }
        $singleSaleReservationIndex = collect(Schema::getIndexes('reservas'))
            ->first(fn (array $index): bool => $index['unique'] && $index['columns'] === ['venta_id']);
        if ($singleSaleReservationIndex !== null) {
            Schema::table('reservas', function (Blueprint $table) use ($singleSaleReservationIndex): void {
                $table->dropUnique($singleSaleReservationIndex['name']);
            });
        }

        if (!Schema::hasColumn('productos_items', 'venta_id')) {
            Schema::table('productos_items', function (Blueprint $table): void {
                $table->unsignedBigInteger('venta_id')->nullable();
            });
        }
        $this->ensureForeignKey('productos_items', 'venta_id', 'ventas', 'id', 'restrict');
        if (!Schema::hasIndex('productos_items', ['venta_id', 'producto_id', 'estado'])) {
            Schema::table('productos_items', function (Blueprint $table): void {
                $table->index(['venta_id', 'producto_id', 'estado']);
            });
        }

        if (!Schema::hasTable('historial_ventas')) {
            Schema::create('historial_ventas', function (Blueprint $table): void {
                $table->bigIncrements('id_historial');
                $table->unsignedBigInteger('venta_id');
                $table->foreign('venta_id')->references('id')->on('ventas')->restrictOnDelete();
                $table->string('accion', 80);
                $table->text('descripcion');
                $table->timestamp('fecha')->useCurrent();
                $table->index(['venta_id', 'fecha']);
            });
        }
        $this->ensureNullableUserReference('historial_ventas', 'id_usuario');
    }

    public function down(): void
    {
        $hasMultipleReservations = DB::table('reservas')
            ->select('venta_id')
            ->whereNotNull('venta_id')
            ->groupBy('venta_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
        if ($hasMultipleReservations) {
            throw new RuntimeException('Cannot restore one-reservation-per-sale while multi-product sale reservations exist.');
        }

        Schema::dropIfExists('historial_ventas');

        Schema::table('productos_items', function (Blueprint $table): void {
            $table->dropForeign(['venta_id']);
            $table->dropIndex(['venta_id', 'producto_id', 'estado']);
            $table->dropColumn('venta_id');
        });

        Schema::table('reservas', function (Blueprint $table): void {
            $table->dropUnique(['venta_id', 'producto_id']);
            $table->dropColumn('cantidad');
            $table->unique('venta_id');
        });

        Schema::table('comprobantes', function (Blueprint $table): void {
            $table->dropColumn('motivo_rechazo');
        });

        Schema::table('ventas', function (Blueprint $table): void {
            $table->dropForeign(['anulado_por']);
            $table->dropForeign(['devuelta_por']);
            $table->dropColumn([
                'anulado_at',
                'anulado_por',
                'motivo_anulacion',
                'observaciones_anulacion',
                'entregada_at',
                'reembolso_estado',
                'reembolso_observaciones',
                'devuelta_at',
                'devuelta_por',
                'observaciones_devolucion',
            ]);
        });
    }

    private function ensureNullableUserReference(string $tableName, string $column): void
    {
        $type = 'int unsigned';
        if (DB::getDriverName() === 'mysql') {
            $metadata = $this->getMySqlColumnMetadata('users', 'id');
            if ($metadata === null) {
                throw new RuntimeException('Unable to inspect users.id while adding sales audit references.');
            }

            $type = strtolower($metadata->column_type);
        }

        $expectedType = match (true) {
            str_starts_with($type, 'bigint unsigned') => 'bigint unsigned',
            str_starts_with($type, 'bigint') => 'bigint',
            str_starts_with($type, 'int unsigned') => 'int unsigned',
            str_starts_with($type, 'int') => 'int',
            default => throw new RuntimeException("Unsupported users.id type for sales audit reference: {$type}"),
        };

        if (!Schema::hasColumn($tableName, $column)) {
            Schema::table($tableName, function (Blueprint $table) use ($column, $expectedType): void {
                $this->defineNullableUserReferenceColumn($table, $column, $expectedType);
            });
        } elseif (DB::getDriverName() === 'mysql') {
            $metadata = $this->getMySqlColumnMetadata($tableName, $column);
            if ($metadata === null) {
                throw new RuntimeException("Unable to inspect {$tableName}.{$column}.");
            }
            $existingType = strtolower($metadata->column_type);
            $existingType = preg_replace('/\\s+(?:default\\s+.+|comment\\s+.+)$/i', '', $existingType);
            if ($existingType !== $expectedType) {
                $hasReference = collect(Schema::getForeignKeys($tableName))
                    ->contains(fn (array $key): bool => in_array($column, $key['columns'], true));
                $hasValues = DB::table($tableName)->whereNotNull($column)->exists();
                if ($hasReference || $hasValues) {
                    throw new RuntimeException(
                        "Cannot safely change {$tableName}.{$column} from {$existingType} to {$expectedType}."
                    );
                }

                Schema::table($tableName, function (Blueprint $table) use ($column, $expectedType): void {
                    $this->defineNullableUserReferenceColumn($table, $column, $expectedType, true);
                });
            }
        }

        $this->ensureForeignKey($tableName, $column, 'users', 'id', 'set null');
    }

    private function getMySqlColumnMetadata(string $tableName, string $column): ?object
    {
        return DB::selectOne(
            'SELECT COLUMN_TYPE AS column_type
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?',
            [$tableName, $column]
        );
    }

    private function defineNullableUserReferenceColumn(
        Blueprint $table,
        string $column,
        string $type,
        bool $change = false
    ): void {
        $definition = match ($type) {
            'bigint unsigned' => $table->unsignedBigInteger($column),
            'bigint' => $table->bigInteger($column),
            'int unsigned' => $table->unsignedInteger($column),
            'int' => $table->integer($column),
            default => throw new RuntimeException("Unsupported foreign key column type: {$type}"),
        };
        $definition->nullable();
        if ($change) {
            $definition->change();
        }
    }

    private function ensureForeignKey(
        string $tableName,
        string $column,
        string $referencedTable,
        string $referencedColumn,
        string $onDelete
    ): void {
        $exists = collect(Schema::getForeignKeys($tableName))->contains(
            fn (array $key): bool => $key['columns'] === [$column]
                && $key['foreign_table'] === $referencedTable
                && $key['foreign_columns'] === [$referencedColumn]
        );
        if ($exists) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($column, $referencedTable, $referencedColumn, $onDelete): void {
            $foreign = $table->foreign($column)->references($referencedColumn)->on($referencedTable);
            if ($onDelete === 'set null') {
                $foreign->nullOnDelete();
            } else {
                $foreign->restrictOnDelete();
            }
        });
    }
};
