<?php
// database/migrations/2025_01_01_000001_add_password_changed_to_users_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // False = they still have a temp password, must change on first login
            $table->boolean('password_changed')->default(false)->after('password');
        });

        // Everyone already in the system has set their own password
        // (or they're the seeded super admin who knows their password)
        // so mark them all as changed
        DB::table('users')->update(['password_changed' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('password_changed');
        });
    }
};