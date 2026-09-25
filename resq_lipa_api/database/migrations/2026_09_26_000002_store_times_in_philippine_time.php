<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The app now runs on Philippine time (config/app.php 'timezone'). Timestamps
 * are stored without a time zone, so every existing one was written in UTC:
 * move them forward 8 hours so they keep meaning the same moment.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->shift('+');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->shift('-');
    }

    private function shift(string $direction): void
    {
        $columns = DB::select(
            "select table_name, column_name from information_schema.columns
             where table_schema = current_schema() and data_type = 'timestamp without time zone'"
        );

        foreach ($columns as $c) {
            DB::statement(sprintf(
                'update "%s" set "%s" = "%s" %s interval \'8 hours\' where "%s" is not null',
                $c->table_name, $c->column_name, $c->column_name, $direction, $c->column_name
            ));
        }
    }
};
