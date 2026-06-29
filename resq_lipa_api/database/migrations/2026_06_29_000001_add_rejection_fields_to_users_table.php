<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('original_username')->nullable()->after('username');
            $table->string('original_email')->nullable()->after('email');
        });

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_account_status_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_account_status_check CHECK (account_status::text = ANY (ARRAY['active'::character varying, 'inactive'::character varying, 'suspended'::character varying, 'pending'::character varying, 'rejected'::character varying]::text[]))");
        }

        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE users MODIFY account_status ENUM('active', 'inactive', 'suspended', 'pending', 'rejected') DEFAULT 'active'");
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['original_username', 'original_email']);
        });

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_account_status_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_account_status_check CHECK (account_status::text = ANY (ARRAY['active'::character varying, 'inactive'::character varying, 'suspended'::character varying]::text[]))");
        }

        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE users MODIFY account_status ENUM('active', 'inactive', 'suspended') DEFAULT 'active'");
        }
    }
};
