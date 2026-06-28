<?php
// database/migrations/xxxx_add_registration_fields_to_users_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('selfie_path')->nullable()->after('barangay');
            $table->string('valid_id_front_path')->nullable()->after('selfie_path');
            $table->string('valid_id_back_path')->nullable()->after('valid_id_front_path');
            $table->string('otp')->nullable()->after('valid_id_back_path');
            $table->timestamp('otp_expires_at')->nullable()->after('otp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'selfie_path', 'valid_id_front_path',
                'valid_id_back_path', 'otp', 'otp_expires_at',
            ]);
        });
    }
};