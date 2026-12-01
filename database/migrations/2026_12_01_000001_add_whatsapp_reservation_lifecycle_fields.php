<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A previous local attempt may have added some columns before MySQL rejected
        // an incompatible foreign-key type. Drop only that empty, incompatible field.
        $columns = collect(Schema::getColumns('reservas'))->keyBy('name');
        $userIdIsBigInteger = str_contains(strtolower(Schema::getColumnType('users', 'id')), 'bigint');
        foreach (['whatsapp_confirmed_by', 'cancelled_by'] as $userColumn) {
            $columnIsBigInteger = $columns->has($userColumn)
                && str_contains(strtolower((string) $columns->get($userColumn)['type']), 'bigint');
            if ($columns->has($userColumn) && $columnIsBigInteger !== $userIdIsBigInteger) {
                $foreignKey = collect(Schema::getForeignKeys('reservas'))
                    ->first(fn (array $foreign): bool => $foreign['columns'] === [$userColumn]);

                if ($foreignKey !== null) {
                    Schema::table('reservas', fn (Blueprint $table) => $table->dropForeign($foreignKey['name']));
                }

                Schema::table('reservas', fn (Blueprint $table) => $table->dropColumn($userColumn));
            }
        }

        $columns = collect(Schema::getColumns('reservas'))->pluck('name')->all();
        Schema::table('reservas', function (Blueprint $table) use ($columns, $userIdIsBigInteger): void {
            if (!in_array('whatsapp_confirmed_at', $columns, true)) {
                $table->timestamp('whatsapp_confirmed_at')->nullable();
            }
            if (!in_array('whatsapp_confirmed_by', $columns, true)) {
                $userIdIsBigInteger
                    ? $table->unsignedBigInteger('whatsapp_confirmed_by')->nullable()
                    : $table->unsignedInteger('whatsapp_confirmed_by')->nullable();
            }
            if (!in_array('cancelled_at', $columns, true)) {
                $table->timestamp('cancelled_at')->nullable();
            }
            if (!in_array('cancelled_by', $columns, true)) {
                $userIdIsBigInteger
                    ? $table->unsignedBigInteger('cancelled_by')->nullable()
                    : $table->unsignedInteger('cancelled_by')->nullable();
            }
        });

        $foreignKeys = collect(Schema::getForeignKeys('reservas'))->pluck('name')->all();
        Schema::table('reservas', function (Blueprint $table) use ($foreignKeys): void {
            if (!in_array('reservas_whatsapp_confirmed_by_foreign', $foreignKeys, true)) {
                $table->foreign('whatsapp_confirmed_by')
                    ->references('id')->on('users')->nullOnDelete();
            }
            if (!in_array('reservas_cancelled_by_foreign', $foreignKeys, true)) {
                $table->foreign('cancelled_by')
                    ->references('id')->on('users')->nullOnDelete();
            }
        });

        // Keep existing WhatsApp holds intact; the old flow already held stock for 24 hours.
        DB::table('reservas')
            ->whereNull('venta_id')
            ->where('estado', 'pendiente')
            ->whereNull('whatsapp_confirmed_at')
            ->update(['whatsapp_confirmed_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        $foreignKeys = collect(Schema::getForeignKeys('reservas'))->pluck('name')->all();
        foreach (['reservas_whatsapp_confirmed_by_foreign', 'reservas_cancelled_by_foreign'] as $foreignKey) {
            if (in_array($foreignKey, $foreignKeys, true)) {
                Schema::table('reservas', fn (Blueprint $table) => $table->dropForeign($foreignKey));
            }
        }

        Schema::table('reservas', function (Blueprint $table): void {
            $table->dropColumn([
                'whatsapp_confirmed_at',
                'whatsapp_confirmed_by',
                'cancelled_at',
                'cancelled_by',
            ]);
        });
    }
};
