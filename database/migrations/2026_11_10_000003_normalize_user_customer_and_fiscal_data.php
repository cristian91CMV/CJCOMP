<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('username')->nullable();
            });
        }

        if (Schema::hasColumn('clientes', 'usuario')) {
            DB::table('clientes')
                ->whereNotNull('usuario')
                ->where('usuario', '<>', '')
                ->orderBy('id')
                ->chunkById(200, function ($clientes): void {
                    foreach ($clientes as $cliente) {
                        DB::table('users')
                            ->where('id', $cliente->user_id)
                            ->whereNull('username')
                            ->update(['username' => $cliente->usuario]);
                    }
                });
        }

        $duplicateUsername = DB::table('users')
            ->select('username')
            ->whereNotNull('username')
            ->groupBy('username')
            ->havingRaw('COUNT(*) > 1')
            ->value('username');

        if ($duplicateUsername !== null) {
            throw new RuntimeException(
                "Duplicate username '{$duplicateUsername}' found in users; resolve it before applying this migration."
            );
        }

        $usernameIndexExists = collect(Schema::getIndexes('users'))->contains(
            fn (array $index): bool => $index['columns'] === ['username'] && $index['unique']
        );
        if (! $usernameIndexExists) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unique('username');
            });
        }

        if (Schema::hasColumn('clientes', 'usuario')) {
            Schema::table('clientes', function (Blueprint $table): void {
                $table->dropColumn('usuario');
            });
        }

        $clienteIdType = $this->getColumnType('clientes', 'id');
        if (! Schema::hasTable('datos_fiscales')) {
            Schema::create('datos_fiscales', function (Blueprint $table) use ($clienteIdType): void {
                $table->bigIncrements('id');
                $this->defineClienteReferenceColumn($table, $clienteIdType);
                $table->string('razon_social')->nullable();
                $table->string('nit', 30)->nullable();
                $table->timestamps();
            });
        }

        $this->ensureClienteReferenceColumn($clienteIdType);
        $this->ensureClienteUniqueIndex();
        $this->ensureClienteForeignKey();

        $this->seedFiscalProfilesFromSales();
    }

    public function down(): void
    {
        if (Schema::hasTable('datos_fiscales') && DB::table('datos_fiscales')->exists()) {
            throw new RuntimeException(
                'Cannot roll back customer fiscal profiles without losing profile data; export or migrate those records first.'
            );
        }

        if (! Schema::hasColumn('clientes', 'usuario')) {
            Schema::table('clientes', function (Blueprint $table): void {
                $table->string('usuario')->nullable();
            });
        }

        if (Schema::hasColumn('users', 'username')) {
            DB::table('clientes')
                ->join('users', 'users.id', '=', 'clientes.user_id')
                ->whereNotNull('users.username')
                ->update(['clientes.usuario' => DB::raw('users.username')]);

            foreach (Schema::getIndexes('users') as $index) {
                if ($index['columns'] === ['username'] && $index['unique']) {
                    Schema::table('users', function (Blueprint $table) use ($index): void {
                        $table->dropUnique($index['name']);
                    });
                    break;
                }
            }

            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('username');
            });
        }

        Schema::dropIfExists('datos_fiscales');
    }

    private function seedFiscalProfilesFromSales(): void
    {
        if (! Schema::hasTable('datos_fiscales_venta')) {
            return;
        }

        DB::table('clientes')
            ->orderBy('id')
            ->chunkById(200, function ($clientes): void {
                $clienteIds = $clientes->pluck('id')->all();
                $snapshots = DB::table('datos_fiscales_venta')
                    ->join('ventas', 'ventas.id', '=', 'datos_fiscales_venta.venta_id')
                    ->whereIn('ventas.cliente_id', $clienteIds)
                    ->where(function ($query): void {
                        $query->whereNotNull('datos_fiscales_venta.razon_social')
                            ->orWhereNotNull('datos_fiscales_venta.nit');
                    })
                    ->orderByDesc('ventas.fecha')
                    ->orderByDesc('ventas.id')
                    ->get([
                        'ventas.cliente_id',
                        'datos_fiscales_venta.razon_social',
                        'datos_fiscales_venta.nit',
                        'datos_fiscales_venta.created_at',
                        'datos_fiscales_venta.updated_at',
                    ]);

                foreach ($snapshots->unique('cliente_id') as $snapshot) {
                    if (DB::table('datos_fiscales')->where('cliente_id', $snapshot->cliente_id)->exists()) {
                        continue;
                    }

                    DB::table('datos_fiscales')->insert([
                        'cliente_id' => $snapshot->cliente_id,
                        'razon_social' => $snapshot->razon_social,
                        'nit' => $snapshot->nit,
                        'created_at' => $snapshot->created_at ?? now(),
                        'updated_at' => $snapshot->updated_at ?? now(),
                    ]);
                }
            });
    }

    private function getColumnType(string $tableName, string $column): string
    {
        if (DB::getDriverName() !== 'mysql') {
            return 'int unsigned';
        }

        $metadata = DB::selectOne(
            'SELECT COLUMN_TYPE AS column_type
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?',
            [$tableName, $column]
        );
        if ($metadata === null) {
            throw new RuntimeException("Unable to inspect {$tableName}.{$column}.");
        }

        $actualType = strtolower($metadata->column_type);

        return match (true) {
            str_starts_with($actualType, 'bigint unsigned') => 'bigint unsigned',
            str_starts_with($actualType, 'bigint') => 'bigint',
            str_starts_with($actualType, 'int unsigned') => 'int unsigned',
            str_starts_with($actualType, 'int') => 'int',
            default => throw new RuntimeException(
                "Unsupported {$tableName}.{$column} type for fiscal profile reference: {$actualType}"
            ),
        };
    }

    private function ensureClienteReferenceColumn(string $expectedType): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $actualType = $this->getColumnType('datos_fiscales', 'cliente_id');
        if ($actualType === $expectedType) {
            return;
        }

        $hasReference = collect(Schema::getForeignKeys('datos_fiscales'))
            ->contains(fn (array $key): bool => in_array('cliente_id', $key['columns'], true));
        $hasValues = DB::table('datos_fiscales')->whereNotNull('cliente_id')->exists();
        if ($hasReference || $hasValues) {
            throw new RuntimeException(
                "Cannot safely change datos_fiscales.cliente_id from {$actualType} to {$expectedType}."
            );
        }

        Schema::table('datos_fiscales', function (Blueprint $table) use ($expectedType): void {
            $this->defineClienteReferenceColumn($table, $expectedType, true);
        });
    }

    private function defineClienteReferenceColumn(
        Blueprint $table,
        string $type,
        bool $change = false
    ): void {
        $definition = match ($type) {
            'bigint unsigned' => $table->unsignedBigInteger('cliente_id'),
            'bigint' => $table->bigInteger('cliente_id'),
            'int unsigned' => $table->unsignedInteger('cliente_id'),
            'int' => $table->integer('cliente_id'),
            default => throw new RuntimeException("Unsupported foreign key column type: {$type}"),
        };
        if (! $change) {
            $definition->unique();
        } else {
            $definition->change();
        }
    }

    private function ensureClienteUniqueIndex(): void
    {
        $exists = collect(Schema::getIndexes('datos_fiscales'))->contains(
            fn (array $index): bool => $index['columns'] === ['cliente_id'] && $index['unique']
        );
        if (! $exists) {
            Schema::table('datos_fiscales', function (Blueprint $table): void {
                $table->unique('cliente_id');
            });
        }
    }

    private function ensureClienteForeignKey(): void
    {
        $exists = collect(Schema::getForeignKeys('datos_fiscales'))->contains(
            fn (array $key): bool => $key['columns'] === ['cliente_id']
                && $key['foreign_table'] === 'clientes'
                && $key['foreign_columns'] === ['id']
        );
        if ($exists) {
            return;
        }

        Schema::table('datos_fiscales', function (Blueprint $table): void {
            $table->foreign('cliente_id')
                ->references('id')
                ->on('clientes')
                ->cascadeOnDelete();
        });
    }
};
