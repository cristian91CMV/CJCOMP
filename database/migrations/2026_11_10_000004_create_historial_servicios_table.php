<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('historial_servicios')) {
            Schema::create('historial_servicios', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $this->addReferenceColumn($table, 'servicio_id', 'servicios', 'id');
                $this->addReferenceColumn($table, 'cliente_id', 'clientes', 'id');
                $this->addReferenceColumn($table, 'usuario_id', 'users', 'id', true);
                $table->string('evento', 40);
                $table->string('estado_anterior', 30)->nullable();
                $table->string('estado_nuevo', 30)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['cliente_id', 'created_at']);
                $table->index(['servicio_id', 'created_at']);
            });
        }

        $this->ensureReferenceColumn('servicio_id', 'servicios', 'id', false);
        $this->ensureReferenceColumn('cliente_id', 'clientes', 'id', false);
        $this->ensureReferenceColumn('usuario_id', 'users', 'id', true);
        $this->ensureIndexes();
        $this->ensureForeignKeys();

        DB::table('servicios')
            ->orderBy('id')
            ->chunkById(200, function ($servicios): void {
                foreach ($servicios as $servicio) {
                    $alreadyRecorded = DB::table('historial_servicios')
                        ->where('servicio_id', $servicio->id)
                        ->where('evento', 'servicio_existente')
                        ->exists();

                    if ($alreadyRecorded) {
                        continue;
                    }

                    $usuarioId = $servicio->deleted_by_admin_id ?? null;
                    if ($usuarioId && ! DB::table('users')->where('id', $usuarioId)->exists()) {
                        $usuarioId = null;
                    }

                    DB::table('historial_servicios')->insert([
                        'servicio_id' => $servicio->id,
                        'cliente_id' => $servicio->cliente_id,
                        'usuario_id' => $usuarioId,
                        'evento' => $servicio->deleted_at ? 'servicio_archivado' : 'servicio_existente',
                        'estado_anterior' => null,
                        'estado_nuevo' => $servicio->estado,
                        'created_at' => $servicio->deleted_at ?? $servicio->created_at ?? now(),
                    ]);
                }
            });
    }

    private function addReferenceColumn(
        Blueprint $table,
        string $column,
        string $referencedTable,
        string $referencedColumn,
        bool $nullable = false
    ): void {
        $definition = $this->columnDefinition($table, $column, $referencedTable, $referencedColumn);

        if ($nullable) {
            $definition->nullable();
        }
    }

    private function ensureReferenceColumn(
        string $column,
        string $referencedTable,
        string $referencedColumn,
        bool $nullable
    ): void {
        if (! Schema::hasColumn('historial_servicios', $column)) {
            Schema::table('historial_servicios', function (Blueprint $table) use (
                $column,
                $referencedTable,
                $referencedColumn,
                $nullable
            ): void {
                $this->addReferenceColumn($table, $column, $referencedTable, $referencedColumn, $nullable);
            });

            return;
        }

        $actualType = $this->normalizeType(Schema::getColumnType('historial_servicios', $column, true));
        $referencedType = $this->normalizeType(Schema::getColumnType($referencedTable, $referencedColumn, true));

        if ($actualType === $referencedType) {
            return;
        }

        Schema::table('historial_servicios', function (Blueprint $table) use (
            $column,
            $referencedTable,
            $referencedColumn,
            $nullable
        ): void {
            $definition = $this->columnDefinition($table, $column, $referencedTable, $referencedColumn);

            if ($nullable) {
                $definition->nullable();
            }

            $definition->change();
        });
    }

    private function columnDefinition(
        Blueprint $table,
        string $column,
        string $referencedTable,
        string $referencedColumn
    ): mixed {
        $type = strtolower(Schema::getColumnType($referencedTable, $referencedColumn, true));
        $typeName = preg_replace('/\s*\(.*$/', '', $type);
        $typeName = preg_replace('/\s+unsigned$/', '', $typeName);
        $unsigned = str_contains($type, 'unsigned') && DB::connection()->getDriverName() !== 'sqlite';

        return match ($typeName) {
            'tinyint' => $unsigned ? $table->unsignedTinyInteger($column) : $table->tinyInteger($column),
            'smallint' => $unsigned ? $table->unsignedSmallInteger($column) : $table->smallInteger($column),
            'mediumint' => $unsigned ? $table->unsignedMediumInteger($column) : $table->mediumInteger($column),
            'int', 'integer' => $unsigned ? $table->unsignedInteger($column) : $table->integer($column),
            'bigint' => $unsigned ? $table->unsignedBigInteger($column) : $table->bigInteger($column),
            default => throw new \RuntimeException(
                "Unsupported key type [{$type}] on [{$referencedTable}.{$referencedColumn}]."
            ),
        };
    }

    private function normalizeType(string $type): string
    {
        return preg_replace('/\s+/', ' ', strtolower(trim($type)));
    }

    private function ensureIndexes(): void
    {
        if (! Schema::hasIndex('historial_servicios', ['cliente_id', 'created_at'])) {
            Schema::table('historial_servicios', function (Blueprint $table): void {
                $table->index(['cliente_id', 'created_at']);
            });
        }

        if (! Schema::hasIndex('historial_servicios', ['servicio_id', 'created_at'])) {
            Schema::table('historial_servicios', function (Blueprint $table): void {
                $table->index(['servicio_id', 'created_at']);
            });
        }
    }

    private function ensureForeignKeys(): void
    {
        $foreignKeys = Schema::getForeignKeys('historial_servicios');
        $references = [
            'servicio_id' => ['table' => 'servicios', 'column' => 'id', 'delete' => 'restrict'],
            'cliente_id' => ['table' => 'clientes', 'column' => 'id', 'delete' => 'restrict'],
            'usuario_id' => ['table' => 'users', 'column' => 'id', 'delete' => 'set null'],
        ];

        foreach ($references as $column => $reference) {
            $exists = collect($foreignKeys)->contains(
                fn (array $foreignKey): bool => $foreignKey['columns'] === [$column]
                    && $foreignKey['foreign_table'] === $reference['table']
                    && $foreignKey['foreign_columns'] === [$reference['column']]
            );

            if ($exists) {
                continue;
            }

            Schema::table('historial_servicios', function (Blueprint $table) use ($column, $reference): void {
                $foreign = $table->foreign($column)
                    ->references($reference['column'])
                    ->on($reference['table']);

                if ($reference['delete'] === 'set null') {
                    $foreign->nullOnDelete();
                } else {
                    $foreign->restrictOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_servicios');
    }
};
