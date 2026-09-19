<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Resident verification was removed: residents can report as soon as their
// email is confirmed. Accounts still waiting in the old approval queue would
// otherwise stay locked out forever, so activate them.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'resident')
            ->where('account_status', 'pending')
            ->update(['account_status' => 'active', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Not reversible: we can't tell which active residents used to be pending.
    }
};
