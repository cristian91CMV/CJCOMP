<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $userIdType = Schema::getColumnType('users', 'id');
        $userIdColumn = match ($userIdType) {
            'bigint' => 'unsignedBigInteger',
            'int', 'integer' => 'unsignedInteger',
            default => throw new \RuntimeException("Tipo no compatible para users.id: {$userIdType}"),
        };

        if (! Schema::hasColumn('servicios', 'tecnico_id')) {
            Schema::table('servicios', function (Blueprint $table) use ($userIdColumn): void {
                $table->{$userIdColumn}('tecnico_id')->nullable()->after('cliente_id');
            });
        } elseif (
            (Schema::getColumnType('servicios', 'tecnico_id') === 'bigint')
            !== ($userIdType === 'bigint')
        ) {
            Schema::table('servicios', function (Blueprint $table) use ($userIdColumn): void {
                $table->{$userIdColumn}('tecnico_id')->nullable()->change();
            });
        }

        if (! Schema::hasColumn('servicios', 'diagnostico_tecnico')) {
            Schema::table('servicios', function (Blueprint $table): void {
                $table->text('diagnostico_tecnico')->nullable()->after('descripcion');
            });
        }

        if (! Schema::hasColumn('servicios', 'observaciones_tecnicas')) {
            Schema::table('servicios', function (Blueprint $table): void {
                $table->text('observaciones_tecnicas')->nullable()->after('diagnostico_tecnico');
            });
        }

        $serviceIndexes = Schema::getIndexes('servicios');
        if (! collect($serviceIndexes)->contains(fn (array $index): bool => $index['columns'] === ['tecnico_id'])) {
            Schema::table('servicios', function (Blueprint $table): void {
                $table->index('tecnico_id');
            });
        }

        $serviceForeignKeys = Schema::getForeignKeys('servicios');
        if (! collect($serviceForeignKeys)->contains(
            fn (array $key): bool => $key['columns'] === ['tecnico_id']
                && $key['foreign_table'] === 'users'
                && $key['foreign_columns'] === ['id']
        )) {
            Schema::table('servicios', function (Blueprint $table): void {
                $table->foreign('tecnico_id')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('evidencias', 'disco')) {
            Schema::table('evidencias', function (Blueprint $table): void {
                $table->string('disco', 20)->default('public');
            });
        }

        if (! Schema::hasColumn('evidencias', 'usuario_id')) {
            Schema::table('evidencias', function (Blueprint $table) use ($userIdColumn): void {
                $table->{$userIdColumn}('usuario_id')->nullable();
            });
        }

        $evidenceForeignKeys = Schema::getForeignKeys('evidencias');
        if (! collect($evidenceForeignKeys)->contains(
            fn (array $key): bool => $key['columns'] === ['usuario_id']
                && $key['foreign_table'] === 'users'
                && $key['foreign_columns'] === ['id']
        )) {
            Schema::table('evidencias', function (Blueprint $table): void {
                $table->foreign('usuario_id')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('historial_servicios') && ! Schema::hasColumn('historial_servicios', 'descripcion')) {
            Schema::table('historial_servicios', function (Blueprint $table): void {
                $table->text('descripcion')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('historial_servicios') && Schema::hasColumn('historial_servicios', 'descripcion')) {
            Schema::table('historial_servicios', function (Blueprint $table): void {
                $table->dropColumn('descripcion');
            });
        }

        if (Schema::hasTable('evidencias')) {
            if (Schema::hasColumn('evidencias', 'usuario_id')) {
                $hasForeignKey = collect(Schema::getForeignKeys('evidencias'))
                    ->contains(fn (array $key): bool => $key['columns'] === ['usuario_id']);
                if ($hasForeignKey) {
                    Schema::table('evidencias', function (Blueprint $table): void {
                        $table->dropForeign(['usuario_id']);
                    });
                }

                Schema::table('evidencias', function (Blueprint $table): void {
                    $table->dropColumn('usuario_id');
                });
            }

            if (Schema::hasColumn('evidencias', 'disco')) {
                Schema::table('evidencias', function (Blueprint $table): void {
                    $table->dropColumn('disco');
                });
            }
        }

        if (Schema::hasTable('servicios')) {
            if (Schema::hasColumn('servicios', 'tecnico_id')) {
                $hasForeignKey = collect(Schema::getForeignKeys('servicios'))
                    ->contains(fn (array $key): bool => $key['columns'] === ['tecnico_id']);
                if ($hasForeignKey) {
                    Schema::table('servicios', function (Blueprint $table): void {
                        $table->dropForeign(['tecnico_id']);
                    });
                }

                Schema::table('servicios', function (Blueprint $table): void {
                    if (collect(Schema::getIndexes('servicios'))
                        ->contains(fn (array $index): bool => $index['columns'] === ['tecnico_id'])) {
                        $table->dropIndex(['tecnico_id']);
                    }
                    $table->dropColumn('tecnico_id');
                });
            }

            foreach (['diagnostico_tecnico', 'observaciones_tecnicas'] as $column) {
                if (Schema::hasColumn('servicios', $column)) {
                    Schema::table('servicios', function (Blueprint $table) use ($column): void {
                        $table->dropColumn($column);
                    });
                }
            }
        }
    }
};
