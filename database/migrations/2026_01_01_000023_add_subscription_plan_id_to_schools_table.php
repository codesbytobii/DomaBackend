<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| schools.plan and schools.mrr stay as-is — they're a snapshot of the name/
| price at the time the school subscribed, so editing a catalog plan's price
| later doesn't silently change what an already-onboarded school is shown as
| paying. subscription_plan_id is the live link back to the catalog entry,
| used to look up current features and to reassign a school to a different
| plan. nullOnDelete: deleting a catalog plan never breaks a school record,
| it just detaches the reference (the snapshot columns still hold the name/price).
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->foreignId('subscription_plan_id')->nullable()->after('plan')
                ->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropForeign(['subscription_plan_id']);
            $table->dropColumn('subscription_plan_id');
        });
    }
};