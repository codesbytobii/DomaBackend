<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Replaces the old fixed 14-day trial concept. A plan now has a billing
| cycle (monthly/quarterly/biannual/annual); a school subscribing to it
| picks a duration in units of that cycle (e.g. 2 x annual = 2 years) rather
| than getting an automatic, unenforced trial window.
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->string('billing_cycle')->default('monthly')->after('mrr');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn('billing_cycle');
        });
    }
};