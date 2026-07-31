<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Replaces the frontend's Math.random() "Staff ID" preview, which was never
| sent to the backend at all — a different number on every render, and
| nothing persisted. This is the real, stable, server-assigned ID.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('staff_number')->nullable()->after('role');
            // Per-school uniqueness, not global — school_id already has its
            // own index from the users table's original migration, so this
            // adds the compound constraint without duplicating that index.
            $table->unique(['school_id', 'staff_number']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'staff_number']);
            $table->dropColumn('staff_number');
        });
    }
};