<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CompatibleSchema
{
    public static function mysqlStatement(string $sql): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement($sql);
        }
    }

    public static function nullableUnsignedBigInteger(string $table, string $column): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE {$table} MODIFY COLUMN {$column} BIGINT UNSIGNED NULL");

            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column) {
            $blueprint->unsignedBigInteger($column)->nullable()->change();
        });
    }
}
